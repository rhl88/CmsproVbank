<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户账户与存款
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class AccountController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.accounts.index');
    }

    public function list(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->accounts()->list($params)));
    }

    /**
     * 账户详情：双击列表行时调用
     * 归属校验在服务层 ownedAccount() 内完成，非本人账户返回业务错误。
     */
    public function show(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->accounts()->detail($this->userId(), $id)));
    }

    public function store(Request $request): mixed
    {
        // 一键开户只接收身份资料字段；KYC 状态、黑名单与账户状态由服务层决定，禁止客户端覆盖
        $data = $request->only([
            'customer_type', 'real_name', 'cert_type', 'cert_no',
            'phone', 'email', 'risk_level', 'remark', 'currency',
        ]);
        // 开户可选指定银行；归属校验与回退由服务层负责
        $bankId = (int) $request->input('bank_id', 0);
        $data['bank_id'] = $bankId;

        return $this->attempt(function () use ($data) {
            $customer = $this->bank->customers()->getOrCreate($this->userId(), $data);

            $account = \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)
                ->where('account_type', 1)->first();

            if (! $account) {
                $account = $this->bank->accounts()->openAccount(
                    $customer->id,
                    1,
                    (string) ($data['currency'] ?? 'CNY'),
                    (int) ($data['bank_id'] ?? 0)
                );
            }

            // 客户此前已开户（如先开客户后补账户）时，若本次显式指定了银行，
            // 把该账户归属迁移过去，避免「指定了银行却仍挂在官方银行」。
            $targetBankId = (int) ($data['bank_id'] ?? 0);
            if ($targetBankId > 0 && (int) $account->bank_id !== $targetBankId) {
                $account = $this->bank->accounts()->assignBank($this->userId(), (int) $account->id, $targetBankId);
            }

            return $this->ok([
                'customer' => $customer,
                'account' => $account,
            ], '开户成功');
        });
    }

    public function deposit(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'amount']); return $this->attempt(function () use ($data) { $result = $this->bank->accounts()->deposit($this->userId(), (int) $data['account_id'], (int) $data['amount']); $this->hook('cmspro.vbank.deposit.created', $result); return $this->ok($result, '存入成功'); });
    }

    public function withdraw(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'amount']); return $this->attempt(fn () => $this->ok($this->bank->accounts()->withdraw($this->userId(), (int) $data['account_id'], (int) $data['amount']), '取出申请已受理'));
    }

    public function deposits(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->accounts()->deposits($params)));
    }

    public function storeDeposit(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'product_id', 'amount']); return $this->attempt(fn () => $this->ok($this->bank->accounts()->openDeposit($this->userId(), (int) $data['account_id'], (int) $data['product_id'], (int) $data['amount']), '定期开立成功'));
    }

    public function withdrawDeposit(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->accounts()->withdrawDeposit($this->userId(), $id), '支取成功'));
    }

}
