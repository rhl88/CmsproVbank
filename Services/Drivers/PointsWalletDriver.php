<?php

namespace App\Apps\CmsproVbank\Services\Drivers;

use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\Contracts\WalletDriver;
use App\Apps\CmsproVbank\Services\SettingsService;

/**
 * 资金底座：Points 积分钱包
 *
 * 复用 Points\Services\AccountService 的 earn / deduct / getBalance，
 * 积分最小单位按 1:1 映射为「分」。驱动不可用时给出明确提示，不静默降级。
 */
class PointsWalletDriver implements WalletDriver
{
    private const SERVICE = 'App\\Apps\\Points\\Services\\AccountService';

    public function __construct(private SettingsService $settings)
    {
    }

    public function mode(): string
    {
        return 'points';
    }

    public function available(): bool
    {
        return class_exists(self::SERVICE);
    }

    public function balance(int $userId): int
    {
        return (int) $this->service()->getBalance($userId, $this->typeId());
    }

    public function credit(int $userId, int $amountFen, string $description): void
    {
        $this->service()->earn($userId, $this->typeId(), $amountFen, 'cmspro.vbank', '', $description);
    }

    public function debit(int $userId, int $amountFen, string $description): void
    {
        if ($this->balance($userId) < $amountFen) {
            throw new BankException('积分钱包余额不足');
        }

        $this->service()->deduct($userId, $this->typeId(), $amountFen, 'cmspro.vbank', '', $description);
    }

    private function typeId(): int
    {
        $id = $this->settings->intVal('points_type_id');
        if ($id <= 0) {
            throw new BankException('请先配置 Points 积分类型 ID');
        }

        return $id;
    }

    private function service(): object
    {
        if (! $this->available()) {
            throw new BankException('积分钱包底座不可用：Points 应用未安装或未启用');
        }

        return app(self::SERVICE);
    }
}
