-- 虚拟银行 v1.0.1 增量升级：补齐三张流水表的基础 status 字段（MySQL 5.7+ / MariaDB 10.3+）
-- 适用范围：仅从 v1.0.0 已安装库升级；全新安装请使用 V1_0_0__init_bank_schema.sql，无需执行本脚本。
-- 幂等说明：MySQL 5.7 不支持 ADD COLUMN IF NOT EXISTS，本脚本设计为只执行一次。
--           应用升级器走 Laravel 增量迁移 2026_11_09_000001（内部 hasColumn() 判断，可重复执行）；
--           手工执行前请先确认 information_schema.COLUMNS 中不存在同名列。
-- 执行前必须备份：mysqldump -u<user> -p <database> --tables app_cmspro_vbank_* > vbank_before_1_0_1.sql
SET NAMES utf8mb4;

ALTER TABLE `app_cmspro_vbank_ledger_entries`
  ADD COLUMN `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-有效 2-冲正' AFTER `summary`,
  ADD INDEX `idx_vb_entries_status` (`status`);

ALTER TABLE `app_cmspro_vbank_interest_rates`
  ADD COLUMN `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-有效 2-作废' AFTER `operator_id`,
  ADD INDEX `idx_vb_rates_status` (`status`);

ALTER TABLE `app_cmspro_vbank_audit_logs`
  ADD COLUMN `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1-正常 2-已归档' AFTER `ip`,
  ADD INDEX `idx_vb_audit_status` (`status`);

-- 校验：三张表均应有 status 列，默认值为 1
-- SELECT TABLE_NAME, COLUMN_NAME, COLUMN_DEFAULT, COLUMN_COMMENT
--   FROM information_schema.COLUMNS
--  WHERE TABLE_SCHEMA = DATABASE()
--    AND TABLE_NAME IN ('app_cmspro_vbank_ledger_entries','app_cmspro_vbank_interest_rates','app_cmspro_vbank_audit_logs')
--    AND COLUMN_NAME = 'status';
