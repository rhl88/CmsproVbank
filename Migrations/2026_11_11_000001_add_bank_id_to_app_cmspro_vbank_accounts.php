<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v1.1.8 增量：为账户表补 bank_id（所属银行机构）。
 *
 * 背景：accounts 原本只能用 branch_code 表示网点，但 branch_code 与 banks.bank_code
 * 并不构成对应关系，导致无法判断账户属于哪家银行。本迁移新增 bank_id，
 * 默认 1（官方银行），并对存量数据按「官方银行真实 id」回填，避免写死 1 在
 * 官方银行 id 不是 1 的环境中失效。
 *
 * 幂等：hasTable / hasColumn 双重判断，重复执行安全。
 */
return new class extends Migration
{
    private const TABLE = 'app_cmspro_vbank_accounts';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        if (! Schema::hasColumn(self::TABLE, 'bank_id')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unsignedBigInteger('bank_id')
                    ->default(1)
                    ->after('branch_code')
                    ->comment('所属银行机构ID，默认 1=官方银行');

                $table->index(['bank_id'], 'idx_vb_accounts_bank');
            });
        }

        // 回填：把 bank_id 指向「官方银行」的真实主键；找不到时退回最小 id，仍为空则置 0
        $officialId = (int) DB::table('app_cmspro_vbank_banks')->where('bank_code', 'OFFICIAL')->value('id');
        if ($officialId <= 0) {
            $officialId = (int) DB::table('app_cmspro_vbank_banks')->min('id');
        }

        DB::table(self::TABLE)
            ->where('bank_id', 0)
            ->orWhereNull('bank_id')
            ->update(['bank_id' => $officialId > 0 ? $officialId : 0]);
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE) || ! Schema::hasColumn(self::TABLE, 'bank_id')) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->dropIndex('idx_vb_accounts_bank');
            $table->dropColumn('bank_id');
        });
    }
};