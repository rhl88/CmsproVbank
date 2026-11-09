<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Bank;

/**
 * 虚拟银行 · 后台银行列表操作列测试
 *
 * 覆盖：机构详情、行内变更状态入口、管理员维护机构资料（白名单校验、
 * 保护字段不可改、注销不可维护）、列表视图操作列渲染。
 */
class AdminBankActionsTest extends VbankTestCase
{
    /**
     * 造一家营业中的银行：优先复用种子官方银行，避免机构代码冲突。
     */
    private function makeBank(array $overrides = []): Bank
    {
        return Bank::create(array_merge([
            'bank_code' => 'ACTN' . strtoupper(substr(uniqid(), -5)),
            'name' => '操作列测试银行' . substr(uniqid(), -4),
            'short_name' => '操作列',
            'bank_type' => Bank::TYPE_OFFICIAL,
            'owner_user_id' => 0,
            'capital' => 100000000,
            'source' => Bank::SOURCE_ADMIN,
            'status' => Bank::STATUS_OPERATING,
        ], $overrides));
    }

    public function test_admin_can_view_bank_detail(): void
    {
        $this->actingAdmin();
        $bank = $this->makeBank();

        $res = $this->getJson('/api/admin/cmspro/vbank/banks/' . $bank->id)
            ->assertOk()->assertJson(['code' => 0]);

        $data = $res->json('data');
        $this->assertSame((int) $bank->id, (int) $data['id']);
        $this->assertSame((string) $bank->bank_code, (string) $data['bank_code']);
        $this->assertSame((string) $bank->name, (string) $data['name']);
        $this->assertArrayHasKey('capital', $data);
        $this->assertArrayHasKey('status', $data);
    }

    public function test_admin_can_update_bank_profile_from_row(): void
    {
        $this->actingAdmin();
        $bank = $this->makeBank([
            'short_name' => '旧简称',
            'contact_name' => '旧负责人',
            'status' => Bank::STATUS_OPERATING,
        ]);

        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id, [
            'short_name' => '新简称',
            'contact_name' => '新负责人',
            'contact_phone' => '13911112222',
            'intro' => '管理员维护后的简介',
            'remark' => '后台维护备注',
            // 保护字段：一律不可通过资料接口修改
            'status' => Bank::STATUS_CLOSED,
            'capital' => 1,
            'bank_code' => 'HACKED99',
            'name' => '越权改名',
            'owner_user_id' => 666,
        ])->assertOk()->assertJson(['code' => 0]);

        $fresh = $bank->fresh();
        $this->assertSame('新简称', (string) $fresh->short_name);
        $this->assertSame('新负责人', (string) $fresh->contact_name);
        $this->assertSame('13911112222', (string) $fresh->contact_phone);
        $this->assertSame('管理员维护后的简介', (string) $fresh->intro);
        $this->assertSame('后台维护备注', (string) $fresh->remark);
        // 保护字段原值保持不变
        $this->assertSame(Bank::STATUS_OPERATING, (int) $fresh->status);
        $this->assertSame(100000000, (int) $fresh->capital);
        $this->assertSame((string) $bank->bank_code, (string) $fresh->bank_code);
        $this->assertSame((string) $bank->name, (string) $fresh->name);
        $this->assertSame(0, (int) $fresh->owner_user_id);
    }

    public function test_admin_cannot_update_closed_bank(): void
    {
        $this->actingAdmin();
        $bank = $this->makeBank([
            'status' => Bank::STATUS_CLOSED,
            'short_name' => '注销行简称',
        ]);

        $this->putJson('/api/admin/cmspro/vbank/banks/' . $bank->id, [
            'short_name' => '想改也改不了',
        ])->assertOk()->assertJson(['code' => 40001]);

        $this->assertSame('注销行简称', (string) $bank->fresh()->short_name);
    }

    public function test_admin_bank_list_view_has_row_action_column(): void
    {
        $view = file_get_contents(__DIR__ . '/../../Views/Admin/banks/index.blade.php');

        // 操作列与行内按钮
        $this->assertStringContainsString("title:'操作'", $view, '列表必须新增「操作」列');
        $this->assertStringContainsString("lay-event=\"detail\"", $view, '操作列必须有详情按钮');
        $this->assertStringContainsString("lay-event=\"status\"", $view, '操作列必须有状态按钮');
        $this->assertStringContainsString("lay-event=\"edit\"", $view, '操作列必须有资料按钮');

        // 行内操作带出的接口必须真实存在
        $this->assertStringContainsString("url: '/api/admin/cmspro/vbank/banks/{id}'", $view, '资料按钮必须走后台更新接口');
        $this->assertStringContainsString('/banks/{id}/status', $view, '状态按钮必须走状态接口');

        // 顶部「变更状态」按钮应移除（已下沉到行内），官方开设保留
        $this->assertStringNotContainsString('data-action="status"', $view, '顶部「变更状态」应下沉到行内');
        $this->assertStringContainsString('data-action="create"', $view, '顶部保留官方开设银行');
    }
}
