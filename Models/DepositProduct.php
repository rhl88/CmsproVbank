<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-存款产品表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class DepositProduct extends BaseModel
{
    protected $table = 'app_cmspro_vbank_deposit_products';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'term_months',
        'rate_spread',
        'min_amount',
        'max_amount',
        'early_withdraw_rule',
        'auto_renew',
        'status',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'term_months' => 'integer',
        'rate_spread' => 'float',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
        'early_withdraw_rule' => 'integer',
        'auto_renew' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
