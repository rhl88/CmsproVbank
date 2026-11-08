<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-风控事件表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class RiskEvent extends BaseModel
{
    protected $table = 'app_cmspro_vbank_risk_events';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'event_type',
        'customer_id',
        'account_id',
        'transaction_id',
        'amount',
        'rule_code',
        'detail',
        'level',
        'status',
        'handler_id',
        'handled_at',
    ];

    protected $casts = [
        'event_type' => 'integer',
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'transaction_id' => 'integer',
        'amount' => 'integer',
        'rule_code' => 'string',
        'detail' => 'string',
        'level' => 'integer',
        'status' => 'integer',
        'handler_id' => 'integer',
        'handled_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
