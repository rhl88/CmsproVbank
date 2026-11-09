-- 虚拟银行 v1.1.0 → v1.0.1 增量回滚（MySQL 5.7+ / MariaDB 10.3+）
-- 作用：删除 v1.1.0 新增的两张机构层表，恢复 v1.0.1 表结构。
-- ⚠️ 执行前必须先备份：本脚本会永久删除全部银行机构与开设申请数据，且不可恢复。
-- 与「卸载应用」不同，本回滚只删机构层表，不触碰 32 张业务表与配置项。
SET NAMES utf8mb4;

DROP TABLE IF EXISTS `app_cmspro_vbank_bank_applications`;
DROP TABLE IF EXISTS `app_cmspro_vbank_banks`;
