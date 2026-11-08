<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\LedgerAccount;
use App\Apps\CmsproVbank\Models\LedgerEntry;
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\LedgerService;

/**
 * 复式总账内核测试：借贷平衡、余额方向、红字冲正、试算平衡
 */
class LedgerTest extends VbankTestCase
{
    public function test_post_creates_balanced_voucher_and_entries(): void
    {
        $ledger = $this->bank()->ledger();
        $voucher = $ledger->post('test', [
            ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => 50000],
            ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 50000],
        ], '测试凭证');

        $this->assertSame(50000, (int) $voucher->total_debit);
        $this->assertSame(50000, (int) $voucher->total_credit);
        $this->assertSame(2, LedgerEntry::where('voucher_id', $voucher->id)->count());
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_post_rejects_unbalanced_voucher(): void
    {
        $this->expectException(BankException::class);
        $this->expectExceptionMessage('借贷不平衡');

        $this->bank()->ledger()->post('test', [
            ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => 50000],
            ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 49999],
        ], '不平衡凭证');
    }

    public function test_post_rejects_non_positive_amount_and_invalid_direction(): void
    {
        $ledger = $this->bank()->ledger();

        try {
            $ledger->post('test', [
                ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => 0],
                ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 0],
            ], '零金额');
            $this->fail('零金额分录应被拒绝');
        } catch (BankException $e) {
            $this->assertStringContainsString('必须大于 0', $e->getMessage());
        }

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('分录方向非法');
        $ledger->post('test', [
            ['code' => LedgerService::CASH, 'direction' => 9, 'amount' => 100],
            ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 100],
        ], '非法方向');
    }

    public function test_balance_moves_by_account_direction(): void
    {
        $ledger = $this->bank()->ledger();
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);
        $depositsBefore = $ledger->balanceOf(LedgerService::DEPOSITS);

        $ledger->post('deposit', [
            ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => 20000],
            ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => 20000],
        ], '客户存入');

        // 资产借增、负债贷增：两者余额都增加
        $this->assertSame($cashBefore + 20000, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame($depositsBefore + 20000, $ledger->balanceOf(LedgerService::DEPOSITS));
    }

    public function test_reverse_restores_balances_and_marks_original_voucher(): void
    {
        $ledger = $this->bank()->ledger();
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);
        $capitalBefore = $ledger->balanceOf(LedgerService::CAPITAL);

        $voucher = $ledger->post('test', [
            ['code' => LedgerService::CASH, 'direction' => 1, 'amount' => 8000],
            ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 8000],
        ], '待冲正凭证');

        $reverse = $ledger->reverse($voucher->id, 1);
        $this->assertSame('reverse', $reverse->voucher_type);
        $this->assertSame(2, (int) $voucher->fresh()->status);
        $this->assertSame($cashBefore, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame($capitalBefore, $ledger->balanceOf(LedgerService::CAPITAL));
        $this->assertTrue($ledger->trialBalance()['balanced']);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('已冲正');
        $ledger->reverse($voucher->id);
    }

    public function test_ensure_accounts_is_idempotent(): void
    {
        $this->bank()->ledger()->ensureAccounts();
        $this->bank()->ledger()->ensureAccounts();
        $this->assertSame(12, LedgerAccount::count());
    }

    public function test_capitalize_runs_only_once(): void
    {
        $ledger = $this->bank()->ledger();
        $before = $ledger->balanceOf(LedgerService::CAPITAL);
        $ledger->capitalize(999999);
        $this->assertSame($before, $ledger->balanceOf(LedgerService::CAPITAL));
    }
}
