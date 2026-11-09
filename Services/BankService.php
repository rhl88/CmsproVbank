<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\ServiceProvider;

/**
 * 虚拟银行 · 对外服务门面
 *
 * 其他应用只需依赖本类即可调用银行能力，无需了解内部服务拆分；
 * 所有业务规则仍在各领域 Service 中执行，本类只做转发。
 */
class BankService
{
    public const APP_ID = ServiceProvider::APP_ID;

    public function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    public function wallet(): WalletService
    {
        return app(WalletService::class);
    }

    public function ledger(): LedgerService
    {
        return app(LedgerService::class);
    }

    public function customers(): CustomerService
    {
        return app(CustomerService::class);
    }

    public function accounts(): AccountService
    {
        return app(AccountService::class);
    }

    public function interest(): InterestService
    {
        return app(InterestService::class);
    }

    public function transfers(): TransferService
    {
        return app(TransferService::class);
    }

    public function cards(): CardService
    {
        return app(CardService::class);
    }

    public function loans(): LoanService
    {
        return app(LoanService::class);
    }

    public function fx(): FxService
    {
        return app(FxService::class);
    }

    public function wealth(): WealthService
    {
        return app(WealthService::class);
    }

    public function trade(): TradeService
    {
        return app(TradeService::class);
    }

    public function risk(): RiskService
    {
        return app(RiskService::class);
    }

    public function batch(): BatchService
    {
        return app(BatchService::class);
    }

    public function reports(): ReportService
    {
        return app(ReportService::class);
    }

    /**
     * 银行机构与开设申请（官方直开 / 用户申请 / 后台审批 / 公开名录）
     */
    public function banks(): BankInstitutionService
    {
        return app(BankInstitutionService::class);
    }

    /**
     * 快捷：查询某用户在银行的活期余额（分）
     */
    public function demandBalance(int $userId): int
    {
        $customer = $this->customers()->findByUser($userId);
        if (! $customer) {
            return 0;
        }

        return (int) \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)
            ->where('account_type', 1)->sum('balance');
    }

    /**
     * 快捷：客户钱包余额（受当前资金底座影响）
     */
    public function walletBalance(int $userId): int
    {
        return $this->wallet()->balance($userId);
    }
}
