<?php

namespace App\Apps\CmsproVbank;

use App\Apps\CmsproVbank\Models\Currency;
use App\Apps\CmsproVbank\Models\DepositProduct;
use App\Apps\CmsproVbank\Models\ExchangeRate;
use App\Apps\CmsproVbank\Models\InterestRate;
use App\Apps\CmsproVbank\Models\LoanProduct;
use App\Apps\CmsproVbank\Models\WealthProduct;
use App\Apps\CmsproVbank\Services\BankInstitutionService;
use App\Apps\CmsproVbank\Services\LedgerService;
use App\Apps\CmsproVbank\Services\SettingsService;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 虚拟银行 · 安装 / 卸载 / 升级脚本
 *
 * install()：迁移兜底 → 配置三向同步 → 会计科目与产品种子数据 → 实收资本注入
 * uninstall()：清理配置 → 迁移回滚（由 down() 删表）→ 清缓存
 * upgrade()：增量迁移补执行 → 配置三向同步（绝不覆盖用户已设 value）
 */
class Install
{
    private const APP_ID = ServiceProvider::APP_ID;

    private const CODE_PREFIX = 'app_cmspro_vbank_';

    private const LOG_TAG = '[cmspro.vbank][install] ';

    /**
     * 升级时待清理的废弃文件清单（相对应用根目录）。
     *
     * 安装包升级走 extractTo() 解压覆盖、只覆盖不删除，历史版本若删除或重命名过文件，
     * 必须在此登记，否则残留文件被 autoload 命中会引发难以排查的异常。
     * v1.0.1（中间件、增量迁移、SQL 脚本）与 v1.1.0（机构表、服务、控制器、视图、测试）
     * 均只新增文件，无删除或重命名，故为空数组；
     * 运行时数据目录（storage/、public/uploads/）禁止列入本清单。
     */
    private const DEPRECATED_FILES = [];

    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->seedDefaults();
        Log::info(self::LOG_TAG . '安装完成');
    }

    public function uninstall(): void
    {
        $this->removeConfigs();
        $this->rollbackMigrations();
        Log::info(self::LOG_TAG . '卸载完成');
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->purgeDeprecatedFiles();
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->seedDefaults();
        Log::info(self::LOG_TAG . "升级完成：{$fromVersion} → {$toVersion}");
    }

    /**
     * 逐项清理历史版本残留文件；仅删除清单内的具体文件，绝不递归删除目录。
     */
    protected function purgeDeprecatedFiles(): void
    {
        foreach (self::DEPRECATED_FILES as $relative) {
            $absolute = __DIR__ . '/' . ltrim($relative, '/');
            if (is_file($absolute)) {
                @unlink($absolute);
                Log::info(self::LOG_TAG . '清理废弃文件', ['file' => $relative]);
            }
        }
    }

    /**
     * 应用目录不在 Laravel 默认迁移扫描路径，此处 require + up() 兜底，
     * 并写入 migrations 表记录，避免 php artisan migrate 重复执行。
     */
    protected function runMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            try {
                $migration = require $file;
                if (method_exists($migration, 'up')) {
                    $migration->up();
                    DB::table('migrations')->insert([
                        'migration' => $name,
                        'batch' => (int) DB::table('migrations')->max('batch') + 1,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移执行失败', ['file' => basename($file), 'error' => $e->getMessage()]);
            }
        }
    }

    /**
     * 逆序回滚，仅处理 migrations 表有记录者；表删除完全由迁移 down() 负责
     */
    protected function rollbackMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];

        foreach (array_reverse($files) as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (! DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            try {
                $migration = require $file;
                if (method_exists($migration, 'down')) {
                    $migration->down();
                    DB::table('migrations')->where('migration', $name)->delete();
                }
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移回滚失败', ['file' => basename($file), 'error' => $e->getMessage()]);
            }
        }
    }

    /**
     * 配置三向同步：以 manifest.json 为唯一基准
     * manifest 有 + DB 无 → 写入默认 value；manifest 有 + DB 有 → 只同步结构；
     * manifest 无 + DB 有 → 删除残留；最后清理无子项的空配置组。
     */
    protected function seedDefaultConfigs(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__ . '/manifest.json'), true);
        if (! is_array($manifest)) {
            return;
        }

        $codes = [];
        foreach (($manifest['config_groups'] ?? []) as $groupIndex => $groupDef) {
            $groupCode = self::CODE_PREFIX . $groupDef['name'];
            $group = ConfigGroup::updateOrCreate(
                ['code' => $groupCode],
                [
                    'name' => (string) $groupDef['title'],
                    'app_id' => self::APP_ID,
                    'sort' => (int) $groupIndex,
                    'status' => 1,
                ]
            );

            foreach (($groupDef['items'] ?? []) as $index => $item) {
                $code = self::CODE_PREFIX . $item['name'];
                $codes[] = $code;

                $existing = ConfigItem::where('code', $code)->first();
                if ($existing) {
                    // 绝不覆盖用户在后台设置页保存的 value
                    $existing->update([
                        'group_id' => $group->id,
                        'name' => (string) $item['title'],
                        'type' => (string) ($item['type'] ?? 'text'),
                        'tips' => (string) ($item['tips'] ?? ''),
                        'sort' => (int) $index,
                        'status' => 1,
                    ]);
                    continue;
                }

                ConfigItem::create([
                    'code' => $code,
                    'group_id' => $group->id,
                    'name' => (string) $item['title'],
                    'type' => (string) ($item['type'] ?? 'text'),
                    'value' => (string) ($item['value'] ?? ''),
                    'options' => isset($item['options']) ? json_encode($item['options'], JSON_UNESCAPED_UNICODE) : null,
                    'tips' => (string) ($item['tips'] ?? ''),
                    'sort' => (int) $index,
                    'status' => 1,
                ]);
            }
        }

        if ($codes !== []) {
            ConfigItem::where('code', 'like', self::CODE_PREFIX . '%')
                ->whereNotIn('code', $codes)->delete();
        }
        ConfigGroup::where('app_id', self::APP_ID)->doesntHave('items')->delete();
    }

    protected function removeConfigs(): void
    {
        ConfigItem::where('code', 'like', self::CODE_PREFIX . '%')->delete();
        ConfigGroup::where('app_id', self::APP_ID)->delete();
    }

    /**
     * 种子数据：内置官方银行机构、会计科目、币种与牌价、存贷款产品、理财产品、
     * 当日基准利率、实收资本。全部使用 firstOrCreate / updateOrCreate，保证重复安装与升级幂等。
     */
    protected function seedDefaults(): void
    {
        $settings = app(SettingsService::class);
        app(BankInstitutionService::class)->ensureOfficialBank();
        $ledger = app(LedgerService::class);
        $ledger->ensureAccounts();
        $ledger->capitalize($settings->intVal('bank_capital'));

        foreach ([
            ['CNY', '人民币', '¥', 1],
            ['USD', '美元', '$', 0],
            ['EUR', '欧元', '€', 0],
            ['HKD', '港元（中国香港）', 'HK$', 0],
            ['JPY', '日元', '¥', 0],
        ] as [$code, $name, $symbol, $isBase]) {
            Currency::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'symbol' => $symbol, 'decimal_places' => 2, 'is_base' => $isBase, 'status' => 1]
            );
        }

        $today = gmdate('Y-m-d');
        ExchangeRate::firstOrCreate(
            ['from_currency' => 'CNY', 'to_currency' => 'USD', 'effective_date' => $today],
            ['buy_rate' => 0.1385, 'sell_rate' => 0.1402, 'middle_rate' => 0.13935, 'status' => 1]
        );
        ExchangeRate::firstOrCreate(
            ['from_currency' => 'USD', 'to_currency' => 'CNY', 'effective_date' => $today],
            ['buy_rate' => 7.1000, 'sell_rate' => 7.1800, 'middle_rate' => 7.1400, 'status' => 1]
        );

        foreach ([
            ['DEMAND', '活期存款', 0, 0.0, 0, 0],
            ['TIME3M', '三个月定期', 3, 1.0, 10000, 100000000000],
            ['TIME6M', '六个月定期', 6, 2.0, 10000, 100000000000],
            ['TIME12M', '一年期定期', 12, 3.0, 10000, 100000000000],
            ['TIME36M', '三年期大额存单', 36, 3.6, 20000000, 100000000000],
        ] as [$code, $name, $months, $spread, $min, $max]) {
            DepositProduct::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'term_months' => $months, 'rate_spread' => $spread,
                 'min_amount' => $min, 'max_amount' => $max, 'early_withdraw_rule' => 1,
                 'auto_renew' => 0, 'status' => 1]
            );
        }

        foreach ([
            ['CONSUME', '个人消费贷款', 4.35, 1, 36],
            ['HOUSE', '个人住房贷款', 3.85, 12, 360],
            ['BIZ', '小微经营贷款', 5.20, 3, 60],
        ] as [$code, $name, $rate, $min, $max]) {
            LoanProduct::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'annual_rate' => $rate, 'min_amount' => 100000,
                 'max_amount' => 100000000000, 'min_periods' => $min, 'max_periods' => $max,
                 'repayment_method' => 1, 'status' => 1]
            );
        }

        foreach ([
            ['WB001', '稳健添利 90 天', 1, 2.85, 90],
            ['WB002', '平衡增利 180 天', 3, 4.10, 180],
        ] as [$code, $name, $risk, $yield, $days]) {
            WealthProduct::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'risk_level' => $risk, 'net_value' => 1.0,
                 'annual_yield' => $yield, 'min_amount' => 100000, 'quota' => 100000000000,
                 'sold_amount' => 0, 'term_days' => $days, 'status' => 1]
            );
        }

        InterestRate::firstOrCreate(
            ['rate_date' => $today],
            ['demand_rate' => $settings->floatVal('demand_annual_rate'),
             'base_rate' => $settings->floatVal('demand_annual_rate'),
             'source' => 1, 'operator_id' => 0]
        );
    }
}
