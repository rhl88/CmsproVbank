<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 用户端贷款列表「五级分类 / 操作列」回归
 *
 * 背景：
 * 1. 五级分类列直接输出 five_level 数字（1/2/3/4/5），用户看不懂；
 *    表注释定义为 1-正常 2-关注 3-次级 4-可疑 5-损失。
 * 2. 贷款操作只能用顶部工具栏，需手工输入贷款 ID。
 *
 * 同时发现「状态」列沿用账户语义（1-正常/2-处理中/3-异常/4-已结清），
 * 但贷款状态实际是 1-申请 2-审批通过 3-已放款 4-正常还款 5-逾期 6-已结清 7-核销，
 * 会导致「已放款」被显示成「异常」，本次一并修正。
 */
class UserLoanActionsTest extends VbankTestCase
{
    private function makeUserWithAccount(string $username, string $certNo, string $phone): array
    {
        $user = User::create([
            'username' => $username,
            'nickname' => $username . '昵称',
            'password' => bcrypt('secret123'),
            'status' => 1,
        ]);
        $this->actingAs($user, 'web');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => $username,
            'cert_type' => 1,
            'cert_no' => $certNo,
            'phone' => $phone,
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);
        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        return [$user, $customer, $account];
    }

    public function test_loan_list_returns_five_level_and_status_text(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('loan_u1', '110101199001010501', '13900000501');

        $loan = app(BankService::class)->loans()->apply($user->id, $account->id, 1, 1000000, 12);
        app(BankService::class)->loans()->approve($loan->id);
        app(BankService::class)->loans()->disburse($loan->id);

        $response = $this->getJson('/api/user/cmspro/vbank/loans')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);

        $row = $rows[0];
        $this->assertArrayHasKey('five_level_text', $row, '贷款列表必须返回五级分类中文');
        $this->assertArrayHasKey('status_text', $row, '贷款列表必须返回状态中文');
        $this->assertSame('正常', $row['five_level_text'], '五级分类 1 应为「正常」');
        // 已放款的贷款状态是 3
        $this->assertSame('已放款', $row['status_text'], '贷款状态 3 应为「已放款」而非账户语义的「异常」');
    }

    public function test_five_level_map_covers_all_five_levels(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('loan_u2', '110101199001010502', '13900000502');

        $loan = app(BankService::class)->loans()->apply($user->id, $account->id, 1, 1000000, 12);
        app(BankService::class)->loans()->approve($loan->id);
        app(BankService::class)->loans()->disburse($loan->id);

        $expected = [1 => '正常', 2 => '关注', 3 => '次级', 4 => '可疑', 5 => '损失'];
        foreach ($expected as $level => $text) {
            DB::table('app_cmspro_vbank_loans')->where('id', $loan->id)->update(['five_level' => $level]);
            $row = $this->getJson('/api/user/cmspro/vbank/loans')->assertOk()->json('data')[0];
            $this->assertSame($text, $row['five_level_text'], '五级分类 ' . $level . ' 应为「' . $text . '」');
        }
    }

    public function test_loan_status_map_covers_all_statuses(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('loan_u3', '110101199001010503', '13900000503');

        $loan = app(BankService::class)->loans()->apply($user->id, $account->id, 1, 1000000, 12);

        $expected = [
            1 => '申请中', 2 => '审批通过', 3 => '已放款',
            4 => '正常还款', 5 => '逾期', 6 => '已结清', 7 => '核销',
        ];
        foreach ($expected as $status => $text) {
            DB::table('app_cmspro_vbank_loans')->where('id', $loan->id)->update(['status' => $status]);
            $row = $this->getJson('/api/user/cmspro/vbank/loans')->assertOk()->json('data')[0];
            $this->assertSame($text, $row['status_text'], '贷款状态 ' . $status . ' 应为「' . $text . '」');
        }
    }

    public function test_view_has_action_column_with_repay_and_schedule(): void
    {
        $this->makeUserWithAccount('loan_u4', '110101199001010504', '13900000504');
        $this->get('/user/cmspro/vbank/loans')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/loans/index.blade.php');

        $this->assertStringContainsString("title:'操作'", $view, '必须新增「操作」列');
        $this->assertStringContainsString('lay-event="repay"', $view, '操作列必须有还款按钮');
        $this->assertStringContainsString('lay-event="schedule"', $view, '操作列必须有还款计划按钮');
        $this->assertStringContainsString('five_level_text', $view, '五级分类列必须使用中文');
        $this->assertStringContainsString('/loans/{id}/repay', $view, '还款须走贷款还款接口');
    }

    public function test_top_toolbar_only_keeps_apply(): void
    {
        $this->makeUserWithAccount('loan_u5', '110101199001010505', '13900000505');
        $this->get('/user/cmspro/vbank/loans')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/loans/index.blade.php');

        $this->assertStringContainsString('申请贷款', $view, '顶部应保留申请贷款入口');
        $this->assertStringNotContainsString('data-action="repay"', $view, '顶部还款按钮应移除');
    }

    public function test_repay_end_to_end(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('loan_e2e', '110101199001010506', '13900000506');

        $loan = app(BankService::class)->loans()->apply($user->id, $account->id, 1, 1200000, 12);
        app(BankService::class)->loans()->approve($loan->id);
        app(BankService::class)->loans()->disburse($loan->id);

        // 放款后账户应有入账；直接给账户补足余额用于还款
        app(BankService::class)->wallet()->credit($user->id, 2000000, '还款资金');
        app(BankService::class)->accounts()->deposit($user->id, $account->id, 2000000, 2, '还款资金存入');

        $before = (int) DB::table('app_cmspro_vbank_loans')->where('id', $loan->id)->value('outstanding_principal');

        $this->postJson('/api/user/cmspro/vbank/loans/' . $loan->id . '/repay', ['amount' => 200000])
            ->assertOk()->assertJson(['code' => 0]);

        $after = (int) DB::table('app_cmspro_vbank_loans')->where('id', $loan->id)->value('outstanding_principal');
        $this->assertLessThan($before, $after, '还款后剩余本金应减少');
    }
}