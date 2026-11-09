<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;

/**
 * 虚拟银行 · 用户端账户列表「操作列」回归
 *
 * 背景：账户列表原本只有顶部工具栏按钮，用户必须手工记住并输入账户 ID 才能存取。
 * 现在要求在列表每行提供操作按钮，直接对当前行的账户操作。
 *
 * 关键约束：
 * 1. 存入 / 取出 / 开立定期 作用于当前行的账户，必须自动带入该行 account_id；
 * 2. 提前支取作用于定期存单，不能带入 account_id，需填写存单 ID；
 * 3. 顶部工具栏按钮移除后，开户入口仍需保留，否则新用户无法开户。
 */
class UserAccountActionsTest extends VbankTestCase
{
    private function actingUserWithAccount(): array
    {
        $user = User::create([
            'username' => 'acct_user',
            'nickname' => '账户用户',
            'password' => bcrypt('secret123'),
            'status' => 1,
        ]);
        $this->actingAs($user, 'web');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '账户用户',
            'cert_type' => 1,
            'cert_no' => '110101199001010001',
            'phone' => '13900000001',
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);
        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        return [$user, $customer, $account];
    }

    public function test_account_list_returns_id_needed_by_action_buttons(): void
    {
        [$user, $customer, $account] = $this->actingUserWithAccount();

        $response = $this->getJson('/api/user/cmspro/vbank/accounts')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows, '账户列表应有数据');

        // 操作列靠 id 定位当前行，必须返回
        $row = $rows[0];
        $this->assertArrayHasKey('id', $row, '账户列表必须返回 id，供操作列带入');
        $this->assertSame($account->id, $row['id']);
        $this->assertArrayHasKey('account_no', $row);
        $this->assertArrayHasKey('available', $row);
    }

    public function test_view_has_action_column_with_four_buttons(): void
    {
        $this->actingUserWithAccount();
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 操作列存在
        $this->assertStringContainsString('title:\'操作\'', $view, '必须新增「操作」列');

        // 四个操作按钮
        foreach (['存入' => 'deposit', '取出' => 'withdraw', '开立定期' => 'time', '提前支取' => 'early'] as $label => $action) {
            $this->assertStringContainsString($action, $view, '缺少操作：' . $label);
        }
    }

    public function test_action_buttons_carry_current_row_account_id(): void
    {
        $this->actingUserWithAccount();
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 行内按钮必须把当前行数据传给操作处理函数（lay-event 或 data-* 均可）
        $this->assertMatchesRegularExpression(
            '/lay-event|data-id|data-account/',
            $view,
            '操作列按钮必须携带当前行标识'
        );
        // 必须能取到当前行 account id
        $this->assertMatchesRegularExpression(
            '/\bobj\.data\b|\bd\.id\b/',
            $view,
            '操作处理必须读取当前行数据'
        );
    }

    public function test_early_withdraw_targets_deposit_not_account(): void
    {
        $this->actingUserWithAccount();
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 提前支取走存单接口，且入参是存单 id（不是 account_id）
        $this->assertStringContainsString('/deposits/{id}/withdraw', $view, '提前支取必须调用存单支取接口');

        // 定位 early 配置段（到「"}`」这个对象结尾；URL 中的 {id} 花括号不能作为边界）
        $start = strpos($view, '"early"');
        $this->assertNotFalse($start, '应能定位 early 配置');

        $end = strpos($view, '"}' . '}', $start);
        $this->assertNotFalse($end, '应能定位 early 配置的结尾');

        $earlyCfg = substr($view, $start, $end - $start + 2);

        $this->assertStringContainsString('"id"', $earlyCfg, '提前支取的入参必须是存单 id');
        $this->assertStringNotContainsString('account_id', $earlyCfg, '提前支取不得以 account_id 为入参');
    }

    public function test_top_toolbar_removed_but_open_account_kept(): void
    {
        $this->actingUserWithAccount();
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 顶部 5 个按钮容器应已移除
        $this->assertStringNotContainsString(
            'data-action="deposit">存入</button>',
            $view,
            '顶部工具栏的存入按钮应已移除'
        );

        // 开户入口必须保留，否则新用户无法开户
        $this->assertStringContainsString('开户', $view, '开户入口必须保留');
    }

    public function test_action_column_buttons_have_double_click_guard(): void
    {
        $this->actingUserWithAccount();
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 资金操作必须防重复提交
        $this->assertStringContainsString('submitting', $view, '资金操作必须有防重复提交控制');
        // 取出与提前支取必须有二次确认
        $this->assertStringContainsString('layer.confirm', $view, '资金操作必须有二次确认');
    }
}