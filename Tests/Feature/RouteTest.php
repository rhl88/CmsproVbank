<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use Illuminate\Support\Facades\Route;

/**
 * 三终端路由与权限测试：前台公开、用户中心隔离、后台鉴权、页面渲染
 */
class RouteTest extends VbankTestCase
{
    public function test_all_terminal_routes_are_registered(): void
    {
        // 按 URI + 方法核验，避免依赖测试容器内路由名索引的刷新时机
        $registered = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $registered[$method . ' ' . $route->uri()] = true;
            }
        }

        $expected = [
            // 前台展示端
            'GET cmspro/vbank',
            'GET cmspro/vbank/rates',
            'GET cmspro/vbank/products',
            'GET api/cmspro/vbank/rates',
            'GET api/cmspro/vbank/products',
            'GET api/cmspro/vbank/summary',
            'GET api/cmspro/vbank/banks',
            // 用户中心端
            'GET user/cmspro/vbank/overview',
            'GET user/cmspro/vbank/accounts',
            'GET user/cmspro/vbank/transactions',
            'GET user/cmspro/vbank/cards',
            'GET user/cmspro/vbank/loans',
            'GET user/cmspro/vbank/markets',
            'GET user/cmspro/vbank/banks',
            'GET api/user/cmspro/vbank/accounts',
            'GET api/user/cmspro/vbank/banks/overview',
            'POST api/user/cmspro/vbank/deposit',
            // 后台管理端
            'GET admin/cmspro/vbank/dashboard',
            'GET admin/cmspro/vbank/customers',
            'GET admin/cmspro/vbank/accounts',
            'GET admin/cmspro/vbank/deposits',
            'GET admin/cmspro/vbank/transactions',
            'GET admin/cmspro/vbank/cards',
            'GET admin/cmspro/vbank/loans',
            'GET admin/cmspro/vbank/markets',
            'GET admin/cmspro/vbank/risks',
            'GET admin/cmspro/vbank/reports',
            'GET admin/cmspro/vbank/batches',
            'GET admin/cmspro/vbank/settings',
            'GET admin/cmspro/vbank/banks',
            'GET admin/cmspro/vbank/bank-applications',
            'GET api/admin/cmspro/vbank/dashboard',
            'GET api/admin/cmspro/vbank/banks',
            'GET api/admin/cmspro/vbank/bank-applications',
            'GET api/admin/cmspro/vbank/settings',
            'GET api/admin/cmspro/vbank/wallet-modes',
            'GET api/admin/cmspro/vbank/reports/balance-sheet',
            'POST api/admin/cmspro/vbank/batches',
        ];

        foreach ($expected as $key) {
            $this->assertArrayHasKey($key, $registered, '缺少路由 ' . $key);
        }
    }

    public function test_home_pages_render_for_anonymous_visitors(): void
    {
        foreach (['/cmspro/vbank', '/cmspro/vbank/rates', '/cmspro/vbank/products'] as $path) {
            $this->get($path)->assertOk()->assertSee('虚拟银行');
        }
    }

    public function test_public_api_returns_only_public_data(): void
    {
        $this->getJson('/api/cmspro/vbank/rates')
            ->assertOk()
            ->assertJson(['code' => 0])
            ->assertJsonStructure(['data' => ['interest_rates', 'exchange_rates']]);

        $this->getJson('/api/cmspro/vbank/products')
            ->assertOk()
            ->assertJson(['code' => 0])
            ->assertJsonStructure(['data' => ['deposit_products', 'loan_products', 'wealth_products']]);

        $this->getJson('/api/cmspro/vbank/summary')
            ->assertOk()
            ->assertJson(['code' => 0, 'data' => ['customers' => 0, 'accounts' => 0]]);
    }

    public function test_admin_and_user_pages_require_login(): void
    {
        $this->get('/admin/cmspro/vbank/dashboard')->assertRedirect();
        $this->get('/user/cmspro/vbank/overview')->assertRedirect();
        $this->getJson('/api/user/cmspro/vbank/accounts')->assertUnauthorized();
    }

    public function test_admin_pages_and_apis_work_for_super_admin(): void
    {
        $this->actingAdmin();

        foreach ([
            '/admin/cmspro/vbank/dashboard',
            '/admin/cmspro/vbank/customers',
            '/admin/cmspro/vbank/accounts',
            '/admin/cmspro/vbank/deposits',
            '/admin/cmspro/vbank/transactions',
            '/admin/cmspro/vbank/cards',
            '/admin/cmspro/vbank/loans',
            '/admin/cmspro/vbank/markets',
            '/admin/cmspro/vbank/risks',
            '/admin/cmspro/vbank/reports',
            '/admin/cmspro/vbank/batches',
            '/admin/cmspro/vbank/settings',
            '/admin/cmspro/vbank/banks',
            '/admin/cmspro/vbank/bank-applications',
        ] as $path) {
            $this->get($path)->assertOk();
        }

        foreach ([
            '/api/admin/cmspro/vbank/dashboard',
            '/api/admin/cmspro/vbank/settings',
            '/api/admin/cmspro/vbank/wallet-modes',
            '/api/admin/cmspro/vbank/reports/balance-sheet',
            '/api/admin/cmspro/vbank/batches',
        ] as $path) {
            $this->getJson($path)->assertOk()->assertJson(['code' => 0]);
        }
    }

    public function test_user_center_pages_render_for_logged_in_user(): void
    {
        $user = $this->actingUser();
        $this->createCustomer($user->id);

        foreach ([
            '/user/cmspro/vbank/overview',
            '/user/cmspro/vbank/accounts',
            '/user/cmspro/vbank/transactions',
            '/user/cmspro/vbank/cards',
            '/user/cmspro/vbank/loans',
            '/user/cmspro/vbank/markets',
            '/user/cmspro/vbank/banks',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_user_api_only_returns_current_users_accounts(): void
    {
        $userA = \App\Models\User::create([
            'username' => 'vbank_a_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $userB = \App\Models\User::create([
            'username' => 'vbank_b_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $customerA = $this->createCustomer($userA->id);
        $customerB = $this->createCustomer($userB->id);
        $accountA = $this->demandAccount($customerA->id);
        $this->demandAccount($customerB->id);

        $this->actingAs($userA, 'web');
        $response = $this->getJson('/api/user/cmspro/vbank/accounts')->assertOk()->assertJson(['code' => 0]);

        $this->assertSame(1, $response->json('count'));
        $this->assertSame($accountA->id, $response->json('data.0.id'));
        $this->assertSame($customerA->id, $response->json('data.0.customer_id'));
    }

    public function test_user_deposit_api_validates_input_and_blocks_foreign_account(): void
    {
        $userA = \App\Models\User::create([
            'username' => 'vbank_c_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $userB = \App\Models\User::create([
            'username' => 'vbank_d_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $accountA = $this->demandAccount($this->createCustomer($userA->id)->id);
        $accountB = $this->demandAccount($this->createCustomer($userB->id)->id);

        $this->actingAs($userA, 'web');
        $this->postJson('/api/user/cmspro/vbank/deposit', [])->assertStatus(422);

        $this->postJson('/api/user/cmspro/vbank/deposit', [
            'account_id' => $accountB->id,
            'amount' => 1000,
        ])->assertOk()->assertJson(['code' => 40001]);

        $this->bank()->wallet()->credit($userA->id, 50000, '测试充值');
        $this->postJson('/api/user/cmspro/vbank/deposit', [
            'account_id' => $accountA->id,
            'amount' => 10000,
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertSame(10000, (int) $accountA->fresh()->balance);
    }
}
