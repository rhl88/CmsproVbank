<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Deposit;
use App\Apps\CmsproVbank\Models\DepositProduct;
use App\Apps\CmsproVbank\Models\Transaction;
use App\Apps\CmsproVbank\Models\WithdrawalQueue;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 账户与存款服务
 *
 * 资金只有一条进出银行的路：钱包 ⇄ 活期账户；定期从活期开立，本息回到活期。
 * 存款在银行账上是「银行欠客户的钱」（吸收存款负债），受存款保障基金保护。
 * 银行现金不足时，取款进入提款队列按申请先后补付（烧饼银行新银行规则）。
 */
class AccountService
{
    public function __construct(
        private WalletService $wallet,
        private LedgerService $ledger,
        private CustomerService $customers,
        private RiskService $risk,
        private InterestService $interest,
        private SettingsService $settings
    ) {
    }

    public function openAccount(int $customerId, int $type = 1, string $currency = 'CNY', int $bankId = 0): Account
    {
        return Account::create([
            'customer_id' => $customerId,
            'account_no' => Money::accountNumber(),
            'account_type' => $type,
            'currency' => $currency,
            'balance' => 0,
            'available' => 0,
            'frozen' => 0,
            'overdraft_limit' => 0,
            'daily_turnover' => 0,
            'branch_code' => '0001',
            // 指定银行时须校验归属，未指定或校验不通过一律落到官方银行
            'bank_id' => $this->resolveOpenBankId($customerId, $bankId),
            'open_date' => gmdate('Y-m-d'),
            'status' => 1,
        ]);
    }

    /**
     * 解析开户银行：仅允许「本人名下且营业中」的银行；否则回退官方银行。
     *
     * 不能让用户凭 bank_id 把账户挂到任意机构（包括他人开设的银行），
     * 因此这里做一次归属与状态校验，校验失败不报错而是静默回退，
     * 保证开户不因银行选择异常而失败。
     */
    private function resolveOpenBankId(int $customerId, int $bankId): int
    {
        if ($bankId > 0) {
            $userId = (int) \App\Apps\CmsproVbank\Models\Customer::where('id', $customerId)->value('user_id');
            $owned = \App\Apps\CmsproVbank\Models\Bank::where('id', $bankId)
                ->where('owner_user_id', $userId)
                ->where('status', \App\Apps\CmsproVbank\Models\Bank::STATUS_OPERATING)
                ->exists();

            if ($userId > 0 && $owned) {
                return $bankId;
            }
        }

        return $this->currentBankId();
    }

    /**
     * 调整账户所属银行（仅限本人账户、且账户余额为 0）。
     *
     * 已有资金或流水的账户不允许迁移归属，否则会造成机构间账实不符；
     * 目标银行必须是「本人名下且营业中」，否则拒绝。
     */
    public function assignBank(int $userId, int $accountId, int $bankId): Account
    {
        [, $account] = $this->ownedAccount($userId, $accountId);

        if ((int) $account->balance !== 0 || (int) $account->available !== 0) {
            throw new BankException('账户已有资金，不可变更所属银行');
        }

        $owned = \App\Apps\CmsproVbank\Models\Bank::where('id', $bankId)
            ->where('owner_user_id', $userId)
            ->where('status', \App\Apps\CmsproVbank\Models\Bank::STATUS_OPERATING)
            ->exists();
        if (! $owned) {
            throw new BankException('只能将账户归属到本人名下营业中的银行');
        }

        $account->bank_id = $bankId;
        $account->save();

        return $account;
    }

    /**
     * 当前开户银行 id：官方银行优先，找不到时退回最小 id，再退回 0。
     * 不硬编码 1，避免官方银行主键不是 1 的环境下账户挂错机构。
     */
    private function currentBankId(): int
    {
        $id = (int) \App\Apps\CmsproVbank\Models\Bank::where('bank_code', 'OFFICIAL')->value('id');
        if ($id > 0) {
            return $id;
        }

        return (int) \App\Apps\CmsproVbank\Models\Bank::min('id');
    }

