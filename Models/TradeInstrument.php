<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-票据与贸易融资表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class TradeInstrument extends BaseModel
{
    protected $table = 'app_cmspro_vbank_trade_instruments';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'instrument_no',
        'customer_id',
        'instrument_type',
        'amount',
        'currency',
        'drawer',
        'payee',
        'issue_date',
        'expiry_date',
        'status',
        'discount_rate',
    ];

    protected $casts = [
        'instrument_no' => 'string',
        'customer_id' => 'integer',
        'instrument_type' => 'integer',
        'amount' => 'integer',
        'currency' => 'string',
        'drawer' => 'string',
        'payee' => 'string',
        'issue_date' => 'date:Y-m-d',
        'expiry_date' => 'date:Y-m-d',
        'status' => 'integer',
        'discount_rate' => 'float',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
