<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 开设银行申请表
 *
 * 用户中心提交，后台审批；通过后事务内生成 Bank 并回写 bank_id。
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class BankApplication extends BaseModel
{
    protected $table = 'app_cmspro_vbank_bank_applications';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /** 审批状态 */
    public const STATUS_PENDING = 1;

    public const STATUS_APPROVED = 2;

    public const STATUS_REJECTED = 3;

    public const STATUS_CANCELLED = 4;

    protected $fillable = [
        'application_no', 'user_id', 'bank_code', 'bank_name', 'short_name',
        'capital', 'contact_name', 'contact_phone', 'intro', 'status',
        'reviewer_id', 'review_time', 'review_remark', 'bank_id',
    ];

    protected $casts = [
        'application_no' => 'string',
        'user_id' => 'integer',
        'bank_code' => 'string',
        'bank_name' => 'string',
        'short_name' => 'string',
        'capital' => 'integer',
        'contact_name' => 'string',
        'contact_phone' => 'string',
        'intro' => 'string',
        'status' => 'integer',
        'reviewer_id' => 'integer',
        'review_time' => 'datetime:Y-m-d H:i:s',
        'review_remark' => 'string',
        'bank_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
