<?php

/**
 * 虚拟银行 · 前台展示端路由
 *
 * 挂载：前缀 cmspro/vbank，中间件 web（游客可访问）
 * 路径必须与 manifest.json 的 home_routes 声明一致。
 */

use App\Apps\CmsproVbank\Controllers\Home\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('index');
Route::get('/rates', [HomeController::class, 'rates'])->name('rates');
Route::get('/products', [HomeController::class, 'products'])->name('products');
