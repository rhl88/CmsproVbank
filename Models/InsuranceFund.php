<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-存款保障基金台账
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class InsuranceFund extends BaseModel
{
    protected $table = 'app_cmspro_vbank_insurance_fund';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'fund_no',
        'direction',
        'amount',
        'balance',
        'customer_id',
        'snapshot',
        'disposed',
        'status',
    ];

    protected $casts = [
        'fund_no' => 'string',
        'direction' => 'integer',
        'amount' => 'integer',
        'balance' => 'integer',
        'customer_id' => 'integer',
        'snapshot' => 'string',
        'disposed' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
