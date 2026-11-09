<?php

/**
 * 虚拟银行 · 后台数据接口路由
 *
 * 挂载：前缀 api/admin/cmspro/vbank，中间件 web + auth:admin + ForceJsonResponse
 * 按业务域分组挂 EnsureVbankPermission，后端按 manifest 声明的权限码兜底校验，
 * 前端按钮显隐仅为交互优化；所有写操作统一返回 ApiResponse，业务异常转 4xxxx。
 */

use App\Apps\CmsproVbank\Controllers\Admin\AccountController;
use App\Apps\CmsproVbank\Controllers\Admin\BankController;
use App\Apps\CmsproVbank\Controllers\Admin\BatchController;
use App\Apps\CmsproVbank\Controllers\Admin\CardController;
use App\Apps\CmsproVbank\Controllers\Admin\CustomerController;
use App\Apps\CmsproVbank\Controllers\Admin\DashboardController;
use App\Apps\CmsproVbank\Controllers\Admin\LoanController;
use App\Apps\CmsproVbank\Controllers\Admin\MarketController;
use App\Apps\CmsproVbank\Controllers\Admin\ReportController;
use App\Apps\CmsproVbank\Controllers\Admin\RiskController;
use App\Apps\CmsproVbank\Controllers\Admin\SettingController;
use App\Apps\CmsproVbank\Controllers\Admin\TransactionController;
use App\Apps\CmsproVbank\Http\Middleware\EnsureVbankPermission;
use Illuminate\Support\Facades\Route;

// 一、总览与总账
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.dashboard.view')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'stats'])->name('dashboard.stats');
    Route::get('/ledger/accounts', [DashboardController::class, 'ledgerAccounts'])->name('ledger.accounts');
    Route::get('/ledger/vouchers', [DashboardController::class, 'vouchers'])->name('ledger.vouchers');
});

// 二、客户与 KYC
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.customer.manage')->group(function () {
    Route::get('/customers', [CustomerController::class, 'list'])->name('customers.list');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{id}/status', [CustomerController::class, 'updateStatus'])->whereNumber('id')->name('customers.status');
    Route::put('/customers/{id}/kyc', [CustomerController::class, 'audit'])->whereNumber('id')->name('customers.kyc');
});

// 三、账户、存款产品、定期与利率
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.account.manage')->group(function () {
    Route::get('/accounts', [AccountController::class, 'list'])->name('accounts.list');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{id}', [AccountController::class, 'show'])->whereNumber('id')->name('accounts.show');
    Route::put('/accounts/{id}/status', [AccountController::class, 'updateStatus'])->whereNumber('id')->name('accounts.status');
    Route::get('/deposit-products', [AccountController::class, 'depositProducts'])->name('deposit-products.list');
    Route::post('/deposit-products', [AccountController::class, 'storeDepositProduct'])->name('deposit-products.store');
    Route::get('/deposits', [AccountController::class, 'deposits'])->name('deposits.list');
    Route::post('/deposits', [AccountController::class, 'storeDeposit'])->name('deposits.store');
    Route::post('/deposits/{id}/withdraw', [AccountController::class, 'withdrawDeposit'])->whereNumber('id')->name('deposits.withdraw');
    Route::get('/rates', [AccountController::class, 'rates'])->name('rates.list');
    Route::post('/rates', [AccountController::class, 'storeRate'])->name('rates.store');
});

// 四、交易、转账、清算与提款队列
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.transaction.manage')->group(function () {
    Route::get('/transactions', [TransactionController::class, 'list'])->name('transactions.list');
    Route::post('/transfers', [TransactionController::class, 'transfer'])->name('transfers.store');
    Route::post('/transfers/{id}/reverse', [TransactionController::class, 'reverse'])->whereNumber('id')->name('transfers.reverse');
    Route::get('/clearing', [TransactionController::class, 'clearing'])->name('clearing.list');
    Route::get('/withdrawal-queues', [TransactionController::class, 'withdrawalQueues'])->name('withdrawal-queues.list');
});

// 五、银行卡、信用卡账单与分期
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.card.manage')->group(function () {
    Route::get('/cards', [CardController::class, 'list'])->name('cards.list');
    Route::post('/cards', [CardController::class, 'store'])->name('cards.store');
    Route::put('/cards/{id}/status', [CardController::class, 'updateStatus'])->whereNumber('id')->name('cards.status');
    Route::post('/cards/{id}/consume', [CardController::class, 'consume'])->whereNumber('id')->name('cards.consume');
    Route::get('/credit-bills', [CardController::class, 'bills'])->name('credit-bills.list');
    Route::post('/credit-bills/{id}/repay', [CardController::class, 'repayBill'])->whereNumber('id')->name('credit-bills.repay');
    Route::get('/installments', [CardController::class, 'installments'])->name('installments.list');
    Route::post('/installments', [CardController::class, 'storeInstallment'])->name('installments.store');
});

