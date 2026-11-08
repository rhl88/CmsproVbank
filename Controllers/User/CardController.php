<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户卡片
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class CardController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.cards.index');
    }

    public function list(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->cards()->list($params)));
    }

    public function store(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id']); return $this->attempt(fn () => $this->ok($this->bank->cards()->issue($this->userId(), (int) $data['account_id'], (int) ($data['card_type'] ?? 1), (int) ($data['credit_limit'] ?? 0)), '发卡成功'));
    }

    public function consume(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(fn () => $this->ok($this->bank->cards()->consume($this->userId(), $id, (int) $data['amount']), '消费成功'));
    }

    public function bills(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->cards()->bills($params)));
    }

    public function repayBill(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(fn () => $this->ok($this->bank->cards()->repayBill($this->userId(), $id, (int) $data['amount']), '还款成功'));
    }

    public function installments(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->cards()->installments($params)));
    }

    public function storeInstallment(Request $request): mixed
    {
        $data = $this->requireFields($request, ['bill_id', 'periods']); return $this->attempt(fn () => $this->ok($this->bank->cards()->storeInstallment($this->userId(), (int) $data['bill_id'], (int) $data['periods']), '分期成功'));
    }

}
