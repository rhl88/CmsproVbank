-- 虚拟银行 全量建表基线（MySQL 5.7+ / MariaDB 10.3+）
-- 说明：应用安装时由 Laravel 迁移自动执行，本脚本提供等价的独立建表与校验能力，可重复执行。
-- 基线随版本同步：截至 v1.1.0 共 34 张表（32 张业务表 + banks + bank_applications）。
-- 已安装库的 v1.1.0 增量升级请改用 V1_1_0__add_bank_institution_tables.sql。
-- 金额单位：分（BIGINT）；利率单位：百分比数值。
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 users 表的前台用户ID',
  `customer_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '客户号，全局唯一',
  `customer_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '客户类型：1-个人 2-对公',
  `real_name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '实名名称或企业全称',
  `cert_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '证件类型：1-身份证 2-护照 3-营业执照',
  `cert_no` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '证件号码',
  `phone` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '联系电话',
  `email` VARCHAR(120) NOT NULL DEFAULT '' COMMENT '联系邮箱',
  `risk_level` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '风险等级：1-低 2-中低 3-中 4-中高 5-高',
  `kyc_status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'KYC 状态：0-未提交 1-待审 2-已通过 3-驳回',
  `blacklist` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否黑名单：0-否 1-是',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-冻结 1-正常 2-注销',
  `remark` VARCHAR(255) NULL COMMENT '备注',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_customers_user` (`user_id`),
  UNIQUE KEY `uk_vb_customers_no` (`customer_no`),
  KEY `idx_vb_customers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-客户（KYC）表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_wallets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 users 表的前台用户ID',
  `balance` BIGINT NOT NULL DEFAULT 0 COMMENT '可用余额，单位：分',
  `frozen` BIGINT NOT NULL DEFAULT 0 COMMENT '冻结金额，单位：分',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '币种代码',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-冻结 1-正常',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_wallets_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-内置钱包表（独立账本资金底座）';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '账号，全局唯一',
  `account_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '账户类型：1-个人活期 2-定期 3-对公结算 4-保证金 5-内部户 6-现金户 7-保障基金',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '币种代码',
  `balance` BIGINT NOT NULL DEFAULT 0 COMMENT '账户余额，单位：分',
  `available` BIGINT NOT NULL DEFAULT 0 COMMENT '可用余额，单位：分',
  `frozen` BIGINT NOT NULL DEFAULT 0 COMMENT '冻结金额，单位：分',
  `overdraft_limit` BIGINT NOT NULL DEFAULT 0 COMMENT '透支额度，单位：分',
  `daily_turnover` BIGINT NOT NULL DEFAULT 0 COMMENT '当日累计交易额，单位：分',
  `branch_code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '所属网点/机构编码',
  `bank_id` BIGINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '所属银行机构ID，默认 1=官方银行',
  `open_date` DATE NULL COMMENT '开户日期',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-冻结 1-正常 2-销户 3-挂失',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_accounts_no` (`account_no`),
  KEY `idx_vb_accounts_customer` (`customer_id`),
  KEY `idx_vb_accounts_status` (`status`),
  KEY `idx_vb_accounts_bank` (`bank_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-账户表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_currencies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `code` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '币种代码，ISO 4217',
  `name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '币种名称',
  `symbol` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '货币符号',
  `decimal_places` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '小数位数',
  `is_base` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否本位币：0-否 1-是',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-禁用 1-启用',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_currencies_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-币种表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_exchange_rates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `from_currency` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '卖出币种',
  `to_currency` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '买入币种',
  `buy_rate` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '银行买入价',
  `sell_rate` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '银行卖出价',
  `middle_rate` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '中间价',
  `effective_date` DATE NULL COMMENT '生效日期（UTC）',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-失效 1-有效',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_fx_rate` (`from_currency`,`to_currency`,`effective_date`),
  KEY `idx_vb_fx_rate_date` (`effective_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-汇率牌价表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_ledger_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '科目编码',
  `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '科目名称',
  `category` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '科目类别：1-资产 2-负债 3-权益 4-收入 5-费用',
  `direction` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '余额方向：1-借方 2-贷方',
  `balance` BIGINT NOT NULL DEFAULT 0 COMMENT '科目余额，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-停用 1-启用',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_ledger_accounts_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-会计科目表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_ledger_vouchers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `voucher_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '凭证号，全局唯一',
  `voucher_type` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '凭证类型：deposit/withdraw/transfer/interest/loan/card/fx/wealth/batch/reverse',
  `business_date` DATE NULL COMMENT '账务日期（UTC）',
  `summary` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '摘要',
  `total_debit` BIGINT NOT NULL DEFAULT 0 COMMENT '借方合计，单位：分',
  `total_credit` BIGINT NOT NULL DEFAULT 0 COMMENT '贷方合计，单位：分',
  `operator_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '操作人ID，0 表示系统',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-已记账 2-已冲正',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_vouchers_no` (`voucher_no`),
  KEY `idx_vb_vouchers_date` (`business_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-记账凭证表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_ledger_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `voucher_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联凭证ID',
  `ledger_account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联会计科目ID',
  `direction` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '方向：1-借 2-贷',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '金额，单位：分',
  `summary` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '分录摘要',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-有效 2-冲正',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_entries_voucher` (`voucher_id`),
  KEY `idx_vb_entries_account` (`ledger_account_id`),
  KEY `idx_vb_entries_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-复式分录表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `txn_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '交易流水号，全局唯一',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '本方账户ID',
  `counterparty_account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '对方账户ID，0 表示无',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '交易类型：1-存入 2-取出 3-转出 4-转入 5-利息 6-手续费 7-放款 8-还款 9-卡消费 10-账单还款 11-理财申购 12-理财赎回 13-换汇 14-票据 15-冲正 16-保障赔付 17-罚息 18-年费 19-分期',
  `direction` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '资金方向：1-入账 2-出账',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '交易金额，单位：分',
  `balance_before` BIGINT NOT NULL DEFAULT 0 COMMENT '交易前余额，单位：分',
  `balance_after` BIGINT NOT NULL DEFAULT 0 COMMENT '交易后余额，单位：分',
  `fee` BIGINT NOT NULL DEFAULT 0 COMMENT '手续费，单位：分',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '币种代码',
  `channel` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '渠道：1-柜面 2-网银 3-手机 4-API 5-批处理',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-成功 2-失败 3-已冲正',
  `reference_no` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '关联业务单号',
  `description` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '交易说明',
  `business_date` DATE NULL COMMENT '账务日期（UTC）',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_txn_no` (`txn_no`),
  KEY `idx_vb_txn_account` (`account_id`),
  KEY `idx_vb_txn_customer` (`customer_id`),
  KEY `idx_vb_txn_type` (`type`),
  KEY `idx_vb_txn_date` (`business_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-交易流水表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_transfers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `transfer_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '转账指令号，全局唯一',
  `from_account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '付款账户ID',
  `to_account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '收款账户ID，跨行时为 0',
  `to_account_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '收款账号',
  `to_bank_code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '收款行代码，空为行内',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '转账金额，单位：分',
  `fee` BIGINT NOT NULL DEFAULT 0 COMMENT '手续费，单位：分',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '币种代码',
  `purpose` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '用途',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-待处理 2-已清算 3-已退汇 4-已冲正',
  `clearing_batch_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联清算批次ID',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_transfers_no` (`transfer_no`),
  KEY `idx_vb_transfers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-转账指令表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_deposit_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '产品编码',
  `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '产品名称',
  `term_months` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '期限（月），0 表示活期',
  `rate_spread` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '相对基准利率加点（%）',
  `min_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '起存金额，单位：分',
  `max_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '单笔上限，单位：分',
  `early_withdraw_rule` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '提前支取规则：1-按活期逐日计息 2-靠档计息',
  `auto_renew` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '到期自动转存：0-否 1-是',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-停售 1-在售',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_deposit_products_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-存款产品表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_deposits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `deposit_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '存单号，全局唯一',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '来源活期账户ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `product_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '存款产品ID',
  `principal` BIGINT NOT NULL DEFAULT 0 COMMENT '本金，单位：分',
  `locked_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '开立时锁定的年利率（%）',
  `term_months` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '期限（月）',
  `start_date` DATE NULL COMMENT '起息日（UTC）',
  `maturity_date` DATE NULL COMMENT '到期日（UTC）',
  `accrued_interest` BIGINT NOT NULL DEFAULT 0 COMMENT '已计提利息，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-计息中 2-已到期 3-已支取 4-已清退',
  `withdraw_date` DATE NULL COMMENT '实际支取日（UTC）',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_deposits_no` (`deposit_no`),
  KEY `idx_vb_deposits_customer` (`customer_id`),
  KEY `idx_vb_deposits_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-定期存单表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_interest_rates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `rate_date` DATE NULL COMMENT '利率日期（UTC）',
  `demand_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '活期年利率（%）',
  `base_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '基准年利率（%）',
  `source` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '来源：1-管理员设定 2-日终生成 3-公开随机',
  `operator_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '设定人ID，0 表示系统',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-有效 2-作废',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_rates_date` (`rate_date`),
  KEY `idx_vb_rates_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-每日基准利率表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_interest_accruals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `accrual_date` DATE NULL COMMENT '计息日期（UTC）',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '账户ID',
  `deposit_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '定期存单ID，0 表示活期',
  `balance_snapshot` BIGINT NOT NULL DEFAULT 0 COMMENT '当日计息余额，单位：分',
  `daily_rate` DECIMAL(12,8) NOT NULL DEFAULT 0 COMMENT '当日日利率（%）',
  `interest_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '当日利息（精确值放大 10000 倍，单位：分）',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-已计提 2-已结算',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_accrual` (`accrual_date`,`account_id`,`deposit_id`),
  KEY `idx_vb_accrual_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-逐日计息明细表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_withdrawal_queues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '来源账户ID',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '申请提款金额，单位：分',
  `paid_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '已补付金额，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-排队中 2-部分支付 3-已付清 4-已取消',
  `apply_time` DATETIME NULL COMMENT '申请时间',
  `last_pay_time` DATETIME NULL COMMENT '最近补付时间',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_queue_customer` (`customer_id`),
  KEY `idx_vb_queue_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-提款队列表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_insurance_fund` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `fund_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '基金流水号',
  `direction` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '方向：1-实缴入账 2-赔付支出',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '金额，单位：分',
  `balance` BIGINT NOT NULL DEFAULT 0 COMMENT '基金余额，单位：分',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '赔付对象客户ID，0 表示无',
  `snapshot` TEXT NULL COMMENT '处置快照 JSON',
  `disposed` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否已执行一次性处置：0-否 1-是',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-作废 1-有效',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_fund_disposed` (`disposed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-存款保障基金台账';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_cards` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `card_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '卡号，全局唯一',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '绑定账户ID',
  `card_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '卡类型：1-借记卡 2-信用卡',
  `card_level` VARCHAR(32) NOT NULL DEFAULT '标准卡' COMMENT '卡等级',
  `credit_limit` BIGINT NOT NULL DEFAULT 0 COMMENT '授信额度，单位：分',
  `used_limit` BIGINT NOT NULL DEFAULT 0 COMMENT '已用额度，单位：分',
  `bill_day` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '账单日',
  `due_day` TINYINT UNSIGNED NOT NULL DEFAULT 20 COMMENT '还款日',
  `pin_hash` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '交易密码哈希',
  `expiry_date` DATE NULL COMMENT '有效期',
  `annual_fee` BIGINT NOT NULL DEFAULT 0 COMMENT '年费，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-未激活 2-正常 3-挂失 4-冻结 5-注销',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_cards_no` (`card_no`),
  KEY `idx_vb_cards_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-银行卡表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_credit_bills` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `bill_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '账单号，全局唯一',
  `card_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联卡ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `period` VARCHAR(7) NOT NULL DEFAULT '' COMMENT '账期 YYYY-MM',
  `total_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '本期应还总额，单位：分',
  `min_repayment` BIGINT NOT NULL DEFAULT 0 COMMENT '最低还款额，单位：分',
  `repaid_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '已还金额，单位：分',
  `interest` BIGINT NOT NULL DEFAULT 0 COMMENT '透支利息与罚息，单位：分',
  `overdue_status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '逾期状态：0-正常 1-逾期',
  `bill_date` DATE NULL COMMENT '账单日',
  `due_date` DATE NULL COMMENT '到期还款日',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-未还清 2-已还清 3-已分期',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_bills_no` (`bill_no`),
  KEY `idx_vb_bills_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-信用卡账单表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_installments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `installment_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '分期计划号',
  `card_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联卡ID',
  `bill_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联账单ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `principal` BIGINT NOT NULL DEFAULT 0 COMMENT '分期本金，单位：分',
  `periods` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '总期数',
  `period_index` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前已还期数',
  `period_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '每期应还，单位：分',
  `fee_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '分期手续费率（%）',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-进行中 2-已结清',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_installments_no` (`installment_no`),
  KEY `idx_vb_installments_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-分期计划表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_loan_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '产品编码',
  `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '产品名称',
  `annual_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '年利率（%）',
  `min_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '最低额度，单位：分',
  `max_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '最高额度，单位：分',
  `min_periods` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '最少期数',
  `max_periods` INT UNSIGNED NOT NULL DEFAULT 36 COMMENT '最多期数',
  `repayment_method` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '还款方式：1-等额本息 2-等额本金 3-先息后本 4-一次性还本付息',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-停售 1-在售',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_loan_products_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-贷款产品表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_loans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `loan_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '借据号，全局唯一',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '放款入账账户ID',
  `product_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '贷款产品ID',
  `principal` BIGINT NOT NULL DEFAULT 0 COMMENT '合同本金，单位：分',
  `outstanding_principal` BIGINT NOT NULL DEFAULT 0 COMMENT '剩余本金，单位：分',
  `annual_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '执行年利率（%）',
  `periods` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '总期数',
  `period_index` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前期数',
  `repayment_method` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '还款方式：1-等额本息 2-等额本金 3-先息后本 4-一次性还本付息',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-申请 2-审批通过 3-已放款 4-正常还款 5-逾期 6-已结清 7-核销',
  `disbursed_at` DATETIME NULL COMMENT '放款时间',
  `maturity_date` DATE NULL COMMENT '到期日',
  `overdue_days` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '逾期天数',
  `five_level` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '五级分类：1-正常 2-关注 3-次级 4-可疑 5-损失',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_loans_no` (`loan_no`),
  KEY `idx_vb_loans_customer` (`customer_id`),
  KEY `idx_vb_loans_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-贷款合同表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_loan_repayments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `loan_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联贷款ID',
  `period_no` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '期序号',
  `due_date` DATE NULL COMMENT '应还日',
  `principal` BIGINT NOT NULL DEFAULT 0 COMMENT '应还本金，单位：分',
  `interest` BIGINT NOT NULL DEFAULT 0 COMMENT '应还利息，单位：分',
  `penalty` BIGINT NOT NULL DEFAULT 0 COMMENT '应还罚息，单位：分',
  `paid_principal` BIGINT NOT NULL DEFAULT 0 COMMENT '已还本金，单位：分',
  `paid_interest` BIGINT NOT NULL DEFAULT 0 COMMENT '已还利息，单位：分',
  `paid_penalty` BIGINT NOT NULL DEFAULT 0 COMMENT '已还罚息，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-未还 2-部分还 3-已还 4-逾期',
  `paid_at` DATETIME NULL COMMENT '结清时间',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_repay_plan` (`loan_id`,`period_no`),
  KEY `idx_vb_repay_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-贷款还款计划表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_wealth_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '产品编码',
  `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '产品名称',
  `risk_level` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '风险等级：1-低 2-中低 3-中 4-中高 5-高',
  `net_value` DECIMAL(18,6) NOT NULL DEFAULT 1 COMMENT '单位净值',
  `annual_yield` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '业绩比较基准（%）',
  `min_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '起购金额，单位：分',
  `quota` BIGINT NOT NULL DEFAULT 0 COMMENT '募集额度，单位：分',
  `sold_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '已售金额，单位：分',
  `term_days` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '存续天数，0 表示开放式',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-在售 2-停售 3-已到期',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_wealth_products_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-理财产品表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_wealth_holdings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '扣款账户ID',
  `product_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '理财产品ID',
  `shares` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '持有份额',
  `cost_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '投入成本，单位：分',
  `market_value` BIGINT NOT NULL DEFAULT 0 COMMENT '当前市值，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-持有 2-已赎回',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_holdings_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-理财持仓表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_wealth_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `order_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '委托号，全局唯一',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '资金账户ID',
  `product_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '理财产品ID',
  `order_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型：1-申购 2-赎回',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '金额，单位：分',
  `shares` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '成交份额',
  `net_value` DECIMAL(18,6) NOT NULL DEFAULT 1 COMMENT '成交净值',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-成功 2-已撤销',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_wealth_orders_no` (`order_no`),
  KEY `idx_vb_wealth_orders_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-理财委托表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_fx_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `order_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '业务单号，全局唯一',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '资金账户ID',
  `from_currency` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '卖出币种',
  `to_currency` VARCHAR(8) NOT NULL DEFAULT '' COMMENT '买入币种',
  `from_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '卖出金额，单位：分',
  `to_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '买入金额，单位：分',
  `applied_rate` DECIMAL(18,6) NOT NULL DEFAULT 0 COMMENT '成交汇率',
  `order_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型：1-结售汇 2-跨境汇款',
  `beneficiary` VARCHAR(120) NOT NULL DEFAULT '' COMMENT '收款人',
  `swift_code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT 'SWIFT 代码',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-待处理 2-已结算 3-已退汇',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_fx_orders_no` (`order_no`),
  KEY `idx_vb_fx_orders_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-结售汇与跨境汇款表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_trade_instruments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `instrument_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '票据/函件编号，全局唯一',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属客户ID',
  `instrument_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型：1-支票 2-银行汇票 3-商业汇票 4-本票 5-信用证 6-保函',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '票面金额，单位：分',
  `currency` VARCHAR(8) NOT NULL DEFAULT 'CNY' COMMENT '币种代码',
  `drawer` VARCHAR(120) NOT NULL DEFAULT '' COMMENT '出票人',
  `payee` VARCHAR(120) NOT NULL DEFAULT '' COMMENT '收款人',
  `issue_date` DATE NULL COMMENT '开立日',
  `expiry_date` DATE NULL COMMENT '到期日',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-开立 2-背书 3-贴现 4-承兑 5-兑付 6-作废',
  `discount_rate` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '贴现率（%）',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_instruments_no` (`instrument_no`),
  KEY `idx_vb_instruments_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-票据与贸易融资表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_risk_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `event_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '事件类型：1-超限 2-大额 3-可疑 4-黑名单 5-异常频次',
  `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联客户ID',
  `account_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联账户ID',
  `transaction_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联交易ID',
  `amount` BIGINT NOT NULL DEFAULT 0 COMMENT '涉及金额，单位：分',
  `rule_code` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '命中规则编码',
  `detail` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '事件说明',
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '级别：1-低 2-中 3-高',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-待处理 2-已放行 3-已拦截 4-已上报',
  `handler_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '处理人ID',
  `handled_at` DATETIME NULL COMMENT '处理时间',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_risk_customer` (`customer_id`),
  KEY `idx_vb_risk_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-风控事件表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `operator_type` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT '操作者类型：1-管理员 2-用户 3-系统',
  `operator_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '操作者ID',
  `module` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '业务模块',
  `action` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '操作动作',
  `target_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '目标记录ID',
  `detail` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '操作详情',
  `ip` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '来源 IP',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-正常 2-已归档',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_audit_module` (`module`),
  KEY `idx_vb_audit_operator` (`operator_id`),
  KEY `idx_vb_audit_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-操作审计日志表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_clearing_batches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `batch_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '清算批次号，全局唯一',
  `batch_date` DATE NULL COMMENT '清算日期',
  `channel` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '渠道：1-行内 2-跨行 3-日终',
  `total_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '笔数',
  `total_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '金额合计，单位：分',
  `difference_amount` BIGINT NOT NULL DEFAULT 0 COMMENT '差错金额，单位：分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-处理中 2-已完成 3-有差错',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_clearing_no` (`batch_no`),
  KEY `idx_vb_clearing_date` (`batch_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-清算批次表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_batch_runs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `run_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '执行编号，全局唯一',
  `run_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型：1-日切 2-月结 3-年结 4-清退 5-队列补付 6-保障处置',
  `business_date` DATE NULL COMMENT '账务日期',
  `started_at` DATETIME NULL COMMENT '开始时间',
  `finished_at` DATETIME NULL COMMENT '结束时间',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-运行中 2-成功 3-失败',
  `summary` TEXT NULL COMMENT '执行摘要 JSON 或失败原因',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_batch_runs_no` (`run_no`),
  KEY `idx_vb_batch_runs_type` (`run_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-批处理执行记录表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_report_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `report_date` DATE NULL COMMENT '报表日期',
  `report_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '类型：1-资产负债表 2-损益表 3-监管指标',
  `content` TEXT NULL COMMENT '报表内容 JSON',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0-作废 1-有效',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_vb_reports_date` (`report_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-报表快照表';

-- ===== v1.1.0 银行机构层（全新安装直接建出，已安装库走 V1_1_0 增量脚本） =====
CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_banks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `bank_code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '银行机构代码，全局唯一，大写字母与数字',
  `name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '银行全称',
  `short_name` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '银行简称',
  `logo` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '机构标识图 URL',
  `bank_type` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '机构类型：1-官方银行 2-用户开设银行',
  `owner_user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所有者 user_id；官方银行为 0',
  `capital` BIGINT NOT NULL DEFAULT 0 COMMENT '注册资本（分），准入登记用，不进入统一总账',
  `contact_name` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '负责人姓名',
  `contact_phone` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '负责人联系电话',
  `intro` VARCHAR(500) NULL COMMENT '银行简介',
  `source` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '开设来源：1-后台官方直开 2-用户申请审批通过',
  `application_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联开设申请 ID；官方直开为 0',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-筹建 2-营业中 3-暂停营业 4-已注销',
  `open_date` DATE NULL COMMENT '开业日期',
  `remark` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_banks_code` (`bank_code`),
  KEY `idx_vb_banks_status` (`status`),
  KEY `idx_vb_banks_type` (`bank_type`),
  KEY `idx_vb_banks_owner` (`owner_user_id`),
  KEY `idx_vb_banks_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-银行机构表';

CREATE TABLE IF NOT EXISTS `app_cmspro_vbank_bank_applications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `application_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '申请编号，全局唯一',
  `user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '申请人 user_id',
  `bank_code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '拟用银行机构代码',
  `bank_name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '拟用银行全称',
  `short_name` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '拟用银行简称',
  `capital` BIGINT NOT NULL DEFAULT 0 COMMENT '申报注册资本（分）',
  `contact_name` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '负责人姓名',
  `contact_phone` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '负责人联系电话',
  `intro` VARCHAR(500) NULL COMMENT '设立说明与经营计划',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-待审 2-已通过 3-已驳回 4-已撤销',
  `reviewer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '审批管理员 ID',
  `review_time` DATETIME NULL COMMENT '审批时间',
  `review_remark` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '审批意见，驳回时必填',
  `bank_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '审批通过后生成的银行机构 ID',
  `create_time` DATETIME NULL COMMENT '创建时间',
  `update_time` DATETIME NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vb_bank_apps_no` (`application_no`),
  KEY `idx_vb_bank_apps_user` (`user_id`),
  KEY `idx_vb_bank_apps_status` (`status`),
  KEY `idx_vb_bank_apps_code` (`bank_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='虚拟银行-开设银行申请表';
