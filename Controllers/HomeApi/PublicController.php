<?php

namespace App\Apps\CmsproVbank\Controllers\HomeApi;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 前台公开接口
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class PublicController extends Controller
{
    public function rates(): mixed
    {
        return $this->attempt(function () { $rates = \App\Apps\CmsproVbank\Models\InterestRate::orderBy('rate_date', 'desc')->limit(30)->get()->toArray(); $fx = \App\Apps\CmsproVbank\Models\ExchangeRate::where('status', 1)->orderBy('effective_date', 'desc')->limit(30)->get()->toArray(); return $this->ok(['interest_rates' => $rates, 'exchange_rates' => $fx]); });
    }

    public function products(): mixed
    {
        return $this->attempt(function () { return $this->ok(['deposit_products' => \App\Apps\CmsproVbank\Models\DepositProduct::where('status', 1)->get()->toArray(), 'loan_products' => \App\Apps\CmsproVbank\Models\LoanProduct::where('status', 1)->get()->toArray(), 'wealth_products' => \App\Apps\CmsproVbank\Models\WealthProduct::where('status', 1)->get()->toArray()]); });
    }

    public function summary(): mixed
    {
        return $this->attempt(fn () => $this->ok(['customers' => \App\Apps\CmsproVbank\Models\Customer::count(), 'accounts' => \App\Apps\CmsproVbank\Models\Account::count(), 'rate' => $this->bank->interest()->rateFor(gmdate('Y-m-d'))]));
    }

    /**
     * 公开银行机构名录：仅营业中机构，仅品牌字段，不含所有者/联系人/审批信息。
     */
    public function banks(Request $request): mixed
    {
        $params = $request->only(['keyword', 'per_page']);

        return $this->attempt(fn () => $this->ok($this->bank->banks()->publicBanks($params)));
    }

}
