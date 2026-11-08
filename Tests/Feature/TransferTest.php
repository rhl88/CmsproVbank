<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\ClearingBatch;
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\LedgerService;

/**
 * 支付结算测试：行内转账、跨行清算、手续费、整笔冲正与账表一致
 */
class TransferTest extends VbankTestCase
{
    /**
     * @return array{0:int,1:\App\Apps\CmsproVbank\Models\Account,2:\App\Apps\CmsproVbank\Models\Account}
     */
    private function twoFundedAccounts(): array
    {
        $userA = 5001;
        $userB = 5002;
        $customerA = $this->createCustomer($userA);
        $customerB = $this->createCustomer($userB);
        $accountA = $this->demandAccount($customerA->id);
        $accountB = $this->demandAccount($customerB->id);

        $this->bank()->wallet()->credit($userA, 200000, '测试充值');
        $this->bank()->wallet()->credit($userB, 200000, '测试充值');
        $this->bank()->accounts()->deposit($userA, $accountA->id, 100000);
        $this->bank()->accounts()->deposit($userB, $accountB->id, 100000);

        return [$userA, $accountA, $accountB];
    }

    public function test_internal_transfer_moves_balances_and_keeps_ledger_balanced(): void
    {
        [$userA, $accountA, $accountB] = $this->twoFundedAccounts();
        $ledger = $this->bank()->ledger();
        $depositsBefore = $ledger->balanceOf(LedgerService::DEPOSITS);
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);

        $transfer = $this->bank()->transfers()->transfer($userA, $accountA->id, $accountB->account_no, 30000, '测试转账');

        $this->assertSame(70000, (int) $accountA->fresh()->balance);
        $this->assertSame(130000, (int) $accountB->fresh()->balance);
        $this->assertSame(0, (int) $transfer->fee);
        $this->assertSame(2, (int) $transfer->status);
        $this->assertSame($depositsBefore, $ledger->balanceOf(LedgerService::DEPOSITS), '行内转账只改变存款负债内部结构');
        $this->assertSame($cashBefore, $ledger->balanceOf(LedgerService::CASH), '行内转账不产生现金流动');
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_transfer_rejects_unknown_or_same_account(): void
    {
        [$userA, $accountA] = $this->twoFundedAccounts();

        try {
            $this->bank()->transfers()->transfer($userA, $accountA->id, 'NOT-EXIST', 1000);
            $this->fail('行内收款账户不存在应被拒绝');
        } catch (BankException $e) {
            $this->assertStringContainsString('收款账户', $e->getMessage());
        }

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('同一账户');
        $this->bank()->transfers()->transfer($userA, $accountA->id, $accountA->account_no, 1000);
    }

    public function test_transfer_rejects_insufficient_balance(): void
    {
        [$userA, $accountA, $accountB] = $this->twoFundedAccounts();

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('可用余额不足');
        $this->bank()->transfers()->transfer($userA, $accountA->id, $accountB->account_no, 999999);
    }

    public function test_cross_bank_transfer_charges_fee_and_creates_clearing_batch(): void
    {
        [$userA, $accountA] = $this->twoFundedAccounts();
        $ledger = $this->bank()->ledger();
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);

        $transfer = $this->bank()->transfers()->transfer(
            $userA, $accountA->id, 'EXTERNAL-001', 30000, '跨境汇款', 'TESTBANK'
        );

        $this->assertSame(30, (int) $transfer->fee, '30000 × 1‰ = 30 分');
        $this->assertSame(69970, (int) $accountA->fresh()->balance);
        $this->assertSame($cashBefore - 30000, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame(30, $ledger->balanceOf(LedgerService::FEE_INCOME));
        $this->assertSame(1, ClearingBatch::count());
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_reverse_of_internal_transfer_restores_balances_without_cash_movement(): void
    {
        [$userA, $accountA, $accountB] = $this->twoFundedAccounts();
        $ledger = $this->bank()->ledger();
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);
        $transfer = $this->bank()->transfers()->transfer($userA, $accountA->id, $accountB->account_no, 30000);

        $reversed = $this->bank()->transfers()->reverse($transfer->id, 1);

        $this->assertSame(4, (int) $reversed->status);
        $this->assertSame(100000, (int) $accountA->fresh()->balance);
        $this->assertSame(100000, (int) $accountB->fresh()->balance);
        $this->assertSame($cashBefore, $ledger->balanceOf(LedgerService::CASH), '行内冲正不得虚增现金');
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_reverse_of_cross_bank_transfer_refunds_cash_and_fee(): void
    {
        [$userA, $accountA] = $this->twoFundedAccounts();
        $ledger = $this->bank()->ledger();
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);
        $transfer = $this->bank()->transfers()->transfer(
            $userA, $accountA->id, 'EXTERNAL-001', 30000, '', 'TESTBANK'
        );

        $this->bank()->transfers()->reverse($transfer->id, 1);

        $this->assertSame(100000, (int) $accountA->fresh()->balance);
        $this->assertSame($cashBefore, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame(0, $ledger->balanceOf(LedgerService::FEE_INCOME));
        $this->assertTrue($ledger->trialBalance()['balanced']);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('已冲正');
        $this->bank()->transfers()->reverse($transfer->id);
    }
}
