<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-记账凭证表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class LedgerVoucher extends BaseModel
{
    protected $table = 'app_cmspro_vbank_ledger_vouchers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'voucher_no',
        'voucher_type',
        'business_date',
        'summary',
        'total_debit',
        'total_credit',
        'operator_id',
        'status',
    ];

    protected $casts = [
        'voucher_no' => 'string',
        'voucher_type' => 'string',
        'business_date' => 'date:Y-m-d',
        'summary' => 'string',
        'total_debit' => 'integer',
        'total_credit' => 'integer',
        'operator_id' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
