<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台财富外汇与票据
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class MarketController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.markets.index');
    }

    public function wealthProducts(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->wealth()->products($this->params($request))));
    }

    public function storeWealthProduct(Request $request): mixed
    {
        $data = $this->requireFields($request, ['code', 'name']); return $this->attempt(fn () => $this->ok($this->bank->wealth()->storeProduct($data)));
    }

    public function wealthOrders(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->wealth()->orders($this->params($request))));
    }

    public function wealthOrder(Request $request): mixed
    {
        $data = $this->requireFields($request, ['order_type', 'user_id', 'account_id', 'product_id']); return $this->attempt(function () use ($data) { $service = $this->bank->wealth(); if ((int) $data['order_type'] === 1) { return $this->ok($service->subscribe((int) $data['user_id'], (int) $data['account_id'], (int) $data['product_id'], (int) ($data['amount'] ?? 0))); } return $this->ok($service->redeem((int) $data['user_id'], (int) ($data['holding_id'] ?? 0), (float) ($data['shares'] ?? 0))); });
    }

    public function currencies(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->fx()->currencies($this->params($request))));
    }

    public function storeCurrency(Request $request): mixed
    {
        $data = $this->requireFields($request, ['code', 'name']); return $this->attempt(fn () => $this->ok($this->bank->fx()->storeCurrency($data)));
    }

    public function exchangeRates(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->fx()->exchangeRates($this->params($request))));
    }

    public function storeExchangeRate(Request $request): mixed
    {
        $data = $this->requireFields($request, ['from_currency', 'to_currency', 'buy_rate', 'sell_rate']); return $this->attempt(fn () => $this->ok($this->bank->fx()->storeExchangeRate($data)));
    }

    public function fxOrders(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->fx()->orders($this->params($request))));
    }

    public function fxOrder(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'account_id', 'from_currency', 'to_currency', 'amount']); return $this->attempt(fn () => $this->ok($this->bank->fx()->createOrder((int) $data['user_id'], (int) $data['account_id'], (string) $data['from_currency'], (string) $data['to_currency'], (int) $data['amount'], (int) ($data['order_type'] ?? 1), (string) ($data['beneficiary'] ?? ''), (string) ($data['swift_code'] ?? ''))));
    }

    public function instruments(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->trade()->instruments($this->params($request))));
    }

    public function storeInstrument(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'amount', 'instrument_type', 'drawer', 'payee']); return $this->attempt(fn () => $this->ok($this->bank->trade()->storeInstrument((int) $data['user_id'], $data)));
    }

    public function updateInstrument(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']); return $this->attempt(fn () => $this->ok($this->bank->trade()->updateStatus($id, (int) $data['status'], $this->adminId())));
    }

    public function insuranceFund(): mixed
    {
        return $this->attempt(function () { $fund = $this->bank->batch()->fundBalance(); $rows = \App\Apps\CmsproVbank\Models\InsuranceFund::orderBy('id', 'desc')->paginate(20)->toArray(); return $this->ok(['balance' => $fund, 'rows' => $rows]); });
    }

}
