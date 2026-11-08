<?php

namespace App\Apps\CmsproVbank\Models;

use App\Models\BaseModel;

/**
 * 虚拟银行 · 虚拟银行-客户（KYC）表
 *
 * 继承 BaseModel 统一日期序列化为 Y-m-d H:i:s；时间字段为 create_time / update_time。
 */
class Customer extends BaseModel
{
    protected $table = 'app_cmspro_vbank_customers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'customer_no',
        'customer_type',
        'real_name',
        'cert_type',
        'cert_no',
        'phone',
        'email',
        'risk_level',
        'kyc_status',
        'blacklist',
        'status',
        'remark',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'customer_no' => 'string',
        'customer_type' => 'integer',
        'real_name' => 'string',
        'cert_type' => 'integer',
        'cert_no' => 'string',
        'phone' => 'string',
        'email' => 'string',
        'risk_level' => 'integer',
        'kyc_status' => 'integer',
        'blacklist' => 'integer',
        'status' => 'integer',
        'remark' => 'string',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
