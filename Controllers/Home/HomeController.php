<?php

namespace App\Apps\CmsproVbank\Controllers\Home;

use App\Apps\CmsproVbank\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 虚拟银行 · 前台门户
 *
 * 控制器只负责参数校验、调用领域服务与统一响应，业务规则不在此层实现。
 */
class HomeController extends Controller
{
    public function index(): mixed
    {
        return $this->page('Home.index');
    }

    public function rates(): mixed
    {
        return $this->page('Home.rates');
    }

    public function products(): mixed
    {
        return $this->page('Home.products');
    }

}
