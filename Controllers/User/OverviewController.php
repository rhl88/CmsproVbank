<?php

namespace App\Apps\CmsproVbank\Controllers\User;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 用户网银首页
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class OverviewController extends Controller
{
    public function index(): mixed
    {
        return $this->page('User.overview.index');
    }

    public function overview(): mixed
    {
        return $this->attempt(function () { $customerId = $this->customerId(); $accounts = \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customerId)->get()->toArray(); return $this->ok(['wallet_balance' => $this->bank->walletBalance($this->userId()), 'demand_balance' => $this->bank->demandBalance($this->userId()), 'accounts' => $accounts, 'deposits' => \App\Apps\CmsproVbank\Models\Deposit::where('customer_id', $customerId)->count(), 'cards' => \App\Apps\CmsproVbank\Models\Card::where('customer_id', $customerId)->count(), 'loans' => \App\Apps\CmsproVbank\Models\Loan::where('customer_id', $customerId)->count()]); });
    }

}
