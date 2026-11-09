<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 理财产品列表「申购 / 持仓」操作列回归
 *
 * 背景：理财外汇页原本用顶部工具栏申购/赎回/结售汇/票据，都需手工输入
 * 账户 ID、产品 ID、持仓 ID，容易输错且不知道在操作哪个产品。
 *
 * 现在改为：
 * - 产品行「申购」：自动带入 product_id 并锁定，只需选账户、填金额；
 * - 产品行「持仓」：弹出该产品的我的持仓，在弹窗内赎回，无需手填持仓 ID；
 * - 顶部只保留「结售汇」「申请票据」（这两项与产品行无关）。
 */
class UserMarketActionsTest extends VbankTestCase
{
    private function makeUser(string $username, string $certNo, string $phone): array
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
        // 理财申购有风险等级适配，提到 3 级避免被拦截
        app(BankService::class)->customers()->audit($customer->id, 2, 3);
        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        return [$user, $customer, $account];
    }

    public function test_holdings_api_supports_product_id_filter(): void
    {
        [$user, $customer, $account] = $this->makeUser('mk_u1', '110101199001010601', '13900000601');

        // 给账户充值后申购两个不同产品
        app(BankService::class)->wallet()->credit($user->id, 5000000, '测试资金');
        app(BankService::class)->accounts()->deposit($user->id, $account->id, 5000000, 2, '测试存入');

        app(BankService::class)->wealth()->subscribe($user->id, $account->id, 1, 1000000);
        app(BankService::class)->wealth()->subscribe($user->id, $account->id, 2, 1000000);

        // 不筛选：两条持仓都在
        $all = $this->getJson('/api/user/cmspro/vbank/wealth-holdings')->assertOk()->json('data');
        $productIds = array_unique(array_map(fn ($r) => (int) $r['product_id'], $all));
        sort($productIds);
        $this->assertSame([1, 2], $productIds, '前置条件：两个产品的持仓都应存在');

        // 按产品筛选：只应返回该产品持仓
        $rows = $this->getJson('/api/user/cmspro/vbank/wealth-holdings?product_id=1')
            ->assertOk()->assertJson(['code' => 0])->json('data');
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            $this->assertSame(1, (int) $row['product_id'], '返回的持仓必须都属于该产品');
        }

        // 反向断言：不存在的 product_id 必须返回空，说明筛选真生效
        $empty = $this->getJson('/api/user/cmspro/vbank/wealth-holdings?product_id=99999999')->assertOk()->json('data');
        $this->assertSame([], $empty, 'product_id 不存在时必须返回空');
    }

    public function test_holdings_filter_cannot_cross_customer(): void
    {
        [$userA, $customerA, $accountA] = $this->makeUser('mk_a', '110101199001010602', '13900000602');
        app(BankService::class)->wallet()->credit($userA->id, 5000000, '资金');
        app(BankService::class)->accounts()->deposit($userA->id, $accountA->id, 5000000, 2, '存入');
        app(BankService::class)->wealth()->subscribe($userA->id, $accountA->id, 1, 1000000);

        [$userB, $customerB, $accountB] = $this->makeUser('mk_b', '110101199001010603', '13900000603');

        // 让乙方也有该产品的持仓，才能证明「按 product_id 查不到他人数据」而非「本来就没有」
        app(BankService::class)->wallet()->credit($userB->id, 5000000, '资金');
        app(BankService::class)->accounts()->deposit($userB->id, $accountB->id, 5000000, 2, '存入');
        app(BankService::class)->wealth()->subscribe($userB->id, $accountB->id, 1, 1000000);

        $this->actingAs($userB, 'web');
        $rows = $this->getJson('/api/user/cmspro/vbank/wealth-holdings?product_id=1')->assertOk()->json('data');

        $this->assertNotEmpty($rows, '乙方按同产品查询应有自己的持仓');
        foreach ($rows as $row) {
            $this->assertSame((int) $customerB->id, (int) $row['customer_id'], '只能看到自己的持仓');
        }

        // 甲方的持仓不得出现在乙方的结果里
        $otherIds = DB::table('app_cmspro_vbank_wealth_holdings')
            ->where('customer_id', $customerA->id)->pluck('id')->all();
        $returnedIds = array_map(fn ($r) => (int) $r['id'], $rows);
        $this->assertSame([], array_intersect($otherIds, $returnedIds), '不得返回他人持仓');
    }

    public function test_view_has_action_column_with_subscribe_and_holding(): void
    {
        $this->makeUser('mk_u2', '110101199001010604', '13900000604');
        $this->get('/user/cmspro/vbank/markets')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/markets/index.blade.php');

        $this->assertStringContainsString("title:'操作'", $view, '必须新增「操作」列');
        $this->assertStringContainsString('lay-event="subscribe"', $view, '操作列必须有申购按钮');
        $this->assertStringContainsString('lay-event="holding"', $view, '操作列必须有持仓按钮');
        // 申购走理财申购接口，且入参含 product_id
        $this->assertStringContainsString('/wealth/subscribe', $view, '申购须走理财申购接口');
        $this->assertStringContainsString('product_id', $view, '申购须带 product_id');
    }

    public function test_top_toolbar_keeps_only_fx_and_instrument(): void
    {
        $this->makeUser('mk_u3', '110101199001010605', '13900000605');
        $this->get('/user/cmspro/vbank/markets')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/markets/index.blade.php');

        // 结售汇、票据保留在顶部
        $this->assertStringContainsString('data-action="fx"', $view, '顶部应保留结售汇');
        $this->assertStringContainsString('data-action="instrument"', $view, '顶部应保留申请票据');
        // 申购与赎回移入操作列 / 持仓弹窗
        $this->assertStringNotContainsString('data-action="subscribe"', $view, '顶部申购按钮应移除');
        $this->assertStringNotContainsString('data-action="redeem"', $view, '顶部赎回按钮应移除');
    }

    public function test_holding_panel_provides_redeem(): void
    {
        $this->makeUser('mk_u4', '110101199001010606', '13900000606');
        $this->get('/user/cmspro/vbank/markets')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/markets/index.blade.php');

        $this->assertStringContainsString('/wealth/redeem', $view, '持仓弹窗须能调用赎回接口');
        $this->assertStringContainsString('holding_id', $view, '赎回须带 holding_id');
        $this->assertStringContainsString('赎回', $view, '持仓弹窗须提供赎回入口');
    }

    public function test_subscribe_end_to_end(): void
    {
        [$user, $customer, $account] = $this->makeUser('mk_e2e', '110101199001010607', '13900000607');

        app(BankService::class)->wallet()->credit($user->id, 5000000, '测试资金');
        app(BankService::class)->accounts()->deposit($user->id, $account->id, 5000000, 2, '测试存入');

        $before = (int) DB::table('app_cmspro_vbank_accounts')->where('id', $account->id)->value('available');

        $this->postJson('/api/user/cmspro/vbank/wealth/subscribe', [
            'account_id' => $account->id,
            'product_id' => 1,
            'amount' => 1000000,
        ])->assertOk()->assertJson(['code' => 0]);

        $after = (int) DB::table('app_cmspro_vbank_accounts')->where('id', $account->id)->value('available');
        $this->assertSame($before - 1000000, $after, '申购后账户可用余额应减少申购金额');

        $holding = DB::table('app_cmspro_vbank_wealth_holdings')
            ->where('customer_id', $customer->id)->where('product_id', 1)->first();
        $this->assertNotNull($holding, '申购后应生成持仓记录');
    }
}