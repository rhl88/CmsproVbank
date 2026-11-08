<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-贷款合同表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Loan extends BaseModel
{
    protected $table = 'app_cmspro_vbank_loans';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'loan_no',
        'customer_id',
        'account_id',
        'product_id',
        'principal',
        'outstanding_principal',
        'annual_rate',
        'periods',
        'period_index',
        'repayment_method',
        'status',
        'disbursed_at',
        'maturity_date',
        'overdue_days',
        'five_level',
    ];

    protected $casts = [
        'loan_no' => 'string',
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'product_id' => 'integer',
        'principal' => 'integer',
        'outstanding_principal' => 'integer',
        'annual_rate' => 'float',
        'periods' => 'integer',
        'period_index' => 'integer',
        'repayment_method' => 'integer',
        'status' => 'integer',
        'disbursed_at' => 'datetime:Y-m-d H:i:s',
        'maturity_date' => 'date:Y-m-d',
        'overdue_days' => 'integer',
        'five_level' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
