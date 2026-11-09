<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 虚拟银行 v1.0.1 · 补齐三张表的基础 status 字段
 *
 * 背景：v1.0.0 建表时 ledger_entries / interest_rates / audit_logs 遗漏了
 * CMSPRO 规范要求的基础 status 字段。本迁移为已安装库增量补列；全新安装由
 * 000002 / 000003 / 000007 建表迁移直接建出，因此这里用 hasColumn() 跳过，
 * 保证「首次安装」与「版本升级」两条路径都幂等。
 *
 * 配套 SQL：sql/migrations/V1_0_1__add_status_columns.sql（升级）
 *           sql/rollback/R1_0_1__drop_status_columns.sql（回滚）
 */
return new class extends Migration
{
    /** @var array<string, array{comment: string, index: string}> 表名 => 字段备注与索引名 */
    private const STATUS_COLUMNS = [
        'app_cmspro_vbank_ledger_entries' => [
            'comment' => '状态：1-有效 2-冲正',
            'index' => 'idx_vb_entries_status',
        ],
        'app_cmspro_vbank_interest_rates' => [
            'comment' => '状态：1-有效 2-作废',
            'index' => 'idx_vb_rates_status',
        ],
        'app_cmspro_vbank_audit_logs' => [
            'comment' => '状态：1-正常 2-已归档',
            'index' => 'idx_vb_audit_status',
        ],
    ];

    public function up(): void
    {
        foreach (self::STATUS_COLUMNS as $tableName => $definition) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'status')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definition) {
                $table->unsignedTinyInteger('status')->default(1)->comment($definition['comment']);
                $table->index(['status'], $definition['index']);
            });
        }
    }

    public function down(): void
    {
        foreach (self::STATUS_COLUMNS as $tableName => $definition) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'status')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definition) {
                $table->dropIndex($definition['index']);
                $table->dropColumn('status');
            });
        }
    }
};
