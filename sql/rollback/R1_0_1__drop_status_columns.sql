-- 虚拟银行 v1.0.1 回滚：移除三张流水表新增的 status 字段与索引（MySQL 5.7+ / MariaDB 10.3+）
-- 前置条件：已执行 V1_0_1__add_status_columns.sql 或由增量迁移补过列。
-- 警告：本回滚会永久丢弃 status 列的数据；执行前必须备份。
-- 更安全的等价路径：在应用内执行卸载/回滚迁移（down() 会按 hasColumn() 判断并逐列移除）。
SET NAMES utf8mb4;

ALTER TABLE `app_cmspro_vbank_ledger_entries`
  DROP INDEX `idx_vb_entries_status`,
  DROP COLUMN `status`;

ALTER TABLE `app_cmspro_vbank_interest_rates`
  DROP INDEX `idx_vb_rates_status`,
  DROP COLUMN `status`;

ALTER TABLE `app_cmspro_vbank_audit_logs`
  DROP INDEX `idx_vb_audit_status`,
  DROP COLUMN `status`;
