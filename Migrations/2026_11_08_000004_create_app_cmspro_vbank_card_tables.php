<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · card 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_cards')) {
            Schema::create('app_cmspro_vbank_cards', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('card_no', 32)->default('')->comment('卡号，全局唯一');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('绑定账户ID');
            $table->unsignedTinyInteger('card_type')->default(1)->comment('卡类型：1-借记卡 2-信用卡');
            $table->string('card_level', 32)->default('标准卡')->comment('卡等级');
            $table->bigInteger('credit_limit')->default(0)->comment('授信额度，单位：分');
            $table->bigInteger('used_limit')->default(0)->comment('已用额度，单位：分');
            $table->unsignedTinyInteger('bill_day')->default(1)->comment('账单日');
            $table->unsignedTinyInteger('due_day')->default(20)->comment('还款日');
            $table->string('pin_hash', 255)->default('')->comment('交易密码哈希');
            $table->date('expiry_date')->nullable()->comment('有效期');
            $table->bigInteger('annual_fee')->default(0)->comment('年费，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-未激活 2-正常 3-挂失 4-冻结 5-注销');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['card_no'], 'uk_vb_cards_no');
            $table->index(['customer_id'], 'idx_vb_cards_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_cards` COMMENT '虚拟银行-银行卡表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_credit_bills')) {
            Schema::create('app_cmspro_vbank_credit_bills', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('bill_no', 40)->default('')->comment('账单号，全局唯一');
            $table->unsignedBigInteger('card_id')->default(0)->comment('关联卡ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->string('period', 7)->default('')->comment('账期 YYYY-MM');
            $table->bigInteger('total_amount')->default(0)->comment('本期应还总额，单位：分');
            $table->bigInteger('min_repayment')->default(0)->comment('最低还款额，单位：分');
            $table->bigInteger('repaid_amount')->default(0)->comment('已还金额，单位：分');
            $table->bigInteger('interest')->default(0)->comment('透支利息与罚息，单位：分');
            $table->unsignedTinyInteger('overdue_status')->default(0)->comment('逾期状态：0-正常 1-逾期');
            $table->date('bill_date')->nullable()->comment('账单日');
            $table->date('due_date')->nullable()->comment('到期还款日');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-未还清 2-已还清 3-已分期');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['bill_no'], 'uk_vb_bills_no');
            $table->index(['customer_id'], 'idx_vb_bills_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_credit_bills` COMMENT '虚拟银行-信用卡账单表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_installments')) {
            Schema::create('app_cmspro_vbank_installments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('installment_no', 40)->default('')->comment('分期计划号');
            $table->unsignedBigInteger('card_id')->default(0)->comment('关联卡ID');
            $table->unsignedBigInteger('bill_id')->default(0)->comment('关联账单ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->bigInteger('principal')->default(0)->comment('分期本金，单位：分');
            $table->unsignedInteger('periods')->default(0)->comment('总期数');
            $table->unsignedInteger('period_index')->default(0)->comment('当前已还期数');
            $table->bigInteger('period_amount')->default(0)->comment('每期应还，单位：分');
            $table->decimal('fee_rate', 10, 4)->default(0)->comment('分期手续费率（%）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-进行中 2-已结清');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['installment_no'], 'uk_vb_installments_no');
            $table->index(['customer_id'], 'idx_vb_installments_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_installments` COMMENT '虚拟银行-分期计划表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_installments');
        Schema::dropIfExists('app_cmspro_vbank_credit_bills');
        Schema::dropIfExists('app_cmspro_vbank_cards');
    }
};
