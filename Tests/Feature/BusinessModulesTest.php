<?php

namespace App\Apps\CmsproVbank\Tests\Feature;

use App\Apps\CmsproVbank\Models\Card;
use App\Apps\CmsproVbank\Models\CreditBill;
use App\Apps\CmsproVbank\Models\LoanProduct;
use App\Apps\CmsproVbank\Models\LoanRepayment;
use App\Apps\CmsproVbank\Models\WealthHolding;
use App\Apps\CmsproVbank\Models\WealthProduct;
use App\Apps\CmsproVbank\Services\BankException;

/**
 * 其余业务域回归测试：银行卡、信用卡账单与分期、信贷、理财、外汇、票据
 *
 * 目的：确认「完整现实银行」各模块都能在真实数据库与复式总账下闭环，
 * 而不只是路由与页面可用。
 */
class BusinessModulesTest extends VbankTestCase
{
    public function test_debit_card_consumption_deducts_demand_balance(): void
    {
        $userId = 8001;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 200000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 100000);

        $card = $this->bank()->cards()->issue($userId, $account->id, 1);
        $this->assertSame(1, (int) $card->card_type);
        $this->assertSame(2, (int) $card->status);
        $this->assertSame(19, strlen($card->card_no));

        $result = $this->bank()->cards()->consume($userId, $card->id, 30000, '超市消费');
        $this->assertSame(1, $result['card_type']);
        $this->assertSame(70000, (int) $account->fresh()->balance);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_credit_card_bill_repayment_and_installment(): void
    {
        $userId = 8002;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 500000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $cards = $this->bank()->cards();

        $card = $cards->issue($userId, $account->id, 2, 100000);
        $consumed = $cards->consume($userId, $card->id, 40000, '信用卡消费');
        $this->assertSame(2, $consumed['card_type']);
        $this->assertSame(40000, (int) $consumed['bill']['total_amount']);
        $this->assertSame(40000, (int) $card->fresh()->used_limit);

        $bill = CreditBill::firstOrFail();
        $this->assertSame(4000, (int) $bill->min_repayment, '最低还款为账单的 10%');

        // 部分还款后额度按还款额释放
        $cards->repayBill($userId, $bill->id, 10000);
        $this->assertSame(30000, (int) $card->fresh()->used_limit);
        $this->assertSame(1, (int) $bill->fresh()->status, '未还清仍为待还');

        // 剩余账单转分期
        $installment = $cards->storeInstallment($userId, $bill->id, 6);
        $this->assertSame(6, (int) $installment->periods);
        $this->assertSame(3, (int) $bill->fresh()->status, '3 = 已分期');
        $this->assertGreaterThan(0, (int) $installment->period_amount);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_credit_card_limit_is_enforced(): void
    {
        $userId = 8003;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $card = $this->bank()->cards()->issue($userId, $account->id, 2, 10000);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('可用额度不足');
        $this->bank()->cards()->consume($userId, $card->id, 10001);
    }

    public function test_card_status_change_blocks_consumption(): void
    {
        $userId = 8004;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $cards = $this->bank()->cards();
        $card = $cards->issue($userId, $account->id, 1);
        $cards->updateStatus($card->id, 4); // 挂失/冻结

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('卡片状态异常');
        $cards->consume($userId, $card->id, 1000);
    }

    public function test_loan_lifecycle_apply_approve_disburse_schedule_repay(): void
    {
        $userId = 8005;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 500000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $loans = $this->bank()->loans();
        $product = LoanProduct::where('code', 'CONSUME')->firstOrFail();

        $loan = $loans->apply($userId, $account->id, $product->id, 100000, 12);
        $this->assertSame(1, (int) $loan->status);
        $this->assertSame(2, (int) $loans->approve($loan->id)->status);
        $this->assertSame(3, (int) $loans->disburse($loan->id)->status);
        $this->assertSame(300000, (int) $account->fresh()->balance, '放款进入活期账户');

        $schedule = $loans->schedule($loan->id)['items'];
        $this->assertCount(12, $schedule);
        $this->assertSame(
            100000,
            (int) array_sum(array_column($schedule, 'principal')),
            '最后一期吸收尾差，本金合计必须等于合同本金'
        );

        $repay = $loans->repay($userId, $loan->id, 10000);
        $this->assertGreaterThan(0, $repay['paid_principal']);
        $this->assertTrue(LoanRepayment::where('loan_id', $loan->id)->where('status', '>', 1)->exists());
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_loan_application_validates_period_range(): void
    {
        $userId = 8006;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $product = LoanProduct::where('code', 'CONSUME')->firstOrFail();

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('期数不在产品允许范围内');
        $this->bank()->loans()->apply($userId, $account->id, $product->id, 100000, 999);
    }

    public function test_wealth_subscription_and_redemption(): void
    {
        $userId = 8007;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 500000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 300000);
        $wealth = $this->bank()->wealth();
        $product = WealthProduct::where('code', 'WB001')->firstOrFail();

        $order = $wealth->subscribe($userId, $account->id, $product->id, 100000);
        $this->assertSame(1, (int) $order->order_type);
        $this->assertSame(200000, (int) $account->fresh()->balance);

        $holding = WealthHolding::where('customer_id', $customer->id)->firstOrFail();
        $this->assertGreaterThan(0, (float) $holding->shares);
        $this->assertSame(100000, (int) $holding->cost_amount);

        $redeem = $wealth->redeem($userId, $holding->id);
        $this->assertSame(2, (int) $redeem->order_type);
        $this->assertSame(2, (int) $holding->fresh()->status, '全额赎回后持仓结清');
        $this->assertSame(300000, (int) $account->fresh()->balance);
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_wealth_subscription_rejects_amount_below_minimum(): void
    {
        $userId = 8008;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $product = WealthProduct::where('code', 'WB001')->firstOrFail();

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('起购金额');
        $this->bank()->wealth()->subscribe($userId, $account->id, $product->id, 100);
    }

    public function test_fx_rates_and_order(): void
    {
        $userId = 8009;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 300000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 200000);
        $fx = $this->bank()->fx();

        $this->assertSame(5, count($fx->currencies()['items']['data']));
        $rate = $fx->rateFor('CNY', 'USD');
        $this->assertSame(1.0, $fx->rateFor('CNY', 'CNY'));
        $this->assertGreaterThan(0, $rate);

        $order = $fx->createOrder($userId, $account->id, 'CNY', 'USD', 50000, 1, 'Beneficiary', 'SWIFT001');
        $this->assertSame('CNY', $order->from_currency);
        $this->assertSame((int) round(50000 * $rate), (int) $order->to_amount);
        $this->assertSame(150000, (int) $account->fresh()->balance);
        $this->assertSame(1, count($fx->orders()['items']['data']));
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_fx_order_rejects_missing_rate(): void
    {
        $userId = 8010;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->wallet()->credit($userId, 100000, '测试充值');
        $this->bank()->accounts()->deposit($userId, $account->id, 50000);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('有效汇率牌价');
        $this->bank()->fx()->createOrder($userId, $account->id, 'CNY', 'JPY', 1000);
    }

    public function test_trade_instrument_lifecycle_and_discount(): void
    {
        $userId = 8011;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $trade = $this->bank()->trade();

        $instrument = $trade->storeInstrument($userId, [
            'instrument_type' => 1,
            'amount' => 100000,
            'drawer' => '出票人甲',
            'payee' => '收款人乙',
            'discount_rate' => 5.0,
            'expiry_date' => gmdate('Y-m-d', strtotime('+6 months')),
        ]);
        $this->assertSame(1, (int) $instrument->status);

        $endorsed = $trade->updateStatus($instrument->id, 2);
        $this->assertSame(2, (int) $endorsed->status);

        $discounted = $trade->updateStatus($instrument->id, 3);
        $this->assertSame(3, (int) $discounted->status);
        $this->assertGreaterThan(0, (int) $account->fresh()->balance, '贴现净额入账');
        $this->assertSame(1, count($trade->instruments()['items']['data']));
        $this->assertTrue($this->bank()->ledger()->trialBalance()['balanced']);
    }

    public function test_trade_instrument_requires_mandatory_fields(): void
    {
        $userId = 8012;
        $this->createCustomer($userId);

        $this->expectException(BankException::class);
        $this->expectExceptionMessage('缺少必填字段');
        $this->bank()->trade()->storeInstrument($userId, ['amount' => 1000]);
    }

    public function test_card_debit_and_credit_are_separated_by_type(): void
    {
        $userId = 8013;
        $customer = $this->createCustomer($userId);
        $account = $this->demandAccount($customer->id);
        $this->bank()->cards()->issue($userId, $account->id, 1);
        $this->bank()->cards()->issue($userId, $account->id, 2, 50000);

        $this->assertSame(2, Card::where('customer_id', $customer->id)->count());
        $this->assertSame(1, Card::where('customer_id', $customer->id)->where('card_type', 1)->count());
        $this->assertSame(1, Card::where('customer_id', $customer->id)->where('card_type', 2)->count());
    }
}
