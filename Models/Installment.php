<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-分期计划表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Installment extends BaseModel
{
    protected $table = 'app_cmspro_vbank_installments';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'installment_no',
        'card_id',
        'bill_id',
        'customer_id',
        'principal',
        'periods',
        'period_index',
        'period_amount',
        'fee_rate',
        'status',
    ];

    protected $casts = [
        'installment_no' => 'string',
        'card_id' => 'integer',
        'bill_id' => 'integer',
        'customer_id' => 'integer',
        'principal' => 'integer',
        'periods' => 'integer',
        'period_index' => 'integer',
        'period_amount' => 'integer',
        'fee_rate' => 'float',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
