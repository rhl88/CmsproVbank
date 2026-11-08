<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-理财委托表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class WealthOrder extends BaseModel
{
    protected $table = 'app_cmspro_vbank_wealth_orders';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'order_no',
        'customer_id',
        'account_id',
        'product_id',
        'order_type',
        'amount',
        'shares',
        'net_value',
        'status',
    ];

    protected $casts = [
        'order_no' => 'string',
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'product_id' => 'integer',
        'order_type' => 'integer',
        'amount' => 'integer',
        'shares' => 'float',
        'net_value' => 'float',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
