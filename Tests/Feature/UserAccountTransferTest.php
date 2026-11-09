<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 账户列表「转账」操作列回归
 *
 * 背景：转账原本只能在「交易明细」页发起，用户需手工输入付款账户 ID。
 * 现在要求在「我的账户」列表的操作列直接对当前账户发起转账，自动带入账户。
 *
 * 关键约束：
 * 1. 转账按钮必须自动带入当前行 account_id（与存入/取出/开立定期一致）；
 * 2. 收款行代码在服务端语义是「留空 = 行内转账、免手续费」，因此前端不得标为必填
 *    （原转账页把它设成 required，与后端不一致，属于既有缺陷，本次一并修正）；
 * 3. 转账属于资金操作，必须有二次确认与防重复提交。
 */
class UserAccountTransferTest extends VbankTestCase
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

        return [$user, $customer];
    }

    public function test_account_page_has_transfer_action(): void
    {
        $this->makeUserWithAccount('tr_user', '110101199001010201', '13900000201');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        $this->assertStringContainsString('lay-event="transfer"', $view, '操作列必须有转账按钮');
        $this->assertStringContainsString('/transfers', $view, '必须调用转账接口');
    }

    public function test_transfer_action_carries_current_account_id(): void
    {
        $this->makeUserWithAccount('tr_user2', '110101199001010202', '13900000202');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 转账的入参必须是 from_account_id，且由行数据带入
        $start = strpos($view, '"transfer"');
        $this->assertNotFalse($start, '应能定位 transfer 配置');
        $end = strpos($view, '"}' . '}', $start);
        $cfg = substr($view, $start, $end - $start + 2);

        $this->assertStringContainsString('from_account_id', $cfg, '转账入参须为 from_account_id');
        $this->assertStringContainsString('/transfers', $cfg, '转账须调用 /transfers 接口');

        // 显示层必须把当前行 id 填入 from_account_id
        $this->assertMatchesRegularExpression(
            "/\['account_id', 'from_account_id'\]/",
            $view,
            '必须把 from_account_id 纳入自动带入当前行账户的逻辑'
        );
    }

    public function test_transfer_bank_code_is_optional(): void
    {
        $this->makeUserWithAccount('tr_user3', '110101199001010203', '13900000203');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 定位 transfer 配置段
        $start = strpos($view, '"transfer"');
        $this->assertNotFalse($start, '应能定位 transfer 配置');
        $end = strpos($view, '"}' . '}', $start);
        $this->assertNotFalse($end, '应能定位 transfer 配置结尾');
        $cfg = substr($view, $start, $end - $start + 2);

        $this->assertStringContainsString('to_bank_code', $cfg, '转账配置应包含收款行代码字段');
        // 关键：不得把 to_bank_code 放进 required（否则行内转账无法提交）
        $this->assertMatchesRegularExpression(
            '/"optional"\s*:\s*\[[^\]]*"to_bank_code"/',
            $cfg,
            '收款行代码必须是可选项：留空即行内转账，标为必填会导致行内转账无法提交'
        );
    }

    public function test_transfer_requires_confirm_and_double_submit_guard(): void
    {
        $this->makeUserWithAccount('tr_user4', '110101199001010204', '13900000204');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        $start = strpos($view, '"transfer"');
        $end = strpos($view, '"}' . '}', $start);
        $cfg = substr($view, $start, $end - $start + 2);

        $this->assertStringContainsString('confirm', $cfg, '转账必须二次确认');
        // 页面整体已有 submitting 防重复
        $this->assertStringContainsString('submitting', $view);
    }

    public function test_inline_transfer_works_end_to_end(): void
    {
        [$user, $customer] = $this->makeUserWithAccount('tr_sender', '110101199001010205', '13900000205');
        [$peer, $peerCustomer] = $this->makeUserWithAccount('tr_peer', '110101199001010206', '13900000206');

        // 债务：只有一个客户账户时无法行内转账，这里给双方各开一个账户
        $from = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');
        $to = app(BankService::class)->accounts()->openAccount($peerCustomer->id, 1, 'CNY');

        // 给付款账户充值：钱包入金 + 存入
        app(BankService::class)->wallet()->credit($user->id, 500000, '测试资金');
        app(BankService::class)->accounts()->deposit($user->id, $from->id, 500000, 2, '测试存入');

        // 以付款人身份发起行内转账（不填 to_bank_code）
        $this->actingAs($user, 'web');
        $response = $this->postJson('/api/user/cmspro/vbank/transfers', [
            'from_account_id' => $from->id,
            'to_account_no' => $to->account_no,
            'amount' => 100000,
            'purpose' => '测试行内转账',
        ]);

        $response->assertOk()->assertJson(['code' => 0]);

        // 行内转账免手续费：付款方减少的正好是转账金额
        $fromAfter = (int) DB::table('app_cmspro_vbank_accounts')->where('id', $from->id)->value('available');
        $toAfter = (int) DB::table('app_cmspro_vbank_accounts')->where('id', $to->id)->value('available');

        $this->assertSame(400000, $fromAfter, '付款账户应减少 100000 分且无手续费');
        $this->assertSame(100000, $toAfter, '收款账户应增加 100000 分');
    }
}