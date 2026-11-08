<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\ReportSnapshot;
use App\Apps\CmsproVbank\Services\LedgerService;

/**
 * 财务报表测试：账表一致、损益、监管指标、快照
 */
class ReportTest extends VbankTestCase
{
    public function test_balance_sheet_balances_after_capital_injection(): void
    {
        $sheet = $this->bank()->reports()->balanceSheet();
        $capital = $this->bank()->settings()->intVal('bank_capital');

        $this->assertSame($capital, $sheet['assets']);
        $this->assertSame($capital, $sheet['equity']);
        $this->assertSame(0, $sheet['liabilities']);
        $this->assertTrue($sheet['balanced']);
        $this->assertSame(12, count($sheet['items']));
    }

    public function test_balance_sheet_stays_balanced_after_deposit_and_interest(): void
    {
        $userId = 7001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 1000000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 365000);
        $this->bank()->interest()->setRate('2026-08-01', 2.0);
        $this->bank()->interest()->accrueDaily('2026-08-01');
        $this->bank()->interest()->settleMonth('2026-08');

        $sheet = $this->bank()->reports()->balanceSheet();
        $this->assertTrue($sheet['balanced'], '资产 = 负债 + 权益 + 本期损益');
        $this->assertSame($sheet['assets'], $sheet['liabilities_and_equity']);
        $this->assertSame(-20, $sheet['profit'], '利息支出 20 分形成当期亏损');
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_income_statement_reflects_interest_expense(): void
    {
        $userId = 7002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 1000000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 365000);
        $this->bank()->interest()->setRate('2026-09-01', 2.0);
        $this->bank()->interest()->accrueDaily('2026-09-01');
        $this->bank()->interest()->settleMonth('2026-09');

        $income = $this->bank()->reports()->income();
        $this->assertSame(0, $income['income']);
        $this->assertSame(20, $income['expense']);
        $this->assertSame(-20, $income['net_profit']);
        $this->assertSame(20, $this->bank()->ledger()->balanceOf(LedgerService::INTEREST_EXPENSE));
    }

    public function test_indicators_compute_regulatory_ratios(): void
    {
        $userId = 7003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 100000);

        $indicators = $this->bank()->reports()->indicators();
        $this->assertSame(100000, $indicators['deposits']);
        $this->assertSame(0, $indicators['loans']);
        $this->assertSame(0.0, $indicators['loan_to_deposit']);
        $this->assertGreaterThan(0, $indicators['liquidity_ratio']);
        $this->assertSame(0, $indicators['insurance_fund']);
    }

    public function test_snapshot_persists_three_reports(): void
    {
        $reports = $this->bank()->reports()->snapshot('2026-10-31');

        $this->assertCount(3, $reports);
        $this->assertSame(3, ReportSnapshot::where('report_date', '2026-10-31')->count());
        $this->assertSame([1, 2, 3], ReportSnapshot::orderBy('id')->pluck('report_type')->map(fn ($v) => (int) $v)->all());
        $this->assertIsArray(json_decode((string) ReportSnapshot::first()->content, true));
    }

    public function test_snapshots_are_paginated(): void
    {
        $this->bank()->reports()->snapshot('2026-11-01');
        $this->bank()->reports()->snapshot('2026-11-02');

        $result = $this->bank()->reports()->snapshots(['per_page' => 3]);
        $this->assertSame(6, $result['items']['total']);
        $this->assertCount(3, $result['items']['data']);
    }
}
