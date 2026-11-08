<?php

namespace App\Apps\CmsproVbank\Tests\Unit;

use App\Apps\CmsproVbank\Services\Money;
use PHPUnit\Framework\TestCase;

/**
 * 金额工具纯单元测试：不涉及数据库与 Laravel 容器
 *
 * 覆盖规则页要求的「四舍六入、逢五取偶」银行家舍入口径，
 * 以及分/元换算、逐日/整期/按天数利息公式、单号生成格式。
 */
class MoneyTest extends TestCase
{
    public function test_bankers_round_uses_half_even(): void
    {
        $this->assertSame(2, Money::bankersRound(2.5), '2.5 应舍到偶数 2');
        $this->assertSame(4, Money::bankersRound(3.5), '3.5 应进到偶数 4');
        $this->assertSame(2, Money::bankersRound(1.5));
        $this->assertSame(0, Money::bankersRound(0.5));
        $this->assertSame(-2, Money::bankersRound(-2.5));
    }

    public function test_bankers_round_keeps_normal_rounding(): void
    {
        $this->assertSame(2, Money::bankersRound(2.4));
        $this->assertSame(3, Money::bankersRound(2.6));
        $this->assertSame(123, Money::bankersRound(123.0));
    }

    public function test_fen_yuan_conversion(): void
    {
        $this->assertSame('123.45', Money::format(12345));
        $this->assertSame('0.00', Money::format(0));
        $this->assertSame('-50.00', Money::format(-5000));
        $this->assertSame(1234, Money::fromYuan(12.34));
        $this->assertSame(0, Money::fromYuan(0));
    }

    public function test_daily_interest_formula(): void
    {
        // 36500 分 × 1% ÷ 365 = 1 分/日
        $this->assertSame(1.0, Money::dailyInterest(36500, 1.0, 365));
        $this->assertEqualsWithDelta(0.5, Money::dailyInterest(36500, 0.5, 365), 0.000001);
    }

    public function test_daily_interest_falls_back_to_365_when_day_base_invalid(): void
    {
        $this->assertSame(Money::dailyInterest(36500, 1.0, 365), Money::dailyInterest(36500, 1.0, 0));
    }

    public function test_term_and_days_interest_formula(): void
    {
        // 1000000 分 × 3% × 12/12 = 30000 分
        $this->assertSame(30000.0, Money::termInterest(1000000, 3.0, 12));
        // 365000 分 × 2% × 365/365 = 7300 分
        $this->assertSame(7300.0, Money::daysInterest(365000, 2.0, 365, 365));
        $this->assertSame(0.0, Money::termInterest(0, 3.0, 12));
    }

    public function test_number_and_account_number_format(): void
    {
        $no = Money::number('BAT');
        $this->assertStringStartsWith('BAT', $no);
        $this->assertSame(27, strlen($no), '前缀 3 + UTC 日期时间 14 + 随机串 10');
        $this->assertMatchesRegularExpression('/^BAT\d{14}[0-9A-F]{10}$/', $no);

        $accountNo = Money::accountNumber();
        $this->assertMatchesRegularExpression('/^6222\d{15}$/', $accountNo);
        $this->assertSame(19, strlen($accountNo));
    }
}
