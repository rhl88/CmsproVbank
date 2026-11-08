<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Services\Contracts\WalletDriver;
use App\Apps\CmsproVbank\Services\Drivers\FinanceWalletDriver;
use App\Apps\CmsproVbank\Services\Drivers\InternalWalletDriver;
use App\Apps\CmsproVbank\Services\Drivers\PointsWalletDriver;

/**
 * 虚拟银行 · 资金底座门面
 *
 * 后台「资金底座」配置决定客户钱包落在哪套账里；业务层只依赖本门面，
 * 切换底座无需改动存款、转账、贷款等任何业务代码。
 */
class WalletService
{
    public function __construct(private SettingsService $settings)
    {
    }

    public function mode(): string
    {
        $mode = $this->settings->stringVal('ledger_mode');

        return in_array($mode, ['internal', 'points', 'finance'], true) ? $mode : 'internal';
    }

    public function driver(): WalletDriver
    {
        return match ($this->mode()) {
            'points' => new PointsWalletDriver($this->settings),
            'finance' => new FinanceWalletDriver($this->settings),
            default => new InternalWalletDriver($this->settings),
        };
    }

    public function balance(int $userId): int
    {
        return $this->driver()->balance($userId);
    }

    public function credit(int $userId, int $amountFen, string $description): void
    {
        if ($amountFen <= 0) {
            throw new BankException('入账金额必须大于 0');
        }

        $this->driver()->credit($userId, $amountFen, $description);
    }

    public function debit(int $userId, int $amountFen, string $description): void
    {
        if ($amountFen <= 0) {
            throw new BankException('出账金额必须大于 0');
        }

        $this->driver()->debit($userId, $amountFen, $description);
    }

    /**
     * 后台切换底座前的可用性预检，返回三种模式的名称与可用状态
     */
    public function availableModes(): array
    {
        $drivers = [
            new InternalWalletDriver($this->settings),
            new PointsWalletDriver($this->settings),
            new FinanceWalletDriver($this->settings),
        ];

        $labels = [
            'internal' => '独立账本（内置钱包）',
            'points' => '积分钱包（Points 应用）',
            'finance' => '多币种账户（Finance 应用）',
        ];

        $result = [];
        foreach ($drivers as $driver) {
            $result[] = [
                'mode' => $driver->mode(),
                'label' => $labels[$driver->mode()],
                'available' => $driver->available(),
                'current' => $driver->mode() === $this->mode(),
            ];
        }

        return $result;
    }

    /**
     * 切换底座（由后台设置页调用），目标驱动不可用时拒绝切换
     */
    public function switchMode(string $mode, int $operatorId = 0): string
    {
        foreach ($this->availableModes() as $item) {
            if ($item['mode'] === $mode) {
                if (! $item['available']) {
                    throw new BankException('目标资金底座依赖的应用未安装或未启用，无法切换');
                }

                $this->settings->save(['ledger_mode' => $mode], $operatorId);

                return $mode;
            }
        }

        throw new BankException('未知的资金底座类型');
    }
}
