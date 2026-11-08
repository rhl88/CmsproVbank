<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Deposit;
use App\Apps\CmsproVbank\Models\InterestAccrual;
use App\Apps\CmsproVbank\Models\Transaction;
use App\Apps\CmsproVbank\Services\LedgerService;
use App\Apps\CmsproVbank\Services\Money;

/**
 * 计息引擎测试：利率钳制、逐日计提、月末只取整一次、封禁不计息、定期结算口径
 */
class InterestTest extends VbankTestCase
{
    public function test_set_rate_is_clamped_into_allowed_range(): void
    {
        $interest = $this->bank()->interest();
        $this->assertSame(8.0, (float) $interest->setRate('2026-04-01', 99.0)->demand_rate);
        $this->assertSame(-1.0, (float) $interest->setRate('2026-04-02', -99.0)->demand_rate);
        $this->assertSame(2.5, (float) $interest->setRate('2026-04-03', 2.5)->demand_rate);
    }

    public function test_rate_for_falls_back_to_latest_record(): void
    {
        $interest = $this->bank()->interest();
        $interest->setRate('2026-04-01', 2.0);
        $interest->setRate('2026-04-05', 3.0);

        $this->assertSame(3.0, $interest->rateFor('2026-04-10'));
        $this->assertSame(2.0, $interest->rateFor('2026-04-03'));
    }

    public function test_ensure_daily_rate_is_idempotent_and_stays_in_range(): void
    {
        $interest = $this->bank()->interest();
        $first = $interest->ensureDailyRate('2026-05-01');
        $second = $interest->ensureDailyRate('2026-05-01');

        $this->assertSame($first, $second);
        $this->assertGreaterThanOrEqual(-1.0, $first);
        $this->assertLessThanOrEqual(8.0, $first);
    }

    public function test_accrue_daily_uses_scaled_precision_and_is_idempotent(): void
    {
        $userId = 3001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 1000000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 365000);
        $interest = $this->bank()->interest();
        $interest->setRate('2026-03-01', 2.0);

        $this->assertSame(1, $interest->accrueDaily('2026-03-01'));
        $this->assertSame(1, $interest->accrueDaily('2026-03-01'), '同日重复计提应幂等');
        $this->assertSame(1, InterestAccrual::where('accrual_date', '2026-03-01')->count());

        // 365000 分 × 2% ÷ 365 = 20 分/日，放大 10000 倍存整数
        $this->assertSame(20 * Money::ACCRUAL_SCALE, (int) InterestAccrual::first()->interest_amount);
    }

    public function test_frozen_customer_does_not_accrue_interest(): void
    {
        $userId = 3002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 50000);
        $this->bank()->customers()->updateStatus($customer->id, 2);

        $this->assertSame(0, $this->bank()->interest()->accrueDaily('2026-03-02'));
    }

    public function test_settle_month_rounds_only_once_and_posts_balanced_voucher(): void
    {
        $userId = 3003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 1000000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 365000);
        $interest = $this->bank()->interest();
        // 显式固定两日利率，否则 accrueDaily 会为缺记录的日期生成随机浮动基准利率
        $interest->setRate('2026-03-01', 2.0);
        $interest->setRate('2026-03-02', 2.0);

        $interest->accrueDaily('2026-03-01');
        $interest->accrueDaily('2026-03-02');
        $balanceBefore = (int) $account->fresh()->balance;

        $result = $interest->settleMonth('2026-03');

        $this->assertSame(1, $result['accounts']);
        $this->assertSame(40, $result['interest'], '两日各 20 分，汇总后只取整一次');
        $this->assertSame($balanceBefore + 40, (int) $account->fresh()->balance);
        $this->assertTrue(Transaction::where('type', 5)->where('reference_no', '2026-03')->exists());
        $this->assertSame(40, $this->bank()->ledger()->balanceOf(LedgerService::DEPOSITS) - $balanceBefore);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);

        // 再次结算不得重复入账
        $again = $interest->settleMonth('2026-03');
        $this->assertSame(0, $again['interest']);
        $this->assertSame($balanceBefore + 40, (int) $account->fresh()->balance);
    }

    public function test_settle_deposit_uses_term_interest_on_maturity(): void
    {
        $deposit = new Deposit([
            'principal' => 1000000,
            'locked_rate' => 3.0,
            'term_months' => 12,
            'start_date' => '2026-01-01',
            'maturity_date' => '2027-01-01',
        ]);

        $this->assertSame(30000, $this->bank()->interest()->settleDeposit($deposit, false));
    }

    public function test_settle_deposit_early_uses_daily_demand_rates(): void
    {
        $interest = $this->bank()->interest();
        $interest->setRate('2026-01-01', 2.0);
        $deposit = new Deposit([
            'principal' => 365000,
            'locked_rate' => 5.0,
            'term_months' => 12,
            'start_date' => '2026-01-01',
            'maturity_date' => '2027-01-01',
        ]);

        // 提前支取改按逐日活期利率，且结果不低于 0（不会倒扣本金）
        $result = $interest->settleDeposit($deposit, true);
        $this->assertGreaterThanOrEqual(0, $result);
        $this->assertLessThan(Money::bankersRound(Money::termInterest(365000, 5.0, 12)), $result);
    }

    public function test_interest_by_days_counts_both_first_and_last_day(): void
    {
        $deposit = new Deposit([
            'principal' => 365000,
            'locked_rate' => 2.0,
            'start_date' => '2026-03-01',
        ]);

        // 首尾两天都算：365000 × 2% × 2 ÷ 365 = 40 分
        $this->assertSame(40, $this->bank()->interest()->interestByDays($deposit, '2026-03-02'));
        $this->assertSame(0, $this->bank()->interest()->interestByDays($deposit, '2026-02-28'));
    }
}
