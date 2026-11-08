<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-提款队列表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class WithdrawalQueue extends BaseModel
{
    protected $table = 'app_cmspro_vbank_withdrawal_queues';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'customer_id',
        'account_id',
        'amount',
        'paid_amount',
        'status',
        'apply_time',
        'last_pay_time',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'account_id' => 'integer',
        'amount' => 'integer',
        'paid_amount' => 'integer',
        'status' => 'integer',
        'apply_time' => 'datetime:Y-m-d H:i:s',
        'last_pay_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
