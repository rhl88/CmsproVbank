<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-转账指令表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Transfer extends BaseModel
{
    protected $table = 'app_cmspro_vbank_transfers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'transfer_no',
        'from_account_id',
        'to_account_id',
        'to_account_no',
        'to_bank_code',
        'amount',
        'fee',
        'currency',
        'purpose',
        'status',
        'clearing_batch_id',
    ];

    protected $casts = [
        'transfer_no' => 'string',
        'from_account_id' => 'integer',
        'to_account_id' => 'integer',
        'to_account_no' => 'string',
        'to_bank_code' => 'string',
        'amount' => 'integer',
        'fee' => 'integer',
        'currency' => 'string',
        'purpose' => 'string',
        'status' => 'integer',
        'clearing_batch_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
