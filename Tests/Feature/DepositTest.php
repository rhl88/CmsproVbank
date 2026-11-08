<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Deposit;
use App\Apps\CmsproVbank\Models\DepositProduct;
use App\Apps\CmsproVbank\Services\BankException;

/**
 * 定期存款测试：从活期开立、锁定利率、提前支取改按活期、到期整期付息
 */
class DepositTest extends VbankTestCase
{
    public function test_open_deposit_moves_principal_from_demand_and_locks_rate(): void
    {
        $userId = 4001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();
        $rate = $this->bank()->interest()->rateFor(gmdate('Y-m-d'));

        $deposit = $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);

        $this->assertSame(150000, (int) $account->fresh()->balance);
        $this->assertSame(50000, (int) $deposit->principal);
        $this->assertEqualsWithDelta($rate + 1.0, (float) $deposit->locked_rate, 0.0001);
        $this->assertSame(3, (int) $deposit->term_months);
        $this->assertSame(1, (int) $deposit->status);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_open_deposit_validates_product_status_and_amount_range(): void
    {
        $userId = 4002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();

        try {
            $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 100);
            $this->fail('低于起存金额应被拒绝');
        } catch (BankException $e) {
            $this->assertStringContainsString('起存', $e->getMessage());
        }

        $product->status = 0;
        $product->save();
        $this->expectException(BankException::class);
        $this->expectExceptionMessage('停售');
        $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);
    }

    public function test_open_deposit_rejects_insufficient_demand_balance(): void
    {
        $userId = 4003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('活期可用余额不足');
        $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);
    }

    public function test_early_withdraw_returns_principal_without_interest_on_same_day(): void
    {
        $userId = 4004;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();
        $deposit = $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);

        $result = $this->bank()->accounts()->withdrawDeposit($userId, $deposit->id);

        $this->assertSame(3, (int) $result->status, '3 = 提前支取');
        $this->assertSame(0, (int) $result->accrued_interest, '当天开当天取不计息');
        $this->assertSame(200000, (int) $account->fresh()->balance, '本息回到活期');
    }

    public function test_matured_withdraw_pays_full_term_interest(): void
    {
        $userId = 4005;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();
        $deposit = $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);

        // 构造已到期存单
        $deposit->maturity_date = gmdate('Y-m-d', strtotime('-1 day'));
        $deposit->save();
        $expected = \App\Apps\CmsproVbank\Services\Money::bankersRound(
            \App\Apps\CmsproVbank\Services\Money::termInterest(50000, (float) $deposit->locked_rate, 3)
        );

        $result = $this->bank()->accounts()->withdrawDeposit($userId, $deposit->id, false);

        $this->assertSame(2, (int) $result->status, '2 = 到期结清');
        $this->assertSame($expected, (int) $result->accrued_interest);
        $this->assertSame(200000 + $expected, (int) $account->fresh()->balance);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_cannot_withdraw_same_deposit_twice(): void
    {
        $userId = 4006;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $product = DepositProduct::where('code', 'TIME3M')->firstOrFail();
        $deposit = $this->bank()->accounts()->openDeposit($userId, $account->id, $product->id, 50000);
        $this->bank()->accounts()->withdrawDeposit($userId, $deposit->id);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('已结清');
        $this->bank()->accounts()->withdrawDeposit($userId, $deposit->id);
    }
}
