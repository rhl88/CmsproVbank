<?php

/**
 * 虚拟银行 · 前台公开数据接口
 *
 * 挂载：前缀 api/cmspro/vbank，中间件 web + throttle:60,1
 * 仅返回公开信息（利率、汇率、产品、营业中的银行机构名录），不返回任何客户数据。
 */

use App\Apps\CmsproVbank\Controllers\HomeApi\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/rates', [PublicController::class, 'rates'])->name('rates');
Route::get('/products', [PublicController::class, 'products'])->name('products');
Route::get('/summary', [PublicController::class, 'summary'])->name('summary');
Route::get('/banks', [PublicController::class, 'banks'])->name('banks');
