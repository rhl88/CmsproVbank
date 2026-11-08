<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台交易结算
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class TransactionController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.transactions.index');
    }

    public function list(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->transfers()->transactions($this->params($request))));
    }

    public function transfer(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'from_account_id', 'to_account_no', 'amount']); return $this->attempt(function () use ($data) { $result = $this->bank->transfers()->transfer((int) $data['user_id'], (int) $data['from_account_id'], (string) $data['to_account_no'], (int) $data['amount'], (string) ($data['purpose'] ?? ''), (string) ($data['to_bank_code'] ?? '')); $this->hook('cmspro.vbank.transfer.created', $result); return $this->ok($result, '转账成功'); });
    }

    public function reverse(int $id): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->transfers()->reverse($id, $this->adminId()), '冲正成功'));
    }

    public function clearing(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->transfers()->clearing($this->params($request))));
    }

    public function withdrawalQueues(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui(['items' => \App\Apps\CmsproVbank\Models\WithdrawalQueue::orderBy('id')->paginate((int) ($request->input('per_page') ?: 20))->toArray()]));
    }

}
