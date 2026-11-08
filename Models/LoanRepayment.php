<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-贷款还款计划表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class LoanRepayment extends BaseModel
{
    protected $table = 'app_cmspro_vbank_loan_repayments';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'loan_id',
        'period_no',
        'due_date',
        'principal',
        'interest',
        'penalty',
        'paid_principal',
        'paid_interest',
        'paid_penalty',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'loan_id' => 'integer',
        'period_no' => 'integer',
        'due_date' => 'date:Y-m-d',
        'principal' => 'integer',
        'interest' => 'integer',
        'penalty' => 'integer',
        'paid_principal' => 'integer',
        'paid_interest' => 'integer',
        'paid_penalty' => 'integer',
        'status' => 'integer',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
