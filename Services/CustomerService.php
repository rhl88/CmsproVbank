<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 客户与 KYC 服务
 *
 * 客户是银行账户的归属主体，与系统 users 表一一对应；
 * 办理存款、转账、贷款等业务前必须通过 assertUsable() 校验。
 */
class CustomerService
{
    public function __construct(private RiskService $risk)
    {
    }

    public function findByUser(int $userId): ?Customer
    {
        return Customer::where('user_id', $userId)->first();
    }

    /**
     * 解析开户银行：仅允许「本人名下且营业中」的银行，否则回退官方银行。
     *
     * 不让用户凭 bank_id 把账户挂到任意机构（含他人开设的银行）；
     * 校验失败静默回退而非报错，保证开户不因银行选择异常而失败。
     */
    private function resolveBankId(int $userId, int $bankId): int
    {
        if ($bankId > 0 && $userId > 0) {
            $owned = \App\Apps\CmsproVbank\Models\Bank::where('id', $bankId)
                ->where('owner_user_id', $userId)
                ->where('status', \App\Apps\CmsproVbank\Models\Bank::STATUS_OPERATING)
                ->exists();

            if ($owned) {
                return $bankId;
            }
        }

        $official = (int) \App\Apps\CmsproVbank\Models\Bank::where('bank_code', 'OFFICIAL')->value('id');
        if ($official > 0) {
            return $official;
        }

        return (int) \App\Apps\CmsproVbank\Models\Bank::min('id');
    }

    /**
     * 开户（客户 + 默认活期账户），重复调用返回既有客户
     */
    public function open(int $userId, array $data = []): Customer
    {
        $existing = $this->findByUser($userId);
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($userId, $data) {
            $customer = Customer::create([
                'user_id' => $userId,
                'customer_no' => Money::number('CUS'),
                'customer_type' => (int) ($data['customer_type'] ?? 1),
                'real_name' => (string) ($data['real_name'] ?? ''),
                'cert_type' => (int) ($data['cert_type'] ?? 1),
                'cert_no' => (string) ($data['cert_no'] ?? ''),
                'phone' => (string) ($data['phone'] ?? ''),
                'email' => (string) ($data['email'] ?? ''),
                'risk_level' => (int) ($data['risk_level'] ?? 1),
                'kyc_status' => trim((string) ($data['cert_no'] ?? '')) !== '' ? 2 : 1,
                'blacklist' => 0,
                'status' => 1,
                'remark' => (string) ($data['remark'] ?? ''),
            ]);

            Account::create([
                'customer_id' => $customer->id,
                'account_no' => Money::accountNumber(),
                'account_type' => 1,
                'currency' => (string) ($data['currency'] ?? 'CNY'),
                'balance' => 0,
                'available' => 0,
                'frozen' => 0,
                'overdraft_limit' => 0,
                'daily_turnover' => 0,
                'branch_code' => '0001',
                // 开户时按传入 bank_id 解析归属：仅「本人名下且营业中」的银行有效，否则回退官方银行
                'bank_id' => $this->resolveBankId($userId, (int) ($data['bank_id'] ?? 0)),
                'open_date' => gmdate('Y-m-d'),
                'status' => 1,
            ]);

            $this->risk->audit('customer', '开户', $customer->id, '客户 ' . $customer->customer_no . ' 开户并生成活期账户', 3, 0);

            return $customer;
        });
    }

    public function getOrCreate(int $userId, array $data = []): Customer
    {
        return $this->findByUser($userId) ?? $this->open($userId, $data);
    }

    public function list(array $params = []): array
    {
        $query = Customer::query();
        if (($params['keyword'] ?? '') !== '') {
            $keyword = (string) $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('customer_no', 'like', "%{$keyword}%")
                    ->orWhere('real_name', 'like', "%{$keyword}%")
                    ->orWhere('cert_no', 'like', "%{$keyword}%");
            });
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['kyc_status'] ?? '') !== '') {
            $query->where('kyc_status', (int) $params['kyc_status']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function updateStatus(int $id, int $status): Customer
    {
        $customer = Customer::findOrFail($id);
        if (! in_array($status, [0, 1, 2], true)) {
            throw new BankException('客户状态非法');
        }
        $customer->status = $status;
        $customer->save();
        $this->risk->audit('customer', '变更客户状态', $id, '状态改为 ' . $status, 1, 0);

        return $customer;
    }

    /**
     * KYC 审核：通过/驳回并同步风险等级
     */
    public function audit(int $id, int $kycStatus, int $riskLevel = 1): Customer
    {
        $customer = Customer::findOrFail($id);
        if (! in_array($kycStatus, [1, 2, 3], true)) {
            throw new BankException('KYC 状态非法');
        }
        $customer->kyc_status = $kycStatus;
        $customer->risk_level = max(1, min(5, $riskLevel));
        $customer->save();
        $this->risk->audit('customer', 'KYC 审核', $id, '审核结果 ' . $kycStatus, 1, 0);

        return $customer;
    }

    /**
     * 业务可用性校验：注销、冻结、黑名单、KYC 未通过一律拒绝
     */
    public function assertUsable(Customer $customer): void
    {
        if ((int) $customer->status !== 1) {
            throw new BankException('客户账户已冻结或注销');
        }
        if ((int) $customer->blacklist === 1) {
            throw new BankException('客户在黑名单中，业务被拒绝');
        }
        if ((int) $customer->kyc_status !== 2) {
            throw new BankException('客户未完成实名认证（KYC）');
        }
    }
}
