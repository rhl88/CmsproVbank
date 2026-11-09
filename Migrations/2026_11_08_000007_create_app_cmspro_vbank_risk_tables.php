<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · risk 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_risk_events')) {
            Schema::create('app_cmspro_vbank_risk_events', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedTinyInteger('event_type')->default(1)->comment('事件类型：1-超限 2-大额 3-可疑 4-黑名单 5-异常频次');
            $table->unsignedBigInteger('customer_id')->default(0)->comment('关联客户ID');
            $table->unsignedBigInteger('account_id')->default(0)->comment('关联账户ID');
            $table->unsignedBigInteger('transaction_id')->default(0)->comment('关联交易ID');
            $table->bigInteger('amount')->default(0)->comment('涉及金额，单位：分');
            $table->string('rule_code', 40)->default('')->comment('命中规则编码');
            $table->string('detail', 255)->default('')->comment('事件说明');
            $table->unsignedTinyInteger('level')->default(1)->comment('级别：1-低 2-中 3-高');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-待处理 2-已放行 3-已拦截 4-已上报');
            $table->unsignedBigInteger('handler_id')->default(0)->comment('处理人ID');
            $table->timestamp('handled_at')->nullable()->comment('处理时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['customer_id'], 'idx_vb_risk_customer');
            $table->index(['status'], 'idx_vb_risk_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_risk_events` COMMENT '虚拟银行-风控事件表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_audit_logs')) {
            Schema::create('app_cmspro_vbank_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedTinyInteger('operator_type')->default(3)->comment('操作者类型：1-管理员 2-用户 3-系统');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('操作者ID');
            $table->string('module', 40)->default('')->comment('业务模块');
            $table->string('action', 64)->default('')->comment('操作动作');
            $table->unsignedBigInteger('target_id')->default(0)->comment('目标记录ID');
            $table->string('detail', 255)->default('')->comment('操作详情');
            $table->string('ip', 64)->default('')->comment('来源 IP');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-正常 2-已归档');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['module'], 'idx_vb_audit_module');
            $table->index(['operator_id'], 'idx_vb_audit_operator');
            $table->index(['status'], 'idx_vb_audit_status');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_audit_logs` COMMENT '虚拟银行-操作审计日志表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_clearing_batches')) {
            Schema::create('app_cmspro_vbank_clearing_batches', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('batch_no', 40)->default('')->comment('清算批次号，全局唯一');
            $table->date('batch_date')->nullable()->comment('清算日期');
            $table->unsignedTinyInteger('channel')->default(1)->comment('渠道：1-行内 2-跨行 3-日终');
            $table->unsignedInteger('total_count')->default(0)->comment('笔数');
            $table->bigInteger('total_amount')->default(0)->comment('金额合计，单位：分');
            $table->bigInteger('difference_amount')->default(0)->comment('差错金额，单位：分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-处理中 2-已完成 3-有差错');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['batch_no'], 'uk_vb_clearing_no');
            $table->index(['batch_date'], 'idx_vb_clearing_date');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_clearing_batches` COMMENT '虚拟银行-清算批次表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_clearing_batches');
        Schema::dropIfExists('app_cmspro_vbank_audit_logs');
        Schema::dropIfExists('app_cmspro_vbank_risk_events');
    }
};
