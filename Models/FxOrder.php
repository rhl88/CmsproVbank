<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-结售汇与跨境汇款表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class FxOrder extends BaseModel
{
    protected $table = 'app_cmspro_vbank_fx_orders';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'order_no',
        'customer_id',
        'account_id',
        'from_currency',
        'to_currency',
        'from_amount',
        'to_amount',
        'applied_rate',
        'order_type',
        'beneficiary',
        'swift_code',
        'status',
    ];

    protected $casts = [
        'order_no' => 'string',
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'from_currency' => 'string',
        'to_currency' => 'string',
        'from_amount' => 'integer',
        'to_amount' => 'integer',
        'applied_rate' => 'float',
        'order_type' => 'integer',
        'beneficiary' => 'string',
        'swift_code' => 'string',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
