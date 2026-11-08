<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台银行卡
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class CardController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.cards.index');
    }

    public function list(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->cards()->list($this->params($request))));
    }

    public function store(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'account_id']); return $this->attempt(fn () => $this->ok($this->bank->cards()->issue((int) $data['user_id'], (int) $data['account_id'], (int) ($data['card_type'] ?? 1), (int) ($data['credit_limit'] ?? 0))));
    }

    public function updateStatus(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']); return $this->attempt(fn () => $this->ok($this->bank->cards()->updateStatus($id, (int) $data['status'])));
    }

    public function consume(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(function () use ($data, $id) { $card = \App\Apps\CmsproVbank\Models\Card::findOrFail($id); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($card->customer_id); return $this->ok($this->bank->cards()->consume($customer->user_id, $id, (int) $data['amount'])); });
    }

    public function bills(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->cards()->bills($this->params($request))));
    }

    public function repayBill(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(function () use ($data, $id) { $bill = \App\Apps\CmsproVbank\Models\CreditBill::findOrFail($id); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($bill->customer_id); return $this->ok($this->bank->cards()->repayBill($customer->user_id, $id, (int) $data['amount'])); });
    }

    public function installments(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->cards()->installments($this->params($request))));
    }

    public function storeInstallment(Request $request): mixed
    {
        $data = $this->requireFields($request, ['bill_id', 'periods']); return $this->attempt(function () use ($data) { $bill = \App\Apps\CmsproVbank\Models\CreditBill::findOrFail((int) $data['bill_id']); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($bill->customer_id); return $this->ok($this->bank->cards()->storeInstallment($customer->user_id, $bill->id, (int) $data['periods'])); });
    }

}
