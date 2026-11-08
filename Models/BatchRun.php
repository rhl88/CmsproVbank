<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-批处理执行记录表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class BatchRun extends BaseModel
{
    protected $table = 'app_cmspro_vbank_batch_runs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'run_no',
        'run_type',
        'business_date',
        'started_at',
        'finished_at',
        'status',
        'summary',
    ];

    protected $casts = [
        'run_no' => 'string',
        'run_type' => 'integer',
        'business_date' => 'date:Y-m-d',
        'started_at' => 'datetime:Y-m-d H:i:s',
        'finished_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
        'summary' => 'string',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
