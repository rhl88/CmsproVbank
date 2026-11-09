<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\WealthHolding;
use App\Apps\CmsproVbank\Models\WealthOrder;
use App\Apps\CmsproVbank\Models\WealthProduct;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 理财代销服务
 *
 * 申购按产品净值折算份额并做风险等级适配；赎回按最新净值计算金额；
 * 持仓市值随净值变动，资金流与存款负债同步记账。
 */
class WealthService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private RiskService $risk,
        private LedgerService $ledger
    ) {
    }

    public function products(array $params = []): array
    {
        $query = WealthProduct::query();
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeProduct(array $data): WealthProduct
    {
        foreach (['code', 'name'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }

        return WealthProduct::create([
            'code' => (string) $data['code'],
            'name' => (string) $data['name'],
            'risk_level' => max(1, min(5, (int) ($data['risk_level'] ?? 1))),
            'net_value' => (float) ($data['net_value'] ?? 1),
            'annual_yield' => (float) ($data['annual_yield'] ?? 0),
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'quota' => (int) ($data['quota'] ?? 0),
            'sold_amount' => 0,
            'term_days' => (int) ($data['term_days'] ?? 0),
            'status' => (int) ($data['status'] ?? 1),
        ]);
    }

    public function updateNetValue(int $productId, float $netValue): WealthProduct
    {
        $product = WealthProduct::findOrFail($productId);
        if ($netValue <= 0) {
            throw new BankException('净值必须大于 0');
        }
        $product->net_value = $netValue;
        $product->save();

        // 净值重估按主键分批更新持仓，避免一次性加载全部持有人（P3）
        WealthHolding::where('product_id', $productId)->where('status', 1)
            ->chunkById(200, function ($holdings) use ($netValue) {
                foreach ($holdings as $holding) {
                    $holding->market_value = (int) round((float) $holding->shares * $netValue * 100);
                    $holding->save();
                }
            });

        return $product;
    }

    /**
     * 申购：账户扣款 → 折算份额 → 合并持仓 → 登记委托
     */
    public function subscribe(int $userId, int $accountId, int $productId, int $amountFen): WealthOrder
    {
        [, $account] = $this->accounts->ownedAccount($userId, $accountId);
        $customer = $this->customers->findByUser($userId);
        $this->customers->assertUsable($customer);
        $product = WealthProduct::findOrFail($productId);

        if ((int) $product->status !== 1) {
            throw new BankException('该产品当前不在售');
        }
        if ((int) $customer->risk_level < (int) $product->risk_level) {
            throw new BankException('客户风险等级低于产品风险等级，禁止购买');
        }
        if ($amountFen < (int) $product->min_amount) {
            throw new BankException('金额低于产品起购金额');
        }
        if ((int) $product->quota > 0 && (int) $product->sold_amount + $amountFen > (int) $product->quota) {
            throw new BankException('产品募集额度不足');
        }
        $this->risk->checkTransaction($customer, $account, $amountFen, 2);
        if ((int) $account->available < $amountFen) {
            throw new BankException('账户可用余额不足');
        }

        $netValue = (float) $product->net_value;
        $shares = round(($amountFen / 100) / $netValue, 6);

        return DB::transaction(function () use ($userId, $customer, $account, $product, $amountFen, $shares, $netValue) {
            $before = (int) $account->balance;
            $account->balance = $before - $amountFen;
            $account->available = (int) $account->available - $amountFen;
            $account->save();
            $this->accounts->record($account, 11, 2, $amountFen, 0, $before, 2, '理财申购扣款');

            $this->ledger->post('wealth', [
                ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $amountFen],
            ], '理财申购 ' . $product->code);

            $holding = WealthHolding::firstOrCreate(
                ['customer_id' => $customer->id, 'product_id' => $product->id, 'status' => 1],
                ['account_id' => $account->id, 'shares' => 0, 'cost_amount' => 0, 'market_value' => 0, 'status' => 1]
            );
            $holding->shares = (float) $holding->shares + $shares;
            $holding->cost_amount = (int) $holding->cost_amount + $amountFen;
            $holding->market_value = (int) round((float) $holding->shares * $netValue * 100);
            $holding->save();

            $product->sold_amount = (int) $product->sold_amount + $amountFen;
            $product->save();

            $order = WealthOrder::create([
                'order_no' => Money::number('WBO'),
                'customer_id' => $customer->id,
                'account_id' => $account->id,
                'product_id' => $product->id,
                'order_type' => 1,
                'amount' => $amountFen,
                'shares' => $shares,
                'net_value' => $netValue,
                'status' => 1,
            ]);
            $this->risk->audit('wealth', '理财申购', $order->id, '金额 ' . Money::format($amountFen), 2, $userId);

            return $order;
        });
    }

    /**
     * 赎回：按最新净值把持仓份额换算为金额并退回活期账户
     */
    public function redeem(int $userId, int $holdingId, float $shares = 0): WealthOrder
    {
        $customer = $this->customers->findByUser($userId);
        $holding = WealthHolding::where('id', $holdingId)
            ->where('customer_id', $customer?->id ?? 0)
            ->where('status', 1)
            ->firstOrFail();
        $product = WealthProduct::findOrFail($holding->product_id);
        $account = \App\Apps\CmsproVbank\Models\Account::findOrFail($holding->account_id);

        $redeemShares = $shares > 0 ? min($shares, (float) $holding->shares) : (float) $holding->shares;
        $amountFen = (int) round($redeemShares * (float) $product->net_value * 100);
        if ($amountFen <= 0) {
            throw new BankException('赎回份额不足');
        }

        return DB::transaction(function () use ($userId, $customer, $holding, $product, $account, $redeemShares, $amountFen) {
            $before = (int) $account->balance;
            $account->balance = $before + $amountFen;
            $account->available = (int) $account->available + $amountFen;
            $account->save();
            $this->accounts->record($account, 12, 1, $amountFen, 0, $before, 2, '理财赎回入账');

            $this->ledger->post('wealth', [
                ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => $amountFen],
                ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $amountFen],
            ], '理财赎回 ' . $product->code);

            $left = (float) $holding->shares - $redeemShares;
            $holding->shares = max(0, $left);
            $holding->market_value = (int) round($left * (float) $product->net_value * 100);
            $holding->status = $left <= 0.000001 ? 2 : 1;
            $holding->save();

            $order = WealthOrder::create([
                'order_no' => Money::number('WBO'),
                'customer_id' => $customer->id,
                'account_id' => $account->id,
                'product_id' => $product->id,
                'order_type' => 2,
                'amount' => $amountFen,
                'shares' => $redeemShares,
                'net_value' => (float) $product->net_value,
                'status' => 1,
            ]);
            $this->risk->audit('wealth', '理财赎回', $order->id, '金额 ' . Money::format($amountFen), 2, $userId);

            return $order;
        });
    }

    public function orders(array $params = []): array
    {
        $query = WealthOrder::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function holdings(array $params = []): array
    {
        $query = WealthHolding::query();
        if (($params['customer_id'] ?? '') !== '') {
            $query->where('customer_id', (int) $params['customer_id']);
        }
        // 按产品筛选：理财页「持仓」弹窗需要只看当前产品的持仓。
        // 必须与 customer_id 同时生效，避免通过 product_id 读到他人持仓。
        if (($params['product_id'] ?? '') !== '') {
            $query->where('product_id', (int) $params['product_id']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
