<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\TradeInstrument;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 票据与贸易融资服务
 *
 * 覆盖支票、银行汇票、商业汇票、本票、信用证、保函的
 * 开立 → 背书 → 贴现 → 承兑 → 兑付 → 作废全生命周期。
 */
class TradeService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private LedgerService $ledger,
        private RiskService $risk
    ) {
    }

    public function instruments(array $params = []): array
    {
        $query = TradeInstrument::query();
        foreach (['customer_id', 'instrument_type', 'status'] as $field) {
            if (($params[$field] ?? '') !== '') {
                $query->where($field, (int) $params[$field]);
            }
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeInstrument(int $userId, array $data): TradeInstrument
    {
        $customer = $this->customers->findByUser($userId);
        if (! $customer) {
            throw new BankException('请先开立银行账户');
        }
        $this->customers->assertUsable($customer);
        foreach (['amount', 'instrument_type', 'drawer', 'payee'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }

        return TradeInstrument::create([
            'instrument_no' => Money::number('TIN'),
            'customer_id' => $customer->id,
            'instrument_type' => (int) $data['instrument_type'],
            'amount' => (int) $data['amount'],
            'currency' => (string) ($data['currency'] ?? 'CNY'),
            'drawer' => mb_substr((string) $data['drawer'], 0, 120),
            'payee' => mb_substr((string) $data['payee'], 0, 120),
            'issue_date' => gmdate('Y-m-d'),
            'expiry_date' => (string) ($data['expiry_date'] ?? gmdate('Y-m-d', strtotime('+6 months'))),
            'status' => 1,
            'discount_rate' => (float) ($data['discount_rate'] ?? 0),
        ]);
    }

    /**
     * 状态流转：背书/承兑/作废只改状态；贴现与兑付涉及资金收付
     */
    public function updateStatus(int $id, int $status, int $operatorId = 0): TradeInstrument
    {
        $instrument = TradeInstrument::findOrFail($id);
        if (! in_array($status, [2, 3, 4, 5, 6], true)) {
            throw new BankException('票据目标状态非法');
        }
        if ((int) $instrument->status >= 5) {
            throw new BankException('票据已兑付或作废，不可再变更');
        }

        if ($status === 3) {
            return $this->discount($instrument);
        }
        if ($status === 5) {
            return $this->settle($instrument);
        }

        $instrument->status = $status;
        $instrument->save();
        $this->risk->audit('trade', '票据状态变更', $id, '状态改为 ' . $status, 1, $operatorId);

        return $instrument;
    }

    /**
     * 贴现：按剩余天数与贴现率扣除利息后的净额入客户活期账户
     */
    private function discount(TradeInstrument $instrument): TradeInstrument
    {
        $account = Account::where('customer_id', $instrument->customer_id)
            ->where('account_type', 1)->where('status', 1)->first();
        if (! $account) {
            throw new BankException('客户无可用活期账户');
        }

        $days = max(0, (int) floor((strtotime((string) $instrument->expiry_date) - time()) / 86400));
        $discount = Money::bankersRound(
            Money::daysInterest((int) $instrument->amount, (float) $instrument->discount_rate, $days)
        );
        $net = max(0, (int) $instrument->amount - $discount);

        return DB::transaction(function () use ($instrument, $account, $net, $discount) {
            $before = (int) $account->balance;
            $account->balance = $before + $net;
            $account->available = (int) $account->available + $net;
            $account->save();
            $this->accounts->record($account, 14, 1, $net, $discount, $before, 1, '票据贴现净额入账');

            $this->ledger->post('trade', [
                ['code' => LedgerService::LOANS, 'direction' => 1, 'amount' => (int) $instrument->amount],
                ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $net],
                ['code' => LedgerService::INTEREST_INCOME, 'direction' => 2, 'amount' => $discount],
            ], '票据贴现 ' . $instrument->instrument_no);

            $instrument->status = 3;
            $instrument->save();

            return $instrument;
        });
    }

    /**
     * 兑付：从客户账户扣收票面金额，结清票据资产
     */
    private function settle(TradeInstrument $instrument): TradeInstrument
    {
        $account = Account::where('customer_id', $instrument->customer_id)
            ->where('account_type', 1)->where('status', 1)->firstOrFail();
        if ((int) $account->available < (int) $instrument->amount) {
            throw new BankException('兑付账户余额不足');
        }

        return DB::transaction(function () use ($instrument, $account) {
            $before = (int) $account->balance;
            $account->balance = $before - (int) $instrument->amount;
            $account->available = (int) $account->available - (int) $instrument->amount;
            $account->save();
            $this->accounts->record($account, 14, 2, (int) $instrument->amount, 0, $before, 1, '票据兑付扣款');

            $this->ledger->post('trade', [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => (int) $instrument->amount],
                ['code' => LedgerService::LOANS, 'direction' => 2, 'amount' => (int) $instrument->amount],
            ], '票据兑付 ' . $instrument->instrument_no);

            $instrument->status = 5;
            $instrument->save();

            return $instrument;
        });
    }
}
