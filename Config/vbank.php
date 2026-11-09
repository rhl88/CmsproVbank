<?php

/**
 * 虚拟银行 · 默认参数
 *
 * 配置键为 apps.cmspro.vbank，后台设置页写入 config_items 后由
 * SettingsService 优先读取数据库值，本文件仅作为未安装/测试环境的兜底默认值。
 * 金额单位统一为「分」（最小货币单位），利率单位为百分比数值（1.83 表示 1.83%）。
 */
return [
    'ledger_mode' => 'internal',
    'points_type_id' => 1,
    'currency_type_id' => 1,
    'base_currency' => 'CNY',
    'interest_day_base' => 365,
    'bank_capital' => 100000000000,
    'insurance_limit' => 50000000,
    'single_limit' => 100000000000,
    'daily_limit' => 500000000000,
    'aml_threshold' => 5000000000,
    'allow_negative_rate' => 1,
    'batch_enabled' => 1,
    'bank_apply_enabled' => 1,
    'bank_min_capital' => 100000000,
    'bank_max_per_user' => 3,
    'demand_annual_rate' => 1.83,
    'time_3m_rate' => 1.00,
    'time_6m_rate' => 2.00,
    'time_12m_rate' => 3.00,
    'loan_annual_rate' => 4.35,
    'penalty_annual_rate' => 6.53,
    'transfer_fee_rate' => 1.00,
    'card_annual_fee' => 20000,
    'credit_apr' => 18.25,
];
