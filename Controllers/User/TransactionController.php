<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户交易与转账
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class TransactionController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.transactions.index');
    }

    public function list(Request $request): mixed
    {
        $params = $this->params($request); $params['customer_id'] = $this->customerId(); return $this->attempt(fn () => $this->layui($this->bank->transfers()->transactions($params)));
    }

    public function transfer(Request $request): mixed
    {
        $data = $this->requireFields($request, ['from_account_id', 'to_account_no', 'amount']); return $this->attempt(function () use ($data) { $result = $this->bank->transfers()->transfer($this->userId(), (int) $data['from_account_id'], (string) $data['to_account_no'], (int) $data['amount'], (string) ($data['purpose'] ?? ''), (string) ($data['to_bank_code'] ?? '')); $this->hook('cmspro.vbank.transfer.created', $result); return $this->ok($result, '转账成功'); });
    }

}
