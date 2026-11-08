<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-信用卡账单表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class CreditBill extends BaseModel
{
    protected $table = 'app_cmspro_vbank_credit_bills';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'bill_no',
        'card_id',
        'customer_id',
        'period',
        'total_amount',
        'min_repayment',
        'repaid_amount',
        'interest',
        'overdue_status',
        'bill_date',
        'due_date',
        'status',
    ];

    protected $casts = [
        'bill_no' => 'string',
        'card_id' => 'integer',
        'customer_id' => 'integer',
        'period' => 'string',
        'total_amount' => 'integer',
        'min_repayment' => 'integer',
        'repaid_amount' => 'integer',
        'interest' => 'integer',
        'overdue_status' => 'integer',
        'bill_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
