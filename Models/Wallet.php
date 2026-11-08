<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-内置钱包表（独立账本资金底座）
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Wallet extends BaseModel
{
    protected $table = 'app_cmspro_vbank_wallets';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'balance',
        'frozen',
        'currency',
        'status',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'balance' => 'integer',
        'frozen' => 'integer',
        'currency' => 'string',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
