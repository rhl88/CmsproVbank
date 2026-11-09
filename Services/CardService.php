<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Card;
use App\Apps\CmsproVbank\Models\CreditBill;
use App\Apps\CmsproVbank\Models\Installment;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 银行卡服务
 *
 * 借记卡消费实时扣绑定账户；信用卡消费占用授信并计入当期账单；
 * 账单支持最低还款、逾期透支利息与分期；还款释放额度。
 */
class CardService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private RiskService $risk,
        private LedgerService $ledger,
        private SettingsService $settings
    ) {
    }

    public function issue(int $userId, int $accountId, int $cardType = 1, int $creditLimitFen = 0): Card
    {
        [, $account] = $this->accounts->ownedAccount($userId, $accountId);
        if (! in_array($cardType, [1, 2], true)) {
            throw new BankException('卡类型非法');
        }

        return Card::create([
            'card_no' => Money::accountNumber($cardType === 2 ? '5187' : '6222'),
            'customer_id' => $account->customer_id,
            'account_id' => $account->id,
            'card_type' => $cardType,
            'card_level' => '标准卡',
            'credit_limit' => $cardType === 2 ? $creditLimitFen : 0,
            'used_limit' => 0,
            'bill_day' => 1,
            'due_day' => 20,
            'pin_hash' => hash('sha256', '000000'),
            'expiry_date' => gmdate('Y-m-d', strtotime('+5 years')),
            'annual_fee' => $cardType === 2 ? $this->settings->intVal('card_annual_fee') : 0,
            'status' => 2,
        ]);
    }

    public function consume(int $userId, int $cardId, int $amountFen, string $description = ''): array
    {
        $customer = $this->customers->findByUser($userId);
        if (! $customer) {
            throw new BankException('请先开立银行账户');
        }
        $card = Card::where('id', $cardId)->where('customer_id', $customer->id)->firstOrFail();
        if ((int) $card->status !== 2) {
            throw new BankException('卡片状态异常，无法消费');
        }
        $this->customers->assertUsable($customer);

        $account = \App\Apps\CmsproVbank\Models\Account::findOrFail($card->account_id);
        $this->risk->checkTransaction($customer, $account, $amountFen, 3);

        return DB::transaction(function () use ($card, $account, $amountFen, $description) {
            if ((int) $card->card_type === 1) {
                if ((int) $account->available < $amountFen) {
                    throw new BankException('借记卡账户余额不足');
                }
                $before = (int) $account->balance;
                $account->balance = $before - $amountFen;
                $account->available = (int) $account->available - $amountFen;
                $account->save();
                $this->accounts->record($account, 9, 2, $amountFen, 0, $before, 3, $description ?: '借记卡消费');
                $this->ledger->post('card', [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                    ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
                ], '借记卡消费 ' . $card->card_no);

                return ['card_type' => 1, 'amount' => $amountFen, 'bill' => null];
            }

            if ((int) $card->used_limit + $amountFen > (int) $card->credit_limit) {
                throw new BankException('信用卡可用额度不足');
            }
            $card->used_limit = (int) $card->used_limit + $amountFen;
            $card->save();

            $period = gmdate('Y-m');
            $bill = CreditBill::firstOrCreate(
                ['card_id' => $card->id, 'period' => $period],
                [
                    'bill_no' => Money::number('BIL'),
                    'customer_id' => $card->customer_id,
                    'total_amount' => 0,
                    'min_repayment' => 0,
                    'repaid_amount' => 0,
                    'interest' => 0,
                    'overdue_status' => 0,
                    'bill_date' => gmdate('Y-m-01'),
                    'due_date' => gmdate('Y-m-20'),
                    'status' => 1,
                ]
            );
            $bill->total_amount = (int) $bill->total_amount + $amountFen;
            $bill->min_repayment = (int) ceil($bill->total_amount * 0.1);
            $bill->save();

            $before = (int) $account->balance;
            $this->accounts->record($account, 9, 2, $amountFen, 0, $before, 3, $description ?: '信用卡消费');
            $this->ledger->post('card', [
                ['code' => LedgerService::LOANS, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
            ], '信用卡垫付 ' . $card->card_no);

            return ['card_type' => 2, 'amount' => $amountFen, 'bill' => $bill->toArray()];
        });
    }

    public function repayBill(int $userId, int $billId, int $amountFen): CreditBill
    {
        $customer = $this->customers->findByUser($userId);
        $bill = CreditBill::where('id', $billId)->where('customer_id', $customer?->id ?? 0)->firstOrFail();
        if ((int) $bill->status === 2) {
            throw new BankException('该账单已结清');
        }

        $account = \App\Apps\CmsproVbank\Models\Card::findOrFail($bill->card_id)->account_id;
        $accountModel = \App\Apps\CmsproVbank\Models\Account::findOrFail($account);
        $this->risk->checkTransaction($customer, $accountModel, $amountFen, 2);
        if ((int) $accountModel->available < $amountFen) {
            throw new BankException('还款账户余额不足');
        }

        return DB::transaction(function () use ($bill, $accountModel, $amountFen) {
            $before = (int) $accountModel->balance;
            $accountModel->balance = $before - $amountFen;
            $accountModel->available = (int) $accountModel->available - $amountFen;
            $accountModel->save();
            $this->accounts->record($accountModel, 10, 2, $amountFen, 0, $before, 2, '信用卡账单还款');

            $bill->repaid_amount = (int) $bill->repaid_amount + $amountFen;
            if ($bill->repaid_amount >= (int) $bill->total_amount + (int) $bill->interest) {
                $bill->status = 2;
            }
            $bill->save();

            $card = Card::find($bill->card_id);
            $card->used_limit = max(0, (int) $card->used_limit - $amountFen);
            $card->save();

            $this->ledger->post('card', [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::LOANS, 'direction' => 2, 'amount' => $amountFen],
            ], '信用卡还款 ' . $bill->bill_no);

            return $bill;
        });
    }

    /**
     * 月结：逾期账单按透支利率计息并更新五级风险标记
     */
    public function generateBills(string $date): int
    {
        $count = 0;
        // 月结遍历按主键分批，避免逾期账单积累后全量载入内存（P3）
        CreditBill::where('status', 1)
            ->where('due_date', '<', $date)
            ->chunkById(200, function ($bills) use ($date, &$count) {
                foreach ($bills as $bill) {
            $days = max(1, (int) floor((strtotime($date) - strtotime((string) $bill->due_date)) / 86400));
            $interest = Money::bankersRound(
                Money::daysInterest((int) $bill->total_amount, $this->settings->floatVal('credit_apr'), $days)
            );
            $bill->interest = (int) $bill->interest + $interest;
            $bill->overdue_status = 1;
            $bill->save();
            $count++;

            if ($interest > 0) {
                $this->ledger->post('interest', [
                    ['code' => LedgerService::LOANS, 'direction' => 1, 'amount' => $interest],
                    ['code' => LedgerService::INTEREST_INCOME, 'direction' => 2, 'amount' => $interest],
                ], '信用卡透支利息 ' . $bill->bill_no);
            }
                }
            });

        return $count;
    }

    public function storeInstallment(int $userId, int $billId, int $periods): Installment
    {
        $customer = $this->customers->findByUser($userId);
        $bill = CreditBill::where('id', $billId)->where('customer_id', $customer?->id ?? 0)->firstOrFail();
        if ($periods < 2 || $periods > 36) {
            throw new BankException('分期期数须在 2～36 之间');
        }
        if ((int) $bill->status !== 1) {
            throw new BankException('该账单不可分期');
        }

        $feeRate = 0.6;
        $total = (int) $bill->total_amount * (1 + $feeRate * $periods / 100);

        $installment = Installment::create([
            'installment_no' => Money::number('INS'),
            'card_id' => $bill->card_id,
            'bill_id' => $bill->id,
            'customer_id' => $bill->customer_id,
            'principal' => (int) $bill->total_amount,
            'periods' => $periods,
            'period_index' => 0,
            'period_amount' => (int) ceil($total / $periods),
            'fee_rate' => $feeRate,
            'status' => 1,
        ]);

        $bill->status = 3;
        $bill->save();

        return $installment;
    }

    public function list(array $params = []): array
    {
        $query = Card::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }
        if (($params['card_type'] ?? '') !== '') {
            $query->where('card_type', (int) $params['card_type']);
        }

        $paginator = $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20));

        return ['items' => $this->attachCardText($paginator->toArray())];
    }

    /**
     * 卡片类型中文映射（与 cards.card_type 注释一致）。
     *
     * @return array<int, string>
     */
    public function cardTypeMap(): array
    {
        return [1 => '借记卡', 2 => '信用卡'];
    }

    /**
     * 卡片状态中文映射（与 cards.status 注释一致）。
     *
     * 注意：卡片状态语义与账户状态不同，不能复用账户的「处理中/已结清」映射，
     * 否则「未激活」会被误显示为「正常」。
     *
     * @return array<int, string>
     */
    public function cardStatusMap(): array
    {
        return [
            1 => '未激活', 2 => '正常', 3 => '挂失', 4 => '冻结', 5 => '注销',
        ];
    }

    /**
     * 为卡片列表补填类型与状态的中文描述，避免前端回显数字。
     */
    private function attachCardText(array $payload): array
    {
        $rows = $payload['data'] ?? [];
        if ($rows === []) {
            return $payload;
        }

        $typeMap = $this->cardTypeMap();
        $statusMap = $this->cardStatusMap();

        foreach ($rows as $index => $row) {
            $rows[$index]['card_type_text'] = $typeMap[(int) ($row['card_type'] ?? 0)] ?? '其他';
            $rows[$index]['status_text'] = $statusMap[(int) ($row['status'] ?? 0)] ?? '未知';
        }

        $payload['data'] = $rows;

        return $payload;
    }

    public function bills(array $params = []): array
    {
        $query = CreditBill::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }
        // 按卡筛选：卡片页「账单」弹窗需要只看当前卡的账单。
        // 必须与 customer_id 同时生效，避免通过 card_id 读到他人卡的账单。
        if (($params['card_id'] ?? '') !== '') {
            $query->where('card_id', (int) $params['card_id']);
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function installments(array $params = []): array
    {
        $query = Installment::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function updateStatus(int $id, int $status): Card
    {
        $card = Card::findOrFail($id);
        if (! in_array($status, [1, 2, 3, 4, 5], true)) {
            throw new BankException('卡片状态非法');
        }
        $card->status = $status;
        $card->save();
        $this->risk->audit('card', '变更卡状态', $id, '状态改为 ' . $status, 1, 0);

        return $card;
    }
}
