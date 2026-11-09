<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-每日基准利率表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class InterestRate extends BaseModel
{
    protected $table = 'app_cmspro_vbank_interest_rates';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'rate_date',
        'demand_rate',
        'base_rate',
        'source',
        'operator_id',
        'status',
    ];

    protected $casts = [
        'rate_date' => 'date:Y-m-d',
        'demand_rate' => 'float',
        'base_rate' => 'float',
        'source' => 'integer',
        'operator_id' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
