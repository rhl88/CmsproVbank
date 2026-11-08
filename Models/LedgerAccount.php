<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-会计科目表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class LedgerAccount extends BaseModel
{
    protected $table = 'app_cmspro_vbank_ledger_accounts';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'category',
        'direction',
        'balance',
        'status',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'category' => 'integer',
        'direction' => 'integer',
        'balance' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
