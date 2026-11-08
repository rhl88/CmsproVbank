<?php

namespace App\Apps\CmsproVbank\Services\Drivers;

use App\Apps\CmsproVbank\Models\Wallet;
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\Contracts\WalletDriver;
use App\Apps\CmsproVbank\Services\SettingsService;
use Illuminate\Support\Facades\DB;

/**
 * 资金底座：内置独立账本
 *
 * 钱包余额记在应用自己的 wallets 表，完全不依赖其他应用，是默认与最安全的模式。
 */
class InternalWalletDriver implements WalletDriver
{
    public function __construct(private SettingsService $settings)
    {
    }

    public function mode(): string
    {
        return 'internal';
    }

    public function available(): bool
    {
        return true;
    }

    public function balance(int $userId): int
    {
        $wallet = Wallet::where('user_id', $userId)->first();

        return $wallet ? (int) $wallet->balance : 0;
    }

    public function credit(int $userId, int $amountFen, string $description): void
    {
        $this->change($userId, $amountFen);
    }

    public function debit(int $userId, int $amountFen, string $description): void
    {
        $this->change($userId, -$amountFen);
    }

    /**
     * 行级锁保护余额变更，避免并发存取导致超支
     */
    private function change(int $userId, int $delta): void
    {
        if ($delta === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $delta) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            if (! $wallet) {
                $wallet = Wallet::create([
                    'user_id' => $userId,
                    'balance' => 0,
                    'frozen' => 0,
                    'currency' => $this->settings->stringVal('base_currency') ?: 'CNY',
                    'status' => 1,
                ]);
            }

            if ((int) $wallet->status !== 1) {
                throw new BankException('钱包已冻结，无法办理资金业务');
            }

            $after = (int) $wallet->balance + $delta;
            if ($after < 0) {
                throw new BankException('钱包余额不足');
            }

            $wallet->balance = $after;
            $wallet->save();
        });
    }
}
