<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\SettingsService;
use App\Models\ConfigItem;

/**
 * 虚拟银行 · 后台设置页表单名称中文显示回归
 *
 * 背景：设置页曾把配置键（ledger_mode / bank_capital 等）直接当作表单 label，
 * 与 manifest.json → config_groups.items[].title 的中文名称脱节。
 * 本测试锁定「中文名称由 config_items.name 单一数据源提供」这一约定。
 */
class SettingsLabelTest extends VbankTestCase
{
    public function test_settings_api_exposes_chinese_labels_for_all_config_keys(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertIsArray($meta, '设置接口必须返回中文名称元信息 meta');
        $this->assertCount(24, $meta);

        $keys = array_keys($meta);
        sort($keys);
        $allowed = SettingsService::ALLOWED_KEYS;
        sort($allowed);
        $this->assertSame($allowed, $keys, 'meta 必须与设置白名单一一对应');

        $manifest = json_decode(
            (string) file_get_contents(__DIR__ . '/../../manifest.json'),
            true
        );
        $titles = [];
        foreach ($manifest['config_groups'] ?? [] as $group) {
            foreach ($group['items'] ?? [] as $item) {
                $titles[$item['name']] = $item['title'];
            }
        }

        foreach ($meta as $key => $item) {
            $this->assertIsArray($item);
            $this->assertSame($titles[$key], $item['name'], $key . ' 应显示 manifest 中的中文名称');
            $this->assertNotSame($key, $item['name'], $key . ' 不得把英文配置键当作显示名称');
            $this->assertSame(1, preg_match('/[\x{4e00}-\x{9fa5}]/u', $item['name']), $key . ' 名称须含中文');
            $this->assertArrayHasKey('tips', $item);
        }

        $this->assertSame('资金底座', $meta['ledger_mode']['name']);
        $this->assertSame('开放用户申请开设银行', $meta['bank_apply_enabled']['name']);
        $this->assertSame('最低申报注册资本（分）', $meta['bank_min_capital']['name']);
        $this->assertNotSame('', $meta['bank_min_capital']['tips']);
    }

    public function test_labels_fall_back_to_key_when_config_items_are_missing(): void
    {
        $this->actingAdmin();

        ConfigItem::where('code', 'like', SettingsService::CODE_PREFIX . '%')->delete();
        app(SettingsService::class)->flush();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertSame('ledger_mode', $meta['ledger_mode']['name']);
        $this->assertSame('', $meta['ledger_mode']['tips']);
        $this->assertArrayHasKey('settings', $response->json('data'));
    }

    public function test_settings_page_renders_and_view_uses_chinese_labels(): void
    {
        $this->actingAdmin();
        $this->get('/admin/cmspro/vbank/settings')->assertOk()->assertSee('银行参数');

        // 前端为 Layui 动态渲染，PHP 测试无法执行 JS；用源码回归锁住 label 取值来源
        $view = (string) file_get_contents(__DIR__ . '/../../Views/Admin/settings/index.blade.php');
        $this->assertStringContainsString('item.name', $view, '表单 label 必须取中文名称');
        $this->assertStringNotContainsString("+ key + '</label>'", $view, '不得再把英文配置键直接当 label');
    }
}
