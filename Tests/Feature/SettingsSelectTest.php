<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\SettingsService;

/**
 * 虚拟银行 · 后台设置页「资金底座」下拉框回归
 *
 * 背景：ledger_mode 在 manifest.json 中声明为 type=select 且带 options，
 * 但设置页早期把全部字段一律渲染成文本框，导致资金底座只能手填
 * internal / points / finance，容易填错且无可用性提示。
 * 本测试锁定三件事：
 * 1. meta() 必须回传 options，前端才有数据可渲染下拉项；
 * 2. 设置页源码必须按 type 分支渲染 <select>，而不是一律 <input type="text">；
 * 3. 下拉选项必须覆盖 availableModes() 的全部模式，且默认值与配置值一致。
 */
class SettingsSelectTest extends VbankTestCase
{
    public function test_meta_exposes_options_for_select_field(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $this->assertArrayHasKey('ledger_mode', $meta);

        $mode = $meta['ledger_mode'];
        $this->assertSame('select', $mode['type'], '资金底座在 manifest 中声明为 select');

        $this->assertArrayHasKey('options', $mode, 'select 字段必须返回 options，否则前端无法渲染下拉项');
        $this->assertIsArray($mode['options']);
        $this->assertNotEmpty($mode['options']);

        $values = array_column($mode['options'], 'value');
        $labels = array_column($mode['options'], 'label');

        // 下拉项必须覆盖三种资金底座，且顺序与 WalletService 声明一致
        $this->assertSame(['internal', 'points', 'finance'], $values);
        foreach ($labels as $label) {
            $this->assertNotSame('', trim((string) $label), '下拉项必须有中文名称');
        }
    }

    public function test_select_options_match_available_wallet_modes(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');
        $modes = $response->json('data.modes');

        $optionValues = array_column($meta['ledger_mode']['options'], 'value');
        $modeValues = array_column($modes, 'mode');

        sort($optionValues);
        sort($modeValues);
        $this->assertSame($modeValues, $optionValues, '下拉选项必须与 availableModes() 返回的模式集合一致');

        // 当前选中项必须存在于下拉项中，否则下拉框会显示空白
        $current = $response->json('data.mode');
        $this->assertContains($current, $optionValues, '当前资金底座必须存在于下拉选项中');
    }

    public function test_non_select_fields_do_not_carry_options(): void
    {
        $this->actingAdmin();

        $response = $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()->assertJson(['code' => 0]);

        $meta = $response->json('data.meta');

        // 文本/数字/开关类字段不应带 options，避免前端误渲染成下拉框
        foreach (['bank_capital', 'base_currency', 'allow_negative_rate'] as $key) {
            $this->assertNotSame('select', $meta[$key]['type'], $key . ' 不应是 select');
            $this->assertArrayNotHasKey('options', $meta[$key], $key . ' 不应携带 options');
        }
    }

    public function test_settings_page_view_renders_select_for_select_type(): void
    {
        $this->actingAdmin();
        $this->get('/admin/cmspro/vbank/settings')->assertOk();

        // 前端为 Layui 动态渲染，PHP 测试无法执行 JS；用源码回归锁住分支逻辑
        $view = (string) file_get_contents(__DIR__ . '/../../Views/Admin/settings/index.blade.php');

        $this->assertStringContainsString('<select', $view, '设置页必须能渲染下拉框');
        $this->assertStringContainsString('item.type', $view, '必须按 meta.type 分支渲染控件');
        $this->assertStringContainsString('item.options', $view, '下拉项必须取 meta.options');
        // Layui 靠 form.render() 把原生 select 转成下拉组件，源码中须显式调用
        $this->assertStringContainsString('form.render()', $view, '插入下拉框后必须重新渲染 Layui 表单');
    }

    public function test_view_explicitly_submits_select_value(): void
    {
        $this->actingAdmin();
        $this->get('/admin/cmspro/vbank/settings')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/Admin/settings/index.blade.php');

        // jQuery serializeArray() 会跳过 disabled 的 option，而不可用模式正是禁用态：
        // 若只依赖 serializeArray，用户切到禁用模式后保存将丢失 ledger_mode。
        $this->assertMatchesRegularExpression(
            "/\\\$\('#settingForm select'\)\.each\(function \(\) \{[\s\S]*?data\[this\.name\] = this\.value;/",
            $view,
            '保存时必须显式补入下拉框的原生值，避免 disabled 选项被跳过'
        );
        $this->assertStringNotContainsString(
            'data[this.name] = $(this).val();',
            $view,
            '不得用 jQuery .val()，它对 disabled 选项返回空串'
        );
    }

    public function test_saving_ledger_mode_persists_selected_value(): void
    {
        $admin = $this->actingAdmin();

        $this->postJson('/api/admin/cmspro/vbank/settings', ['ledger_mode' => 'internal'])
            ->assertOk()->assertJson(['code' => 0]);

        $this->assertSame(
            'internal',
            (string) \App\Models\ConfigItem::where('code', SettingsService::CODE_PREFIX . 'ledger_mode')->value('value'),
            '保存后资金底座应落库为提交值'
        );

        // 再次读取设置，返回的当前模式应与落库值一致，保证下拉框选中项正确
        $this->getJson('/api/admin/cmspro/vbank/settings')
            ->assertOk()
            ->assertJsonPath('data.mode', 'internal');
    }
}