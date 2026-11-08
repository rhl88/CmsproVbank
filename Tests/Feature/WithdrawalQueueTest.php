<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\WithdrawalQueue;
use App\Apps\CmsproVbank\Services\LedgerService;

/**
 * 烧饼银行「新银行」规则：银行现金不足时提款排队、按申请先后补付
 *
 * 同时验证修复后的复式账务：未付部分挂「应付待付提款」负债，
 * 补付时同业拆入资金并冲销该负债，全程试算平衡。
 */
class WithdrawalQueueTest extends VbankTestCase
{
    public function test_full_withdrawal_when_cash_is_sufficient(): void
    {
        $userId = 2001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $wallet = $this->bank()->wallet();
        $wallet->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 60000);

        $walletBefore = $wallet->balance($userId);
        $this->bank()->accounts()->withdraw($userId, $account->id, 60000);

        $this->assertSame($walletBefore + 60000, $wallet->balance($userId));
        $this->assertSame(0, WithdrawalQueue::count(), '现金充足不应产生排队记录');
        $this->assertSame(0, $this->bank()->ledger()->balanceOf(LedgerService::WITHDRAWAL_PAYABLE));
    }

    public function test_insufficient_cash_creates_queue_and_partial_payout(): void
    {
        $userId = 2002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $wallet = $this->bank()->wallet();
        $ledger = $this->bank()->ledger();

        $wallet->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 80000);
        $this->setCashBalance(30000); // 库存现金只够付 30000 分
        $walletBefore = $wallet->balance($userId);

        $txn = $this->bank()->accounts()->withdraw($userId, $account->id, 80000);

        $this->assertSame($walletBefore + 30000, $wallet->balance($userId), '只即时支付可用现金部分');
        $this->assertSame(0, (int) $account->fresh()->balance, '排队金额已离开账户余额，不再计息');
        $this->assertStringContainsString('提款队列', (string) $txn->fresh()->description);

        $queue = WithdrawalQueue::firstOrFail();
        $this->assertSame($customer->id, (int) $queue->customer_id);
        $this->assertSame(50000, (int) $queue->amount);
        $this->assertSame(0, (int) $queue->paid_amount);
        $this->assertSame(1, (int) $queue->status);

        $this->assertSame(0, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame(50000, $ledger->balanceOf(LedgerService::WITHDRAWAL_PAYABLE));
        $this->assertSame(0, $ledger->balanceOf(LedgerService::DEPOSITS));
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_queue_is_paid_in_application_order_and_clears_payable(): void
    {
        $userId = 2003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $wallet = $this->bank()->wallet();
        $ledger = $this->bank()->ledger();

        $wallet->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 80000);
        $this->setCashBalance(0); // 全额排队
        $walletBefore = $wallet->balance($userId);

        $this->bank()->accounts()->withdraw($userId, $account->id, 80000);
        $this->assertSame($walletBefore, $wallet->balance($userId));
        $this->assertSame(80000, $ledger->balanceOf(LedgerService::WITHDRAWAL_PAYABLE));

        $result = $this->bank()->batch()->processQueue();

        $this->assertSame(1, $result['orders']);
        $this->assertSame(80000, $result['amount']);
        $this->assertSame($walletBefore + 80000, $wallet->balance($userId));

        $queue = WithdrawalQueue::firstOrFail();
        $this->assertSame(80000, (int) $queue->paid_amount);
        $this->assertSame(3, (int) $queue->status);
        $this->assertNotNull($queue->last_pay_time);

        $this->assertSame(0, $ledger->balanceOf(LedgerService::WITHDRAWAL_PAYABLE));
        $this->assertSame(80000, $ledger->balanceOf(LedgerService::INTERBANK_BORROWING));
        $this->assertSame(0, $ledger->balanceOf(LedgerService::CASH));
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_process_queue_is_idempotent(): void
    {
        $userId = 2004;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 50000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 50000);
        $this->setCashBalance(0);
        $this->bank()->accounts()->withdraw($userId, $account->id, 50000);

        $first = $this->bank()->batch()->processQueue();
        $second = $this->bank()->batch()->processQueue();

        $this->assertSame(50000, $first['amount']);
        $this->assertSame(0, $second['amount']);
        $this->assertSame(0, $second['orders']);
        $this->assertSame(1, WithdrawalQueue::count());
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }
}
