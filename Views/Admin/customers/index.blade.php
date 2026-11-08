<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>客户管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        body { padding: 15px; }
        .vbank-tip { color: #666; font-size: 13px; line-height: 1.8; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        #formPanel .layui-form-item { margin-bottom: 12px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header"><strong>客户管理</strong></div>
<div class="layui-card-body" style="color:#666;font-size:13px;">客户与系统 users 表一一对应，存款、转账、贷款等业务要求 KYC 状态为 2（已通过）。</div>        <div class="layui-card-body">
            <form class="layui-form" id="searchForm">
                <div class="layui-form-item layui-row layui-col-space15">
                    <div class="layui-col-md4">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-block"><input type="text" name="keyword" placeholder="输入关键词" class="layui-input" autocomplete="off"></div>
                    </div>
                    <div class="layui-col-md3">
                        <label class="layui-form-label">每页</label>
                        <div class="layui-input-block">
                            <select name="per_page"><option value="15">15 条</option><option value="30">30 条</option><option value="50">50 条</option></select>
                        </div>
                    </div>
                    <div class="layui-col-md3" style="text-align:right; padding-top:5px;">
                        <button type="button" class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">重置</button>
                    </div>
                </div>
            </form>
            <div class="layui-btn-container" style="margin: 8px 0;">
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="open">开户</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="status">冻结/解冻</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="kyc">KYC 审核</button>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">用户 ID</label>
                    <div class="layui-input-block"><input type="number" name="user_id" placeholder="请输入用户 ID" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">实名名称</label>
                    <div class="layui-input-block"><input type="text" name="real_name" placeholder="请输入实名名称" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">证件号码</label>
                    <div class="layui-input-block"><input type="text" name="cert_no" placeholder="请输入证件号码" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">证件类型</label>
                    <div class="layui-input-block"><input type="number" name="cert_type" placeholder="请输入证件类型" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">联系电话</label>
                    <div class="layui-input-block"><input type="text" name="phone" placeholder="请输入联系电话" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">邮箱</label>
                    <div class="layui-input-block"><input type="text" name="email" placeholder="请输入邮箱" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">客户类型</label>
                    <div class="layui-input-block"><input type="number" name="customer_type" placeholder="请输入客户类型" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">风险等级</label>
                    <div class="layui-input-block"><input type="number" name="risk_level" placeholder="请输入风险等级" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">记录 ID</label>
                    <div class="layui-input-block"><input type="number" name="id" placeholder="请输入记录 ID" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-block"><input type="number" name="status" placeholder="请输入状态" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">KYC 状态</label>
                    <div class="layui-input-block"><input type="number" name="kyc_status" placeholder="请输入KYC 状态" class="layui-input" autocomplete="off"></div>
                </div>
    </form>
    <div class="bottom"><div class="button-container">
        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSubmit">提交</button>
        <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel">取消</button>
    </div></div>
</div>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.$;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });
    form.render();
    var actions = {"open": {"label": "开户", "url": "/api/admin/cmspro/vbank/customers", "method": "POST", "fields": ["user_id", "real_name", "cert_no", "cert_type", "phone", "email", "customer_type", "risk_level"]}, "status": {"label": "冻结/解冻", "url": "/api/admin/cmspro/vbank/customers/{id}/status", "method": "PUT", "fields": ["id", "status"]}, "kyc": {"label": "KYC 审核", "url": "/api/admin/cmspro/vbank/customers/{id}/kyc", "method": "PUT", "fields": ["id", "kyc_status", "risk_level"]}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/admin/cmspro/vbank/customers',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'customer_no',title:'客户号',width:200},{field:'real_name',title:'名称'},{field:'cert_no',title:'证件号',width:180},{field:'kyc_status',title:'KYC',width:90},{field:'risk_level',title:'风险等级',width:90},{field:'status',title:'状态',width:90},{field:'create_time',title:'开户时间',width:170}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null;
    $('.op-btn').on('click', function () {
        var cfg = actions[$(this).data('action')];
        if (!cfg) return;
        currentCfg = cfg;
        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        cfg.fields.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });
        form.render();
        currentIndex = layer.open({ type: 1, title: cfg.label, area: ['560px', '470px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    });
    $('#btnCancel').on('click', function () { layer.close(currentIndex); });
    $('#btnSubmit').on('click', function () {
        if (!currentCfg) return;
        var data = {};
        currentCfg.fields.forEach(function (name) {
            var v = $('#opForm [name="' + name + '"]').val();
            if (v !== '' && v !== null) data[name] = v;
        });
        var url = currentCfg.url.replace('{id}', data.id || '0');
        $.ajax({ url: url, type: currentCfg.method, data: data, success: function (res) {
            if (res.code === 0) { layer.msg('操作成功', { icon: 1 }); layer.close(currentIndex); tableIns.reload(); }
            else { layer.msg(res.message || res.msg || '操作失败', { icon: 2 }); }
        }, error: function () { layer.msg('请求失败，请检查参数', { icon: 2 }); } });
    });
});
</script>
</body>
</html>
