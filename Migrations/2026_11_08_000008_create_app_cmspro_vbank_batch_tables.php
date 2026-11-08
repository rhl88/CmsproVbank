<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 · batch 模块建表迁移（app_cmspro_vbank_ 前缀）
 *
 * 规范要点：表名带应用前缀；up()/down() 幂等；所有字段与表均带中文备注；
 * 时间字段统一 create_time/update_time；表备注仅 MySQL 执行以兼容 SQLite 测试库。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_vbank_batch_runs')) {
            Schema::create('app_cmspro_vbank_batch_runs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('run_no', 40)->default('')->comment('执行编号，全局唯一');
            $table->unsignedTinyInteger('run_type')->default(1)->comment('类型：1-日切 2-月结 3-年结 4-清退 5-队列补付 6-保障处置');
            $table->date('business_date')->nullable()->comment('账务日期');
            $table->timestamp('started_at')->nullable()->comment('开始时间');
            $table->timestamp('finished_at')->nullable()->comment('结束时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-运行中 2-成功 3-失败');
            $table->text('summary')->nullable()->comment('执行摘要 JSON 或失败原因');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['run_no'], 'uk_vb_batch_runs_no');
            $table->index(['run_type'], 'idx_vb_batch_runs_type');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_batch_runs` COMMENT '虚拟银行-批处理执行记录表'");
        }
        }

        if (! Schema::hasTable('app_cmspro_vbank_report_snapshots')) {
            Schema::create('app_cmspro_vbank_report_snapshots', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->date('report_date')->nullable()->comment('报表日期');
            $table->unsignedTinyInteger('report_type')->default(1)->comment('类型：1-资产负债表 2-损益表 3-监管指标');
            $table->text('content')->nullable()->comment('报表内容 JSON');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-作废 1-有效');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['report_date'], 'idx_vb_reports_date');
            });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `app_cmspro_vbank_report_snapshots` COMMENT '虚拟银行-报表快照表'");
        }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vbank_report_snapshots');
        Schema::dropIfExists('app_cmspro_vbank_batch_runs');
    }
};
