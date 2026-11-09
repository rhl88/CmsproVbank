<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 卡片列表「消费 / 账单」操作列回归
 *
 * 背景：卡片页原本用顶部工具栏发起消费/还款/分期，用户需手工输入卡片与账单 ID。
 * 现在改为：卡片列表行内「消费」直接对当前卡消费；「账单」弹出该卡的账单列表，
 * 在账单弹窗里再做还款与分期。
 *
 * 关键约束：
 * 1. 账单接口必须支持按 card_id 筛选，否则「看某张卡的账单」无法实现；
 * 2. 按 card_id 筛选时必须同时受 customer_id 约束，不能跨客户查别人的账单；
 * 3. 顶部工具栏仅保留「申请发卡」。
 */
class UserCardActionsTest extends VbankTestCase
{
    private function makeUserWithCard(string $username, string $certNo, string $phone, int $cardType = 1, int $limit = 0): array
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
        $card = app(BankService::class)->cards()->issue($user->id, $account->id, $cardType, $limit);

        return [$user, $customer, $account, $card];
    }

    public function test_bills_api_supports_card_id_filter(): void
    {
        [$user, $customer, $account, $cardA] = $this->makeUserWithCard(
            'bill_user', '110101199001010401', '13900000401', 2, 5000000
        );

        // 同一客户再开一张信用卡，制造「同一客户多张卡」的场景，
        // 否则只筛不筛都只返回一张卡的账单，测试会出现假阳性
        $cardB = app(BankService::class)->cards()->issue($user->id, $account->id, 2, 5000000);

        app(BankService::class)->cards()->consume($user->id, $cardA->id, 100000, 'A 卡消费');
        app(BankService::class)->cards()->consume($user->id, $cardB->id, 300000, 'B 卡消费');

        // 不筛选：两张卡的账单都应出现
        $all = $this->getJson('/api/user/cmspro/vbank/credit-bills')->assertOk()->json('data');
        $allCardIds = array_unique(array_map(fn ($r) => (int) $r['card_id'], $all));
        sort($allCardIds);
        $this->assertSame([(int) $cardA->id, (int) $cardB->id], $allCardIds, '前置条件：两张卡的账单都应存在');

        // 按 A 卡筛选：只应返回 A 卡账单
        $rows = $this->getJson('/api/user/cmspro/vbank/credit-bills?card_id=' . $cardA->id)
            ->assertOk()->assertJson(['code' => 0])->json('data');

        $this->assertNotEmpty($rows, '按 card_id 筛选应返回该卡的账单');
        foreach ($rows as $row) {
            $this->assertSame((int) $cardA->id, (int) $row['card_id'], '返回的账单必须都属于 A 卡');
        }

        // 反向断言：用不存在的 card_id 必须返回空，而不是「忽略筛选返回全部」
        $empty = $this->getJson('/api/user/cmspro/vbank/credit-bills?card_id=99999999')->assertOk()->json('data');
        $this->assertSame([], $empty, 'card_id 不存在时必须返回空，说明筛选真的生效而非被忽略');
    }

    public function test_bills_card_filter_cannot_cross_customer(): void
    {
        [$userA, , , $cardA] = $this->makeUserWithCard('own_a', '110101199001010402', '13900000402', 2, 5000000);
        app(BankService::class)->cards()->consume($userA->id, $cardA->id, 100000, '甲方消费');

        [$userB, , , $cardB] = $this->makeUserWithCard('own_b', '110101199001010403', '13900000403', 2, 5000000);

        // 乙方用 card_id 指定甲方的卡
        $this->actingAs($userB, 'web');
        $response = $this->getJson('/api/user/cmspro/vbank/credit-bills?card_id=' . $cardA->id)
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertSame([], $rows, '不得通过 card_id 查询到他人卡的账单');
    }

    public function test_view_has_action_column_with_consume_and_bills(): void
    {
        $this->makeUserWithCard('view_card', '110101199001010404', '13900000404');
        $this->get('/user/cmspro/vbank/cards')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/cards/index.blade.php');

        $this->assertStringContainsString("title:'操作'", $view, '必须新增「操作」列');
        $this->assertStringContainsString('lay-event="consume"', $view, '操作列必须有消费按钮');
        $this->assertStringContainsString('lay-event="bill"', $view, '操作列必须有账单按钮');
        // 消费直接作用于卡
        $this->assertStringContainsString('/cards/{id}/consume', $view, '消费须走卡片消费接口');
    }

    public function test_top_toolbar_only_keeps_issue(): void
    {
        $this->makeUserWithCard('toolbar_user', '110101199001010405', '13900000405');
        $this->get('/user/cmspro/vbank/cards')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/cards/index.blade.php');

        // 顶部应只剩发卡
        $this->assertStringContainsString('申请发卡', $view, '顶部应保留申请发卡入口');
        $this->assertStringNotContainsString('data-action="consume"', $view, '顶部消费按钮应移除');
        $this->assertStringNotContainsString('data-action="repay"', $view, '顶部还款按钮应移除');
        $this->assertStringNotContainsString('data-action="install"', $view, '顶部分期按钮应移除');
    }

    public function test_bill_panel_provides_repay_and_install(): void
    {
        $this->makeUserWithCard('panel_user', '110101199001010406', '13900000406', 2, 5000000);
        $this->get('/user/cmspro/vbank/cards')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/cards/index.blade.php');

        // 账单弹窗内必须能发起还款与分期
        $this->assertStringContainsString('/credit-bills/', $view, '账单弹窗须能调用还款接口');
        $this->assertStringContainsString('bill_id', $view, '分期须带 bill_id');
        $this->assertStringContainsString('分期', $view, '账单弹窗须提供分期入口');
        $this->assertStringContainsString('还款', $view, '账单弹窗须提供还款入口');
    }

    public function test_consume_end_to_end_on_debit_card(): void
    {
        [$user, , $account, $card] = $this->makeUserWithCard('e2e_user', '110101199001010407', '13900000407', 1);

        // 借记卡消费需要有余额
        app(BankService::class)->wallet()->credit($user->id, 500000, '测试资金');
        app(BankService::class)->accounts()->deposit($user->id, $account->id, 500000, 2, '测试存入');

        $this->postJson('/api/user/cmspro/vbank/cards/' . $card->id . '/consume', ['amount' => 100000])
            ->assertOk()->assertJson(['code' => 0]);

        $after = (int) DB::table('app_cmspro_vbank_accounts')->where('id', $account->id)->value('available');
        $this->assertSame(400000, $after, '借记卡消费后账户可用余额应减少 100000 分');
    }
}