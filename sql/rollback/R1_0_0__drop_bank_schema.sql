-- 虚拟银行 全量回滚方案：逆序删除全部应用表（不可逆，执行前须备份）
-- 前置检查：确认当前连接为专用测试库或已备份；应用卸载时应优先走迁移 down()。
-- 基线随版本同步：截至 v1.1.0 共 34 张表；仅回退 v1.1.0 请用 R1_1_0 脚本。
SET NAMES utf8mb4;

DROP TABLE IF EXISTS `app_cmspro_vbank_bank_applications`;
DROP TABLE IF EXISTS `app_cmspro_vbank_banks`;
DROP TABLE IF EXISTS `app_cmspro_vbank_report_snapshots`;
DROP TABLE IF EXISTS `app_cmspro_vbank_batch_runs`;
DROP TABLE IF EXISTS `app_cmspro_vbank_clearing_batches`;
DROP TABLE IF EXISTS `app_cmspro_vbank_audit_logs`;
DROP TABLE IF EXISTS `app_cmspro_vbank_risk_events`;
DROP TABLE IF EXISTS `app_cmspro_vbank_trade_instruments`;
DROP TABLE IF EXISTS `app_cmspro_vbank_fx_orders`;
DROP TABLE IF EXISTS `app_cmspro_vbank_wealth_orders`;
DROP TABLE IF EXISTS `app_cmspro_vbank_wealth_holdings`;
DROP TABLE IF EXISTS `app_cmspro_vbank_wealth_products`;
DROP TABLE IF EXISTS `app_cmspro_vbank_loan_repayments`;
DROP TABLE IF EXISTS `app_cmspro_vbank_loans`;
DROP TABLE IF EXISTS `app_cmspro_vbank_loan_products`;
DROP TABLE IF EXISTS `app_cmspro_vbank_installments`;
DROP TABLE IF EXISTS `app_cmspro_vbank_credit_bills`;
DROP TABLE IF EXISTS `app_cmspro_vbank_cards`;
DROP TABLE IF EXISTS `app_cmspro_vbank_insurance_fund`;
DROP TABLE IF EXISTS `app_cmspro_vbank_withdrawal_queues`;
DROP TABLE IF EXISTS `app_cmspro_vbank_interest_accruals`;
DROP TABLE IF EXISTS `app_cmspro_vbank_interest_rates`;
DROP TABLE IF EXISTS `app_cmspro_vbank_deposits`;
DROP TABLE IF EXISTS `app_cmspro_vbank_deposit_products`;
DROP TABLE IF EXISTS `app_cmspro_vbank_transfers`;
DROP TABLE IF EXISTS `app_cmspro_vbank_transactions`;
DROP TABLE IF EXISTS `app_cmspro_vbank_ledger_entries`;
DROP TABLE IF EXISTS `app_cmspro_vbank_ledger_vouchers`;
DROP TABLE IF EXISTS `app_cmspro_vbank_ledger_accounts`;
DROP TABLE IF EXISTS `app_cmspro_vbank_exchange_rates`;
DROP TABLE IF EXISTS `app_cmspro_vbank_currencies`;
DROP TABLE IF EXISTS `app_cmspro_vbank_accounts`;
DROP TABLE IF EXISTS `app_cmspro_vbank_wallets`;
DROP TABLE IF EXISTS `app_cmspro_vbank_customers`;
