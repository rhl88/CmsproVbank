<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台财务报表
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class ReportController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.reports.index');
    }

    public function balanceSheet(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->reports()->balanceSheet()));
    }

    public function income(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->reports()->income()));
    }

    public function indicators(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->reports()->indicators()));
    }

    public function snapshots(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->reports()->snapshots($this->params($request))));
    }

}
