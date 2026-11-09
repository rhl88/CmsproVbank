<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Customer;
use App\Apps\CmsproVbank\Services\BankService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 开设申请「申请人」列展示回归
 *
 * 背景：申请列表原先把 user_id 数字直接当「申请人」显示，管理员无法识别是谁提交的。
 * 现在要求：单元格显示用户名（username），鼠标悬停显示昵称（nickname）。
 *
 * 因此服务层必须把用户信息随申请一起返回，否则前端要么再发一轮请求（N+1），
 * 要么只能显示 ID。
 */
class BankApplicationApplicantTest extends VbankTestCase
{
    /**
     * 提交一条开设申请，返回申请记录
     */
    private function submitApplication(User $user, string $bankCode, string $bankName): object
    {
        $customer = app(BankService::class)->customers()->getOrCreate($user->id, [
            'customer_type' => 1,
            'real_name' => '申请人' . $user->id,
            'cert_type' => 1,
            'cert_no' => '1101011990010' . str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
            'phone' => '139' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
        ]);

        app(BankService::class)->customers()->audit($customer->id, 2, 1);

        return app(BankService::class)->banks()->submit($user->id, [
            'bank_code' => $bankCode,
            'bank_name' => $bankName,
            'short_name' => mb_substr($bankName, 0, 4),
            'capital' => 100000000,
            'contact_name' => '联系人',
            'contact_phone' => '13900000000',
            'intro' => '测试申请',
        ]);
    }

    public function test_application_list_returns_username_and_nickname(): void
    {
        $this->actingAdmin();

        $user = User::create([
            'username' => 'applicant_a',
            'nickname' => '申请人甲',
            'password' => bcrypt('secret123'),
            'status' => 1,
        ]);

        $this->submitApplication($user, 'TESTBANK1', '测试银行一号');

        $response = $this->getJson('/api/admin/cmspro/vbank/bank-applications')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows, '申请列表应有数据');

        $row = collect($rows)->firstWhere('bank_code', 'TESTBANK1');
        $this->assertNotNull($row, '应能找到刚提交的申请');

        $this->assertArrayHasKey('username', $row, '申请列表必须返回 username');
        $this->assertArrayHasKey('nickname', $row, '申请列表必须返回 nickname');
        $this->assertSame('applicant_a', $row['username']);
        $this->assertSame('申请人甲', $row['nickname']);
        // 原有 user_id 必须保留，避免破坏其它调用方
        $this->assertSame($user->id, $row['user_id']);
    }

    public function test_nickname_falls_back_to_null_when_user_has_none(): void
    {
        $this->actingAdmin();

        $user = User::create([
            'username' => 'applicant_b',
            'nickname' => null,
            'password' => bcrypt('secret123'),
            'status' => 1,
        ]);

        $this->submitApplication($user, 'TESTBANK2', '测试银行二号');

        $response = $this->getJson('/api/admin/cmspro/vbank/bank-applications')
            ->assertOk()->assertJson(['code' => 0]);

        $rows = $response->json('data');
        $row = collect($rows)->firstWhere('bank_code', 'TESTBANK2');

        $this->assertNotNull($row);
        $this->assertSame('applicant_b', $row['username']);
        // 昵称为空时返回 null 或空串，前端据此决定 title 是否输出
        $this->assertTrue(
            $row['nickname'] === null || $row['nickname'] === '',
            '昵称为空时应返回 null 或空串，便于前端判断'
        );
    }

    public function test_applicant_lookup_does_not_trigger_n_plus_one(): void
    {
        $this->actingAdmin();

        // 造 3 条申请，统计用户表查询次数，确认是批量取而非逐行查询
        for ($i = 1; $i <= 3; $i++) {
            $user = User::create([
                'username' => 'bulk_user_' . $i,
                'nickname' => '批量用户' . $i,
                'password' => bcrypt('secret123'),
                'status' => 1,
            ]);
            $this->submitApplication($user, 'BULKBANK' . $i, '批量测试银行' . $i);
        }

        $userQueries = 0;
        DB::listen(function ($query) use (&$userQueries) {
            $sql = strtolower($query->sql);
            // 只统计对 users 表的 select，且排除 paginate 的 count
            if (str_contains($sql, 'from `users`') && str_starts_with(trim($sql), 'select')) {
                $userQueries++;
            }
        });

        $response = $this->getJson('/api/admin/cmspro/vbank/bank-applications')
            ->assertOk()->assertJson(['code' => 0]);

        $this->assertLessThanOrEqual(
            1,
            $userQueries,
            '申请人信息必须批量查询（1 次），不得逐行查询用户表，实际查询 ' . $userQueries . ' 次'
        );
    }

    public function test_view_renders_username_with_nickname_title(): void
    {
        $this->actingAdmin();
        $this->get('/admin/cmspro/vbank/bank-applications')->assertOk();

        // 前端为 Layui 动态渲染，PHP 测试无法执行 JS；用源码回归锁住列定义
        $view = (string) file_get_contents(__DIR__ . '/../../Views/Admin/banks/applications.blade.php');

        $this->assertStringContainsString('username', $view, '申请人列必须展示 username');
        $this->assertStringContainsString('nickname', $view, '申请人列必须使用 nickname 作为悬停提示');
        $this->assertStringContainsString('title=', $view, '必须输出悬停属性');
    }
}