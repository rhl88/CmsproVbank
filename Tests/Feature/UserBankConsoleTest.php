<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Bank;
use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 银行经营面板 + 开户银行归属回归
 *
 * 背景：
 * 1. 用户开设并通过审批的银行，原先只能「维护资料」，看不到自己银行的经营情况；
 * 2. accounts 已有 bank_id，但开户流程没传银行，导致 50 个账户全挂在官方银行，
 *    用户开设的银行永远是零业务。
 *
 * 本次要求：
 * - 银行所有者可查看本行经营面板（客户数/账户数/存款/贷款/今日交易 + 本行客户账户列表）；
 * - 非所有者不得查看他人银行面板；
 * - 开户时可指定已通过审批的银行，账户 bank_id 写入该行。
 */
class UserBankConsoleTest extends VbankTestCase
{
    private function makeUser(string $username, string $certNo, string $phone): User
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

        return $user;
    }

    /**
     * 造一家「已通过审批、营业中」的用户银行，返回 [owner, bank]
     */
    private function makeApprovedBank(string $username, string $code, string $name, string $certNo, string $phone): array
    {
        $owner = $this->makeUser($username, $certNo, $phone);

        $application = app(BankService::class)->banks()->submit($owner->id, [
            'bank_code' => $code,
            'bank_name' => $name,
            'short_name' => mb_substr($name, 0, 4),
            'capital' => 100000000,
            'contact_name' => '负责人',
            'contact_phone' => $phone,
            'intro' => '测试银行',
        ]);
        $this->assertSame((int) $owner->id, (int) $application->user_id, '申请必须归属本次创建的用户');
        $bank = app(BankService::class)->banks()->approve($application->id, 1, '准予设立');

        return [$owner, $bank];
    }

    public function test_owner_can_view_bank_console(): void
    {
        [$owner, $bank] = $this->makeApprovedBank('bc_owner', 'BCTEST1', '经营面板测试银行', '110101199001010701', '13900000701');

        $response = $this->getJson('/api/user/cmspro/vbank/banks/' . $bank->id . '/console')
            ->assertOk()->assertJson(['code' => 0]);

        $data = $response->json('data');
        $this->assertIsArray($data);

        // 机构基础信息
        $this->assertSame($bank->id, $data['bank']['id']);
        $this->assertSame('BCTEST1', $data['bank']['bank_code']);

        // 经营统计必须齐全
        foreach (['customers', 'accounts', 'deposit_balance', 'loan_balance', 'today_transactions'] as $key) {
            $this->assertArrayHasKey($key, $data['stats'], '经营面板必须包含统计项 ' . $key);
        }

        // 本行客户与账户列表
        $this->assertArrayHasKey('customers', $data);
        $this->assertArrayHasKey('accounts', $data);
        $this->assertIsArray($data['customers']);
        $this->assertIsArray($data['accounts']);
    }

    public function test_non_owner_cannot_view_bank_console(): void
    {
        [, $bank] = $this->makeApprovedBank('bc_owner2', 'BCTEST2', '他人银行测试', '110101199001010702', '13900000702');
        $other = $this->makeUser('bc_other', '110101199001010703', '13900000703');

        $this->actingAs($other, 'web');
        $response = $this->getJson('/api/user/cmspro/vbank/banks/' . $bank->id . '/console');

        // 路由必须真实存在：404 说明接口没实现，不能算「拒绝通过」
        $this->assertNotSame(404, $response->status(), '经营面板接口必须存在（不能是 404）');

        $body = json_decode($response->getContent(), true);
        $this->assertIsArray($body);
        $this->assertNotSame(0, $body['code'] ?? 0, '非所有者查看他人银行面板必须被拒绝');

        $data = $body['data'] ?? null;
        $this->assertTrue(
            empty($data) || ! isset($data['bank']),
            '不得返回他人银行的经营数据'
        );
    }

    public function test_console_stats_reflect_only_own_bank_accounts(): void
    {
        [$owner, $bank] = $this->makeApprovedBank('bc_owner3', 'BCTEST3', '统计隔离银行', '110101199001010704', '13900000704');

        // 在该银行下开一个账户并存入金额
        $customer = app(BankService::class)->customers()->getOrCreate($owner->id, [
            'customer_type' => 1, 'real_name' => '本人', 'cert_type' => 1,
            'cert_no' => '110101199001010704', 'phone' => '13900000704',
        ]);
        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');
        DB::table('app_cmspro_vbank_accounts')->where('id', $account->id)->update(['bank_id' => $bank->id]);

        app(BankService::class)->wallet()->credit($owner->id, 2000000, '资金');
        app(BankService::class)->accounts()->deposit($owner->id, $account->id, 2000000, 2, '存入');

        $data = $this->getJson('/api/user/cmspro/vbank/banks/' . $bank->id . '/console')
            ->assertOk()->json('data');

        $this->assertSame(1, (int) $data['stats']['accounts'], '账户数应只统计本行账户');
        $this->assertSame(2000000, (int) $data['stats']['deposit_balance'], '存款余额应为本行账户余额合计');
        // 列表里的账户也必须都属于本行
        foreach ($data['accounts'] as $row) {
            $this->assertSame((int) $bank->id, (int) $row['bank_id'], '面板账户列表只能包含本行账户');
        }
    }

    public function test_open_account_can_target_approved_bank(): void
    {
        [$owner, $bank] = $this->makeApprovedBank('bc_owner4', 'BCTEST4', '开户归属银行', '110101199001010705', '13900000705');

        $response = $this->postJson('/api/user/cmspro/vbank/accounts', [
            'customer_type' => 1,
            'real_name' => '开户人',
            'cert_type' => 1,
            'cert_no' => '110101199001010705',
            'phone' => '13900000705',
            'bank_id' => $bank->id,
        ])->assertOk()->assertJson(['code' => 0]);

        $customer = app(BankService::class)->customers()->findByUser($owner->id);
        $account = DB::table('app_cmspro_vbank_accounts')->where('customer_id', $customer->id)->first();

        $this->assertNotNull($account, '开户后应生成账户');
        // 前置条件：银行所有者与开户用户一致，且已营业
        $this->assertSame((int) $owner->id, (int) $bank->owner_user_id);
        $this->assertSame(2, (int) $bank->status);
        $this->assertSame((int) $bank->id, (int) $account->bank_id, '账户应归属到指定银行');
    }

    public function test_open_account_falls_back_to_official_when_bank_not_owned(): void
    {
        [, $bank] = $this->makeApprovedBank('bc_owner5', 'BCTEST5', '他人银行', '110101199001010706', '13900000706');
        $intruder = $this->makeUser('bc_intruder', '110101199001010707', '13900000707');

        // 用别人的银行 id 开户：不能把账户挂到他人银行，应回退官方银行
        $this->postJson('/api/user/cmspro/vbank/accounts', [
            'customer_type' => 1,
            'real_name' => '越权者',
            'cert_type' => 1,
            'cert_no' => '110101199001010707',
            'phone' => '13900000707',
            'bank_id' => $bank->id,
        ])->assertOk();

        $customer = app(BankService::class)->customers()->findByUser($intruder->id);
        $account = DB::table('app_cmspro_vbank_accounts')->where('customer_id', $customer->id)->first();

        $this->assertNotNull($account);
        $this->assertNotSame((int) $bank->id, (int) $account->bank_id, '不得把账户挂到他人银行');
        $official = Bank::where('bank_code', 'OFFICIAL')->value('id');
        $this->assertSame((int) $official, (int) $account->bank_id, '应回退到官方银行');
    }

    public function test_view_has_console_entry_and_bank_select(): void
    {
        $this->makeUser('bc_view', '110101199001010708', '13900000708');
        $this->get('/user/cmspro/vbank/banks')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/banks/index.blade.php');

        $this->assertStringContainsString('经营面板', $view, '银行卡片必须有「经营面板」入口');
        $this->assertStringContainsString('/console', $view, '必须调用经营面板接口');
    }
}