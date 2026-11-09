<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Bank;
use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · 账户列表「所属银行」与「账户类型中文」回归
 *
 * 背景：账户列表的「类型」列直接输出 1/2/3 数字，用户看不懂；
 * 同时列表没有「所属银行」信息，无法区分账户落在哪家机构。
 *
 * 前置：accounts 表原本没有 bank_id，branch_code 恒为 0001 且与 bank_code 无对应关系，
 * 因此本次需要新增 bank_id 字段（含增量迁移与 SQL 脚本），开户时按当前银行写入。
 */
class AccountBankAndTypeTest extends VbankTestCase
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

        return $user;
    }

    public function test_accounts_table_has_bank_id_column(): void
    {
        $this->assertTrue(
            Schema::hasColumn('app_cmspro_vbank_accounts', 'bank_id'),
            'accounts 表必须新增 bank_id 字段以记录账户所属银行'
        );
    }

    public function test_new_account_inherits_current_bank(): void
    {
        $user = $this->makeUser('bank_user', '110101199001010101', '13900000101');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '开户人',
            'cert_type' => 1,
            'cert_no' => '110101199001010101',
            'phone' => '13900000101',
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);

        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        $this->assertGreaterThan(0, (int) $account->bank_id, '新开账户必须写入 bank_id');

        $official = Bank::where('bank_code', 'OFFICIAL')->first();
        $this->assertNotNull($official, '应存在官方银行');
        $this->assertSame((int) $official->id, (int) $account->bank_id, '默认应归属官方银行');
    }

    public function test_account_list_returns_bank_name_and_type_text(): void
    {
        $user = $this->makeUser('list_user', '110101199001010102', '13900000102');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '列表人',
            'cert_type' => 1,
            'cert_no' => '110101199001010102',
            'phone' => '13900000102',
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);
        app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        $response = $this->getJson('/api/user/cmspro/vbank/accounts')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);

        $row = $rows[0];
        // 列表必须返回银行名称与类型中文，否则前端只能靠映射表或显示数字
        $this->assertArrayHasKey('bank_name', $row, '列表必须返回所属银行名称');
        $this->assertArrayHasKey('account_type_text', $row, '列表必须返回账户类型中文');

        $this->assertSame('CmsPro 官方银行', $row['bank_name']);
        $this->assertSame('个人活期', $row['account_type_text']);
    }

    public function test_bank_name_falls_back_when_bank_missing(): void
    {
        $user = $this->makeUser('orphan_user', '110101199001010103', '13900000103');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '孤立人',
            'cert_type' => 1,
            'cert_no' => '110101199001010103',
            'phone' => '13900000103',
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);
        $account = app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');

        // 模拟银行记录缺失（例如机构被物理删除）
        DB::table('app_cmspro_vbank_accounts')->where('id', $account->id)->update(['bank_id' => 0]);

        $response = $this->getJson('/api/user/cmspro/vbank/accounts')
            ->assertOk()->assertJson(['code' => 0]);

        $row = $response->json('data')[0];
        // 不能因为银行缺失就整行报错或返回 null 导致列表渲染异常
        $this->assertArrayHasKey('bank_name', $row);
        $this->assertIsString($row['bank_name']);
        $this->assertSame('未分配机构', $row['bank_name'], '银行缺失时应显示明确占位文案');
    }

    public function test_bank_name_lookup_is_batched(): void
    {
        $user = $this->makeUser('batch_user', '110101199001010104', '13900000104');

        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '批量人',
            'cert_type' => 1,
            'cert_no' => '110101199001010104',
            'phone' => '13900000104',
        ]);
        app(BankService::class)->customers()->audit($customer->id, 2, 1);
        // 造多个账户，验证银行名称不是逐行查询
        for ($i = 0; $i < 3; $i++) {
            app(BankService::class)->accounts()->openAccount($customer->id, 1, 'CNY');
        }

        $bankQueries = 0;
        DB::listen(function ($query) use (&$bankQueries) {
            $sql = strtolower($query->sql);
            if (str_contains($sql, 'from `app_cmspro_vbank_banks`') && str_starts_with(trim($sql), 'select')) {
                $bankQueries++;
            }
        });

        $this->getJson('/api/user/cmspro/vbank/accounts')->assertOk();
        $this->assertLessThanOrEqual(1, $bankQueries, '银行名称必须批量查询，实际查询 ' . $bankQueries . ' 次');
    }

    public function test_view_shows_bank_column_and_type_text(): void
    {
        $user = $this->makeUser('view2_user', '110101199001010105', '13900000105');
        $this->get('/user/cmspro/vbank/accounts')->assertOk();

        $view = (string) file_get_contents(__DIR__ . '/../../Views/User/accounts/index.blade.php');

        $this->assertStringContainsString('所属银行', $view, '必须新增「所属银行」列');
        $this->assertStringContainsString('bank_name', $view, '所属银行列必须使用 bank_name');
        $this->assertStringContainsString('account_type_text', $view, '类型列必须使用中文描述而非数字');
    }
}