<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Http\Middleware\EnsureVbankPermission;
use App\Apps\CmsproVbank\Http\Middleware\ForceJsonResponse;
use App\Apps\CmsproVbank\Install;
use App\Apps\CmsproVbank\Services\SettingsService;
use App\Models\AdminUser;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · 验收整改回归测试
 *
 * 覆盖验收报告 A1–A10 的代码级防护：
 *  - F61/F62：三组 API 强制 JSON；普通 post()/put()（不带 Accept: application/json）
 *             的空载荷/非法载荷恒返回可解析 JSON，绝不 302。
 *  - F50   ：后台 API 按 11 个业务域挂权限中间件，非超管无权限被 403/40101 拦截。
 *  - S8    ：设置接口只接收 ALLOWED_KEYS 白名单。
 *  - F52   ：写接口四类验证用例（历史 payload 回放、必填逐项置空、
 *             合法空值走默认值、更新必填传空且原记录不变）。
 *  - 数据库：三张表补齐 status 基础字段、增量迁移幂等、卸载可逆。
 *
 * 全部运行在 phpunit.xml 指定的 sqlite/:memory: + RefreshDatabase，不触碰开发库。
 */
class SecurityRegressionTest extends VbankTestCase
{
    // ------------------------------------------------------------------
    // 一、F61 / F62 强制 JSON 响应
    // ------------------------------------------------------------------

    public function test_force_json_middleware_is_attached_to_all_api_groups(): void
    {
        $groups = [
            'api/admin/cmspro/vbank' => 0,
            'api/user/cmspro/vbank' => 0,
            'api/cmspro/vbank' => 0,
        ];

        foreach (Route::getRoutes() as $route) {
            foreach ($groups as $prefix => $_) {
                if (str_starts_with($route->uri(), $prefix)) {
                    $this->assertContains(
                        ForceJsonResponse::class,
                        $route->gatherMiddleware(),
                        $route->uri() . ' 缺少强制 JSON 响应中间件'
                    );
                    $groups[$prefix]++;
                    break;
                }
            }
        }

        foreach ($groups as $prefix => $count) {
            $this->assertGreaterThan(0, $count, $prefix . ' 路由组未注册');
        }
    }

    public function test_all_admin_write_endpoints_return_json_on_plain_form_post(): void
    {
        $this->actingAdmin();
        $endpoints = $this->writeEndpoints('api/admin/cmspro/vbank');
        $this->assertGreaterThanOrEqual(30, count($endpoints), '后台写接口覆盖率不足');

        foreach ($endpoints as [$method, $uri]) {
            $this->assertJsonResponseOnPlainRequest($method, $uri);
        }
    }

    public function test_all_user_write_endpoints_return_json_on_plain_form_post(): void
    {
        $user = $this->actingUser();
        $this->createCustomer($user->id);
        $endpoints = $this->writeEndpoints('api/user/cmspro/vbank');
        $this->assertGreaterThanOrEqual(10, count($endpoints), '用户端写接口覆盖率不足');

        foreach ($endpoints as [$method, $uri]) {
            $this->assertJsonResponseOnPlainRequest($method, $uri);
        }
    }

    public function test_validation_failure_on_plain_post_returns_422_json(): void
    {
        $this->actingAdmin();

        // ① 历史报错 payload 回放：空载荷
        $response = $this->post('/api/admin/cmspro/vbank/customers', []);
        $response->assertStatus(422);
        $decoded = json_decode($response->getContent(), true);
        $this->assertIsArray($decoded);
        $this->assertSame(40201, $decoded['code'], '框架 ValidationException 应转为 40201 JSON');
        $this->assertArrayHasKey('user_id', $decoded['data'] ?? []);

        // 逐个必填字段置空也必须走 JSON 分支，而不是 302
        foreach (['user_id', 'real_name', 'cert_no'] as $field) {
            $payload = ['user_id' => 1, 'real_name' => '测试', 'cert_no' => 'CERT'];
            $payload[$field] = '';
            $this->post('/api/admin/cmspro/vbank/customers', $payload)->assertStatus(422);
        }
    }

    // ------------------------------------------------------------------
    // 二、F50 后端权限兜底
    // ------------------------------------------------------------------

    public function test_non_super_admin_without_permission_is_rejected(): void
    {
        $admin = AdminUser::create([
            'username' => 'limited_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '受限管理员',
            'status' => 1,
        ]);
        $this->actingAs($admin, 'admin');

        $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertStatus(403)
            ->assertJson(['code' => 40101]);

        $this->post('/api/admin/cmspro/vbank/customers', [
            'user_id' => 1, 'real_name' => '越权测试', 'cert_no' => 'X1',
        ])->assertStatus(403)->assertJson(['code' => 40101]);

        $this->postJson('/api/admin/cmspro/vbank/batches', ['run_type' => 1])
            ->assertStatus(403)->assertJson(['code' => 40101]);
    }

