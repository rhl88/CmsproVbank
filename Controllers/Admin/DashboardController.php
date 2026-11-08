<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台总览
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class DashboardController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.dashboard.index');
    }

    public function stats(): mixed
    {
        $stats = $this->bank->reports()->indicators(); $stats['customers'] = \App\Apps\CmsproVbank\Models\Customer::count(); $stats['accounts'] = \App\Apps\CmsproVbank\Models\Account::count(); $stats['transactions'] = \App\Apps\CmsproVbank\Models\Transaction::count(); return $this->attempt(fn () => $this->ok($stats));
    }

    public function ledgerAccounts(): mixed
    {
        return $this->attempt(fn () => $this->layui(['items' => \App\Apps\CmsproVbank\Models\LedgerAccount::orderBy('code')->paginate(50)->toArray()]));
    }

    public function vouchers(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui(['items' => \App\Apps\CmsproVbank\Models\LedgerVoucher::orderBy('id', 'desc')->paginate((int) ($request->input('per_page') ?: 20))->toArray()]));
    }

}
