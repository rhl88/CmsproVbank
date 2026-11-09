<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Hooks;
use App\Apps\CmsproVbank\Install;
use App\Apps\CmsproVbank\Models\Bank;
use App\Apps\CmsproVbank\Models\BankApplication;
use App\Apps\CmsproVbank\Services\BankInstitutionService;
use App\Apps\CmsproVbank\Services\SettingsService;
use App\Models\AdminUser;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 v1.1.0 · 开设银行功能测试
 *
 * 覆盖：机构数据层、官方直开、用户申请、后台审批、撤销与驳回、状态机、
 * 归属隔离、公开名录、权限兜底、钩子待办、页面渲染、SQL 交付物与普通表单 422 回归。
 */
class BankInstitutionTest extends VbankTestCase
{
    // ------------------------------------------------------------------
    // 一、数据层与安装种子
    // ------------------------------------------------------------------

    public function test_new_tables_and_official_bank_are_seeded_on_install(): void
    {
        $this->assertTrue(Schema::hasTable('app_cmspro_vbank_banks'));
        $this->assertTrue(Schema::hasTable('app_cmspro_vbank_bank_applications'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_vbank_banks', 'owner_user_id'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_vbank_bank_applications', 'review_remark'));

        $official = Bank::where('bank_code', BankInstitutionService::OFFICIAL_BANK_CODE)->firstOrFail();
        $this->assertSame(Bank::TYPE_OFFICIAL, (int) $official->bank_type);
        $this->assertSame(Bank::SOURCE_ADMIN, (int) $official->source);
        $this->assertSame(Bank::STATUS_OPERATING, (int) $official->status);
        $this->assertSame(0, (int) $official->owner_user_id);

        // 重复安装必须幂等，不能生成第二家官方银行
        (new Install())->install();
        $this->assertSame(1, Bank::where('bank_code', BankInstitutionService::OFFICIAL_BANK_CODE)->count());
    }

    public function test_uninstall_drops_institution_tables(): void
    {
        (new Install())->uninstall();

        $this->assertFalse(Schema::hasTable('app_cmspro_vbank_banks'));
        $this->assertFalse(Schema::hasTable('app_cmspro_vbank_bank_applications'));
        $this->assertTrue(Schema::hasTable('app_cmspro_vbank_customers') === false);
    }

    // ------------------------------------------------------------------
    // 二、后台官方直开
    // ------------------------------------------------------------------

    public function test_admin_can_directly_open_an_official_bank(): void
    {
        $this->actingAdmin();

        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'CITYBANK',
            'bank_name' => '城市商业银行',
            'short_name' => '城商行',
            'capital' => 500000000,
            'contact_name' => '王行长',
            'intro' => '面向城市居民的仿真银行',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertDatabaseHas('app_cmspro_vbank_banks', [
            'bank_code' => 'CITYBANK',
            'name' => '城市商业银行',
            'bank_type' => Bank::TYPE_OFFICIAL,
            'source' => Bank::SOURCE_ADMIN,
            'owner_user_id' => 0,
            'application_id' => 0,
            'status' => Bank::STATUS_OPERATING,
        ]);
        $this->assertDatabaseHas('app_cmspro_vbank_audit_logs', [
            'module' => 'bank',
            'action' => '官方开设银行',
        ]);
    }

