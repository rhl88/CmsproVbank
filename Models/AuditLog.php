<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-操作审计日志表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class AuditLog extends BaseModel
{
    protected $table = 'app_cmspro_vbank_audit_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'operator_type',
        'operator_id',
        'module',
        'action',
        'target_id',
        'detail',
        'ip',
        'status',
    ];

    protected $casts = [
        'operator_type' => 'integer',
        'operator_id' => 'integer',
        'module' => 'string',
        'action' => 'string',
        'target_id' => 'integer',
        'detail' => 'string',
        'ip' => 'string',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
