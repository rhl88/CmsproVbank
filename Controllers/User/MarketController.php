<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户理财外汇
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class MarketController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.markets.index');
    }

    public function wealthProducts(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->wealth()->products($this->params($request))));
    }

    public function subscribe(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'product_id', 'amount']); return $this->attempt(fn () => $this->ok($this->bank->wealth()->subscribe($this->userId(), (int) $data['account_id'], (int) $data['product_id'], (int) $data['amount']), '申购成功'));
    }

    public function redeem(Request $request): mixed
    {
        $data = $this->requireFields($request, ['holding_id']); return $this->attempt(fn () => $this->ok($this->bank->wealth()->redeem($this->userId(), (int) $data['holding_id'], (float) ($data['shares'] ?? 0)), '赎回成功'));
    }

    public function holdings(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->wealth()->holdings($params)));
    }

    public function exchangeRates(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->fx()->exchangeRates($this->params($request))));
    }

    public function fxOrders(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->fx()->orders($params)));
    }

    public function fxOrder(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'from_currency', 'to_currency', 'amount']); return $this->attempt(fn () => $this->ok($this->bank->fx()->createOrder($this->userId(), (int) $data['account_id'], (string) $data['from_currency'], (string) $data['to_currency'], (int) $data['amount'], (int) ($data['order_type'] ?? 1), (string) ($data['beneficiary'] ?? ''), (string) ($data['swift_code'] ?? ''))));
    }

    public function instruments(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->trade()->instruments($params)));
    }

    public function storeInstrument(Request $request): mixed
    {
        $data = $this->requireFields($request, ['amount', 'instrument_type', 'drawer', 'payee']); return $this->attempt(fn () => $this->ok($this->bank->trade()->storeInstrument($this->userId(), $data)));
    }

}
