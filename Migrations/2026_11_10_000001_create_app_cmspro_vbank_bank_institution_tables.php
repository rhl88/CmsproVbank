<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 v1.1.0 · 银行机构与开设申请建表迁移
 *
 * 背景：v1.0.x 全应用是「单一官方银行 + 统一总账」模型，32 张业务表中没有
 * 银行机构实体。v1.1.0 增加「官方直开 + 用户申请开设 + 后台审批」闭环，
 * 因此新增机构表 banks 与申请表 bank_applications 两张独立表，不改动任何
 * 既有业务表结构，保证 v1.0.x 数据与全部领域服务零迁移成本。
 *
 * 两张表共用统一总账与资金底座：机构层负责准入、归属、状态与品牌展示，
 * 资金账本隔离作为后续扩展点（见 doc/扩展指南）。
 *
 * 配套 SQL：sql/migrations/V1_1_0__add_bank_institution_tables.sql（升级）
 *           sql/rollback/R1_1_0__drop_bank_institution_tables.sql（回滚）
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_banks')) {
            Schema::create('app_cmspro_vbank_banks', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('bank_code', 32)->default('')->comment('银行机构代码，全局唯一，大写字母与数字');
                $table->string('name', 100)->default('')->comment('银行全称');
                $table->string('short_name', 50)->default('')->comment('银行简称');
                $table->string('logo', 255)->default('')->comment('机构标识图 URL');
                $table->unsignedTinyInteger('bank_type')->default(1)->comment('机构类型：1-官方银行 2-用户开设银行');
                $table->unsignedBigInteger('owner_user_id')->default(0)->comment('所有者 user_id；官方银行为 0');
                $table->bigInteger('capital')->default(0)->comment('注册资本（分），准入登记用，不进入统一总账');
                $table->string('contact_name', 50)->default('')->comment('负责人姓名');
                $table->string('contact_phone', 32)->default('')->comment('负责人联系电话');
                $table->string('intro', 500)->nullable()->comment('银行简介');
                $table->unsignedTinyInteger('source')->default(1)->comment('开设来源：1-后台官方直开 2-用户申请审批通过');
                $table->unsignedBigInteger('application_id')->default(0)->comment('关联开设申请 ID；官方直开为 0');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-筹建 2-营业中 3-暂停营业 4-已注销');
                $table->date('open_date')->nullable()->comment('开业日期');
                $table->string('remark', 255)->default('')->comment('备注');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique(['bank_code'], 'uk_vb_banks_code');
                $table->index(['status'], 'idx_vb_banks_status');
                $table->index(['bank_type'], 'idx_vb_banks_type');
                $table->index(['owner_user_id'], 'idx_vb_banks_owner');
                $table->index(['source'], 'idx_vb_banks_source');
            });

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE `app_cmspro_vbank_banks` COMMENT '虚拟银行-银行机构表'");
            }
        }

        if (! Schema::hasTable('app_cmspro_vbank_bank_applications')) {
            Schema::create('app_cmspro_vbank_bank_applications', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('application_no', 40)->default('')->comment('申请编号，全局唯一');
                $table->unsignedBigInteger('user_id')->default(0)->comment('申请人 user_id');
                $table->string('bank_code', 32)->default('')->comment('拟用银行机构代码');
                $table->string('bank_name', 100)->default('')->comment('拟用银行全称');
                $table->string('short_name', 50)->default('')->comment('拟用银行简称');
                $table->bigInteger('capital')->default(0)->comment('申报注册资本（分）');
                $table->string('contact_name', 50)->default('')->comment('负责人姓名');
                $table->string('contact_phone', 32)->default('')->comment('负责人联系电话');
                $table->string('intro', 500)->nullable()->comment('设立说明与经营计划');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-待审 2-已通过 3-已驳回 4-已撤销');
                $table->unsignedBigInteger('reviewer_id')->default(0)->comment('审批管理员 ID');
                $table->timestamp('review_time')->nullable()->comment('审批时间');
                $table->string('review_remark', 255)->default('')->comment('审批意见，驳回时必填');
                $table->unsignedBigInteger('bank_id')->default(0)->comment('审批通过后生成的银行机构 ID');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique(['application_no'], 'uk_vb_bank_apps_no');
                $table->index(['user_id'], 'idx_vb_bank_apps_user');
                $table->index(['status'], 'idx_vb_bank_apps_status');
                $table->index(['bank_code'], 'idx_vb_bank_apps_code');
            });

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE `app_cmspro_vbank_bank_applications` COMMENT '虚拟银行-开设银行申请表'");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_bank_applications');
        Schema::dropIfExists('app_cmspro_vbank_banks');
    }
};
