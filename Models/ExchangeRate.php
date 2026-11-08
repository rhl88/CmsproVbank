<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-汇率牌价表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class ExchangeRate extends BaseModel
{
    protected $table = 'app_cmspro_vbank_exchange_rates';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'from_currency',
        'to_currency',
        'buy_rate',
        'sell_rate',
        'middle_rate',
        'effective_date',
        'status',
    ];

    protected $casts = [
        'from_currency' => 'string',
        'to_currency' => 'string',
        'buy_rate' => 'float',
        'sell_rate' => 'float',
        'middle_rate' => 'float',
        'effective_date' => 'date:Y-m-d',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
