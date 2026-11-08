<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\RiskEvent;
use App\Apps\CmsproVbank\Models\Transaction;
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\LedgerService;

/**
 * 客户开户、KYC、钱包 ⇄ 活期存取、风控限额与数据隔离测试
 */
class AccountFlowTest extends VbankTestCase
{
    public function test_open_customer_creates_one_demand_account_and_is_idempotent(): void
    {
        $customer = $this->createCustomer(1001);
        $this->assertSame(2, (int) $customer->kyc_status, '带证件号开户视为 KYC 通过');
        $this->assertSame(1, Account::where('customer_id', $customer->id)->count());

        $again = $this->createCustomer(1001);
        $this->assertSame($customer->id, $again->id);
        $this->assertSame(1, Account::where('customer_id', $customer->id)->count());
    }

    public function test_deposit_moves_money_from_wallet_to_demand_account(): void
    {
        $userId = 1002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $wallet = $this->bank()->wallet();
        $ledger = $this->bank()->ledger();

        $wallet->credit($userId, 200000, '测试充值');
        $cashBefore = $ledger->balanceOf(LedgerService::CASH);
        $depositsBefore = $ledger->balanceOf(LedgerService::DEPOSITS);

        $txn = $this->bank()->accounts()->deposit($userId, $account->id, 80000);

        $this->assertSame(120000, $wallet->balance($userId));
        $this->assertSame(80000, (int) $account->fresh()->balance);
        $this->assertSame(80000, (int) $account->fresh()->available);
        $this->assertSame(80000, (int) $account->fresh()->daily_turnover);
        $this->assertSame(1, (int) $txn->direction);
        $this->assertSame(80000, (int) $txn->balance_after);
        $this->assertSame(1, Transaction::where('account_id', $account->id)->count());

        // 银行账：库存现金资产增加、吸收存款负债增加
        $this->assertSame($cashBefore + 80000, $ledger->balanceOf(LedgerService::CASH));
        $this->assertSame($depositsBefore + 80000, $ledger->balanceOf(LedgerService::DEPOSITS));
        $this->assertTrue($ledger->trialBalance()['balanced']);
    }

    public function test_withdraw_moves_money_back_to_wallet(): void
    {
        $userId = 1003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $wallet = $this->bank()->wallet();
        $wallet->credit($userId, 200000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 150000);

        $txn = $this->bank()->accounts()->withdraw($userId, $account->id, 60000);

        $this->assertSame(110000, $wallet->balance($userId));
        $this->assertSame(90000, (int) $account->fresh()->balance);
        $this->assertSame(2, (int) $txn->direction);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_deposit_rejects_insufficient_wallet_balance(): void
    {
        $userId = 1004;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('钱包余额不足');
        $this->bank()->accounts()->deposit($userId, $account->id, 100);
    }

    public function test_withdraw_rejects_insufficient_available_balance(): void
    {
        $userId = 1005;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 10000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 10000);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('账户可用余额不足');
        $this->bank()->accounts()->withdraw($userId, $account->id, 10001);
    }

    public function test_non_kyc_customer_cannot_transact(): void
    {
        $userId = 1006;
        $customer = $this->createCustomer($userId, ['cert_no' => '']);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 10000, '测试充值');
        $this->assertSame(1, (int) $customer->kyc_status);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('KYC');
        $this->bank()->accounts()->deposit($userId, $account->id, 1000);
    }

    public function test_kyc_audit_unlocks_customer(): void
    {
        $userId = 1007;
        $customer = $this->createCustomer($userId, ['cert_no' => '']);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 10000, '测试充值');

        $audited = $this->bank()->customers()->audit($customer->id, 2, 3);
        $this->assertSame(2, (int) $audited->kyc_status);
        $this->assertSame(3, (int) $audited->risk_level);

        $this->bank()->accounts()->deposit($userId, $account->id, 1000);
        $this->assertSame(1000, (int) $account->fresh()->balance);
    }

    public function test_frozen_or_blacklisted_customer_is_blocked(): void
    {
        $userId = 1008;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 10000, '测试充值');
        $this->bank()->customers()->updateStatus($customer->id, 2);

        $this->expectException(BankException::class);
        $this->bank()->accounts()->deposit($userId, $account->id, 1000);
    }

    public function test_single_limit_is_enforced_and_records_risk_event(): void
    {
        $userId = 1009;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->settings()->save(['single_limit' => 5000]);

        try {
            $this->bank()->accounts()->deposit($userId, $account->id, 6000);
            $this->fail('超过单笔限额应被拦截');
        } catch (BankException $e) {
            $this->assertStringContainsString('单笔', $e->getMessage());
        }

        $this->assertTrue(RiskEvent::where('rule_code', 'SINGLE_LIMIT')->exists());
        $this->assertSame(0, (int) $account->fresh()->balance, '拦截后余额不得变化');
    }

    public function test_daily_limit_is_enforced(): void
    {
        $userId = 1010;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->settings()->save(['daily_limit' => 5000]);
        $this->bank()->accounts()->deposit($userId, $account->id, 4000);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('单日累计');
        $this->bank()->accounts()->deposit($userId, $account->id, 2000);
    }

    public function test_aml_threshold_records_large_transaction_event(): void
    {
        $userId = 1011;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 10000000, '测试充值');
        $this->bank()->settings()->save(['aml_threshold' => 5000]);

        $this->bank()->accounts()->deposit($userId, $account->id, 6000);
        $this->assertTrue(RiskEvent::where('rule_code', 'AML_LARGE')->exists());
    }

    public function test_user_cannot_operate_another_users_account(): void
    {
        $owner = $this->createCustomer(1012);
        $ownerAccount = $this->demandAccount($owner->id);
        $this->createCustomer(1013);
        $this->bank()->wallet()->credit(1013, 10000, '测试充值');

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('不属于当前用户');
        $this->bank()->accounts()->deposit(1013, $ownerAccount->id, 1000);
    }

    public function test_bank_facade_exposes_balances(): void
    {
        $userId = 1014;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 30000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 12000);

        $this->assertSame(12000, $this->bank()->demandBalance($userId));
        $this->assertSame(18000, $this->bank()->walletBalance($userId));
        $this->assertSame(0, $this->bank()->demandBalance(999999));
    }
}