// 六、信贷
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.loan.manage')->group(function () {
    Route::get('/loan-products', [LoanController::class, 'products'])->name('loan-products.list');
    Route::post('/loan-products', [LoanController::class, 'storeProduct'])->name('loan-products.store');
    Route::get('/loans', [LoanController::class, 'list'])->name('loans.list');
    Route::post('/loans', [LoanController::class, 'apply'])->name('loans.apply');
    Route::post('/loans/{id}/approve', [LoanController::class, 'approve'])->whereNumber('id')->name('loans.approve');
    Route::post('/loans/{id}/disburse', [LoanController::class, 'disburse'])->whereNumber('id')->name('loans.disburse');
    Route::get('/loans/{id}/schedule', [LoanController::class, 'schedule'])->whereNumber('id')->name('loans.schedule');
    Route::post('/loans/{id}/repay', [LoanController::class, 'repay'])->whereNumber('id')->name('loans.repay');
    Route::get('/repayments', [LoanController::class, 'repayments'])->name('repayments.list');
});

// 七、理财、外汇、票据与存款保障
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.market.manage')->group(function () {
    Route::get('/wealth-products', [MarketController::class, 'wealthProducts'])->name('wealth-products.list');
    Route::post('/wealth-products', [MarketController::class, 'storeWealthProduct'])->name('wealth-products.store');
    Route::get('/wealth-orders', [MarketController::class, 'wealthOrders'])->name('wealth-orders.list');
    Route::post('/wealth-orders', [MarketController::class, 'wealthOrder'])->name('wealth-orders.store');
    Route::get('/currencies', [MarketController::class, 'currencies'])->name('currencies.list');
    Route::post('/currencies', [MarketController::class, 'storeCurrency'])->name('currencies.store');
    Route::get('/exchange-rates', [MarketController::class, 'exchangeRates'])->name('exchange-rates.list');
    Route::post('/exchange-rates', [MarketController::class, 'storeExchangeRate'])->name('exchange-rates.store');
    Route::get('/fx-orders', [MarketController::class, 'fxOrders'])->name('fx-orders.list');
    Route::post('/fx-orders', [MarketController::class, 'fxOrder'])->name('fx-orders.store');
    Route::get('/instruments', [MarketController::class, 'instruments'])->name('instruments.list');
    Route::post('/instruments', [MarketController::class, 'storeInstrument'])->name('instruments.store');
    Route::put('/instruments/{id}', [MarketController::class, 'updateInstrument'])->whereNumber('id')->name('instruments.update');
    Route::get('/insurance-fund', [MarketController::class, 'insuranceFund'])->name('insurance-fund.show');
});

// 八、风控与审计
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.risk.manage')->group(function () {
    Route::get('/risk-events', [RiskController::class, 'events'])->name('risk-events.list');
    Route::post('/risk-events/{id}/handle', [RiskController::class, 'handleEvent'])->whereNumber('id')->name('risk-events.handle');
    Route::get('/audit-logs', [RiskController::class, 'auditLogs'])->name('audit-logs.list');
});

// 九、财务报表
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.report.view')->group(function () {
    Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
    Route::get('/reports/income', [ReportController::class, 'income'])->name('reports.income');
    Route::get('/reports/indicators', [ReportController::class, 'indicators'])->name('reports.indicators');
    Route::get('/reports/snapshots', [ReportController::class, 'snapshots'])->name('reports.snapshots');
});

// 十、日终批处理与提款队列补付
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.batch.run')->group(function () {
    Route::get('/batches', [BatchController::class, 'runs'])->name('batches.list');
    Route::post('/batches', [BatchController::class, 'run'])->name('batches.run');
    Route::post('/withdrawal-queues/process', [BatchController::class, 'processQueue'])->name('withdrawal-queues.process');
});

// 十一、系统设置与资金底座
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.setting.manage')->group(function () {
    Route::get('/settings', [SettingController::class, 'show'])->name('settings.show');
    Route::post('/settings', [SettingController::class, 'save'])->name('settings.save');
    Route::get('/wallet-modes', [SettingController::class, 'walletModes'])->name('settings.wallet-modes');
});

// 十二、银行机构与开设审批（官方直开 / 用户申请 / 后台审批）
Route::middleware(EnsureVbankPermission::class . ':cmspro.vbank.bank.manage')->group(function () {
    Route::get('/bank-stats', [BankController::class, 'stats'])->name('bank-stats');
    Route::get('/banks', [BankController::class, 'list'])->name('banks.list');
    Route::post('/banks', [BankController::class, 'store'])->name('banks.store');
    Route::get('/banks/{id}', [BankController::class, 'show'])->whereNumber('id')->name('banks.show');
    Route::put('/banks/{id}', [BankController::class, 'update'])->whereNumber('id')->name('banks.update');
    Route::put('/banks/{id}/status', [BankController::class, 'updateStatus'])->whereNumber('id')->name('banks.status');
    Route::get('/bank-applications', [BankController::class, 'applications'])->name('bank-applications.list');
    Route::post('/bank-applications/{id}/approve', [BankController::class, 'approve'])->whereNumber('id')->name('bank-applications.approve');
    Route::post('/bank-applications/{id}/reject', [BankController::class, 'reject'])->whereNumber('id')->name('bank-applications.reject');
});
