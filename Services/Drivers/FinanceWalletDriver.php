<?php

namespace App\Apps\CmsproVbank\Services\Drivers;

use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\Contracts\WalletDriver;
use App\Apps\CmsproVbank\Services\SettingsService;

/**
 * 资金底座：Finance 多币种资金账户
 *
 * Finance 账户以「元」为单位存储浮点余额，本驱动负责与银行「分」单位的换算：
 * 出账 fen → yuan = fen / 100，入账 yuan → fen = round(yuan × 100)。
 */
class FinanceWalletDriver implements WalletDriver
{
    private const SERVICE = 'App\\Apps\\Finance\\Services\\AccountService';

    public function __construct(private SettingsService $settings)
    {
    }

    public function mode(): string
    {
        return 'finance';
    }

    public function available(): bool
    {
        return class_exists(self::SERVICE);
    }

    public function balance(int $userId): int
    {
        return (int) round($this->service()->getBalance($userId, $this->typeId()) * 100);
    }

    public function credit(int $userId, int $amountFen, string $description): void
    {
        $this->service()->recharge(
            $userId,
            $this->typeId(),
            $amountFen / 100,
            'cmspro.vbank',
            '',
            $description
        );
    }

    public function debit(int $userId, int $amountFen, string $description): void
    {
        if ($this->balance($userId) < $amountFen) {
            throw new BankException('资金账户余额不足');
        }

        $this->service()->deduct(
            $userId,
            $this->typeId(),
            $amountFen / 100,
            'cmspro.vbank',
            '',
            $description
        );
    }

    private function typeId(): int
    {
        $id = $this->settings->intVal('currency_type_id');
        if ($id <= 0) {
            throw new BankException('请先配置 Finance 资金类型 ID');
        }

        return $id;
    }

    private function service(): object
    {
        if (! $this->available()) {
            throw new BankException('多币种账户底座不可用：Finance 应用未安装或未启用');
        }

        return app(self::SERVICE);
    }
}
