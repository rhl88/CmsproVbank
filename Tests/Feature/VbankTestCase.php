<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Install;
use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Customer;
use App\Apps\CmsproVbank\ServiceProvider;
use App\Apps\CmsproVbank\Services\BankService;
use App\Apps\CmsproVbank\Services\LedgerService;
use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 虚拟银行应用 · Feature 测试基类
 *
 * 1. RefreshDatabase + phpunit.xml 的 sqlite/:memory:，每个用例独立事务库
 * 2. 应用迁移不在 Laravel 默认扫描路径，统一由 Install::install() 幂等建表并写入种子
 * 3. 应用 ServiceProvider 仅对「已安装」应用自动注册，测试环境需手动注册加载路由与视图
 * 4. 金额一律以「分」为单位，测试中 100000 分 = 1000.00 元
 */
abstract class VbankTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new Install())->install();
        $this->registerVbankProvider();
    }

    /**
     * 手动注册应用 ServiceProvider（加载三终端路由 / 视图命名空间 / 配置）
     */
    protected function registerVbankProvider(): void
    {
        $provider = $this->app->register(ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }
    }

    protected function bank(): BankService
    {
        return app(BankService::class);
    }

    /**
     * 创建一个已完成 KYC 的客户，并自动获得一张默认活期账户
     */
    protected function createCustomer(int $userId, array $overrides = []): Customer
    {
        return $this->bank()->customers()->open($userId, array_merge([
            'real_name' => '测试客户' . $userId,
            'cert_no' => 'CERT' . $userId . uniqid(),
            'phone' => '13800000000',
            'email' => 'vbank' . $userId . '@example.com',
        ], $overrides));
    }

    protected function demandAccount(int $customerId): Account
    {
        return Account::where('customer_id', $customerId)
            ->where('account_type', 1)
            ->firstOrFail();
    }

    /**
     * 把库存现金压到指定金额，同时用「存放同业」承接差额，保持试算平衡
     */
    protected function setCashBalance(int $targetFen): void
    {
        $ledger = $this->bank()->ledger();
        $current = $ledger->balanceOf(LedgerService::CASH);
        $delta = $current - $targetFen;
        if ($delta <= 0) {
            return;
        }

        $ledger->post('test', [
            ['code' => LedgerService::DUE_FROM_BANK, 'direction' => 1, 'amount' => $delta],
            ['code' => LedgerService::CASH, 'direction' => 2, 'amount' => $delta],
        ], '测试：调拨库存现金');
    }

    /**
     * 构造并登录超级管理员（放行后台全部权限）
     */
    protected function actingAdmin(): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id' => 0,
                'sort' => 0,
                'status' => Status::ENABLED,
            ]
        );
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /**
     * 构造并登录前台用户（用户中心端与资金归属测试用）
     */
    protected function actingUser(array $overrides = []): \App\Models\User
    {
        $user = \App\Models\User::create(array_merge([
            'username' => 'user_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ], $overrides));

        $this->actingAs($user, 'web');

        return $user;
    }
}
