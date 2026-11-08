<?php

namespace App\Apps\CmsproVbank\Services\Contracts;

/**
 * 虚拟银行 · 资金底座驱动契约
 *
 * 「钱包」是客户在银行体系之外的资金存放处，三种实现由后台切换：
 * InternalWalletDriver（应用内独立账本）、PointsWalletDriver（积分钱包）、
 * FinanceWalletDriver（多币种资金账户）。
 *
 * 所有金额单位统一为「分」；外部钱包按其最小单位 1:1 映射为分（见扩展指南）。
 */
interface WalletDriver
{
    /** 驱动标识：internal / points / finance */
    public function mode(): string;

    /** 该驱动依赖的应用是否已安装可用 */
    public function available(): bool;

    /** 查询钱包可用余额（分） */
    public function balance(int $userId): int;

    /** 资金流入钱包（分） */
    public function credit(int $userId, int $amountFen, string $description): void;

    /** 资金流出钱包（分），余额不足须抛 BankException */
    public function debit(int $userId, int $amountFen, string $description): void;
}
