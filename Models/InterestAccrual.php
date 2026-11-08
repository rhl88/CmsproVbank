<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-逐日计息明细表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class InterestAccrual extends BaseModel
{
    protected $table = 'app_cmspro_vbank_interest_accruals';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'accrual_date',
        'account_id',
        'deposit_id',
        'balance_snapshot',
        'daily_rate',
        'interest_amount',
        'status',
    ];

    protected $casts = [
        'accrual_date' => 'date:Y-m-d',
        'account_id' => 'integer',
        'deposit_id' => 'integer',
        'balance_snapshot' => 'integer',
        'daily_rate' => 'float',
        'interest_amount' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
