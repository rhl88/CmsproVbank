<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户贷款
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class LoanController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.loans.index');
    }

    public function list(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->loans()->list($params)));
    }

    public function apply(Request $request): mixed
    {
        $data = $this->requireFields($request, ['account_id', 'product_id', 'amount', 'periods']); return $this->attempt(fn () => $this->ok($this->bank->loans()->apply($this->userId(), (int) $data['account_id'], (int) $data['product_id'], (int) $data['amount'], (int) $data['periods']), '申请已提交'));
    }

    public function schedule(int $id): mixed
    {
        return $this->attempt(function () use ($id) { $loan = \App\Apps\CmsproVbank\Models\Loan::where('id', $id)->where('customer_id', $this->customerId())->firstOrFail(); return $this->ok($this->bank->loans()->schedule($loan->id)); });
    }

    public function repay(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['amount']); return $this->attempt(fn () => $this->ok($this->bank->loans()->repay($this->userId(), $id, (int) $data['amount']), '还款成功'));
    }

}
