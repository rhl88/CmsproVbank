<?php

/**
 * 虚拟银行 · 用户中心端数据接口路由
 *
 * 挂载：前缀 api/user/cmspro/vbank，中间件 web + auth:web
 * 所有查询在控制器内强制限定当前登录用户归属的客户与账户。
 */

use App\Apps\CmsproVbank\Controllers\User\AccountController;
use App\Apps\CmsproVbank\Controllers\User\BankController;
use App\Apps\CmsproVbank\Controllers\User\CardController;
use App\Apps\CmsproVbank\Controllers\User\LoanController;
use App\Apps\CmsproVbank\Controllers\User\MarketController;
use App\Apps\CmsproVbank\Controllers\User\OverviewController;
use App\Apps\CmsproVbank\Controllers\User\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/overview', [OverviewController::class, 'overview'])->name('overview.data');

// 账户、存取与定期
Route::get('/accounts', [AccountController::class, 'list'])->name('accounts.list');
Route::get('/accounts/{id}', [AccountController::class, 'show'])->whereNumber('id')->name('accounts.show');
Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
Route::post('/deposit', [AccountController::class, 'deposit'])->name('deposit');
Route::post('/withdraw', [AccountController::class, 'withdraw'])->name('withdraw');
Route::get('/deposits', [AccountController::class, 'deposits'])->name('deposits.list');
Route::post('/deposits', [AccountController::class, 'storeDeposit'])->name('deposits.store');
Route::post('/deposits/{id}/withdraw', [AccountController::class, 'withdrawDeposit'])->whereNumber('id')->name('deposits.withdraw');

// 交易与转账
Route::get('/transactions', [TransactionController::class, 'list'])->name('transactions.list');
Route::post('/transfers', [TransactionController::class, 'transfer'])->name('transfers.store');

// 银行卡与信用卡
Route::get('/cards', [CardController::class, 'list'])->name('cards.list');
Route::post('/cards', [CardController::class, 'store'])->name('cards.store');
Route::post('/cards/{id}/consume', [CardController::class, 'consume'])->whereNumber('id')->name('cards.consume');
Route::get('/credit-bills', [CardController::class, 'bills'])->name('credit-bills.list');
Route::post('/credit-bills/{id}/repay', [CardController::class, 'repayBill'])->whereNumber('id')->name('credit-bills.repay');
Route::get('/installments', [CardController::class, 'installments'])->name('installments.list');
Route::post('/installments', [CardController::class, 'storeInstallment'])->name('installments.store');

// 信贷
Route::get('/loans', [LoanController::class, 'list'])->name('loans.list');
Route::post('/loans', [LoanController::class, 'apply'])->name('loans.apply');
Route::get('/loans/{id}/schedule', [LoanController::class, 'schedule'])->whereNumber('id')->name('loans.schedule');
Route::post('/loans/{id}/repay', [LoanController::class, 'repay'])->whereNumber('id')->name('loans.repay');

// 理财、外汇与票据
Route::get('/wealth-products', [MarketController::class, 'wealthProducts'])->name('wealth-products.list');
Route::post('/wealth/subscribe', [MarketController::class, 'subscribe'])->name('wealth.subscribe');
Route::post('/wealth/redeem', [MarketController::class, 'redeem'])->name('wealth.redeem');
Route::get('/wealth-holdings', [MarketController::class, 'holdings'])->name('wealth-holdings.list');
Route::get('/exchange-rates', [MarketController::class, 'exchangeRates'])->name('exchange-rates.list');
Route::get('/fx-orders', [MarketController::class, 'fxOrders'])->name('fx-orders.list');
Route::post('/fx-orders', [MarketController::class, 'fxOrder'])->name('fx-orders.store');
Route::get('/instruments', [MarketController::class, 'instruments'])->name('instruments.list');
Route::post('/instruments', [MarketController::class, 'storeInstrument'])->name('instruments.store');

// 开设银行：申请、撤销、本人机构资料维护
Route::get('/banks/overview', [BankController::class, 'overview'])->name('banks.overview');
Route::get('/banks', [BankController::class, 'list'])->name('banks.list');
Route::get('/banks/{id}/console', [BankController::class, 'console'])->whereNumber('id')->name('banks.console');
Route::put('/banks/{id}', [BankController::class, 'update'])->whereNumber('id')->name('banks.update');
Route::post('/bank-applications', [BankController::class, 'store'])->name('bank-applications.store');
Route::post('/bank-applications/{id}/cancel', [BankController::class, 'cancel'])->whereNumber('id')->name('bank-applications.cancel');
