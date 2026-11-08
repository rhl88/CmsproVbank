<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-贷款产品表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class LoanProduct extends BaseModel
{
    protected $table = 'app_cmspro_vbank_loan_products';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'annual_rate',
        'min_amount',
        'max_amount',
        'min_periods',
        'max_periods',
        'repayment_method',
        'status',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'annual_rate' => 'float',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
        'min_periods' => 'integer',
        'max_periods' => 'integer',
        'repayment_method' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
