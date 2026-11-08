<?php

namespace App\Apps\CmsproVbank\Controllers;

use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\BankService;
use App\Http\Responses\ApiResponse;
use App\Services\HookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * 虚拟银行 · 应用控制器基类
 *
 * 统一：依赖门面、页面视图命名空间、Layui 表格响应格式、
 * 业务异常转 4xxxx 响应、当前用户/客户解析、Action 钩子触发。
 */
abstract class Controller extends \Illuminate\Routing\Controller
{
    public function __construct(protected BankService $bank)
    {
    }

    protected function ok(mixed $data = null, string $message = 'success'): JsonResponse
    {
        return response()->json(ApiResponse::success($data, $message));
    }

    protected function layui(array $result): JsonResponse
    {
        $items = $result['items'] ?? [];

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => (int) ($items['total'] ?? 0),
            'data' => $items['data'] ?? [],
        ]);
    }

    /**
     * 业务异常转 4xxxx，未预期异常记日志后转 50001，绝不向前端抛 500 页面
     */
    protected function attempt(callable $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (BankException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        } catch (\Throwable $e) {
            Log::error('[cmspro.vbank] 接口异常', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json(ApiResponse::error(50001, '系统繁忙，请稍后重试'));
        }
    }

    protected function page(string $view, array $data = []): \Illuminate\Contracts\View\View
    {
        return view('cmspro.vbank::' . $view, $data);
    }

    protected function params(Request $request): array
    {
        return $request->all();
    }

    /**
     * 写接口统一必填校验，返回经过验证的字段数组
     */
    protected function requireFields(Request $request, array $fields): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = 'required';
        }

        return $request->validate($rules);
    }

    protected function userId(): int
    {
        return (int) auth('web')->id();
    }

    protected function adminId(): int
    {
        return (int) auth('admin')->id();
    }

    /**
     * 当前登录用户对应的客户 ID，未开户返回 0
     */
    protected function customerId(): int
    {
        return (int) ($this->bank->customers()->findByUser($this->userId())?->id ?? 0);
    }

    protected function hook(string $action, mixed ...$payload): void
    {
        try {
            $manager = app(HookManager::class);
            $manager->doAction($action, ...$payload);
        } catch (\Throwable $e) {
            // 钩子属于扩展点，失败不影响主业务
        }
    }
}
