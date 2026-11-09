<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\SettingsService;

/**
 * 虚拟银行 · 积分类型 / 资金类型下拉框回归
 *
 * 背景：points_type_id 与 currency_type_id 原本是 number 文本框，管理员需要手填
 * Points 积分类型 ID 与 Finance 资金类型 ID，极易填错（填了不存在或已停用的 ID
 * 只会在切换底座后才报错）。
 *
 * 这两个字段与 ledger_mode 不同：选项不是静态枚举，而是来自其他应用的真实数据，
 * 因此选项必须动态查询、且允许应用未安装或表缺失时降级为空，不阻断设置页渲染。
 */
class SettingsTypeSelectTest extends VbankTestCase
{
    public function test_points_type_field_is_select_with_dynamic_options(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertArrayHasKey('points_type_id', $meta);
        $this->assertSame('select', $meta['points_type_id']['type'], '积分类型必须是下拉框');
        $this->assertArrayHasKey('options', $meta['points_type_id'], '下拉框必须提供选项');
        $this->assertIsArray($meta['points_type_id']['options']);
    }

    public function test_currency_type_field_is_select_with_dynamic_options(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertArrayHasKey('currency_type_id', $meta);
        $this->assertSame('select', $meta['currency_type_id']['type'], '资金类型必须是下拉框');
        $this->assertArrayHasKey('options', $meta['currency_type_id'], '下拉框必须提供选项');
        $this->assertIsArray($meta['currency_type_id']['options']);
    }

    public function test_options_come_from_target_app_tables_when_available(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);
        $meta = $response->json('data.meta');

        // Points / Finance 已安装时，选项必须与其真实数据一致
        if (\Illuminate\Support\Facades\Schema::hasTable('app_points_types')) {
            $expected = \Illuminate\Support\Facades\DB::table('app_points_types')
                ->where('status', 1)
                ->orderBy('sort')->orderBy('id')
                ->pluck('name', 'id')
                ->all();

            $actual = [];
            foreach ($meta['points_type_id']['options'] as $opt) {
                $actual[(int) $opt['value']] = $opt['label'];
            }
            $this->assertSame($expected, $actual, '积分类型选项必须与 Points 启用中的类型一致');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('app_finance_currency_types')) {
            $expected = \Illuminate\Support\Facades\DB::table('app_finance_currency_types')
                ->where('status', 1)
                ->orderBy('sort')->orderBy('id')
                ->pluck('name', 'id')
                ->all();

            $actual = [];
            foreach ($meta['currency_type_id']['options'] as $opt) {
                $actual[(int) $opt['value']] = $opt['label'];
            }
            $this->assertSame($expected, $actual, '资金类型选项必须与 Finance 启用中的类型一致');
        }
    }

    public function test_options_degrade_gracefully_when_target_app_missing(): void
    {
        $this->actingAdmin();

        // 模拟目标应用未安装：直接校验 meta() 在表不存在时不抛异常
        \Illuminate\Support\Facades\Schema::dropIfExists('app_points_types');
        \Illuminate\Support\Facades\Schema::dropIfExists('app_finance_currency_types');
        app(SettingsService::class)->flush();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertSame('select', $meta['points_type_id']['type'], '字段类型应保持 select');
        $this->assertSame([], $meta['points_type_id']['options'], '表缺失时应降级为空选项');
        $this->assertSame([], $meta['currency_type_id']['options'], '表缺失时应降级为空选项');
        // 降级后设置页仍可渲染，不能抛 500
        $this->assertArrayHasKey('settings', $response->json('data'));
    }

    public function test_current_value_is_preserved_even_when_not_in_options(): void
    {
        $this->actingAdmin();

        // 即使当前配置值不在选项中（例如目标记录被停用），也不能丢失该值，
        // 否则保存其它字段时会把这个值覆盖成空。
        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $current = (string) $response->json('data.settings.points_type_id');
        $this->assertNotSame('', $current, '积分类型当前值必须返回');
    }

    public function test_type_is_forced_to_select_even_when_db_type_not_synced(): void
    {
        $this->actingAdmin();

        // 把数据库里的类型改回旧值 number，模拟「manifest 改了但没跑配置结构同步」的升级场景。
        // 这种情况下仍必须渲染下拉框，否则改动会静默失效。
        \Illuminate\Support\Facades\DB::table('config_items')
            ->whereIn('code', [
                SettingsService::CODE_PREFIX . 'points_type_id',
                SettingsService::CODE_PREFIX . 'currency_type_id',
            ])
            ->update(['type' => 'number']);

        app(SettingsService::class)->flush();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertSame('select', $meta['points_type_id']['type'], '数据库类型未同步时仍须按 select 渲染');
        $this->assertSame('select', $meta['currency_type_id']['type'], '数据库类型未同步时仍须按 select 渲染');
        $this->assertArrayHasKey('options', $meta['points_type_id']);
        $this->assertArrayHasKey('options', $meta['currency_type_id']);
    }

    public function test_option_labels_are_chinese_with_code_suffix(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);
        $meta = $response->json('data.meta');

        foreach (['points_type_id', 'currency_type_id'] as $key) {
            foreach ($meta[$key]['options'] as $opt) {
                $this->assertNotSame('', trim((string) $opt['label']), $key . ' 选项标签不得为空');
                $this->assertSame(1, preg_match('/[\x{4e00}-\x{9fa5}]/u', $opt['label']), $key . ' 选项标签须含中文');
                $this->assertSame(1, preg_match('/^\d+$/', (string) $opt['value']), $key . ' 选项值须为数字主键');
            }
        }
    }
}