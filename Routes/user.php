<?php

/**
 * 虚拟银行 · 用户中心端页面路由
 *
 * 挂载：前缀 user/cmspro/vbank，中间件 web + auth:web
 * 用户端数据按 user_id 归属隔离；页面为独立完整 HTML，禁止继承 layouts.user。
 */

use App\Apps\CmsproVbank\Controllers\User\AccountController;
use App\Apps\CmsproVbank\Controllers\User\BankController;
use App\Apps\CmsproVbank\Controllers\User\CardController;
use App\Apps\CmsproVbank\Controllers\User\LoanController;
use App\Apps\CmsproVbank\Controllers\User\MarketController;
use App\Apps\CmsproVbank\Controllers\User\OverviewController;
use App\Apps\CmsproVbank\Controllers\User\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/overview', [OverviewController::class, 'index'])->name('overview');
Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
Route::get('/cards', [CardController::class, 'index'])->name('cards');
Route::get('/loans', [LoanController::class, 'index'])->name('loans');
Route::get('/markets', [MarketController::class, 'index'])->name('markets');
Route::get('/banks', [BankController::class, 'index'])->name('banks');
