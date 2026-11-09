<?php

namespace App\Apps\CmsproVbank\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 虚拟银行 · 强制 JSON 响应中间件
 *
 * 前台 fetch() 与后台/用户端 $.ajax 默认不带 Accept: application/json，
 * $request->validate() 校验失败时 expectsJson() 为 false，框架会将
 * ValidationException 渲染成 redirect()->back()（302），前端拿到 HTML 无法解析。
 * 本中间件在路由执行前统一补 Accept 头，使校验失败恒返回 422 JSON。
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
