<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台客户与 KYC
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class CustomerController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.customers.index');
    }

    public function list(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->customers()->list($this->params($request))));
    }

    public function store(Request $request): mixed
    {
        $data = $this->requireFields($request, ['user_id', 'real_name', 'cert_no']); return $this->attempt(fn () => $this->ok($this->bank->customers()->open((int) $data['user_id'], $data)));
    }

    public function updateStatus(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['status']); return $this->attempt(fn () => $this->ok($this->bank->customers()->updateStatus($id, (int) $data['status'])));
    }

    public function audit(Request $request, int $id): mixed
    {
        $data = $this->requireFields($request, ['kyc_status']); return $this->attempt(fn () => $this->ok($this->bank->customers()->audit($id, (int) $data['kyc_status'], (int) ($data['risk_level'] ?? 1))));
    }

}
