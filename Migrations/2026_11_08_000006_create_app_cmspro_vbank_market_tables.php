<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · market 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_wealth_products')) {
            Schema::create('app_cmspro_vbank_wealth_products', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 32)->default('')->comment('产品编码');
            $table->string('name', 100)->default('')->comment('产品名称');
            $table->unsignedTinyInteger('risk_level')->default(1)->comment('风险等级：1-低 2-中低 3-中 4-中高 5-高');
            $table->decimal('net_value', 18, 6)->default(1)->comment('单位净值');
            $table->decimal('annual_yield', 10, 4)->default(0)->comment('业绩比较基准（%）');
            $table->bigInteger('min_amount')->default(0)->comment('起购金额，单位：分');
            $table->bigInteger('quota')->default(0)->comment('募集额度，单位：分');
            $table->bigInteger('sold_amount')->default(0)->comment('已售金额，单位：分');
            $table->unsignedInteger('term_days')->default(0)->comment('存续天数，0 表示开放式');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-在售 2-停售 3-已到期');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['code'], 'uk_vb_wealth_products_code');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_wealth_products` COMMENT '虚拟银行-理财产品表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_wealth_holdings')) {
            Schema::create('app_cmspro_vbank_wealth_holdings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('扣款账户ID');
            $table->unsignedBigInteger('product_id')->default(0)->comment('理财产品ID');
            $table->decimal('shares', 18, 6)->default(0)->comment('持有份额');
            $table->bigInteger('cost_amount')->default(0)->comment('投入成本，单位：分');
            $table->bigInteger('market_value')->default(0)->comment('当前市值，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-持有 2-已赎回');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['customer_id'], 'idx_vb_holdings_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_wealth_holdings` COMMENT '虚拟银行-理财持仓表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_wealth_orders')) {
            Schema::create('app_cmspro_vbank_wealth_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 40)->default('')->comment('委托号，全局唯一');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('资金账户ID');
            $table->unsignedBigInteger('product_id')->default(0)->comment('理财产品ID');
            $table->unsignedTinyInteger('order_type')->default(1)->comment('类型：1-申购 2-赎回');
            $table->bigInteger('amount')->default(0)->comment('金额，单位：分');
            $table->decimal('shares', 18, 6)->default(0)->comment('成交份额');
            $table->decimal('net_value', 18, 6)->default(1)->comment('成交净值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-成功 2-已撤销');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['order_no'], 'uk_vb_wealth_orders_no');
            $table->index(['customer_id'], 'idx_vb_wealth_orders_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_wealth_orders` COMMENT '虚拟银行-理财委托表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_fx_orders')) {
            Schema::create('app_cmspro_vbank_fx_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 40)->default('')->comment('业务单号，全局唯一');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('资金账户ID');
            $table->string('from_currency', 8)->default('')->comment('卖出币种');
            $table->string('to_currency', 8)->default('')->comment('买入币种');
            $table->bigInteger('from_amount')->default(0)->comment('卖出金额，单位：分');
            $table->bigInteger('to_amount')->default(0)->comment('买入金额，单位：分');
            $table->decimal('applied_rate', 18, 6)->default(0)->comment('成交汇率');
            $table->unsignedTinyInteger('order_type')->default(1)->comment('类型：1-结售汇 2-跨境汇款');
            $table->string('beneficiary', 120)->default('')->comment('收款人');
            $table->string('swift_code', 32)->default('')->comment('SWIFT 代码');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-待处理 2-已结算 3-已退汇');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['order_no'], 'uk_vb_fx_orders_no');
            $table->index(['customer_id'], 'idx_vb_fx_orders_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_fx_orders` COMMENT '虚拟银行-结售汇与跨境汇款表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_trade_instruments')) {
            Schema::create('app_cmspro_vbank_trade_instruments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('instrument_no', 40)->default('')->comment('票据/函件编号，全局唯一');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->unsignedTinyInteger('instrument_type')->default(1)->comment('类型：1-支票 2-银行汇票 3-商业汇票 4-本票 5-信用证 6-保函');
            $table->bigInteger('amount')->default(0)->comment('票面金额，单位：分');
            $table->string('currency', 8)->default('CNY')->comment('币种代码');
            $table->string('drawer', 120)->default('')->comment('出票人');
            $table->string('payee', 120)->default('')->comment('收款人');
            $table->date('issue_date')->nullable()->comment('开立日');
            $table->date('expiry_date')->nullable()->comment('到期日');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-开立 2-背书 3-贴现 4-承兑 5-兑付 6-作废');
            $table->decimal('discount_rate', 10, 4)->default(0)->comment('贴现率（%）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['instrument_no'], 'uk_vb_instruments_no');
            $table->index(['customer_id'], 'idx_vb_instruments_customer');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_trade_instruments` COMMENT '虚拟银行-票据与贸易融资表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_trade_instruments');
        Schema::dropIfExists('app_cmspro_vbank_fx_orders');
        Schema::dropIfExists('app_cmspro_vbank_wealth_orders');
        Schema::dropIfExists('app_cmspro_vbank_wealth_holdings');
        Schema::dropIfExists('app_cmspro_vbank_wealth_products');
    }
};
