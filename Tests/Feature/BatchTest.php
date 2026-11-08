<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\BatchRun;
use App\Apps\CmsproVbank\Models\ClearingBatch;
use App\Apps\CmsproVbank\Models\InsuranceFund;
use App\Apps\CmsproVbank\Models\ReportSnapshot;
use App\Apps\CmsproVbank\Services\BankException;
use Illuminate\Support\Facades\DB;

/**
 * 日终批处理测试：执行留痕（含 summary 字段）、失败留痕、开关、月结、保障基金一次性处置
 */
class BatchTest extends VbankTestCase
{
    public function test_daily_batch_writes_summary_and_marks_success(): void
    {
        $batch = $this->bank()->batch()->run(1, '2026-06-01', 1);

        $this->assertSame(2, (int) $batch->status);
        $this->assertSame(1, (int) $batch->run_type);
        $this->assertNotNull($batch->finished_at);
        $this->assertNotEmpty($batch->summary, 'summary 字段必须落库');

        $summary = json_decode((string) $batch->summary, true);
        $this->assertIsArray($summary);
        $this->assertArrayHasKey('accrued_accounts', $summary);
        $this->assertArrayHasKey('rate', $summary);
        $this->assertArrayHasKey('cleared', $summary);

        $fresh = BatchRun::findOrFail($batch->id);
        $this->assertSame((string) $batch->summary, (string) $fresh->summary);
        $this->assertSame(1, ClearingBatch::where('batch_date', '2026-06-01')->count());
        $this->assertTrue(DB::table('app_cmspro_vbank_audit_logs')->where('module', 'batch')->exists());
    }

    public function test_unknown_batch_type_records_failure_and_error_summary(): void
    {
        try {
            $this->bank()->batch()->run(99, '2026-06-02');
            $this->fail('未知批处理类型应抛异常');
        } catch (BankException $e) {
            $this->assertStringContainsString('未知的批处理类型', $e->getMessage());
        }

        $failed = BatchRun::where('run_type', 99)->firstOrFail();
        $this->assertSame(3, (int) $failed->status);
        $this->assertStringContainsString('未知的批处理类型', (string) $failed->summary);
        $this->assertNotNull($failed->finished_at);
    }

    public function test_disabled_batch_is_rejected_without_creating_run(): void
    {
        $this->bank()->settings()->save(['batch_enabled' => '0']);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('日终批处理已在后台关闭');
        try {
            $this->bank()->batch()->run(1, '2026-06-03');
        } finally {
            $this->assertSame(0, BatchRun::count());
        }
    }

    public function test_monthly_batch_creates_report_snapshots(): void
    {
        $batch = $this->bank()->batch()->run(2, '2026-06-30');

        $this->assertSame(2, (int) $batch->status);
        $this->assertSame(3, ReportSnapshot::where('report_date', '2026-06-30')->count());
        $summary = json_decode((string) $batch->summary, true);
        $this->assertSame('2026-06', $summary['month']);
        $this->assertSame(3, $summary['reports']);
    }

    public function test_queue_batch_pays_pending_withdrawals(): void
    {
        $userId = 6001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 60000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 60000);
        $this->setCashBalance(0);
        $this->bank()->accounts()->withdraw($userId, $account->id, 60000);

        $batch = $this->bank()->batch()->run(5, '2026-06-04');
        $summary = json_decode((string) $batch->summary, true);

        $this->assertSame(2, (int) $batch->status);
        $this->assertSame(1, $summary['orders']);
        $this->assertSame(60000, $summary['amount']);
        $this->assertSame(60000, $this->bank()->wallet()->balance($userId));
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_insurance_fund_seeding_and_one_time_disposal(): void
    {
        $userId = 6002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 200000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 100000);

        $batch = $this->bank()->batch();
        $batch->seedFund(500000, 1);
        $this->assertSame(500000, $batch->fundBalance());
        $this->assertSame(500000, $this->bank()->reports()->indicators()['insurance_fund']);

        $result = $batch->disposeInsuranceFund();
        $this->assertSame(500000, $result['fund']);
        $this->assertSame(1, $result['claimants']);
        $this->assertGreaterThan(0, $result['paid']);
        $this->assertTrue(InsuranceFund::where('disposed', 1)->exists());
        $this->assertSame(
            500000 - $result['paid'],
            $this->bank()->reports()->indicators()['insurance_fund'],
            '基金指标应等于实缴减赔付，不能把赔付额当成余额累加'
        );
        $this->assertSame($this->bank()->batch()->fundBalance(), $this->bank()->reports()->indicators()['insurance_fund']);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('只做一次');
        $batch->disposeInsuranceFund();
    }

    public function test_year_end_clears_deposits_back_to_wallet(): void
    {
        $userId = 6003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 100000);
        $walletBefore = $this->bank()->wallet()->balance($userId);

        $result = $this->bank()->batch()->clearDeposits('2026-12-31');

        $this->assertSame(1, $result['accounts']);
        $this->assertSame(100000, $result['amount']);
        $this->assertSame($walletBefore + 100000, $this->bank()->wallet()->balance($userId));
        $this->assertSame(0, (int) $account->fresh()->balance);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_runs_returns_paginated_history(): void
    {
        $this->bank()->batch()->run(1, '2026-07-01');
        $this->bank()->batch()->run(1, '2026-07-02');

        $result = $this->bank()->batch()->runs(['run_type' => 1, 'per_page' => 1]);
        $this->assertSame(2, $result['items']['total']);
        $this->assertCount(1, $result['items']['data']);
    }
}
