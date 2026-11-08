<?php

namespace App\Apps\CmsproVbank\Services;

/**
 * 虚拟银行 · 业务异常
 *
 * 所有 Service 抛出的可预期业务错误统一使用本异常，
 * 控制器捕获后转成 ApiResponse::error(4xxxx, ...) 返回，避免 500。
 */
class BankException extends \RuntimeException
{
}
