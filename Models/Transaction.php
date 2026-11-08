<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-交易流水表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Transaction extends BaseModel
{
    protected $table = 'app_cmspro_vbank_transactions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'txn_no',
        'account_id',
        'counterparty_account_id',
        'customer_id',
        'type',
        'direction',
        'amount',
        'balance_before',
        'balance_after',
        'fee',
        'currency',
        'channel',
        'status',
        'reference_no',
        'description',
        'business_date',
    ];

    protected $casts = [
        'txn_no' => 'string',
        'account_id' => 'integer',
        'counterparty_account_id' => 'integer',
        'customer_id' => 'integer',
        'type' => 'integer',
        'direction' => 'integer',
        'amount' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
        'fee' => 'integer',
        'currency' => 'string',
        'channel' => 'integer',
        'status' => 'integer',
        'reference_no' => 'string',
        'description' => 'string',
        'business_date' => 'date:Y-m-d',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
