<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 银行机构表
 *
 * v1.1.0 引入的机构层实体：官方后台可直接开设，用户申请经后台审批通过后生成。
 * 机构拥有品牌信息、所有者与生命周期状态；所有机构共用同一套总账与资金底座。
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Bank extends BaseModel
{
    protected $table = 'app_cmspro_vbank_banks';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /** 机构类型 */
    public const TYPE_OFFICIAL = 1;

    public const TYPE_USER = 2;

    /** 开设来源 */
    public const SOURCE_ADMIN = 1;

    public const SOURCE_APPLICATION = 2;

    /** 生命周期状态 */
    public const STATUS_PREPARING = 1;

    public const STATUS_OPERATING = 2;

    public const STATUS_SUSPENDED = 3;

    public const STATUS_CLOSED = 4;

    protected $fillable = [
        'bank_code', 'name', 'short_name', 'logo', 'bank_type', 'owner_user_id',
        'capital', 'contact_name', 'contact_phone', 'intro', 'source',
        'application_id', 'status', 'open_date', 'remark',
    ];

    protected $casts = [
        'bank_code' => 'string',
        'name' => 'string',
        'short_name' => 'string',
        'logo' => 'string',
        'bank_type' => 'integer',
        'owner_user_id' => 'integer',
        'capital' => 'integer',
        'contact_name' => 'string',
        'contact_phone' => 'string',
        'intro' => 'string',
        'source' => 'integer',
        'application_id' => 'integer',
        'status' => 'integer',
        'open_date' => 'string',
        'remark' => 'string',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
