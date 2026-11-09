<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>信贷管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        :root { --vbank-primary: var(--global-primary-color); --vbank-radius: var(--global-border-radius); --vbank-border: #e6e6e6; --vbank-text: #5f5f5f; --vbank-surface: #fff; }
        .layui-form-label { white-space: nowrap; }
        body { padding: 15px; }
        .vbank-tip { color: #5f5f5f; font-size: 14px; line-height: 1.8; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        #formPanel .layui-form-item { margin-bottom: 12px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header"><strong>信贷管理</strong></div>
<div class="layui-card-body vbank-tip">还款方式：1 等额本息、2 等额本金、3 先息后本、4 一次性还本付息。月结批处理自动计罚息并更新五级分类。</div>        <div class="layui-card-body">
            <form class="layui-form" lay-filter="vbankForm" id="searchForm">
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
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="product" data-permission="cmspro.vbank.loan.manage">新增产品</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="apply" data-permission="cmspro.vbank.loan.manage">贷款申请</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="approve" data-permission="cmspro.vbank.loan.manage">审批</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="disburse" data-permission="cmspro.vbank.loan.manage">放款</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="repay" data-permission="cmspro.vbank.loan.manage">还款</button>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" lay-filter="vbankForm" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品编码</label>
                    <div class="layui-input-block"><input type="text" name="code" placeholder="请输入产品编码" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品名称</label>
                    <div class="layui-input-block"><input type="text" name="name" placeholder="请输入产品名称" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">年利率 %</label>
                    <div class="layui-input-block"><input type="number" name="annual_rate" placeholder="请输入年利率 %" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">最低额度</label>
                    <div class="layui-input-block"><input type="number" name="min_amount" placeholder="请输入最低额度" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">最高额度</label>
                    <div class="layui-input-block"><input type="number" name="max_amount" placeholder="请输入最高额度" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">还款方式</label>
                    <div class="layui-input-block"><input type="number" name="repayment_method" placeholder="请输入还款方式" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">用户 ID</label>
                    <div class="layui-input-block"><input type="number" name="user_id" placeholder="请输入用户 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">账户 ID</label>
                    <div class="layui-input-block"><input type="number" name="account_id" placeholder="请输入账户 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品 ID</label>
                    <div class="layui-input-block"><input type="number" name="product_id" placeholder="请输入产品 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">金额（分）</label>
                    <div class="layui-input-block"><input type="number" name="amount" placeholder="请输入金额（分）" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">期数</label>
                    <div class="layui-input-block"><input type="number" name="periods" placeholder="请输入期数" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">贷款 ID</label>
                    <div class="layui-input-block"><input type="number" name="id" placeholder="请输入贷款 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
    </form>
    <div class="bottom"><div class="button-container">
        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSubmit" lay-submit lay-filter="vbankSubmit">提交</button>
        <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel">取消</button>
    </div></div>
</div>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.$;
    function hidePermButtons() {
        if (typeof window.hasPermission !== 'function') return;
        $('[data-permission]').each(function () {
            if (!window.hasPermission($(this).data('permission'))) $(this).hide();
        });
    }
    hidePermButtons();
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });
    form.render();
    var actions = {"product": {"label": "新增产品", "url": "/api/admin/cmspro/vbank/loan-products", "method": "POST", "fields": ["code", "name", "annual_rate", "min_amount", "max_amount", "repayment_method"]}, "apply": {"label": "贷款申请", "url": "/api/admin/cmspro/vbank/loans", "method": "POST", "fields": ["user_id", "account_id", "product_id", "amount", "periods"]}, "approve": {"label": "审批", "url": "/api/admin/cmspro/vbank/loans/{id}/approve", "method": "POST", "fields": ["id"], "confirm": "确认执行「审批」吗？该操作将写入业务账务，不可撤销。"}, "disburse": {"label": "放款", "url": "/api/admin/cmspro/vbank/loans/{id}/disburse", "method": "POST", "fields": ["id"], "confirm": "确认执行「放款」吗？该操作将写入业务账务，不可撤销。"}, "repay": {"label": "还款", "url": "/api/admin/cmspro/vbank/loans/{id}/repay", "method": "POST", "fields": ["id", "amount"], "confirm": "确认执行「还款」吗？该操作将写入业务账务，不可撤销。"}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/admin/cmspro/vbank/loans',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'loan_no',title:'借据号',width:220},{field:'principal',title:'本金（分）',width:140},{field:'outstanding_principal',title:'剩余本金',width:140},{field:'annual_rate',title:'利率 %',width:100},{field:'periods',title:'期数',width:90},{field:'status',title:'状态',width:90,templet:function(d){var m={1:['green','正常'],2:['blue','处理中'],3:['orange','异常'],4:['gray','已结清']};var v=m[Number(d.status)]||['gray','停用'];return '<span class="layui-badge layui-bg-'+v[0]+'">'+v[1]+'</span>';}},{field:'five_level',title:'五级分类',minWidth:100}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null, submitting = false, confirming = false;
    $('.op-btn').on('click', function () {
        var cfg = actions[$(this).data('action')];
        if (!cfg) return;
        currentCfg = cfg;
        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        cfg.fields.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });
        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '470px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    });
    $('#btnCancel').on('click', function () { layer.close(currentIndex); });
    function doSubmit() {
        if (!currentCfg || submitting) return;
        var data = {};
        currentCfg.fields.forEach(function (name) {
            var v = $('#opForm [name="' + name + '"]').val();
            if (v !== '' && v !== null) data[name] = v;
        });
        var missing = currentCfg.fields.filter(function (name) { return !data[name]; });
        if (missing.length) { layer.msg('请填写全部必填项', { icon: 2 }); return; }
        var url = currentCfg.url.replace('{id}', data.id || '0');
        submitting = true;
        $('#btnSubmit').addClass('layui-btn-disabled').attr('disabled', true);
        var loadIndex = layer.load(2);
        $.ajax({ url: url, type: currentCfg.method, data: data, success: function (res) {
            if (res.code === 0) { layer.msg('操作成功', { icon: 1 }); layer.close(currentIndex); tableIns.reload(); }
            else { layer.msg(res.message || res.msg || '操作失败', { icon: 2 }); }
        }, error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }, complete: function () { submitting = false; $('#btnSubmit').removeClass('layui-btn-disabled').removeAttr('disabled'); layer.close(loadIndex); } });
    }
    function handleSubmit() {
        if (submitting || confirming || !currentCfg) return false;
        if (currentCfg.confirm) {
            confirming = true;
            layer.confirm(currentCfg.confirm, { icon: 3 }, function (idx) {
                layer.close(idx); confirming = false; doSubmit();
            }, function () { confirming = false; });
        } else { doSubmit(); }
        return false;
    }
    $('#btnSubmit').on('click', handleSubmit);
    form.on('submit(vbankSubmit)', handleSubmit);
});
</script>
</body>
</html>
