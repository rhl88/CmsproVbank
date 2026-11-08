<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-清算批次表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class ClearingBatch extends BaseModel
{
    protected $table = 'app_cmspro_vbank_clearing_batches';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'batch_no',
        'batch_date',
        'channel',
        'total_count',
        'total_amount',
        'difference_amount',
        'status',
    ];

    protected $casts = [
        'batch_no' => 'string',
        'batch_date' => 'date:Y-m-d',
        'channel' => 'integer',
        'total_count' => 'integer',
        'total_amount' => 'integer',
        'difference_amount' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
