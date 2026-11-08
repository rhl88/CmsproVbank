<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-定期存单表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Deposit extends BaseModel
{
    protected $table = 'app_cmspro_vbank_deposits';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'deposit_no',
        'account_id',
        'customer_id',
        'product_id',
        'principal',
        'locked_rate',
        'term_months',
        'start_date',
        'maturity_date',
        'accrued_interest',
        'status',
        'withdraw_date',
    ];

    protected $casts = [
        'deposit_no' => 'string',
        'account_id' => 'integer',
        'customer_id' => 'integer',
        'product_id' => 'integer',
        'principal' => 'integer',
        'locked_rate' => 'float',
        'term_months' => 'integer',
        'start_date' => 'date:Y-m-d',
        'maturity_date' => 'date:Y-m-d',
        'accrued_interest' => 'integer',
        'status' => 'integer',
        'withdraw_date' => 'date:Y-m-d',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
