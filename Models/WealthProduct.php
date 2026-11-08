<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-理财产品表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class WealthProduct extends BaseModel
{
    protected $table = 'app_cmspro_vbank_wealth_products';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'risk_level',
        'net_value',
        'annual_yield',
        'min_amount',
        'quota',
        'sold_amount',
        'term_days',
        'status',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'risk_level' => 'integer',
        'net_value' => 'float',
        'annual_yield' => 'float',
        'min_amount' => 'integer',
        'quota' => 'integer',
        'sold_amount' => 'integer',
        'term_days' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
