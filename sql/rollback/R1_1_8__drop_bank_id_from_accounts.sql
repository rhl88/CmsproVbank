-- ============================================================================
-- 虚拟银行 · v1.1.8 增量回滚脚本
-- ============================================================================
-- 变更描述: 移除账户表的 bank_id 列与索引
-- 影响表:   app_cmspro_vbank_accounts
-- 风险等级: 中（会丢失账户与银行的归属关系）
-- 幂等性:   是（先判断列/索引是否存在）
-- 执行前:   必须备份 app_cmspro_vbank_accounts
-- ============================================================================

SET NAMES utf8mb4;

-- ---------- 前置检查 ----------
SELECT COUNT(*) AS bank_id_exists
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE()
   AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
   AND COLUMN_NAME  = 'bank_id';

-- ---------- 反向变更（仅在列存在时执行） ----------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
     AND COLUMN_NAME  = 'bank_id'
);

SET @idx_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
     AND INDEX_NAME   = 'idx_vb_accounts_bank'
);

SET @sql := IF(@col_exists > 0,
  CONCAT('ALTER TABLE `app_cmspro_vbank_accounts` ',
         IF(@idx_exists > 0, 'DROP INDEX `idx_vb_accounts_bank`, ', ''),
         'DROP COLUMN `bank_id`'),
  'SELECT ''column bank_id not exists, skip'' AS notice');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------- 验证 ----------
SELECT COUNT(*) AS bank_id_after
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE()
   AND TABLE_NAME   = 'app_cmspro_vbank_accounts'
   AND COLUMN_NAME  = 'bank_id';