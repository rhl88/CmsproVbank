<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · core 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_customers')) {
            Schema::create('app_cmspro_vbank_customers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('关联 users 表的前台用户ID');
            $table->string('customer_no', 32)->default('')->comment('客户号，全局唯一');
            $table->unsignedTinyInteger('customer_type')->default(1)->comment('客户类型：1-个人 2-对公');
            $table->string('real_name', 100)->default('')->comment('实名名称或企业全称');
            $table->unsignedTinyInteger('cert_type')->default(1)->comment('证件类型：1-身份证 2-护照 3-营业执照');
            $table->string('cert_no', 64)->default('')->comment('证件号码');
            $table->string('phone', 32)->default('')->comment('联系电话');
            $table->string('email', 120)->default('')->comment('联系邮箱');
            $table->unsignedTinyInteger('risk_level')->default(1)->comment('风险等级：1-低 2-中低 3-中 4-中高 5-高');
            $table->unsignedTinyInteger('kyc_status')->default(0)->comment('KYC 状态：0-未提交 1-待审 2-已通过 3-驳回');
            $table->unsignedTinyInteger('blacklist')->default(0)->comment('是否黑名单：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-冻结 1-正常 2-注销');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['user_id'], 'uk_vb_customers_user');
            $table->unique(['customer_no'], 'uk_vb_customers_no');
            $table->index(['status'], 'idx_vb_customers_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_customers` COMMENT '虚拟银行-客户（KYC）表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_wallets')) {
            Schema::create('app_cmspro_vbank_wallets', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('关联 users 表的前台用户ID');
            $table->bigInteger('balance')->default(0)->comment('可用余额，单位：分');
            $table->bigInteger('frozen')->default(0)->comment('冻结金额，单位：分');
            $table->string('currency', 8)->default('CNY')->comment('币种代码');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-冻结 1-正常');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['user_id'], 'uk_vb_wallets_user');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_wallets` COMMENT '虚拟银行-内置钱包表（独立账本资金底座）'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_accounts')) {
            Schema::create('app_cmspro_vbank_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('所属客户ID');
            $table->string('account_no', 32)->default('')->comment('账号，全局唯一');
            $table->unsignedTinyInteger('account_type')->default(1)->comment('账户类型：1-个人活期 2-定期 3-对公结算 4-保证金 5-内部户 6-现金户 7-保障基金');
            $table->string('currency', 8)->default('CNY')->comment('币种代码');
            $table->bigInteger('balance')->default(0)->comment('账户余额，单位：分');
            $table->bigInteger('available')->default(0)->comment('可用余额，单位：分');
            $table->bigInteger('frozen')->default(0)->comment('冻结金额，单位：分');
            $table->bigInteger('overdraft_limit')->default(0)->comment('透支额度，单位：分');
            $table->bigInteger('daily_turnover')->default(0)->comment('当日累计交易额，单位：分');
            $table->string('branch_code', 32)->default('')->comment('所属网点/机构编码');
            $table->unsignedBigInteger('bank_id')->default(1)->comment('所属银行机构ID，默认 1=官方银行');
            $table->date('open_date')->nullable()->comment('开户日期');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-冻结 1-正常 2-销户 3-挂失');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['account_no'], 'uk_vb_accounts_no');
            $table->index(['customer_id'], 'idx_vb_accounts_customer');
            $table->index(['status'], 'idx_vb_accounts_status');
            $table->index(['bank_id'], 'idx_vb_accounts_bank');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_accounts` COMMENT '虚拟银行-账户表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_currencies')) {
            Schema::create('app_cmspro_vbank_currencies', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 8)->default('')->comment('币种代码，ISO 4217');
            $table->string('name', 64)->default('')->comment('币种名称');
            $table->string('symbol', 8)->default('')->comment('货币符号');
            $table->unsignedTinyInteger('decimal_places')->default(2)->comment('小数位数');
            $table->unsignedTinyInteger('is_base')->default(0)->comment('是否本位币：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['code'], 'uk_vb_currencies_code');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_currencies` COMMENT '虚拟银行-币种表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_exchange_rates')) {
            Schema::create('app_cmspro_vbank_exchange_rates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('from_currency', 8)->default('')->comment('卖出币种');
            $table->string('to_currency', 8)->default('')->comment('买入币种');
            $table->decimal('buy_rate', 18, 6)->default(0)->comment('银行买入价');
            $table->decimal('sell_rate', 18, 6)->default(0)->comment('银行卖出价');
            $table->decimal('middle_rate', 18, 6)->default(0)->comment('中间价');
            $table->date('effective_date')->nullable()->comment('生效日期（UTC）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-失效 1-有效');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['from_currency', 'to_currency', 'effective_date'], 'uk_vb_fx_rate');
            $table->index(['effective_date'], 'idx_vb_fx_rate_date');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_exchange_rates` COMMENT '虚拟银行-汇率牌价表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_exchange_rates');
        Schema::dropIfExists('app_cmspro_vbank_currencies');
        Schema::dropIfExists('app_cmspro_vbank_accounts');
        Schema::dropIfExists('app_cmspro_vbank_wallets');
        Schema::dropIfExists('app_cmspro_vbank_customers');
    }
};
