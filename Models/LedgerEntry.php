<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-复式分录表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class LedgerEntry extends BaseModel
{
    protected $table = 'app_cmspro_vbank_ledger_entries';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'voucher_id',
        'ledger_account_id',
        'direction',
        'amount',
        'summary',
        'status',
    ];

    protected $casts = [
        'voucher_id' => 'integer',
        'ledger_account_id' => 'integer',
        'direction' => 'integer',
        'amount' => 'integer',
        'summary' => 'string',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
