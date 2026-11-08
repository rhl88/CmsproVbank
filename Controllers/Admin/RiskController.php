<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台风控审计
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class RiskController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.risks.index');
    }

    public function events(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->risk()->events($this->params($request))));
    }

    public function handleEvent(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']); return $this->attempt(fn () => $this->ok($this->bank->risk()->handleEvent($id, (int) $data['status'], $this->adminId())));
    }

    public function auditLogs(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->risk()->auditLogs($this->params($request))));
    }

}