    public function test_official_creation_rejects_invalid_code_and_duplicates(): void
    {
        $this->actingAdmin();

        // 客户端伪造归属与机构类型，必须被服务层忽略/拒绝
        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'a1', 'bank_name' => '非法代码银行', 'capital' => 100000000,
        ])->assertOk()->assertJson(['code' => 40001]);

        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'OFFICIAL', 'bank_name' => '重名机构', 'capital' => 100000000,
        ])->assertOk()->assertJson(['code' => 40001]);

        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'BRANDNEW', 'bank_name' => 'CmsPro 官方银行', 'capital' => 100000000,
        ])->assertOk()->assertJson(['code' => 40001]);

        $this->assertSame(1, Bank::count(), '非法与重复请求不得落库');
    }

    public function test_admin_status_transitions_and_closed_is_terminal(): void
    {
        $this->actingAdmin();
        $bank = $this->bank()->banks()->createOfficial([
            'bank_code' => 'STATUS1', 'bank_name' => '状态测试银行', 'capital' => 100000000,
        ], 1);

        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id . '/status', ['status' => 3])
            ->assertOk()->assertJson(['code' => 0]);
        $this->assertSame(3, (int) $bank->fresh()->status);

        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id . '/status', ['status' => 4])
            ->assertOk()->assertJson(['code' => 0]);
        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id . '/status', ['status' => 2])
            ->assertOk()->assertJson(['code' => 40001]);
        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id . '/status', ['status' => 9])
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame(4, (int) $bank->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 三、用户申请与准入规则
    // ------------------------------------------------------------------

    public function test_user_can_submit_application_and_it_stays_pending(): void
    {
        $user = $this->actingUser();
        $payload = $this->payload(['bank_code' => 'MYBANK01', 'bank_name' => '我的第一家银行']);

        $this->postJson('/api/user/cmspro/vbank/bank-applications', $payload)
            ->assertOk()->assertJson(['code' => 0]);

        $application = BankApplication::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(BankApplication::STATUS_PENDING, (int) $application->status);
        $this->assertSame(0, (int) $application->bank_id);
        $this->assertNotSame('', (string) $application->application_no);
        $this->assertSame('MYBANK01', (string) $application->bank_code);
        $this->assertSame(100000000, (int) $application->capital);
        $this->assertDatabaseHas('app_cmspro_vbank_audit_logs', [
            'module' => 'bank', 'action' => '提交开设申请', 'operator_type' => 2,
        ]);
    }

    public function test_application_validation_rejects_bad_payload(): void
    {
        $this->actingUser();

        // 普通表单 post 的空载荷必须走 422 JSON，不能变 302
        $response = $this->post('/api/user/cmspro/vbank/bank-applications', []);
        $response->assertStatus(422);
        $this->assertFalse($response->isRedirection());
        $this->assertSame(40201, json_decode($response->getContent(), true)['code']);

        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'BAD', 'capital' => 1,
        ]))->assertOk()->assertJson(['code' => 40001]);

        // 字段非空但业务规则不通过：简称超长应由服务层转 40001，而不是 422
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'OKCODE1', 'short_name' => str_repeat('长', 30),
        ]))->assertOk()->assertJson(['code' => 40001]);

        $this->assertSame(0, BankApplication::count(), '非法载荷不得落库');
    }

    public function test_duplicate_pending_application_and_code_are_rejected(): void
    {
        $user = $this->actingUser();

        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'DUPCODE', 'bank_name' => '重复申请银行',
        ]))->assertOk()->assertJson(['code' => 0]);

        // 同一用户第二条待审
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'OTHER01', 'bank_name' => '另一家银行',
        ]))->assertOk()->assertJson(['code' => 40001]);

        // 其他用户使用同一机构代码
        $other = $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'DUPCODE', 'bank_name' => '重名测试银行',
        ]))->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame(1, BankApplication::where('bank_code', 'DUPCODE')->count());
        $this->assertNotSame($user->id, $other->id);
    }

    public function test_apply_switch_and_per_user_limit_are_enforced(): void
    {
        $user = $this->actingUser();

        $this->setConfig('bank_apply_enabled', '0');
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload())
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame(0, BankApplication::count());

        $this->setConfig('bank_apply_enabled', '1');
        $this->setConfig('bank_max_per_user', '1');
        Bank::create([
            'bank_code' => 'OWNED01', 'name' => '已开设的一家银行',
            'bank_type' => Bank::TYPE_USER, 'owner_user_id' => $user->id,
            'capital' => 100000000, 'source' => Bank::SOURCE_APPLICATION,
            'status' => Bank::STATUS_OPERATING,
        ]);

        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'SECOND1', 'bank_name' => '第二家银行',
        ]))->assertOk()->assertJson(['code' => 40001]);
    }

    public function test_user_can_cancel_only_own_pending_application(): void
    {
        $userA = $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'CANCEL1', 'bank_name' => '待撤销银行',
        ]))->assertOk()->assertJson(['code' => 0]);
        $application = BankApplication::where('bank_code', 'CANCEL1')->firstOrFail();

        $userB = $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications/' . $application->id . '/cancel')
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame(BankApplication::STATUS_PENDING, (int) $application->fresh()->status);

        $this->actingAs($userA, 'web');
        $this->postJson('/api/user/cmspro/vbank/bank-applications/' . $application->id . '/cancel')
            ->assertOk()->assertJson(['code' => 0]);
        $this->assertSame(BankApplication::STATUS_CANCELLED, (int) $application->fresh()->status);

        $this->postJson('/api/user/cmspro/vbank/bank-applications/' . $application->id . '/cancel')
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertNotSame($userA->id, $userB->id);
    }

    // ------------------------------------------------------------------
    // 四、后台审批闭环
    // ------------------------------------------------------------------

    public function test_approve_creates_user_owned_bank_and_links_application(): void
    {
        $user = $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'APPROVE1', 'bank_name' => '审批通过银行',
        ]))->assertOk()->assertJson(['code' => 0]);
        $application = BankApplication::where('bank_code', 'APPROVE1')->firstOrFail();

        $admin = $this->actingAdmin();
        $this->postJson('/api/admin/cmspro/vbank/bank-applications/' . $application->id . '/approve', [
            'remark' => '资料齐全，准予设立',
        ])->assertOk()->assertJson(['code' => 0]);

        $bank = Bank::where('bank_code', 'APPROVE1')->firstOrFail();
        $this->assertSame(Bank::TYPE_USER, (int) $bank->bank_type);
        $this->assertSame(Bank::SOURCE_APPLICATION, (int) $bank->source);
        $this->assertSame($user->id, (int) $bank->owner_user_id);
        $this->assertSame(Bank::STATUS_OPERATING, (int) $bank->status);
        $this->assertSame($application->id, (int) $bank->application_id);
        $this->assertSame('审批通过银行', (string) $bank->name);

        $this->assertSame(BankApplication::STATUS_APPROVED, (int) $application->fresh()->status);
        $this->assertSame($bank->id, (int) $application->fresh()->bank_id);
        $this->assertSame($admin->id, (int) $application->fresh()->reviewer_id);
        $this->assertNotNull($application->fresh()->review_time);
        $this->assertSame('资料齐全，准予设立', (string) $application->fresh()->review_remark);

        // 重复审批必须被拒绝，且不能生成第二家机构
        $this->postJson('/api/admin/cmspro/vbank/bank-applications/' . $application->id . '/approve')
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame(1, Bank::where('bank_code', 'APPROVE1')->count());
        $this->assertSame(0, $this->bank()->banks()->pendingCount());
    }

    public function test_reject_requires_remark_and_cannot_be_repeated(): void
    {
        $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'REJECT01', 'bank_name' => '待驳回银行',
        ]))->assertOk()->assertJson(['code' => 0]);
        $application = BankApplication::where('bank_code', 'REJECT01')->firstOrFail();

        $this->actingAdmin();
        // 普通表单空载荷 → 422 JSON（F62 回归）
        $this->post('/api/admin/cmspro/vbank/bank-applications/' . $application->id . '/reject', [])
            ->assertStatus(422);

        $this->postJson('/api/admin/cmspro/vbank/bank-applications/' . $application->id . '/reject', [
            'remark' => '注册资本材料不完整',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertSame(BankApplication::STATUS_REJECTED, (int) $application->fresh()->status);
        $this->assertSame(0, (int) $application->fresh()->bank_id);
        $this->assertSame('注册资本材料不完整', (string) $application->fresh()->review_remark);
        $this->assertSame(0, Bank::where('bank_code', 'REJECT01')->count());

        $this->postJson('/api/admin/cmspro/vbank/bank-applications/' . $application->id . '/reject', [
            'remark' => '再次驳回',
        ])->assertOk()->assertJson(['code' => 40001]);
    }

    public function test_code_is_unique_across_banks_and_pending_applications(): void
    {
        $this->actingAdmin();
        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'TAKEN001', 'bank_name' => '已占用代码银行', 'capital' => 100000000,
        ])->assertOk()->assertJson(['code' => 0]);

        $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'TAKEN001', 'bank_name' => '冲突银行',
        ]))->assertOk()->assertJson(['code' => 40001]);
    }

    // ------------------------------------------------------------------
    // 五、归属隔离与权限
    // ------------------------------------------------------------------

    public function test_non_super_admin_without_bank_permission_is_rejected(): void
    {
        $admin = AdminUser::create([
            'username' => 'no_bank_perm_' . uniqid(),
            'password' => bcrypt('123456'),
            'name' => '无机构权限管理员',
            'status' => 1,
        ]);
        $this->actingAs($admin, 'admin');

        $this->getJson('/api/admin/cmspro/vbank/banks')
            ->assertStatus(403)->assertJson(['code' => 40101]);
        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'DENIED01', 'bank_name' => '越权开设银行', 'capital' => 100000000,
        ])->assertStatus(403)->assertJson(['code' => 40101]);
    }

    public function test_owner_can_edit_profile_but_not_privileged_fields(): void
    {
        $userA = $this->actingUser();
        $bank = Bank::create([
            'bank_code' => 'PROFILE1', 'name' => '资料维护银行',
            'short_name' => '旧简称', 'bank_type' => Bank::TYPE_USER,
            'owner_user_id' => $userA->id, 'capital' => 100000000,
            'source' => Bank::SOURCE_APPLICATION, 'status' => Bank::STATUS_OPERATING,
        ]);

        $userB = $this->actingUser();
        $this->putJson('/api/user/cmspro/vbank/banks/' . $bank->id, ['short_name' => '越权修改'])
            ->assertOk()->assertJson(['code' => 40001]);
        $this->assertSame('旧简称', (string) $bank->fresh()->short_name);

        $this->actingAs($userA, 'web');
        $this->putJson('/api/user/cmspro/vbank/banks/' . $bank->id, [
            'short_name' => '新简称',
            'contact_phone' => '13900000000',
            'status' => 4,
            'capital' => 1,
            'bank_code' => 'HACKED01',
            'owner_user_id' => $userB->id,
        ])->assertOk()->assertJson(['code' => 0]);

        $fresh = $bank->fresh();
        $this->assertSame('新简称', (string) $fresh->short_name);
        $this->assertSame('13900000000', (string) $fresh->contact_phone);
        $this->assertSame(Bank::STATUS_OPERATING, (int) $fresh->status);
        $this->assertSame(100000000, (int) $fresh->capital);
        $this->assertSame('PROFILE1', (string) $fresh->bank_code);
        $this->assertSame($userA->id, (int) $fresh->owner_user_id);
    }

    public function test_user_overview_is_scoped_to_current_user(): void
    {
        $userA = $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'SCOPED01', 'bank_name' => 'A 的申请银行',
        ]))->assertOk()->assertJson(['code' => 0]);

        $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'SCOPED02', 'bank_name' => 'B 的申请银行',
        ]))->assertOk()->assertJson(['code' => 0]);

        $response = $this->getJson('/api/user/cmspro/vbank/banks/overview')
            ->assertOk()->assertJson(['code' => 0]);
        $this->assertCount(1, $response->json('data.my_applications'));
        $this->assertSame('SCOPED02', $response->json('data.my_applications.0.bank_code'));
        $this->assertTrue($response->json('data.apply_enabled'));
        $this->assertSame(100000000, (int) $response->json('data.min_capital'));

        $this->actingAs($userA, 'web');
        $this->assertSame('SCOPED01', $this->getJson('/api/user/cmspro/vbank/banks/overview')
            ->json('data.my_applications.0.bank_code'));
    }

    // ------------------------------------------------------------------
    // 六、公开名录、页面渲染、钩子与交付物
    // ------------------------------------------------------------------

    public function test_public_directory_exposes_only_operating_banks_and_safe_fields(): void
    {
        $this->actingAdmin();
        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'PUBLIC01', 'bank_name' => '公开营业银行', 'capital' => 100000000,
            'contact_phone' => '13800000000', 'status' => 2,
        ])->assertOk()->assertJson(['code' => 0]);
        $this->postJson('/api/admin/cmspro/vbank/banks', [
            'bank_code' => 'HIDDEN01', 'bank_name' => '筹建未营业银行', 'capital' => 100000000,
            'status' => 1,
        ])->assertOk()->assertJson(['code' => 0]);

        // 公开接口无需登录
        $response = $this->getJson('/api/cmspro/vbank/banks')->assertOk()->assertJson(['code' => 0]);
        $codes = array_column($response->json('data.items.data'), 'bank_code');
        $this->assertContains('PUBLIC01', $codes);
        $this->assertNotContains('HIDDEN01', $codes);
        $this->assertContains('OFFICIAL', $codes);

        $first = $response->json('data.items.data.0');
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayNotHasKey('contact_phone', $first);
        $this->assertArrayNotHasKey('owner_user_id', $first);
        $this->assertArrayNotHasKey('reviewer_id', $first);
    }

    public function test_new_pages_render_for_each_terminal(): void
    {
        $this->actingAdmin();
        $this->get('/admin/cmspro/vbank/banks')->assertOk()->assertSee('银行机构');
        $this->get('/admin/cmspro/vbank/bank-applications')->assertOk()->assertSee('开设银行审批');

        $this->actingUser();
        $this->get('/user/cmspro/vbank/banks')->assertOk()->assertSee('申请开设银行');
        $this->get('/cmspro/vbank')->assertOk()->assertSee('银行机构名录');
    }

    public function test_hooks_expose_pending_application_stats_and_todo(): void
    {
        $this->actingUser();
        $this->postJson('/api/user/cmspro/vbank/bank-applications', $this->payload([
            'bank_code' => 'HOOK001', 'bank_name' => '待办测试银行',
        ]))->assertOk()->assertJson(['code' => 0]);

        $hooks = new Hooks();
        $stats = $hooks->filterDashboardStats([]);
        $this->assertSame(1, $stats['vbank_pending_bank_applications']);
        $this->assertGreaterThanOrEqual(1, $stats['vbank_banks']);

        $todos = $hooks->filterTodos([]);
        $keys = array_column($todos, 'key');
        $this->assertContains('cmspro.vbank.bank_application_pending', $keys);
        $todo = $todos[array_search('cmspro.vbank.bank_application_pending', $keys, true)];
        $this->assertSame('/admin/cmspro/vbank/bank-applications', $todo['link']);
        $this->assertSame('cmspro.vbank.bank.manage', $todo['permission_code']);
    }

    public function test_manifest_and_sql_deliverables_are_complete(): void
    {
        $root = __DIR__ . '/../..';
        $manifest = json_decode((string) file_get_contents($root . '/manifest.json'), true);

        // 断言语义化版本且不低于 1.1.0，避免每次补丁发布都要改测试
        $this->assertSame(1, preg_match('/^\d+\.\d+\.\d+$/', $manifest['version']));
        $this->assertTrue(version_compare($manifest['version'], '1.1.0', '>='));
        $this->assertContains('cmspro.vbank.bank.manage', array_column($manifest['permissions'], 'code'));

        $adminPaths = array_column($manifest['menus'][0]['children'], 'path');
        $this->assertContains('/admin/cmspro/vbank/banks', $adminPaths);
        $this->assertContains('/admin/cmspro/vbank/bank-applications', $adminPaths);
        $userPaths = array_column($manifest['user_menus'][0]['children'], 'path');
        $this->assertContains('/user/cmspro/vbank/banks', $userPaths);

        $configKeys = [];
        foreach ($manifest['config_groups'] as $group) {
            foreach ($group['items'] as $item) {
                $configKeys[] = $item['name'];
            }
        }
        foreach (['bank_apply_enabled', 'bank_min_capital', 'bank_max_per_user'] as $key) {
            $this->assertContains($key, $configKeys);
            $this->assertContains($key, SettingsService::ALLOWED_KEYS);
        }

        $this->assertFileExists($root . '/sql/migrations/V1_1_0__add_bank_institution_tables.sql');
        $this->assertFileExists($root . '/sql/rollback/R1_1_0__drop_bank_institution_tables.sql');
        $upgrade = (string) file_get_contents($root . '/sql/migrations/V1_1_0__add_bank_institution_tables.sql');
        $rollback = (string) file_get_contents($root . '/sql/rollback/R1_1_0__drop_bank_institution_tables.sql');
        $baseline = (string) file_get_contents($root . '/sql/migrations/V1_0_0__init_bank_schema.sql');
        foreach (['app_cmspro_vbank_banks', 'app_cmspro_vbank_bank_applications'] as $table) {
            $this->assertStringContainsString($table, $upgrade);
            $this->assertStringContainsString($table, $rollback);
            $this->assertStringContainsString($table, $baseline);
        }
    }

    // ------------------------------------------------------------------
    // 辅助方法
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $suffix = strtoupper(substr(uniqid(), -6));

        return array_merge([
            'bank_code' => 'VBANK' . $suffix,
            'bank_name' => '测试银行' . $suffix,
            'short_name' => '测试',
            'capital' => 100000000,
            'contact_name' => '张三',
            'contact_phone' => '13800000000',
            'intro' => '面向社区成员的仿真银行',
        ], $overrides);
    }

    /**
     * 直接改库模拟后台设置，并清掉 SettingsService 的请求内缓存。
     */
    private function setConfig(string $key, string $value): void
    {
        ConfigItem::where('code', SettingsService::CODE_PREFIX . $key)->update(['value' => $value]);
        app(SettingsService::class)->flush();
    }
}
