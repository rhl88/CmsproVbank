<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · deposit 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_deposit_products')) {
            Schema::create('app_cmspro_vbank_deposit_products', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 32)->default('')->comment('产品编码');
            $table->string('name', 100)->default('')->comment('产品名称');
            $table->unsignedInteger('term_months')->default(0)->comment('期限（月），0 表示活期');
            $table->decimal('rate_spread', 10, 4)->default(0)->comment('相对基准利率加点（%）');
            $table->bigInteger('min_amount')->default(0)->comment('起存金额，单位：分');
            $table->bigInteger('max_amount')->default(0)->comment('单笔上限，单位：分');
            $table->unsignedTinyInteger('early_withdraw_rule')->default(1)->comment('提前支取规则：1-按活期逐日计息 2-靠档计息');
            $table->unsignedTinyInteger('auto_renew')->default(0)->comment('到期自动转存：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-停售 1-在售');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['code'], 'uk_vb_deposit_products_code');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_deposit_products` COMMENT '虚拟银行-存款产品表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_deposits')) {
            Schema::create('app_cmspro_vbank_deposits', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('deposit_no', 40)->default('')->comment('存单号，全局唯一');
            $table->unsignedBigInteger('account_id')->default(0)->comment('来源活期账户ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('product_id')->default(0)->comment('存款产品ID');
            $table->bigInteger('principal')->default(0)->comment('本金，单位：分');
            $table->decimal('locked_rate', 10, 4)->default(0)->comment('开立时锁定的年利率（%）');
            $table->unsignedInteger('term_months')->default(0)->comment('期限（月）');
            $table->date('start_date')->nullable()->comment('起息日（UTC）');
            $table->date('maturity_date')->nullable()->comment('到期日（UTC）');
            $table->bigInteger('accrued_interest')->default(0)->comment('已计提利息，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-计息中 2-已到期 3-已支取 4-已清退');
            $table->date('withdraw_date')->nullable()->comment('实际支取日（UTC）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['deposit_no'], 'uk_vb_deposits_no');
            $table->index(['customer_id'], 'idx_vb_deposits_customer');
            $table->index(['status'], 'idx_vb_deposits_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_deposits` COMMENT '虚拟银行-定期存单表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_interest_rates')) {
            Schema::create('app_cmspro_vbank_interest_rates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->date('rate_date')->nullable()->comment('利率日期（UTC）');
            $table->decimal('demand_rate', 10, 4)->default(0)->comment('活期年利率（%）');
            $table->decimal('base_rate', 10, 4)->default(0)->comment('基准年利率（%）');
            $table->unsignedTinyInteger('source')->default(1)->comment('来源：1-管理员设定 2-日终生成 3-公开随机');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('设定人ID，0 表示系统');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-有效 2-作废');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['rate_date'], 'uk_vb_rates_date');
            $table->index(['status'], 'idx_vb_rates_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_interest_rates` COMMENT '虚拟银行-每日基准利率表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_interest_accruals')) {
            Schema::create('app_cmspro_vbank_interest_accruals', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->date('accrual_date')->nullable()->comment('计息日期（UTC）');
            $table->unsignedBigInteger('account_id')->default(0)->comment('账户ID');
            $table->unsignedBigInteger('deposit_id')->default(0)->comment('定期存单ID，0 表示活期');
            $table->bigInteger('balance_snapshot')->default(0)->comment('当日计息余额，单位：分');
            $table->decimal('daily_rate', 12, 8)->default(0)->comment('当日日利率（%）');
            $table->bigInteger('interest_amount')->default(0)->comment('当日利息（精确值放大 10000 倍，单位：分）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-已计提 2-已结算');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['accrual_date', 'account_id', 'deposit_id'], 'uk_vb_accrual');
            $table->index(['status'], 'idx_vb_accrual_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_interest_accruals` COMMENT '虚拟银行-逐日计息明细表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_withdrawal_queues')) {
            Schema::create('app_cmspro_vbank_withdrawal_queues', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('来源账户ID');
            $table->bigInteger('amount')->default(0)->comment('申请提款金额，单位：分');
            $table->bigInteger('paid_amount')->default(0)->comment('已补付金额，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-排队中 2-部分支付 3-已付清 4-已取消');
            $table->timestamp('apply_time')->nullable()->comment('申请时间');
            $table->timestamp('last_pay_time')->nullable()->comment('最近补付时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['customer_id'], 'idx_vb_queue_customer');
            $table->index(['status'], 'idx_vb_queue_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_withdrawal_queues` COMMENT '虚拟银行-提款队列表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_insurance_fund')) {
            Schema::create('app_cmspro_vbank_insurance_fund', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('fund_no', 40)->default('')->comment('基金流水号');
            $table->unsignedTinyInteger('direction')->default(1)->comment('方向：1-实缴入账 2-赔付支出');
            $table->bigInteger('amount')->default(0)->comment('金额，单位：分');
            $table->bigInteger('balance')->default(0)->comment('基金余额，单位：分');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('赔付对象客户ID，0 表示无');
            $table->text('snapshot')->nullable()->comment('处置快照 JSON');
            $table->unsignedTinyInteger('disposed')->default(0)->comment('是否已执行一次性处置：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-作废 1-有效');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['disposed'], 'idx_vb_fund_disposed');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_insurance_fund` COMMENT '虚拟银行-存款保障基金台账'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_insurance_fund');
        Schema::dropIfExists('app_cmspro_vbank_withdrawal_queues');
        Schema::dropIfExists('app_cmspro_vbank_interest_accruals');
        Schema::dropIfExists('app_cmspro_vbank_interest_rates');
        Schema::dropIfExists('app_cmspro_vbank_deposits');
        Schema::dropIfExists('app_cmspro_vbank_deposit_products');
    }
};
