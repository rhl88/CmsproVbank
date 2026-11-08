<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-银行卡表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Card extends BaseModel
{
    protected $table = 'app_cmspro_vbank_cards';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'card_no',
        'customer_id',
        'account_id',
        'card_type',
        'card_level',
        'credit_limit',
        'used_limit',
        'bill_day',
        'due_day',
        'pin_hash',
        'expiry_date',
        'annual_fee',
        'status',
    ];

    protected $casts = [
        'card_no' => 'string',
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'card_type' => 'integer',
        'card_level' => 'string',
        'credit_limit' => 'integer',
        'used_limit' => 'integer',
        'bill_day' => 'integer',
        'due_day' => 'integer',
        'pin_hash' => 'string',
        'expiry_date' => 'date:Y-m-d',
        'annual_fee' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
