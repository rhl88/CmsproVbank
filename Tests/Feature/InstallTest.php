<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Install;
use App\Apps\CmsproVbank\Models\Currency;
use App\Apps\CmsproVbank\Models\DepositProduct;
use App\Apps\CmsproVbank\Models\LedgerAccount;
use App\Apps\CmsproVbank\Services\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 安装 / 种子数据 / 幂等性测试
 */
class InstallTest extends VbankTestCase
{
    public function test_install_creates_all_business_tables_with_app_prefix(): void
    {
        $expected = [
            'customers', 'wallets', 'accounts', 'currencies', 'exchange_rates',
            'ledger_accounts', 'ledger_vouchers', 'ledger_entries', 'transactions', 'transfers',
            'deposit_products', 'deposits', 'interest_rates', 'interest_accruals',
            'withdrawal_queues', 'insurance_fund',
            'cards', 'credit_bills', 'installments',
            'loan_products', 'loans', 'loan_repayments',
            'wealth_products', 'wealth_holdings', 'wealth_orders', 'fx_orders', 'trade_instruments',
            'risk_events', 'audit_logs', 'clearing_batches',
            'batch_runs', 'report_snapshots',
        ];

        foreach ($expected as $table) {
            $this->assertTrue(
                Schema::hasTable('app_cmspro_vbank_' . $table),
                '缺少应用表 app_cmspro_vbank_' . $table
            );
        }
        $this->assertCount(32, $expected);
    }

    public function test_batch_runs_has_summary_column(): void
    {
        $this->assertTrue(Schema::hasColumn('app_cmspro_vbank_batch_runs', 'summary'));
    }

    public function test_install_seeds_chart_of_accounts_and_capital(): void
    {
        $this->assertSame(12, LedgerAccount::count(), '10 个原有科目 + 应付待付提款 + 同业拆入');

        foreach ([
            LedgerService::CASH, LedgerService::DUE_FROM_BANK, LedgerService::LOANS,
            LedgerService::DEPOSITS, LedgerService::INTEREST_PAYABLE,
            LedgerService::WITHDRAWAL_PAYABLE, LedgerService::INTERBANK_BORROWING,
            LedgerService::CAPITAL, LedgerService::INTEREST_INCOME, LedgerService::FEE_INCOME,
            LedgerService::INTEREST_EXPENSE, LedgerService::FEE_EXPENSE,
        ] as $code) {
            $this->assertTrue(LedgerAccount::where('code', $code)->exists(), '缺少会计科目 ' . $code);
        }

        $capital = $this->bank()->settings()->intVal('bank_capital');
        $this->assertSame($capital, $this->bank()->ledger()->balanceOf(LedgerService::CAPITAL));
        $this->assertSame($capital, $this->bank()->ledger()->balanceOf(LedgerService::CASH));
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_install_seeds_currencies_products_and_daily_rate(): void
    {
        $this->assertSame(5, Currency::count());
        $this->assertTrue(Currency::where('code', 'CNY')->where('is_base', 1)->exists());
        $this->assertGreaterThanOrEqual(5, DepositProduct::count());
        $this->assertTrue(DB::table('app_cmspro_vbank_interest_rates')->exists());
        $this->assertTrue(DB::table('app_cmspro_vbank_exchange_rates')->exists());
        $this->assertTrue(DB::table('app_cmspro_vbank_loan_products')->exists());
        $this->assertTrue(DB::table('app_cmspro_vbank_wealth_products')->exists());
    }

    public function test_install_is_idempotent(): void
    {
        (new Install())->install();
        (new Install())->install();

        $this->assertSame(12, LedgerAccount::count());
        $this->assertSame(5, Currency::count());
        $capital = $this->bank()->settings()->intVal('bank_capital');
        $this->assertSame($capital, $this->bank()->ledger()->balanceOf(LedgerService::CAPITAL), '实收资本不得重复注入');
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_install_syncs_config_items_without_losing_user_value(): void
    {
        $code = 'app_cmspro_vbank_demand_annual_rate';
        $this->assertTrue(DB::table('config_items')->where('code', $code)->exists());

        DB::table('config_items')->where('code', $code)->update(['value' => '2.75']);
        (new Install())->install();

        $this->assertSame('2.75', DB::table('config_items')->where('code', $code)->value('value'));
    }
}
