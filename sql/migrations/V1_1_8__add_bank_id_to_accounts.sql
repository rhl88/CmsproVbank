-- ============================================================================
-- 虚拟银行 · v1.1.8 增量升级脚本
-- ============================================================================
-- 变更描述: 账户表新增 bank_id（所属银行机构ID）
-- 影响表:   app_cmspro_vbank_accounts
-- 变更类型: DDL + DML（加列 + 存量回填）
-- 风险等级: 低（新增可空带默认值的列，并对存量数据回填）
-- 幂等性:   是（先判断列是否存在）
-- 说明:     全新安装无需执行本脚本，V1_0_0 基线已直接包含 bank_id 列
-- ============================================================================

SET NAMES utf8mb4;

-- ---------- 前置检查 ----------
SELECT COUNT(*) AS bank_id_exists
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE()
   AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
   AND COLUMN_NAME  = 'bank_id';

-- ---------- 正向变更（仅在列不存在时执行） ----------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
     AND COLUMN_NAME  = 'bank_id'
);

SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `app_cmspro_vbank_accounts`
     ADD COLUMN `bank_id` BIGINT UNSIGNED NOT NULL DEFAULT 1 COMMENT ''所属银行机构ID，默认 1=官方银行'' AFTER `branch_code`,
     ADD INDEX `idx_vb_accounts_bank` (`bank_id`)',
  'SELECT ''column bank_id already exists, skip'' AS notice');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------- 存量数据回填 ----------
-- 把默认值 1 修正为官方银行的真实主键；找不到官方银行时退回最小 id
SET @official_id := (
  SELECT `id` FROM `app_cmspro_vbank_banks` WHERE `bank_code` = 'OFFICIAL' LIMIT 1
);
SET @official_id := IFNULL(@official_id, (SELECT MIN(`id`) FROM `app_cmspro_vbank_banks`));

UPDATE `app_cmspro_vbank_accounts`
   SET `bank_id` = IFNULL(@official_id, 0)
 WHERE `bank_id` = 0 OR `bank_id` IS NULL;

-- ---------- 数据验证 ----------
SELECT `bank_id`, COUNT(*) AS account_count
  FROM `app_cmspro_vbank_accounts`
 GROUP BY `bank_id`;

-- ---------- 回滚方案 ----------
-- 见 sql/rollback/R1_1_8__drop_bank_id_from_accounts.sql