    public function list(array $params = []): array
    {
        $query = Account::query();
        if (($params['keyword'] ?? '') !== '') {
            $query->where('account_no', 'like', '%' . (string) $params['keyword'] . '%');
        }
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['account_type'] ?? '') !== '') {
            $query->where('account_type', (int) $params['account_type']);
        }

        $paginator = $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20));

        return ['items' => $this->attachBankAndType($paginator->toArray())];
    }

    /**
     * 账户类型中文映射，服务层与详情共用同一份口径。
     *
     * @return array<int, string>
     */
    public function accountTypeMap(): array
    {
        return [
            1 => '个人活期', 2 => '定期', 3 => '对公结算',
            4 => '保证金', 5 => '内部户', 6 => '现金户', 7 => '保障基金',
        ];
    }

    /**
     * 为账户列表补填所属银行名称与账户类型中文。
     *
     * 银行名称按当前页的 bank_id 批量查一次（whereIn），避免逐行查 banks 造成 N+1；
     * 银行记录缺失（如机构被删除）时显示「未分配机构」，不让整行渲染失败。
     *
     * @param  array  $payload  paginate()->toArray() 的结果
     */
    private function attachBankAndType(array $payload): array
    {
        $rows = $payload['data'] ?? [];
        if ($rows === []) {
            return $payload;
        }

        $bankIds = [];
        foreach ($rows as $row) {
            $bid = (int) ($row['bank_id'] ?? 0);
            if ($bid > 0) {
                $bankIds[$bid] = true;
            }
        }

        $bankNames = $bankIds === []
            ? collect()
            : \App\Apps\CmsproVbank\Models\Bank::whereIn('id', array_keys($bankIds))
                ->pluck('name', 'id');

        $typeMap = $this->accountTypeMap();

        foreach ($rows as $index => $row) {
            $bid = (int) ($row['bank_id'] ?? 0);
            $rows[$index]['bank_name'] = $bid > 0
                ? (string) ($bankNames[$bid] ?? '未分配机构')
                : '未分配机构';
            $rows[$index]['account_type_text'] = $typeMap[(int) ($row['account_type'] ?? 0)] ?? '其他';
        }

        $payload['data'] = $rows;

        return $payload;
    }

    public function show(int $id): Account
    {
        return Account::findOrFail($id);
    }

    /**
     * 用户端账户详情
     *
     * 归属校验由 ownedAccount() 完成：非本人账户直接抛 BankException，
     * 不会把他人数据返回给前端，因此不依赖前端做过滤。
     *
     * 额外返回枚举的中文描述，避免前端各自维护一份类型/状态映射表。
     */
    public function detail(int $userId, int $accountId): array
    {
        [, $account] = $this->ownedAccount($userId, $accountId);

        $typeMap = $this->accountTypeMap();
        $statusMap = [
            0 => '冻结', 1 => '正常', 2 => '销户', 3 => '挂失',
        ];

        $data = $account->toArray();
        $data['account_type_text'] = $typeMap[(int) $account->account_type] ?? '其他';
        $data['status_text'] = $statusMap[(int) $account->status] ?? '未知';
        $data['currency'] = (string) ($account->currency ?: 'CNY');
        $data['frozen'] = (int) $account->frozen;
        $data['overdraft_limit'] = (int) $account->overdraft_limit;
        $data['daily_turnover'] = (int) $account->daily_turnover;
        $data['branch_code'] = (string) ($account->branch_code ?? '');

        return $data;
    }

    public function updateStatus(int $id, int $status): Account
    {
        $account = Account::findOrFail($id);
        if (! in_array($status, [0, 1, 2, 3], true)) {
            throw new BankException('账户状态非法');
        }
        $account->status = $status;
        $account->save();
        $this->risk->audit('account', '变更账户状态', $id, '状态改为 ' . $status, 1, 0);

        return $account;
    }

    /**
     * 校验账户归属当前用户，返回可用的客户与账户
     *
     * @return array{0:\App\Apps\CmsproVbank\Models\Customer,1:Account}
     */
    public function ownedAccount(int $userId, int $accountId): array
    {
        $customer = $this->customers->findByUser($userId);
        if (! $customer) {
            throw new BankException('请先开立银行账户');
        }
        $account = Account::where('id', $accountId)->where('customer_id', $customer->id)->first();
        if (! $account) {
            throw new BankException('账户不存在或不属于当前用户');
        }

        return [$customer, $account];
    }

    /**
     * 存入：钱包出账 → 活期入账 → 交易流水 → 复式凭证
     */
    public function deposit(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
    {
        [$customer, $account] = $this->ownedAccount($userId, $accountId);
        $this->customers->assertUsable($customer);
        $this->risk->checkTransaction($customer, $account, $amountFen, $channel);

        return DB::transaction(function () use ($userId, $customer, $account, $amountFen, $channel, $description) {
            $this->wallet->debit($userId, $amountFen, '存入银行账户 ' . $account->account_no);

            $before = (int) $account->balance;
            $account->balance = $before + $amountFen;
            $account->available = (int) $account->available + $amountFen;
            $account->daily_turnover = (int) $account->daily_turnover + $amountFen;
            $account->save();

            $txn = $this->record($account, 1, 1, $amountFen, 0, $before, $channel, $description ?: '活期存入');
            $this->ledger->post('deposit', [
                ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $amountFen],
            ], '客户存入 ' . $account->account_no);
            $this->risk->audit('account', '存入', $account->id, '金额 ' . Money::format($amountFen), 2, $userId);

            return $txn;
        });
    }

    /**
     * 取出：活期出账 → 复式凭证 → 现金足额则钱包入账，不足部分进提款队列
     *
     * 现金判断一律以「本次记账前」的库存现金余额为准：
     * 借 吸收存款 amount（客户债权消失）
     *   贷 库存现金          payable（当即支付给钱包的金额）
     *   贷 应付待付提款       queued （现金不足、排队待付的金额）
     * 排队金额挂账为银行负债，补付时再由 BatchService::processQueue() 冲销，
     * 排队期间不再计息（余额已离开活期账户）。
     */
    public function withdraw(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
    {
        [$customer, $account] = $this->ownedAccount($userId, $accountId);
        $this->customers->assertUsable($customer);
        $this->risk->checkTransaction($customer, $account, $amountFen, $channel);

        if ((int) $account->available < $amountFen) {
            throw new BankException('账户可用余额不足');
        }

        return DB::transaction(function () use ($userId, $customer, $account, $amountFen, $channel, $description) {
            // 必须在凭证登记之前读取现金余额，否则会把本次付款误算进可用现金
            $cashBefore = max(0, $this->ledger->balanceOf(LedgerService::CASH));
            $payable = min($amountFen, $cashBefore);
            $queued = $amountFen - $payable;

            $before = (int) $account->balance;
            $account->balance = $before - $amountFen;
            $account->available = (int) $account->available - $amountFen;
            $account->daily_turnover = (int) $account->daily_turnover + $amountFen;
            $account->save();

            $txn = $this->record($account, 2, 2, $amountFen, 0, $before, $channel, $description ?: '活期取出');

            $lines = [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
            ];
            if ($payable > 0) {
                $lines[] = ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $payable];
            }
            if ($queued > 0) {
                $lines[] = ['code' => LedgerService::WITHDRAWAL_PAYABLE, 'direction' => 2, 'amount' => $queued];
            }
            $this->ledger->post('withdraw', $lines, '客户取出 ' . $account->account_no);

            if ($payable > 0) {
                $this->wallet->credit($userId, $payable, '从银行账户取出');
            }
            if ($queued > 0) {
                WithdrawalQueue::create([
                    'customer_id' => $customer->id,
                    'account_id' => $account->id,
                    'amount' => $queued,
                    'paid_amount' => 0,
                    'status' => 1,
                    'apply_time' => now()->format('Y-m-d H:i:s'),
                    'last_pay_time' => null,
                ]);
                $txn->description .= '（现金不足，' . Money::format($queued) . ' 元进入提款队列）';
                $txn->save();
            }

            $this->risk->audit('account', '取出', $account->id, '金额 ' . Money::format($amountFen), 2, $userId);

            return $txn;
        });
    }

    /**
     * 开立定期：从活期扣划本金，锁定当日基准利率 + 产品加点
     */
    public function openDeposit(int $userId, int $accountId, int $productId, int $amountFen): Deposit
    {
        [, $account] = $this->ownedAccount($userId, $accountId);
        $customer = $this->customers->findByUser($userId);
        $this->customers->assertUsable($customer);

        $product = DepositProduct::findOrFail($productId);
        if ((int) $product->status !== 1 || (int) $product->term_months <= 0) {
            throw new BankException('该定期产品已停售');
        }
        if ($amountFen < (int) $product->min_amount || ((int) $product->max_amount > 0 && $amountFen > (int) $product->max_amount)) {
            throw new BankException('金额不在产品起存与上限范围内');
        }
        if ((int) $account->available < $amountFen) {
            throw new BankException('活期可用余额不足');
        }

        return DB::transaction(function () use ($account, $customer, $product, $amountFen) {
            $before = (int) $account->balance;
            $account->balance = $before - $amountFen;
            $account->available = (int) $account->available - $amountFen;
            $account->save();
            $this->record($account, 2, 2, $amountFen, 0, $before, 2, '开立定期扣划');

            $today = gmdate('Y-m-d');
            $rate = max(0, $this->interest->rateFor($today) + (float) $product->rate_spread);

            $deposit = Deposit::create([
                'deposit_no' => Money::number('DEP'),
                'account_id' => $account->id,
                'customer_id' => $customer->id,
                'product_id' => $product->id,
                'principal' => $amountFen,
                'locked_rate' => $rate,
                'term_months' => (int) $product->term_months,
                'start_date' => $today,
                'maturity_date' => gmdate('Y-m-d', strtotime($today . ' +' . (int) $product->term_months . ' months')),
                'accrued_interest' => 0,
                'status' => 1,
                'withdraw_date' => null,
            ]);

            // 活期转定期属存款负债内部划转，登记借贷相等的对冲凭证
            $this->ledger->post('deposit', [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $amountFen],
            ], '活期转定期 ' . $deposit->deposit_no);

            return $deposit;
        });
    }

    /**
     * 定期支取：到期按整期付息；提前支取改按逐日活期利率，本息回到活期
     */
    public function withdrawDeposit(int $userId, int $depositId, bool $early = true): Deposit
    {
        $customer = $this->customers->findByUser($userId);
        if (! $customer) {
            throw new BankException('请先开立银行账户');
        }
        $deposit = Deposit::where('id', $depositId)->where('customer_id', $customer->id)->firstOrFail();
        if ((int) $deposit->status !== 1) {
            throw new BankException('该存单已结清');
        }

        $isEarly = $early || gmdate('Y-m-d') < (string) $deposit->maturity_date;
        $interest = $this->interest->settleDeposit($deposit, $isEarly);
        $account = Account::findOrFail($deposit->account_id);

        return DB::transaction(function () use ($deposit, $account, $interest, $isEarly) {
            $before = (int) $account->balance;
            $account->balance = $before + (int) $deposit->principal + $interest;
            $account->available = (int) $account->available + (int) $deposit->principal + $interest;
            $account->save();

            $this->record($account, 1, 1, (int) $deposit->principal, 0, $before, 2, '定期本金到期/提前支取回活期');
            if ($interest !== 0) {
                $this->record($account, 5, 1, abs($interest), 0, $before + (int) $deposit->principal, 2, '定期利息');
                $this->ledger->post('interest', [
                    ['code' => LedgerService::INTEREST_EXPENSE, 'direction' => 1, 'amount' => $interest],
                    ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $interest],
                ], '定期付息 ' . $deposit->deposit_no);
            }

            $deposit->accrued_interest = $interest;
            $deposit->status = $isEarly ? 3 : 2;
            $deposit->withdraw_date = gmdate('Y-m-d');
            $deposit->save();

            return $deposit;
        });
    }

    public function deposits(array $params = []): array
    {
        $query = Deposit::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function depositProducts(array $params = []): array
    {
        return ['items' => DepositProduct::orderBy('term_months')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeDepositProduct(array $data): DepositProduct
    {
        $this->requireFields($data, ['code', 'name', 'term_months']);

        return DepositProduct::create([
            'code' => (string) $data['code'],
            'name' => (string) $data['name'],
            'term_months' => (int) $data['term_months'],
            'rate_spread' => (float) ($data['rate_spread'] ?? 0),
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'max_amount' => (int) ($data['max_amount'] ?? 0),
            'early_withdraw_rule' => (int) ($data['early_withdraw_rule'] ?? 1),
            'auto_renew' => (int) ($data['auto_renew'] ?? 0),
            'status' => (int) ($data['status'] ?? 1),
        ]);
    }

    /**
     * 统一登记交易流水（金额单位：分）
     */
    public function record(
        Account $account,
        int $type,
        int $direction,
        int $amount,
        int $fee,
        int $balanceBefore,
        int $channel,
        string $description,
        int $counterpartyId = 0,
        string $referenceNo = ''
    ): Transaction {
        return Transaction::create([
            'txn_no' => Money::number('TXN'),
            'account_id' => $account->id,
            'counterparty_account_id' => $counterpartyId,
            'customer_id' => $account->customer_id,
            'type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $direction === 1 ? $balanceBefore + $amount : $balanceBefore - $amount,
            'fee' => $fee,
            'currency' => $account->currency,
            'channel' => $channel,
            'status' => 1,
            'reference_no' => $referenceNo,
            'description' => mb_substr($description, 0, 250),
            'business_date' => gmdate('Y-m-d'),
        ]);
    }

    private function requireFields(array $data, array $fields): void
    {
        foreach ($fields as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }
    }
}
