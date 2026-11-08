<?php

namespace App\Apps\CmsproVbank\Controllers\Admin;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 后台日终批处理
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class BatchController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Admin.batches.index');
    }

    public function runs(Request $request): mixed
    {
        return $this->attempt(fn () => $this->layui($this->bank->batch()->runs($this->params($request))));
    }

    public function run(Request $request): mixed
    {
        $data = $this->requireFields($request, ['run_type']); return $this->attempt(fn () => $this->ok($this->bank->batch()->run((int) $data['run_type'], (string) ($data['business_date'] ?? gmdate('Y-m-d')), $this->adminId()), '批处理执行完成'));
    }

    public function processQueue(): mixed
    {
        return $this->attempt(fn () => $this->ok($this->bank->batch()->processQueue(), '队列补付完成'));
    }

}
