<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · loan 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_loan_products')) {
            Schema::create('app_cmspro_vbank_loan_products', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 32)->default('')->comment('产品编码');
            $table->string('name', 100)->default('')->comment('产品名称');
            $table->decimal('annual_rate', 10, 4)->default(0)->comment('年利率（%）');
            $table->bigInteger('min_amount')->default(0)->comment('最低额度，单位：分');
            $table->bigInteger('max_amount')->default(0)->comment('最高额度，单位：分');
            $table->unsignedInteger('min_periods')->default(1)->comment('最少期数');
            $table->unsignedInteger('max_periods')->default(36)->comment('最多期数');
            $table->unsignedTinyInteger('repayment_method')->default(1)->comment('还款方式：1-等额本息 2-等额本金 3-先息后本 4-一次性还本付息');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-停售 1-在售');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['code'], 'uk_vb_loan_products_code');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_loan_products` COMMENT '虚拟银行-贷款产品表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_loans')) {
            Schema::create('app_cmspro_vbank_loans', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('loan_no', 40)->default('')->comment('借据号，全局唯一');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('放款入账账户ID');
            $table->unsignedBigInteger('product_id')->default(0)->comment('贷款产品ID');
            $table->bigInteger('principal')->default(0)->comment('合同本金，单位：分');
            $table->bigInteger('outstanding_principal')->default(0)->comment('剩余本金，单位：分');
            $table->decimal('annual_rate', 10, 4)->default(0)->comment('执行年利率（%）');
            $table->unsignedInteger('periods')->default(0)->comment('总期数');
            $table->unsignedInteger('period_index')->default(0)->comment('当前期数');
            $table->unsignedTinyInteger('repayment_method')->default(1)->comment('还款方式：1-等额本息 2-等额本金 3-先息后本 4-一次性还本付息');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-申请 2-审批通过 3-已放款 4-正常还款 5-逾期 6-已结清 7-核销');
            $table->timestamp('disbursed_at')->nullable()->comment('放款时间');
            $table->date('maturity_date')->nullable()->comment('到期日');
            $table->unsignedInteger('overdue_days')->default(0)->comment('逾期天数');
            $table->unsignedTinyInteger('five_level')->default(1)->comment('五级分类：1-正常 2-关注 3-次级 4-可疑 5-损失');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['loan_no'], 'uk_vb_loans_no');
            $table->index(['customer_id'], 'idx_vb_loans_customer');
            $table->index(['status'], 'idx_vb_loans_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_loans` COMMENT '虚拟银行-贷款合同表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_loan_repayments')) {
            Schema::create('app_cmspro_vbank_loan_repayments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('loan_id')->default(0)->comment('关联贷款ID');
            $table->unsignedInteger('period_no')->default(0)->comment('期序号');
            $table->date('due_date')->nullable()->comment('应还日');
            $table->bigInteger('principal')->default(0)->comment('应还本金，单位：分');
            $table->bigInteger('interest')->default(0)->comment('应还利息，单位：分');
            $table->bigInteger('penalty')->default(0)->comment('应还罚息，单位：分');
            $table->bigInteger('paid_principal')->default(0)->comment('已还本金，单位：分');
            $table->bigInteger('paid_interest')->default(0)->comment('已还利息，单位：分');
            $table->bigInteger('paid_penalty')->default(0)->comment('已还罚息，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-未还 2-部分还 3-已还 4-逾期');
            $table->timestamp('paid_at')->nullable()->comment('结清时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['loan_id', 'period_no'], 'uk_vb_repay_plan');
            $table->index(['status'], 'idx_vb_repay_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_loan_repayments` COMMENT '虚拟银行-贷款还款计划表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_loan_repayments');
        Schema::dropIfExists('app_cmspro_vbank_loans');
        Schema::dropIfExists('app_cmspro_vbank_loan_products');
    }
};
