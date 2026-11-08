<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\ClearingBatch;
use App\Apps\CmsproVbank\Models\Currency;
use App\Apps\CmsproVbank\Models\ExchangeRate;
use App\Apps\CmsproVbank\Models\FxOrder;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 外汇服务
 *
 * 维护币种与每日牌价（买入价/卖出价/中间价），办理结售汇与跨境汇款；
 * 跨境汇款登记模拟清算批次，全流程不涉及真实资金通道。
 */
class FxService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private RiskService $risk,
        private LedgerService $ledger
    ) {
    }

    public function currencies(array $params = []): array
    {
        return ['items' => Currency::where('status', 1)->orderBy('code')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeCurrency(array $data): Currency
    {
        foreach (['code', 'name'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }

        return Currency::updateOrCreate(
            ['code' => strtoupper((string) $data['code'])],
            [
                'name' => (string) $data['name'],
                'symbol' => (string) ($data['symbol'] ?? ''),
                'decimal_places' => (int) ($data['decimal_places'] ?? 2),
                'is_base' => (int) ($data['is_base'] ?? 0),
                'status' => (int) ($data['status'] ?? 1),
            ]
        );
    }

    public function exchangeRates(array $params = []): array
    {
        $query = ExchangeRate::where('status', 1);
        if (($params['date'] ?? '') !== '') {
            $query->where('effective_date', (string) $params['date']);
        }

        return ['items' => $query->orderBy('effective_date', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeExchangeRate(array $data): ExchangeRate
    {
        foreach (['from_currency', 'to_currency', 'buy_rate', 'sell_rate'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }
        $buy = (float) $data['buy_rate'];
        $sell = (float) $data['sell_rate'];

        return ExchangeRate::updateOrCreate(
            [
                'from_currency' => strtoupper((string) $data['from_currency']),
                'to_currency' => strtoupper((string) $data['to_currency']),
                'effective_date' => (string) ($data['effective_date'] ?? gmdate('Y-m-d')),
            ],
            [
                'buy_rate' => $buy,
                'sell_rate' => $sell,
                'middle_rate' => ($buy + $sell) / 2,
                'status' => 1,
            ]
        );
    }

    /**
     * 取有效牌价：同币种为 1，无牌价时拒绝办理
     */
    public function rateFor(string $from, string $to, ?string $date = null): float
    {
        if ($from === $to) {
            return 1.0;
        }
        $record = ExchangeRate::where('from_currency', $from)
            ->where('to_currency', $to)
            ->where('status', 1)
            ->where('effective_date', '<=', $date ?: gmdate('Y-m-d'))
            ->orderBy('effective_date', 'desc')
            ->first();
        if (! $record) {
            throw new BankException('缺少 ' . $from . '/' . $to . ' 的有效汇率牌价');
        }

        return (float) $record->sell_rate;
    }

    /**
     * 办理结售汇或跨境汇款
     */
    public function createOrder(
        int $userId,
        int $accountId,
        string $from,
        string $to,
        int $amountFen,
        int $orderType = 1,
        string $beneficiary = '',
        string $swiftCode = ''
    ): FxOrder {
        [, $account] = $this->accounts->ownedAccount($userId, $accountId);
        $customer = $this->customers->findByUser($userId);
        $this->customers->assertUsable($customer);
        $this->risk->checkTransaction($customer, $account, $amountFen, 2);
        if ((int) $account->available < $amountFen) {
            throw new BankException('账户可用余额不足');
        }
        if (! in_array($orderType, [1, 2], true)) {
            throw new BankException('外汇业务类型非法');
        }

        $rate = $this->rateFor(strtoupper($from), strtoupper($to));
        $toAmount = (int) round($amountFen * $rate);

        return DB::transaction(function () use ($userId, $account, $customer, $from, $to, $amountFen, $toAmount, $rate, $orderType, $beneficiary, $swiftCode) {
            $before = (int) $account->balance;
            $account->balance = $before - $amountFen;
            $account->available = (int) $account->available - $amountFen;
            $account->save();
            $this->accounts->record($account, 13, 2, $amountFen, 0, $before, 2, '结售汇/跨境汇款扣款');

            $this->ledger->post('fx', [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
            ], '外汇业务 ' . $from . ' → ' . $to);

            if ($orderType === 2) {
                ClearingBatch::create([
                    'batch_no' => Money::number('FXC'),
                    'batch_date' => gmdate('Y-m-d'),
                    'channel' => 2,
                    'total_count' => 1,
                    'total_amount' => $amountFen,
                    'difference_amount' => 0,
                    'status' => 2,
                ]);
            }

            $order = FxOrder::create([
                'order_no' => Money::number('FXO'),
                'customer_id' => $customer->id,
                'account_id' => $account->id,
                'from_currency' => strtoupper($from),
                'to_currency' => strtoupper($to),
                'from_amount' => $amountFen,
                'to_amount' => $toAmount,
                'applied_rate' => $rate,
                'order_type' => $orderType,
                'beneficiary' => mb_substr($beneficiary, 0, 120),
                'swift_code' => mb_substr($swiftCode, 0, 32),
                'status' => 2,
            ]);

            $this->risk->audit('fx', '办理外汇业务', $order->id, $from . ' → ' . $to . ' 金额 ' . Money::format($amountFen), 2, $userId);

            return $order;
        });
    }

    public function orders(array $params = []): array
    {
        $query = FxOrder::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
