<?php

namespace App\Apps\CmsproVbank\Services;

/**
 * 虚拟银行 · 金额与利率计算工具
 *
 * 全系统金额以「分」为最小单位存 BIGINT，杜绝浮点累计误差；
 * 只在计算利息的中间步骤使用浮点数，落地时用银行家舍入（四舍六入、逢五取偶）。
 */
class Money
{
    /** 每元对应的分数 */
    public const SCALE = 100;

    /** 计息明细的精度放大倍数（避免逐日利息被过早取整） */
    public const ACCRUAL_SCALE = 10000;

    /**
     * 分转元（展示用字符串，保留两位小数）
     */
    public static function format(int $fen): string
    {
        return number_format($fen / self::SCALE, 2, '.', '');
    }

    /**
     * 元转分
     */
    public static function fromYuan(float|int|string $yuan): int
    {
        return (int) round((float) $yuan * self::SCALE);
    }

    /**
     * 银行家舍入：四舍六入、逢五取偶（规则页与银行业通行口径）
     */
    public static function bankersRound(float $value): int
    {
        return (int) round($value, 0, PHP_ROUND_HALF_EVEN);
    }

    /**
     * 单日利息（分，未取整）
     *
     * 日利率 = 年利率 ÷ 年计息天数；annualRate 为百分比数值（1.83 表示 1.83%）。
     */
    public static function dailyInterest(int $balanceFen, float $annualRate, int $dayBase = 365): float
    {
        $dayBase = $dayBase > 0 ? $dayBase : 365;

        return $balanceFen * $annualRate / 100 / $dayBase;
    }

    /**
     * 定期整期利息（分，未取整）：本金 × 年利率 × 月数 ÷ 12
     */
    public static function termInterest(int $principalFen, float $annualRate, int $months): float
    {
        return $principalFen * $annualRate / 100 * $months / 12;
    }

    /**
     * 按天数计息（分，未取整）：本金 × 年利率 × 天数 ÷ 年计息天数
     */
    public static function daysInterest(int $principalFen, float $annualRate, int $days, int $dayBase = 365): float
    {
        $dayBase = $dayBase > 0 ? $dayBase : 365;

        return $principalFen * $annualRate / 100 * $days / $dayBase;
    }

    /**
     * 生成业务单号：前缀 + UTC 日期时间 + 随机串
     */
    public static function number(string $prefix): string
    {
        return strtoupper($prefix) . gmdate('YmdHis') . strtoupper(substr(md5(uniqid('', true)), 0, 10));
    }

    /**
     * 生成 19 位银行卡号/账号（不含校验位算法，仿真环境保证前缀可识别）
     */
    public static function accountNumber(string $prefix = '6222'): string
    {
        return $prefix . gmdate('ymd') . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
    }
}
