<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · ledger 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_ledger_accounts')) {
            Schema::create('app_cmspro_vbank_ledger_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 32)->default('')->comment('科目编码');
            $table->string('name', 100)->default('')->comment('科目名称');
            $table->unsignedTinyInteger('category')->default(1)->comment('科目类别：1-资产 2-负债 3-权益 4-收入 5-费用');
            $table->unsignedTinyInteger('direction')->default(1)->comment('余额方向：1-借方 2-贷方');
            $table->bigInteger('balance')->default(0)->comment('科目余额，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-停用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['code'], 'uk_vb_ledger_accounts_code');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_ledger_accounts` COMMENT '虚拟银行-会计科目表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_ledger_vouchers')) {
            Schema::create('app_cmspro_vbank_ledger_vouchers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('voucher_no', 40)->default('')->comment('凭证号，全局唯一');
            $table->string('voucher_type', 32)->default('')->comment('凭证类型：deposit/withdraw/transfer/interest/loan/card/fx/wealth/batch/reverse');
            $table->date('business_date')->nullable()->comment('账务日期（UTC）');
            $table->string('summary', 255)->default('')->comment('摘要');
            $table->bigInteger('total_debit')->default(0)->comment('借方合计，单位：分');
            $table->bigInteger('total_credit')->default(0)->comment('贷方合计，单位：分');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('操作人ID，0 表示系统');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-已记账 2-已冲正');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['voucher_no'], 'uk_vb_vouchers_no');
            $table->index(['business_date'], 'idx_vb_vouchers_date');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_ledger_vouchers` COMMENT '虚拟银行-记账凭证表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_ledger_entries')) {
            Schema::create('app_cmspro_vbank_ledger_entries', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('voucher_id')->default(0)->comment('关联凭证ID');
            $table->unsignedBigInteger('ledger_account_id')->default(0)->comment('关联会计科目ID');
            $table->unsignedTinyInteger('direction')->default(1)->comment('方向：1-借 2-贷');
            $table->bigInteger('amount')->default(0)->comment('金额，单位：分');
            $table->string('summary', 255)->default('')->comment('分录摘要');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-有效 2-冲正');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['voucher_id'], 'idx_vb_entries_voucher');
            $table->index(['ledger_account_id'], 'idx_vb_entries_account');
            $table->index(['status'], 'idx_vb_entries_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_ledger_entries` COMMENT '虚拟银行-复式分录表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_transactions')) {
            Schema::create('app_cmspro_vbank_transactions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('txn_no', 40)->default('')->comment('交易流水号，全局唯一');
            $table->unsignedBigInteger('account_id')->default(0)->comment('本方账户ID');
            $table->unsignedBigInteger('counterparty_account_id')->default(0)->comment('对方账户ID，0 表示无');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedTinyInteger('type')->default(1)->comment('交易类型：1-存入 2-取出 3-转出 4-转入 5-利息 6-手续费 7-放款 8-还款 9-卡消费 10-账单还款 11-理财申购 12-理财赎回 13-换汇 14-票据 15-冲正 16-保障赔付 17-罚息 18-年费 19-分期');
            $table->unsignedTinyInteger('direction')->default(1)->comment('资金方向：1-入账 2-出账');
            $table->bigInteger('amount')->default(0)->comment('交易金额，单位：分');
            $table->bigInteger('balance_before')->default(0)->comment('交易前余额，单位：分');
            $table->bigInteger('balance_after')->default(0)->comment('交易后余额，单位：分');
            $table->bigInteger('fee')->default(0)->comment('手续费，单位：分');
            $table->string('currency', 8)->default('CNY')->comment('币种代码');
            $table->unsignedTinyInteger('channel')->default(2)->comment('渠道：1-柜面 2-网银 3-手机 4-API 5-批处理');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-成功 2-失败 3-已冲正');
            $table->string('reference_no', 64)->default('')->comment('关联业务单号');
            $table->string('description', 255)->default('')->comment('交易说明');
            $table->date('business_date')->nullable()->comment('账务日期（UTC）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['txn_no'], 'uk_vb_txn_no');
            $table->index(['account_id'], 'idx_vb_txn_account');
            $table->index(['customer_id'], 'idx_vb_txn_customer');
            $table->index(['type'], 'idx_vb_txn_type');
            $table->index(['business_date'], 'idx_vb_txn_date');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_transactions` COMMENT '虚拟银行-交易流水表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_transfers')) {
            Schema::create('app_cmspro_vbank_transfers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('transfer_no', 40)->default('')->comment('转账指令号，全局唯一');
            $table->unsignedBigInteger('from_account_id')->default(0)->comment('付款账户ID');
            $table->unsignedBigInteger('to_account_id')->default(0)->comment('收款账户ID，跨行时为 0');
            $table->string('to_account_no', 32)->default('')->comment('收款账号');
            $table->string('to_bank_code', 32)->default('')->comment('收款行代码，空为行内');
            $table->bigInteger('amount')->default(0)->comment('转账金额，单位：分');
            $table->bigInteger('fee')->default(0)->comment('手续费，单位：分');
            $table->string('currency', 8)->default('CNY')->comment('币种代码');
            $table->string('purpose', 255)->default('')->comment('用途');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-待处理 2-已清算 3-已退汇 4-已冲正');
            $table->unsignedBigInteger('clearing_batch_id')->default(0)->comment('关联清算批次ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['transfer_no'], 'uk_vb_transfers_no');
            $table->index(['status'], 'idx_vb_transfers_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_transfers` COMMENT '虚拟银行-转账指令表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_transfers');
        Schema::dropIfExists('app_cmspro_vbank_transactions');
        Schema::dropIfExists('app_cmspro_vbank_ledger_entries');
        Schema::dropIfExists('app_cmspro_vbank_ledger_vouchers');
        Schema::dropIfExists('app_cmspro_vbank_ledger_accounts');
    }
};
