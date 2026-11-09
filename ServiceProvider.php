<?php

namespace App\Apps\CmsproVbank;

use App\Apps\CmsproVbank\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 虚拟银行应用 · 运行时入口
 *
 * 严格按 app_id = cmspro.vbank 的映射注册：
 * - 目录 / 命名空间：CmsproVbank（由 app_id_to_class_name() 验证）
 * - 视图命名空间：cmspro.vbank
 * - 配置键：apps.cmspro.vbank
 * - 三终端路由前缀：admin/cmspro/vbank、user/cmspro/vbank、cmspro/vbank
 */
class ServiceProvider extends BaseServiceProvider
{
    public const APP_ID = 'cmspro.vbank';

    public const APP_PATH = 'app/Apps/CmsproVbank';

    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/vbank.php'),
            'apps.' . self::APP_ID
        );

        // 资金底座门面与银行服务门面均为无状态，单例注册即可
        $this->app->singleton(Services\WalletService::class);
        $this->app->singleton(Services\LedgerService::class);
        $this->app->singleton(Services\SettingsService::class);
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
    }

    /**
     * 注册三终端页面路由与数据接口路由
     *
     * 三组数据接口统一挂 ForceJsonResponse，保证 validate() 失败恒返回 422 JSON，
     * 不会被框架转成 302 重定向；后台业务权限由 Routes/admin_api.php 按权限码分组校验；
     * 前台公开接口加 throttle 限流。
     */
    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/vbank')
            ->middleware(['web', 'auth:admin', 'permission:admin'])
            ->name('cmspro.vbank.admin.')
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        Route::prefix('api/admin/cmspro/vbank')
            ->middleware(['web', 'auth:admin', ForceJsonResponse::class])
            ->name('cmspro.vbank.admin.api.')
            ->group(base_path(self::APP_PATH . '/Routes/admin_api.php'));

        Route::prefix('user/cmspro/vbank')
            ->middleware(['web', 'auth:web'])
            ->name('cmspro.vbank.user.')
            ->group(base_path(self::APP_PATH . '/Routes/user.php'));

        Route::prefix('api/user/cmspro/vbank')
            ->middleware(['web', 'auth:web', ForceJsonResponse::class])
            ->name('cmspro.vbank.user.api.')
            ->group(base_path(self::APP_PATH . '/Routes/user_api.php'));

        Route::prefix('cmspro/vbank')
            ->middleware(['web'])
            ->name('cmspro.vbank.home.')
            ->group(base_path(self::APP_PATH . '/Routes/home.php'));

        Route::prefix('api/cmspro/vbank')
            ->middleware(['web', 'throttle:60,1', ForceJsonResponse::class])
            ->name('cmspro.vbank.api.')
            ->group(base_path(self::APP_PATH . '/Routes/home_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(base_path(self::APP_PATH . '/Views'), self::APP_ID);
    }

    /**
     * 应用通道补注册钩子（系统通道由 AppManagerService 读取 manifest 的 hooks 字段调用）
     */
    protected function registerHooks(): void
    {
        $hooksClass = __NAMESPACE__ . '\\Hooks';
        if (! class_exists($hooksClass)) {
            return;
        }

        $instance = new $hooksClass();
        $instance->register(app(\App\Services\HookManager::class));
    }
}
