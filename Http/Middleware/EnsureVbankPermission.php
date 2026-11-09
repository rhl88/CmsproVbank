<?php

namespace App\Apps\CmsproVbank\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 虚拟银行 · 后台业务权限校验中间件
 *
 * 前端按钮隐藏只是交互优化，后端必须按 manifest 声明的权限码兜底。
 * 超管由 AdminUser::hasPermission() 经 isSuperAdmin() 直通，其余管理员
 * 按角色权限表判定；权限码与 manifest.json → permissions 一一对应。
 */
class EnsureVbankPermission
{
    public function handle(Request $request, Closure $next, string $code): Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return response()->json(ApiResponse::error(40003, '登录已过期，请重新登录'), 401);
        }

        if (! $admin->hasPermission($code)) {
            return response()->json(ApiResponse::error(40101, '无访问权限'), 403);
        }

        return $next($request);
    }
}
