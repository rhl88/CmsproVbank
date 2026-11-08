<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台信贷
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class LoanController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.loans.index');
    }

    public function products(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->loans()->products($this->params($request))));
    }

    public function storeProduct(Request $request): mixed
    {
        $data = $this->requireFields($request, ['code', 'name']); return $this->attempt(fn () => $this->ok($this->bank->loans()->storeProduct($data)));
    }

    public function list(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->loans()->list($this->params($request))));
    }

    public function apply(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'account_id', 'product_id', 'amount', 'periods']); return $this->attempt(fn () => $this->ok($this->bank->loans()->apply((int) $data['user_id'], (int) $data['account_id'], (int) $data['product_id'], (int) $data['amount'], (int) $data['periods'])));
    }

    public function approve(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->loans()->approve($id), '审批通过'));
    }

    public function disburse(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->loans()->disburse($id), '放款成功'));
    }

    public function schedule(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->loans()->schedule($id)));
    }

    public function repay(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(function () use ($data, $id) { $loan = \App\Apps\CmsproVbank\Models\Loan::findOrFail($id); $customer = \App\Apps\CmsproVbank\Models\Customer::findOrFail($loan->customer_id); return $this->ok($this->bank->loans()->repay($customer->user_id, $id, (int) $data['amount'])); });
    }

    public function repayments(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->loans()->repayments($this->params($request))));
    }

}
