<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-理财持仓表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class WealthHolding extends BaseModel
{
    protected $table = 'app_cmspro_vbank_wealth_holdings';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'customer_id',
        'account_id',
        'product_id',
        'shares',
        'cost_amount',
        'market_value',
        'status',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'product_id' => 'integer',
        'shares' => 'float',
        'cost_amount' => 'integer',
        'market_value' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
