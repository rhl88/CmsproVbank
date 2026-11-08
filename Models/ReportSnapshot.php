<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-报表快照表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class ReportSnapshot extends BaseModel
{
    protected $table = 'app_cmspro_vbank_report_snapshots';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'report_date',
        'report_type',
        'content',
        'status',
    ];

    protected $casts = [
        'report_date' => 'date:Y-m-d',
        'report_type' => 'integer',
        'content' => 'string',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
