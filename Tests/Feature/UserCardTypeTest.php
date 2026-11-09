<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 用户端卡片列表「类型」中文回归
 *
 * 背景：卡片列表的「类型」列直接输出 card_type 数字（1/2），用户看不懂。
 * 表注释定义为：1-借记卡 2-信用卡。
 *
 * 同时发现「状态」列用的是账户状态的映射（1-正常/2-处理中/3-异常/4-已结清），
 * 但卡片状态实际是 1-未激活 2-正常 3-挂失 4-冻结 5-注销，两者不符，
 * 会导致「未激活」被显示成「正常」，本次一并修正。
 */
class UserCardTypeTest extends VbankTestCase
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

    public function test_card_list_returns_type_text(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('card_user', '110101199001010301', '13900000301');

        // 各发一张借记卡与信用卡
        app(BankService::class)->cards()->issue($user->id, $account->id, 1, 0);
        app(BankService::class)->cards()->issue($user->id, $account->id, 2, 5000000);

        $response = $this->getJson('/api/user/cmspro/vbank/cards')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertIsArray($rows);
        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            $this->assertArrayHasKey('card_type_text', $row, '卡片列表必须返回类型中文');
            $this->assertNotSame(
                (string) $row['card_type'],
                $row['card_type_text'],
                '类型不能直接回显数字'
            );
        }

        $byType = collect($rows)->keyBy('card_type');
        $this->assertSame('借记卡', $byType[1]['card_type_text']);
        $this->assertSame('信用卡', $byType[2]['card_type_text']);
    }

    public function test_card_status_text_uses_card_semantics(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('card_user2', '110101199001010302', '13900000302');

        $card = app(BankService::class)->cards()->issue($user->id, $account->id, 1, 0);

        // 发卡即置为可用（CardService::issue 写入 status=2），这里只验证各状态到中文的映射
        $this->assertSame(2, (int) $card->status, '发卡后默认状态为正常');

        $cases = [1 => '未激活', 2 => '正常', 3 => '挂失', 4 => '冻结', 5 => '注销'];
        foreach ($cases as $status => $expected) {
            DB::table('app_cmspro_vbank_cards')->where('id', $card->id)->update(['status' => $status]);
            $row = $this->getJson('/api/user/cmspro/vbank/cards')->assertOk()->json('data')[0];
            $this->assertArrayHasKey('status_text', $row, '卡片列表必须返回状态中文');
            $this->assertSame($expected, $row['status_text'], '状态 ' . $status . ' 应显示为「' . $expected . '」');
        }

        // 关键反向断言：卡片状态 1 是「未激活」，不能是账户语义下的「正常」
        DB::table('app_cmspro_vbank_cards')->where('id', $card->id)->update(['status' => 1]);
        $row = $this->getJson('/api/user/cmspro/vbank/cards')->assertOk()->json('data')[0];
        $this->assertNotSame('正常', $row['status_text'], '卡片状态不得沿用账户语义的「正常」映射');
    }

    public function test_card_type_unknown_value_falls_back(): void
    {
        [$user, $customer, $account] = $this->makeUserWithAccount('card_user3', '110101199001010303', '13900000303');
        $card = app(BankService::class)->cards()->issue($user->id, $account->id, 1, 0);

        // 构造一个越界类型，确认不会输出空或抛错
        DB::table('app_cmspro_vbank_cards')->where('id', $card->id)->update(['card_type' => 9]);

        $response = $this->getJson('/api/user/cmspro/vbank/cards')->assertOk();
        $row = $response->json('data')[0];

        $this->assertArrayHasKey('card_type_text', $row);
        $this->assertSame('其他', $row['card_type_text'], '未知类型应回退为「其他」');
    }

    public function test_view_uses_type_text_and_card_status_map(): void
    {
        $this->makeUserWithAccount('card_user4', '110101199001010304', '13900000304');
        $this->get('/user/cmspro/vbank/cards')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/cards/index.blade.php');

        $this->assertStringContainsString('card_type_text', $view, '类型列必须使用中文描述');

        // 状态映射必须是卡片语义，不能沿用账户的「处理中/已结清」
        $this->assertStringContainsString('未激活', $view, '状态映射须包含「未激活」');
        $this->assertStringContainsString('挂失', $view, '状态映射须包含「挂失」');

        // 只针对卡片状态映射做反向断言：账单状态用「已结清」是正确的，不能全局禁用
        $start = strpos($view, "{field:'status'");
        $this->assertNotFalse($start, '应能定位卡片状态列');
        $end = strpos($view, '}},', $start);
        $statusCol = substr($view, $start, $end - $start + 3);

        $this->assertStringNotContainsString('已结清', $statusCol, '卡片状态不得沿用账单/账户语义的「已结清」');
        $this->assertStringNotContainsString('处理中', $statusCol, '卡片状态不得沿用账户语义的「处理中」');
    }
}