<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>开设银行审批 · 虚拟银行</title>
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
        #formPanel .layui-form-label { width: 110px; }
        #formPanel .layui-input-block { margin-left: 140px; }
        .vbank-selected { color: var(--global-primary-color); font-weight: 500; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header"><strong>开设银行审批</strong></div>
        <div class="layui-card-body vbank-tip">
            用户在用户中心提交开设申请后在此审批。通过后自动生成一家「用户开设」银行机构，申请人成为所有者；驳回必须填写审批意见。
            仅待审（状态 1）申请可处理，重复审批会被服务层拒绝。
        </div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="vbankSearch" id="searchForm">
                <div class="layui-form-item layui-row layui-col-space15">
                    <div class="layui-col-md4">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-block"><input type="text" name="keyword" placeholder="申请编号 / 机构代码 / 银行全称" class="layui-input" autocomplete="off"></div>
                    </div>
                    <div class="layui-col-md3">
                        <label class="layui-form-label">审批状态</label>
                        <div class="layui-input-block"><select name="status"><option value="">全部</option><option value="1">待审</option><option value="2">已通过</option><option value="3">已驳回</option><option value="4">已撤销</option></select></div>
                    </div>
                    <div class="layui-col-md2">
                        <label class="layui-form-label">每页</label>
                        <div class="layui-input-block"><select name="per_page"><option value="15">15 条</option><option value="30">30 条</option><option value="50">50 条</option></select></div>
                    </div>
                    <div class="layui-col-md3" style="text-align:right; padding-top:5px;">
                        <button type="button" class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">重置</button>
                    </div>
                </div>
            </form>
            <div class="vbank-tip" id="selectedHint" style="margin: 6px 0;">请先点击表格中的一行选择申请（也可在弹窗内直接填写申请 ID）。</div>
            <div class="layui-btn-container" style="margin: 8px 0;">
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="approve" data-permission="cmspro.vbank.bank.manage"><i class="fa fa-check"></i> 审批通过</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-danger op-btn" data-action="reject" data-permission="cmspro.vbank.bank.manage"><i class="fa fa-times"></i> 驳回申请</button>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" lay-filter="vbankForm" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
        <div class="layui-form-item dynamic-field" data-field="id">
            <label class="layui-form-label">申请 ID</label>
            <div class="layui-input-block"><input type="number" name="id" placeholder="点击表格行可自动带入" class="layui-input" autocomplete="off" lay-verify="required"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="remark">
            <label class="layui-form-label">审批意见</label>
            <div class="layui-input-block"><textarea name="remark" placeholder="通过时选填；驳回时必填，将展示给申请人" class="layui-textarea" autocomplete="off"></textarea></div>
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
    // 用户名/昵称来自用户表，可能含引号或尖括号，拼进 HTML 前必须转义
    function esc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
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

    var actions = {
        approve: { label: '审批通过开设申请', url: '/api/admin/cmspro/vbank/bank-applications/{id}/approve', method: 'POST', fields: ['id', 'remark'], optional: ['remark'], confirm: '确认通过该申请吗？系统将立即生成银行机构并指定申请人为所有者。' },
        reject: { label: '驳回开设申请', url: '/api/admin/cmspro/vbank/bank-applications/{id}/reject', method: 'POST', fields: ['id', 'remark'], confirm: '确认驳回该申请吗？请填写审批意见，驳回后不可恢复。' }
    };

    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/admin/cmspro/vbank/bank-applications',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[
            {field:'id', title:'ID', width:80},
            {field:'application_no', title:'申请编号', minWidth:210},
            {field:'user_id', title:'申请人', minWidth:140, templet: function (d) {
                // 显示用户名，鼠标悬停看昵称；昵称为空时退回用户名，避免悬停出现空提示
                var username = d.username ? String(d.username) : ('用户 #' + d.user_id);
                var nickname = d.nickname ? String(d.nickname) : '';
                var tipText = nickname !== '' ? nickname : username;
                return '<span title="' + esc(tipText) + '" style="cursor:default;">' + esc(username) + '</span>';
            }},
            {field:'bank_code', title:'机构代码', minWidth:140},
            {field:'bank_name', title:'银行全称', minWidth:180},
            {field:'capital', title:'注册资本（分）', minWidth:150},
            {field:'contact_name', title:'负责人', minWidth:110},
            {field:'contact_phone', title:'联系电话', minWidth:140},
            {field:'status', title:'状态', width:110, templet: function (d) {
                var m = {1:['orange','待审'], 2:['green','已通过'], 3:['red','已驳回'], 4:['gray','已撤销']};
                var v = m[Number(d.status)] || ['gray','未知'];
                return '<span class="layui-badge layui-bg-' + v[0] + '">' + v[1] + '</span>';
            }},
            {field:'review_remark', title:'审批意见', minWidth:180},
            {field:'bank_id', title:'生成机构', width:100},
            {field:'create_time', title:'提交时间', minWidth:170}
        ]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    var selectedId = 0;
    table.on('row(dataTable)', function (obj) {
        selectedId = obj.data.id;
        $('#selectedHint').html('已选择申请 <span class="vbank-selected">#' + selectedId + ' · ' + obj.data.bank_name + '</span>');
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
        $('#opForm .dynamic-field').show();
        if (selectedId > 0) $('#opForm [name="id"]').val(selectedId);
        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '320px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    });
    $('#btnCancel').on('click', function () { layer.close(currentIndex); });

    function doSubmit() {
        if (!currentCfg || submitting) return;
        var data = {}, optional = currentCfg.optional || [];
        currentCfg.fields.forEach(function (name) {
            var v = $('#opForm [name="' + name + '"]').val();
            if (v !== '' && v !== null && v !== undefined) data[name] = v;
        });
        var missing = currentCfg.fields.filter(function (name) {
            return !data[name] && optional.indexOf(name) === -1;
        });
        if (missing.length) { layer.msg('请填写申请 ID 与审批意见', { icon: 2 }); return; }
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
