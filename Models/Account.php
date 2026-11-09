<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-账户表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Account extends BaseModel
{
    protected $table = 'app_cmspro_vbank_accounts';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'customer_id',
        'account_no',
        'account_type',
        'currency',
        'balance',
        'available',
        'frozen',
        'overdraft_limit',
        'daily_turnover',
        'branch_code',
        'bank_id',
        'open_date',
        'status',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'account_no' => 'string',
        'account_type' => 'integer',
        'currency' => 'string',
        'balance' => 'integer',
        'available' => 'integer',
        'frozen' => 'integer',
        'overdraft_limit' => 'integer',
        'daily_turnover' => 'integer',
        'branch_code' => 'string',
        'open_date' => 'date:Y-m-d',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
