<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;

/**
 * 虚拟银行 · 用户端账户详情（双击行查看）回归
 *
 * 背景：账户列表只展示账号/余额/可用/状态/开户日，用户看不到币种、冻结金额、
 * 透支额度、当日累计交易额、所属网点等信息。要求双击行可查看当前账号详情。
 *
 * 关键约束：
 * 1. 必须有详情接口，且只能查自己的账户（归属隔离，不能靠前端过滤）；
 * 2. 详情必须包含列表页没有的字段，否则「查看详情」没有意义；
 * 3. 他人账户必须返回业务错误而不是 200 空数据。
 */
class UserAccountDetailTest extends VbankTestCase
{
    private function makeUserWithAccount(string $username, string $certNo, string $phone): array
    {
        $user = User::create([
            'username' => $username,
            'nickname' => $username . '昵称',
            'password' => bcrypt('secret123'),
            'status' => 1,
        ]);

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

    public function test_detail_endpoint_returns_full_account_fields(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('detail_user', '110101199001010011', '13900000011');
        $this->actingAs($user, 'web');

        $response = $this->getJson('/api/user/cmspro/vbank/accounts/' . $account->id)
            ->assertOk()->assertJson(['code' => 0]);

        $data = $response->json('data');
        $this->assertIsArray($data);

        // 列表页已有的字段
        foreach (['id', 'account_no', 'balance', 'available', 'status', 'open_date'] as $field) {
            $this->assertArrayHasKey($field, $data, '详情必须包含 ' . $field);
        }

        // 列表页没有、但详情必须提供的字段
        foreach (['currency', 'frozen', 'overdraft_limit', 'daily_turnover', 'branch_code', 'account_type'] as $field) {
            $this->assertArrayHasKey($field, $data, '详情必须补充列表未展示的字段：' . $field);
        }

        $this->assertSame($account->id, $data['id']);
        $this->assertSame($account->account_no, $data['account_no']);
    }

    public function test_detail_rejects_other_users_account(): void
    {
        [$owner, , $ownerAccount] = $this->makeUserWithAccount('owner_user', '110101199001010022', '13900000022');
        [$other] = $this->makeUserWithAccount('other_user', '110101199001010033', '13900000033');

        // 用他人身份访问别人的账户
        $this->actingAs($other, 'web');

        $response = $this->getJson('/api/user/cmspro/vbank/accounts/' . $ownerAccount->id);
        $body = json_decode($response->getContent(), true);

        $this->assertIsArray($body, '必须返回 JSON');
        $this->assertNotSame(0, $body['code'] ?? 0, '访问他人账户必须返回业务错误码');

        // 关键：不得泄露他人账户数据。data 为空/null，或不含他人账号即视为通过
        $data = $body['data'] ?? null;
        $this->assertTrue(
            empty($data) || ! isset($data['account_no']) || $data['account_no'] !== $ownerAccount->account_no,
            '不得返回他人账户数据'
        );
    }

    public function test_detail_returns_chinese_labels_for_enums(): void
    {
        [$user, , $account] = $this->makeUserWithAccount('label_user', '110101199001010044', '13900000044');
        $this->actingAs($user, 'web');

        $data = $this->getJson('/api/user/cmspro/vbank/accounts/' . $account->id)
            ->assertOk()->assertJson(['code' => 0])
            ->json('data');

        // 枚举必须给出中文label，避免前端自己维护映射表
        $this->assertArrayHasKey('account_type_text', $data, '账户类型需返回中文');
        $this->assertArrayHasKey('status_text', $data, '状态需返回中文');
        $this->assertSame('个人活期', $data['account_type_text']);
        $this->assertSame('正常', $data['status_text']);
    }

    public function test_detail_requires_login(): void
    {
        [, , $account] = $this->makeUserWithAccount('guest_user', '110101199001010055', '13900000055');

        // 未登录
        $response = $this->getJson('/api/user/cmspro/vbank/accounts/' . $account->id);
        $this->assertTrue(
            $response->status() === 401 || $response->status() === 302 || $response->json('code') === 40003,
            '未登录访问详情必须被拒绝，实际状态 ' . $response->status()
        );
    }

    public function test_view_registers_double_click_handler(): void
    {
        [$user] = $this->makeUserWithAccount('view_user', '110101199001010066', '13900000066');
        $this->actingAs($user, 'web');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        // 双击事件监听
        $this->assertStringContainsString('rowDouble', $view, '必须监听 Layui 的 rowDouble 行双击事件');
        // 请求详情接口
        $this->assertMatchesRegularExpression(
            '/accounts\/[\'"]?\s*\+|\/accounts\/\' \+/',
            $view,
            '双击后必须请求账户详情接口'
        );
        // 弹窗展示
        $this->assertStringContainsString('layer.open', $view, '详情必须以弹窗形式展示');
        // 提示用户可双击
        $this->assertStringContainsString('双击', $view, '界面需提示可双击查看详情');
    }
}