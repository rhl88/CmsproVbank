<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\AuditLog;
use App\Models\ConfigItem;

/**
 * 虚拟银行 · 参数服务
 *
 * 读取优先级：后台设置页写入 config_items 的值 > Config/vbank.php 默认值。
 * 数据库不可用时（安装前/测试早期）自动回退到默认值，保证应用可用。
 */
class SettingsService
{
    /** 配置项 code 前缀，与 Install::seedDefaultConfigs() 的前缀化规则一致 */
    public const CODE_PREFIX = 'app_cmspro_vbank_';

    /**
     * 允许后台设置页写入的配置项白名单
     *
     * 与 Config/vbank.php 及 manifest.json → config_groups 严格一一对应；
     * 设置接口只接受这些键，杜绝 $request->all() 带入任意字段。
     */
    public const ALLOWED_KEYS = [
        'ledger_mode',
        'points_type_id',
        'currency_type_id',
        'base_currency',
        'interest_day_base',
        'bank_capital',
        'insurance_limit',
        'single_limit',
        'daily_limit',
        'aml_threshold',
        'allow_negative_rate',
        'batch_enabled',
        'bank_apply_enabled',
        'bank_min_capital',
        'bank_max_per_user',
        'demand_annual_rate',
        'time_3m_rate',
        'time_6m_rate',
        'time_12m_rate',
        'loan_annual_rate',
        'penalty_annual_rate',
        'transfer_fee_rate',
        'card_annual_fee',
        'credit_apr',
    ];

    /** 请求内缓存，避免同一请求重复查库 */
    private array $cache = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $fallback = config('apps.cmspro.vbank.' . $key, $default);
        try {
            $item = ConfigItem::where('code', self::CODE_PREFIX . $key)->first();
            $value = $item ? $item->value : $fallback;
        } catch (\Throwable $e) {
            $value = $fallback;
        }

        return $this->cache[$key] = $value;
    }

    /**
     * 清空请求内缓存（同一请求内直接改库后需主动调用，测试与批处理使用）
     */
    public function flush(): void
    {
        $this->cache = [];
    }

    public function intVal(string $key): int
    {
        return (int) $this->get($key, 0);
    }

    public function floatVal(string $key): float
    {
        return (float) $this->get($key, 0);
    }

    public function stringVal(string $key): string
    {
        return (string) $this->get($key, '');
    }

    public function boolVal(string $key): bool
    {
        return (int) $this->get($key, 0) === 1;
    }

    /**
     * 返回全部可配置键的当前值（后台设置页展示用）
     */
    public function all(): array
    {
        $result = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $result[$key] = $this->get($key);
        }

        return $result;
    }

    /**
     * 返回全部可配置键的中文展示元信息（名称、控件类型、提示、下拉选项）。
     *
     * 名称取自 config_items.name —— 安装时由 manifest.json → config_groups.items[].title
     * 三向同步写入，因此后台设置页的中文名称与配置声明保持单一数据源，不需要在前端
     * 再维护一份 key → 中文 的硬编码映射。数据库不可用或记录缺失时回退为配置键本身，
     * 保证任何状态下设置页都能渲染，不抛 500。
     *
     * type 为 select 的字段额外回传 options，供前端渲染下拉框；其余类型不携带
     * options，避免前端把文本/数字字段误渲染成下拉框。
     *
     * @return array<string, array{name: string, type: string, tips: string, options?: array}>
     */
    public function meta(): array
    {
        try {
            $items = ConfigItem::where('code', 'like', self::CODE_PREFIX . '%')
                ->get(['code', 'name', 'type', 'tips', 'options'])
                ->keyBy('code');
        } catch (\Throwable $e) {
            $items = collect();
        }

        $result = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $item = $items->get(self::CODE_PREFIX . $key);
            $name = $item ? trim((string) $item->name) : '';
            $type = $item ? (string) $item->type : 'text';

            $result[$key] = [
                'name' => $name !== '' ? $name : $key,
                'type' => $type,
                'tips' => $item ? (string) $item->tips : '',
            ];

            // 仅下拉类型携带选项；options 可能是 JSON 字符串或已转换的数组
            if ($type === 'select') {
                $result[$key]['options'] = $this->normalizeOptions($item ? $item->options : null);
            }
        }

        return $result;
    }

    /**
     * 归一化下拉选项为 [{label, value}, ...]，过滤掉缺值的脏数据。
     */
    private function normalizeOptions(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $options = [];
        foreach ($raw as $option) {
            if (! is_array($option) || ! array_key_exists('value', $option)) {
                continue;
            }

            $value = (string) $option['value'];
            $label = trim((string) ($option['label'] ?? ''));

            $options[] = [
                'label' => $label !== '' ? $label : $value,
                'value' => $value,
            ];
        }

        return $options;
    }

    /**
     * 保存参数：只更新 value，不改动配置结构（结构是 manifest.json 的职责）
     */
    public function save(array $values, int $operatorId = 0): array
    {
        $saved = [];

        foreach ($values as $key => $value) {
            // 白名单兜底：即便调用方绕过控制器，也只接受已声明的配置键
            if (! in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }

            $item = ConfigItem::where('code', self::CODE_PREFIX . $key)->first();
            if (! $item) {
                continue;
            }

            $item->value = is_scalar($value) ? (string) $value : '';
            $item->save();
            $this->cache[$key] = $item->value;
            $saved[$key] = $item->value;
        }

        if ($saved !== []) {
            AuditLog::create([
                'operator_type' => $operatorId > 0 ? 1 : 3,
                'operator_id' => $operatorId,
                'module' => 'settings',
                'action' => '保存银行参数',
                'target_id' => 0,
                'detail' => '更新 ' . count($saved) . ' 项参数',
                'ip' => '',
            ]);
        }

        return $saved;
    }
}
