<?php

/**
 * 虚拟银行 · 后台管理端页面路由
 *
 * 挂载：前缀 admin/cmspro/vbank，中间件 web + auth:admin + permission:admin
 * 每个页面均为独立完整 HTML（iframe 多标签页模式，禁止继承 layouts.admin）。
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
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/customers', [CustomerController::class, 'index'])->name('customers');
Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
Route::get('/deposits', [AccountController::class, 'depositsPage'])->name('deposits');
Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
Route::get('/cards', [CardController::class, 'index'])->name('cards');
Route::get('/loans', [LoanController::class, 'index'])->name('loans');
Route::get('/markets', [MarketController::class, 'index'])->name('markets');
Route::get('/risks', [RiskController::class, 'index'])->name('risks');
Route::get('/reports', [ReportController::class, 'index'])->name('reports');
Route::get('/batches', [BatchController::class, 'index'])->name('batches');
Route::get('/settings', [SettingController::class, 'index'])->name('settings');
Route::get('/banks', [BankController::class, 'index'])->name('banks');
Route::get('/bank-applications', [BankController::class, 'applicationsPage'])->name('bank-applications');
