-- 虚拟银行 v1.0.1 → v1.1.0 增量升级（MySQL 5.7+ / MariaDB 10.3+）
-- 内容：新增「银行机构」与「开设银行申请」两张表，支撑官方直开与用户申请审批闭环。
-- 说明：不修改任何既有业务表；本脚本可重复执行（CREATE TABLE IF NOT EXISTS）。
-- 执行前请备份数据库；回滚脚本见 sql/rollback/R1_1_0__drop_bank_institution_tables.sql。
-- 金额单位：分（BIGINT）。
SET NAMES utf8mb4;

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