    public function test_super_admin_is_allowed_by_permission_middleware(): void
    {
        $this->actingAdmin();

        $this->getJson('/api/admin/cmspro/vbank/settings')->assertOk()->assertJson(['code' => 0]);
        $this->getJson('/api/admin/cmspro/vbank/dashboard')->assertOk()->assertJson(['code' => 0]);
        $this->postJson('/api/admin/cmspro/vbank/customers', [
            'user_id' => 9999, 'real_name' => '超管放行', 'cert_no' => 'ADMIN' . uniqid(),
        ])->assertOk()->assertJson(['code' => 0]);
    }

    public function test_every_admin_api_route_declares_a_permission_code(): void
    {
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/admin/cmspro/vbank')) {
                continue;
            }

            $codes = array_filter(
                $route->gatherMiddleware(),
                fn (string $middleware) => str_starts_with($middleware, EnsureVbankPermission::class . ':')
            );
            $this->assertCount(1, $codes, $route->uri() . ' 必须且只能绑定一个业务域权限码');
            $checked++;
        }

        $this->assertGreaterThanOrEqual(60, $checked, '后台 API 权限覆盖率不足');
    }

    public function test_permission_codes_match_manifest_declaration(): void
    {
        $manifest = json_decode(
            (string) file_get_contents(__DIR__ . '/../../manifest.json'),
            true
        );
        $declared = array_column($manifest['permissions'] ?? [], 'code');
        sort($declared);

        $used = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (str_starts_with($middleware, EnsureVbankPermission::class . ':')) {
                    $used[] = substr($middleware, strlen(EnsureVbankPermission::class) + 1);
                }
            }
        }
        $used = array_values(array_unique($used));
        sort($used);

        $this->assertSame($declared, $used, '路由实际使用的权限码必须与 manifest 声明完全一致');
    }

    // ------------------------------------------------------------------
    // 三、S8 设置白名单
    // ------------------------------------------------------------------

    public function test_settings_endpoint_drops_keys_outside_whitelist(): void
    {
        $this->actingAdmin();
        // v1.1.0 新增 3 项开设银行参数，白名单与 manifest 配置项必须严格一一对应
        $this->assertCount(24, SettingsService::ALLOWED_KEYS);
        $manifest = json_decode(
            (string) file_get_contents(__DIR__ . '/../../manifest.json'),
            true
        );
        $declared = [];
        foreach ($manifest['config_groups'] ?? [] as $group) {
            foreach ($group['items'] ?? [] as $item) {
                $declared[] = $item['name'];
            }
        }
        sort($declared);
        $allowed = SettingsService::ALLOWED_KEYS;
        sort($allowed);
        $this->assertSame($declared, $allowed, '设置白名单必须与 manifest 配置组完全一致');

        $this->postJson('/api/admin/cmspro/vbank/settings', [
            'evil_key' => 'injected',
            'debug_mode' => '1',
            'demand_annual_rate' => '2.50',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('config_items', ['code' => 'app_cmspro_vbank_evil_key']);
        $this->assertDatabaseMissing('config_items', ['code' => 'app_cmspro_vbank_debug_mode']);

        $item = ConfigItem::where('code', 'app_cmspro_vbank_demand_annual_rate')->first();
        $this->assertNotNull($item);
        $this->assertSame('2.50', (string) $item->value);
    }

    // ------------------------------------------------------------------
    // 四、F52 写接口四类验证用例
    // ------------------------------------------------------------------

    public function test_every_required_field_is_rejected_when_empty(): void
    {
        $this->actingAdmin();
        $checked = 0;

        foreach ($this->requiredFieldCases('admin') as [$method, $uri, $payload, $required]) {
            foreach ($required as $field) {
                $invalid = $payload;
                $invalid[$field] = '';
                $response = $method === 'PUT'
                    ? $this->putJson($uri, $invalid)
                    : $this->postJson($uri, $invalid);
                $response->assertStatus(422, $method . ' ' . $uri . ' 字段 ' . $field . ' 置空应被拦截');
                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(55, $checked, '必填字段逐项置空覆盖不足');
    }

    public function test_user_required_fields_are_rejected_when_empty(): void
    {
        $user = $this->actingUser();
        $this->createCustomer($user->id);
        $checked = 0;

        foreach ($this->requiredFieldCases('user') as [$method, $uri, $payload, $required]) {
            foreach ($required as $field) {
                $invalid = $payload;
                $invalid[$field] = '';
                $this->postJson($uri, $invalid)
                    ->assertStatus(422, 'POST ' . $uri . ' 字段 ' . $field . ' 置空应被拦截');
                $checked++;
            }
        }

        $this->assertGreaterThanOrEqual(25, $checked, '用户端必填字段覆盖不足');
    }

    public function test_optional_fields_fall_back_to_documented_defaults(): void
    {
        $this->actingAdmin();
        $user = \App\Models\User::create([
            'username' => 'default_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $customer = $this->createCustomer($user->id);

        // ③ 合法空值走默认值：只传必填 customer_id，类型与币种由服务层兜底
        $this->postJson('/api/admin/cmspro/vbank/accounts', ['customer_id' => $customer->id])
            ->assertOk()->assertJson(['code' => 0]);

        $account = \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)
            ->where('account_type', 1)->first();
        $this->assertNotNull($account);
        $this->assertSame('CNY', (string) $account->currency);

        // 批处理 business_date 留空应回退当日，不报参数错误
        $this->postJson('/api/admin/cmspro/vbank/batches', ['run_type' => 1])
            ->assertOk()->assertJson(['code' => 0]);
    }

    public function test_user_one_click_open_account_ignores_privileged_fields(): void
    {
        $user = $this->actingUser();

        // 一键开户允许空载荷走默认值，但客户端不得覆盖归属与风控字段
        $this->postJson('/api/user/cmspro/vbank/accounts', [
            'kyc_status' => 2,
            'blacklist' => 1,
            'status' => 9,
            'user_id' => 999999,
        ])->assertOk()->assertJson(['code' => 0]);

        $customer = \App\Apps\CmsproVbank\Models\Customer::where('user_id', $user->id)->firstOrFail();
        $this->assertSame($user->id, (int) $customer->user_id, 'user_id 必须由会话决定');
        $this->assertSame(1, (int) $customer->status);
        $this->assertSame(0, (int) $customer->blacklist);
        $this->assertSame(1, (int) $customer->kyc_status, '空证件号应为待审 1，不得由客户端指定 2');
        $this->assertSame(
            1,
            \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)->count(),
            '一键开户应自动生成默认活期账户'
        );
    }

    public function test_update_with_empty_required_field_keeps_original_record(): void
    {
        $this->actingAdmin();
        $user = \App\Models\User::create([
            'username' => 'keep_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);
        $customer = $this->createCustomer($user->id);
        $before = (int) $customer->status;
        $countBefore = DB::table('app_cmspro_vbank_customers')->count();

        // ④ 更新必填字段传空：422 + 原记录不变 + 无新增落库
        $this->putJson('/api/admin/cmspro/vbank/customers/' . $customer->id . '/status', ['status' => ''])
            ->assertStatus(422);
        $this->assertSame($before, (int) $customer->fresh()->status);
        $this->assertSame($countBefore, DB::table('app_cmspro_vbank_customers')->count());

        // ② 非法载荷（负数金额）不得落库
        $accountsBefore = DB::table('app_cmspro_vbank_deposits')->count();
        $this->postJson('/api/admin/cmspro/vbank/deposits', [
            'account_id' => 1, 'product_id' => 1, 'amount' => -1,
        ]);
        $this->assertSame($accountsBefore, DB::table('app_cmspro_vbank_deposits')->count());
    }

    // ------------------------------------------------------------------
    // 五、数据库结构与生命周期
    // ------------------------------------------------------------------

    public function test_three_tables_have_status_base_column(): void
    {
        foreach (['ledger_entries', 'interest_rates', 'audit_logs'] as $name) {
            $this->assertTrue(
                Schema::hasColumn('app_cmspro_vbank_' . $name, 'status'),
                $name . ' 缺少 status 基础字段'
            );
        }
    }

    public function test_status_incremental_migration_is_idempotent(): void
    {
        $migration = require __DIR__ . '/../../Migrations/2026_11_09_000001_add_status_to_app_cmspro_vbank_tables.php';
        $migration->up();
        $migration->up(); // 全新安装已带列，重复执行必须跳过而不报错

        foreach (['ledger_entries', 'interest_rates', 'audit_logs'] as $name) {
            $this->assertTrue(Schema::hasColumn('app_cmspro_vbank_' . $name, 'status'));
        }
    }

    public function test_uninstall_is_reversible_on_in_memory_database(): void
    {
        $this->assertTrue(Schema::hasTable('app_cmspro_vbank_customers'));
        $this->assertGreaterThan(0, ConfigItem::where('code', 'like', 'app_cmspro_vbank_%')->count());

        (new Install())->uninstall();

        $remaining = DB::select(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'app_cmspro_vbank_%'"
        );
        $this->assertCount(0, $remaining, '卸载后不应残留任何应用业务表');
        $this->assertSame(0, ConfigItem::where('code', 'like', 'app_cmspro_vbank_%')->count());
        $this->assertSame(
            0,
            DB::table('migrations')->where('migration', 'like', '%app_cmspro_vbank%')->count(),
            '卸载后应清理应用迁移记录，保证可重新安装'
        );

        // 重新安装后表结构与种子数据可完整恢复
        (new Install())->install();
        $this->assertTrue(Schema::hasTable('app_cmspro_vbank_customers'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_vbank_audit_logs', 'status'));
        $this->assertGreaterThan(0, ConfigItem::where('code', 'like', 'app_cmspro_vbank_%')->count());
    }

    // ------------------------------------------------------------------
    // 辅助方法
    // ------------------------------------------------------------------

    /**
     * F62：普通表单请求（不带 Accept: application/json）空载荷，断言非 3xx + 可解析 JSON
     */
    private function assertJsonResponseOnPlainRequest(string $method, string $uri): void
    {
        $response = $method === 'PUT' ? $this->put($uri, []) : $this->post($uri, []);
        $label = $method . ' ' . $uri;

        $this->assertFalse($response->isRedirection(), $label . ' 不应返回 3xx 重定向');
        $decoded = json_decode($response->getContent(), true);
        $this->assertIsArray($decoded, $label . ' 响应体必须可 json_decode');
        $this->assertArrayHasKey('code', $decoded, $label . ' 响应体须为 ApiResponse 结构');
    }

    /**
     * 从路由表动态提取写接口；{id} 占位统一替换为 1
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function writeEndpoints(string $prefix): array
    {
        $result = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), $prefix)) {
                continue;
            }
            foreach (array_intersect($route->methods(), ['POST', 'PUT']) as $method) {
                $concrete = (string) preg_replace('/\{[^}]+\}/', '1', $route->uri());
                $result[] = [$method, '/' . $concrete];
            }
        }
        sort($result);

        return $result;
    }

    /**
     * F52 数据源：写接口 => 完整载荷 + 必填字段清单
     * 校验发生在控制器首行，载荷取值只需满足「不为空」，不依赖业务数据是否存在。
     *
     * @return array<int, array{0: string, 1: string, 2: array<string, mixed>, 3: array<int, string>}>
     */
    private function requiredFieldCases(string $terminal): array
    {
        if ($terminal === 'user') {
            $prefix = '/api/user/cmspro/vbank';

            return [
                // /accounts 为「一键开户」，所有字段均可选，归入合法空值走默认值的正面用例
                ['POST', $prefix . '/deposit', ['account_id' => 1, 'amount' => 100], ['account_id', 'amount']],
                ['POST', $prefix . '/withdraw', ['account_id' => 1, 'amount' => 100], ['account_id', 'amount']],
                ['POST', $prefix . '/deposits', ['account_id' => 1, 'product_id' => 1, 'amount' => 100], ['account_id', 'product_id', 'amount']],
                ['POST', $prefix . '/transfers', ['from_account_id' => 1, 'to_account_no' => 'A', 'amount' => 100], ['from_account_id', 'to_account_no', 'amount']],
                ['POST', $prefix . '/cards', ['account_id' => 1], ['account_id']],
                ['POST', $prefix . '/cards/1/consume', ['amount' => 100], ['amount']],
                ['POST', $prefix . '/credit-bills/1/repay', ['amount' => 100], ['amount']],
                ['POST', $prefix . '/installments', ['bill_id' => 1, 'periods' => 3], ['bill_id', 'periods']],
                ['POST', $prefix . '/loans', ['account_id' => 1, 'product_id' => 1, 'amount' => 100, 'periods' => 3], ['account_id', 'product_id', 'amount', 'periods']],
                ['POST', $prefix . '/loans/1/repay', ['amount' => 100], ['amount']],
                ['POST', $prefix . '/wealth/subscribe', ['account_id' => 1, 'product_id' => 1, 'amount' => 100], ['account_id', 'product_id', 'amount']],
                ['POST', $prefix . '/wealth/redeem', ['holding_id' => 1], ['holding_id']],
                ['POST', $prefix . '/fx-orders', ['account_id' => 1, 'from_currency' => 'CNY', 'to_currency' => 'USD', 'amount' => 100], ['account_id', 'from_currency', 'to_currency', 'amount']],
            ['POST', $prefix . '/instruments', ['amount' => 100, 'instrument_type' => 1, 'drawer' => 'A', 'payee' => 'B'], ['amount', 'instrument_type', 'drawer', 'payee']],
            ['POST', $prefix . '/bank-applications', ['bank_code' => 'TESTBANK', 'bank_name' => '测试银行', 'capital' => 100000000, 'contact_name' => '张三', 'contact_phone' => '13800000000'], ['bank_code', 'bank_name', 'capital', 'contact_name', 'contact_phone']],
        ];
        }

        $prefix = '/api/admin/cmspro/vbank';

        return [
            ['POST', $prefix . '/customers', ['user_id' => 1, 'real_name' => '张', 'cert_no' => 'C1'], ['user_id', 'real_name', 'cert_no']],
            ['PUT', $prefix . '/customers/1/status', ['status' => 1], ['status']],
            ['PUT', $prefix . '/customers/1/kyc', ['kyc_status' => 2], ['kyc_status']],
            ['POST', $prefix . '/accounts', ['customer_id' => 1], ['customer_id']],
            ['PUT', $prefix . '/accounts/1/status', ['status' => 1], ['status']],
            ['POST', $prefix . '/deposit-products', ['code' => 'C', 'name' => 'N', 'term_months' => 3], ['code', 'name', 'term_months']],
            ['POST', $prefix . '/deposits', ['account_id' => 1, 'product_id' => 1, 'amount' => 100], ['account_id', 'product_id', 'amount']],
            ['POST', $prefix . '/rates', ['demand_rate' => 2.0], ['demand_rate']],
            ['POST', $prefix . '/transfers', ['user_id' => 1, 'from_account_id' => 1, 'to_account_no' => 'A', 'amount' => 100], ['user_id', 'from_account_id', 'to_account_no', 'amount']],
            ['POST', $prefix . '/cards', ['user_id' => 1, 'account_id' => 1], ['user_id', 'account_id']],
            ['PUT', $prefix . '/cards/1/status', ['status' => 1], ['status']],
            ['POST', $prefix . '/cards/1/consume', ['amount' => 100], ['amount']],
            ['POST', $prefix . '/credit-bills/1/repay', ['amount' => 100], ['amount']],
            ['POST', $prefix . '/installments', ['bill_id' => 1, 'periods' => 3], ['bill_id', 'periods']],
            ['POST', $prefix . '/loan-products', ['code' => 'C', 'name' => 'N'], ['code', 'name']],
            ['POST', $prefix . '/loans', ['user_id' => 1, 'account_id' => 1, 'product_id' => 1, 'amount' => 100, 'periods' => 3], ['user_id', 'account_id', 'product_id', 'amount', 'periods']],
            ['POST', $prefix . '/loans/1/repay', ['amount' => 100], ['amount']],
            ['POST', $prefix . '/wealth-products', ['code' => 'C', 'name' => 'N'], ['code', 'name']],
            ['POST', $prefix . '/wealth-orders', ['order_type' => 1, 'user_id' => 1, 'account_id' => 1, 'product_id' => 1], ['order_type', 'user_id', 'account_id', 'product_id']],
            ['POST', $prefix . '/currencies', ['code' => 'C', 'name' => 'N'], ['code', 'name']],
            ['POST', $prefix . '/exchange-rates', ['from_currency' => 'CNY', 'to_currency' => 'USD', 'buy_rate' => 7.1, 'sell_rate' => 7.2], ['from_currency', 'to_currency', 'buy_rate', 'sell_rate']],
            ['POST', $prefix . '/fx-orders', ['user_id' => 1, 'account_id' => 1, 'from_currency' => 'CNY', 'to_currency' => 'USD', 'amount' => 100], ['user_id', 'account_id', 'from_currency', 'to_currency', 'amount']],
            ['POST', $prefix . '/instruments', ['user_id' => 1, 'amount' => 100, 'instrument_type' => 1, 'drawer' => 'A', 'payee' => 'B'], ['user_id', 'amount', 'instrument_type', 'drawer', 'payee']],
            ['PUT', $prefix . '/instruments/1', ['status' => 3], ['status']],
            ['POST', $prefix . '/risk-events/1/handle', ['status' => 2], ['status']],
            ['POST', $prefix . '/batches', ['run_type' => 1], ['run_type']],
            ['POST', $prefix . '/banks', ['bank_code' => 'TESTBANK', 'bank_name' => '测试银行', 'capital' => 100000000], ['bank_code', 'bank_name', 'capital']],
            ['PUT', $prefix . '/banks/1/status', ['status' => 2], ['status']],
            ['POST', $prefix . '/bank-applications/1/reject', ['remark' => '资料不完整'], ['remark']],
        ];
    }
}
