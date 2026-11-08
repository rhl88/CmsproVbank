<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台账户与存款
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class AccountController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.accounts.index');
    }

    public function depositsPage(): mixed
    {
        return $this->page('Admin.deposits.index');
    }

    public function list(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->accounts()->list($this->params($request))));
    }

    public function store(Request $request): mixed
    {
        $data = $this->requireFields($request, ['customer_id']); return $this->attempt(fn () => $this->ok($this->bank->accounts()->openAccount((int) $data['customer_id'], (int) ($data['account_type'] ?? 1), (string) ($data['currency'] ?? 'CNY'))));
    }

    public function show(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->accounts()->show($id)));
    }

    public function updateStatus(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']); return $this->attempt(fn () => $this->ok($this->bank->accounts()->updateStatus($id, (int) $data['status'])));
    }

    public function depositProducts(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->accounts()->depositProducts($this->params($request))));
    }

    public function storeDepositProduct(Request $request): mixed
    {
        $data = $this->requireFields($request, ['code', 'name', 'term_months']); return $this->attempt(fn () => $this->ok($this->bank->accounts()->storeDepositProduct($data)));
    }

    public function deposits(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->accounts()->deposits($this->params($request))));
    }

    public function storeDeposit(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'product_id', 'amount']); return $this->attempt(function () use ($data) { $account = \App\Apps\CmsproVbank\Models\Account::findOrFail((int) $data['account_id']); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($account->customer_id); return $this->ok($this->bank->accounts()->openDeposit($customer->user_id, $account->id, (int) $data['product_id'], (int) $data['amount'])); });
    }

    public function withdrawDeposit(int $id): mixed
    {
        return $this->attempt(function () use ($id) { $deposit = \App\Apps\CmsproVbank\Models\Deposit::findOrFail($id); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($deposit->customer_id); return $this->ok($this->bank->accounts()->withdrawDeposit($customer->user_id, $id)); });
    }

    public function rates(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->interest()->rates($this->params($request))));
    }

    public function storeRate(Request $request): mixed
    {
        $data = $this->requireFields($request, ['demand_rate']); return $this->attempt(fn () => $this->ok($this->bank->interest()->setRate((string) ($data['rate_date'] ?? gmdate('Y-m-d')), (float) $data['demand_rate'], 1, $this->adminId())));
    }

}
