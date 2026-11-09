<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>银行机构 · 虚拟银行</title>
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
        .vbank-kpi { display: inline-block; margin-right: 18px; font-size: 14px; color: #5f5f5f; }
        .vbank-kpi strong { color: var(--global-primary-color); font-size: 18px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header"><strong>银行机构</strong></div>
        <div class="layui-card-body vbank-tip">
            管理员可直接「官方开设银行」；用户在用户中心提交的开设申请经「开设审批」通过后，也会自动成为本页的一家银行机构。
            所有机构共用统一总账与资金底座，注册资本仅作准入登记。
        </div>
        <div class="layui-card-body">
            <div id="statBar" class="vbank-tip" style="margin-bottom: 10px;">正在加载机构统计…</div>
            <form class="layui-form" lay-filter="vbankSearch" id="searchForm">
                <div class="layui-form-item layui-row layui-col-space15">
                    <div class="layui-col-md3">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-block"><input type="text" name="keyword" placeholder="代码 / 全称 / 简称" class="layui-input" autocomplete="off"></div>
                    </div>
                    <div class="layui-col-md2">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-block"><select name="status"><option value="">全部</option><option value="1">筹建</option><option value="2">营业中</option><option value="3">暂停营业</option><option value="4">已注销</option></select></div>
                    </div>
                    <div class="layui-col-md2">
                        <label class="layui-form-label">机构类型</label>
                        <div class="layui-input-block"><select name="bank_type"><option value="">全部</option><option value="1">官方银行</option><option value="2">用户开设</option></select></div>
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
            <div class="layui-btn-container" style="margin: 8px 0;">
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="create" data-permission="cmspro.vbank.bank.manage"><i class="fa fa-university"></i> 官方开设银行</button>
                <span class="vbank-tip" style="margin-left:8px;">变更状态与维护资料请使用列表右侧「操作」列的按钮，直接作用于该行机构。</span>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" lay-filter="vbankForm" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
        <div class="layui-form-item dynamic-field" data-field="bank_code">
            <label class="layui-form-label">机构代码</label>
            <div class="layui-input-block"><input type="text" name="bank_code" placeholder="3~16 位大写字母或数字，如 SHAOBING" class="layui-input" autocomplete="off" lay-verify="required"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="bank_name">
            <label class="layui-form-label">银行全称</label>
            <div class="layui-input-block"><input type="text" name="bank_name" placeholder="2~50 个字符，全局唯一" class="layui-input" autocomplete="off" lay-verify="required"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="short_name">
            <label class="layui-form-label">银行简称</label>
            <div class="layui-input-block"><input type="text" name="short_name" placeholder="留空自动取全称前 10 字" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="capital">
            <label class="layui-form-label">注册资本（分）</label>
            <div class="layui-input-block"><input type="number" name="capital" placeholder="金额以分为单位，如 100000000" class="layui-input" autocomplete="off" lay-verify="required"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="contact_name">
            <label class="layui-form-label">负责人</label>
            <div class="layui-input-block"><input type="text" name="contact_name" placeholder="选填" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="contact_phone">
            <label class="layui-form-label">联系电话</label>
            <div class="layui-input-block"><input type="text" name="contact_phone" placeholder="选填" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="intro">
            <label class="layui-form-label">银行简介</label>
            <div class="layui-input-block"><textarea name="intro" placeholder="选填，最多 500 字" class="layui-textarea" autocomplete="off"></textarea></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="remark">
            <label class="layui-form-label">备注</label>
            <div class="layui-input-block"><input type="text" name="remark" placeholder="选填" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="id">
            <label class="layui-form-label">机构 ID</label>
            <div class="layui-input-block"><input type="number" name="id" placeholder="请填写机构 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
        </div>
        <div class="layui-form-item dynamic-field" data-field="status">
            <label class="layui-form-label">目标状态</label>
            <div class="layui-input-block"><select name="status"><option value="1">筹建</option><option value="2">营业中</option><option value="3">暂停营业</option><option value="4">已注销</option></select></div>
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

    $.getJSON('/api/admin/cmspro/vbank/bank-stats', function (res) {
        if (res.code !== 0) { $('#statBar').text('机构统计暂不可用'); return; }
        var d = res.data;
        $('#statBar').html(
            '<span class="vbank-kpi">机构总数 <strong>' + d.banks + '</strong></span>' +
            '<span class="vbank-kpi">营业中 <strong>' + d.operating_banks + '</strong></span>' +
            '<span class="vbank-kpi">官方 <strong>' + d.official_banks + '</strong></span>' +
            '<span class="vbank-kpi">用户开设 <strong>' + d.user_banks + '</strong></span>' +
            '<span class="vbank-kpi">待审申请 <strong>' + d.pending_applications + '</strong></span>'
        );
    }).fail(function () { $('#statBar').text('机构统计暂不可用'); });

    var actions = {
        create: {
            label: '官方开设银行',
            url: '/api/admin/cmspro/vbank/banks',
            method: 'POST',
            fields: ['bank_code', 'bank_name', 'short_name', 'capital', 'contact_name', 'contact_phone', 'intro', 'remark'],
            optional: ['short_name', 'contact_name', 'contact_phone', 'intro', 'remark']
        },
        status: {
            label: '变更银行机构状态',
            url: '/api/admin/cmspro/vbank/banks/{id}/status',
            method: 'PUT',
            fields: ['id', 'status'],
            confirm: '确认变更该银行机构状态吗？注销后不可恢复。'
        },
        edit: {
            label: '维护银行机构资料',
            url: '/api/admin/cmspro/vbank/banks/{id}',
            method: 'PUT',
            fields: ['id', 'short_name', 'contact_name', 'contact_phone', 'intro', 'remark'],
            optional: ['contact_name', 'contact_phone', 'intro', 'remark']
        }
    };

    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/admin/cmspro/vbank/banks',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[
            {field:'id', title:'ID', width:80},
            {field:'bank_code', title:'机构代码', minWidth:140},
            {field:'name', title:'银行全称', minWidth:180},
            {field:'short_name', title:'简称', minWidth:120},
            {field:'bank_type', title:'类型', width:110, templet: function (d) {
                return Number(d.bank_type) === 1 ? '<span class="layui-badge layui-bg-blue">官方</span>' : '<span class="layui-badge layui-bg-green">用户开设</span>';
            }},
            {field:'source', title:'来源', width:110, templet: function (d) {
                return Number(d.source) === 1 ? '后台直开' : '申请审批';
            }},
            {field:'owner_user_id', title:'所有者', width:100},
            {field:'capital', title:'注册资本（分）', minWidth:150},
            {field:'status', title:'状态', width:110, templet: function (d) {
                var m = {1:['orange','筹建'], 2:['green','营业中'], 3:['blue','暂停营业'], 4:['gray','已注销']};
                var v = m[Number(d.status)] || ['gray','未知'];
                return '<span class="layui-badge layui-bg-' + v[0] + '">' + v[1] + '</span>';
            }},
            {field:'open_date', title:'开业日期', minWidth:130},
            {field:'create_time', title:'创建时间', minWidth:170},
            {title:'操作', width:200, fixed:'right', align:'center', templet: function (d) {
                return '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal row-op" lay-event="detail" data-id="' + d.id + '"><i class="fa fa-eye"></i> 详情</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="status" data-id="' + d.id + '" data-status="' + d.status + '">状态</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="edit" data-id="' + d.id + '">资料</button>';
            }}
        ]],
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
        cfg.fields.forEach(function (name) { $('#opForm .dynamic-field[data-field="' + name + '"]').show(); });
        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['620px', '500px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    });
    $('#btnCancel').on('click', function () { layer.close(currentIndex); });

    // ------------------------------------------------------------------
    // 行内操作：详情 / 变更状态 / 维护资料
    // ------------------------------------------------------------------
    var statusName = {1: '筹建', 2: '营业中', 3: '暂停营业', 4: '已注销'};

    function openRowAction(action, row) {
        var cfg = actions[action];
        if (!cfg) return;
        currentCfg = cfg;
        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        cfg.fields.forEach(function (name) { $('#opForm .dynamic-field[data-field="' + name + '"]').show(); });

        // 机构 ID 自动带入并锁定，避免改错机构
        var $id = $('#opForm [name="id"]');
        $id.val(row.id).attr('readonly', true).addClass('layui-disabled');

        if (action === 'edit') {
            ['short_name', 'contact_name', 'contact_phone', 'intro', 'remark'].forEach(function (name) {
                $('#opForm [name="' + name + '"]').val(row[name] === null || row[name] === undefined ? '' : row[name]);
            });
        }
        if (action === 'status') {
            $('#opForm [name="status"]').val(String(Number(row.status) === 4 ? 3 : Number(row.status)));
        }

        var tip = '<div class="vbank-row-tip" style="padding:8px 10px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;margin-bottom:12px;font-size:13px;color:#3c5a8a;line-height:1.7;">'
            + '当前机构：<b>' + esc(row.name) + '</b>（' + esc(row.bank_code) + ' · ID ' + row.id + '）'
            + (action === 'status' ? '<br>当前状态：' + esc(statusName[Number(row.status)] || '未知') + '；已注销机构不可再变更。' : '')
            + (action === 'edit' ? '<br>机构代码、全称、类型、注册资本、状态与归属由专用流程管理，本表单仅维护品牌资料。' : '')
            + '</div>';
        $('#opForm .vbank-row-tip').remove();
        $('#opForm').prepend('<div class="vbank-row-tip">' + tip + '</div>');

        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['620px', '500px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    }

    function esc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function showBankDetail(row) {
        var loadIdx = layer.load(2);
        $.getJSON('/api/admin/cmspro/vbank/banks/' + row.id, function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '详情加载失败', { icon: 2 }); return; }
            var d = res.data;
            var typeName = Number(d.bank_type) === 1 ? '官方银行' : '用户开设';
            var sourceName = Number(d.source) === 1 ? '后台直开' : '申请审批';
            var rows = [
                ['机构 ID', d.id],
                ['机构代码', esc(d.bank_code)],
                ['银行全称', esc(d.name)],
                ['银行简称', esc(d.short_name || '—')],
                ['机构类型', typeName],
                ['来源', sourceName],
                ['所有者用户 ID', d.owner_user_id],
                ['负责人', esc(d.contact_name || '—')],
                ['联系电话', esc(d.contact_phone || '—')],
                ['注册资本（分）', d.capital],
                ['状态', statusName[Number(d.status)] || '未知'],
                ['开业日期', esc(d.open_date || '—')],
                ['创建时间', esc(d.create_time || '—')],
                ['银行简介', esc(d.intro || '—')],
                ['备注', esc(d.remark || '—')]
            ];
            var html = '<div style="padding:15px;max-height:480px;overflow-y:auto;">'
                + '<table class="layui-table" style="margin:0;"><tbody>'
                + rows.map(function (r) {
                    return '<tr><td style="width:150px;color:#5f5f5f;white-space:nowrap;">' + r[0] + '</td><td>' + r[1] + '</td></tr>';
                }).join('')
                + '</tbody></table></div>';
            layer.open({ type: 1, shade: [0.5, '#000'], shadeClose: 1, closeBtn: 1, title: '银行机构详情 · ' + esc(d.name), area: ['560px', '560px'], content: html });
        }).fail(function () { layer.close(loadIdx); layer.msg('详情加载失败，请稍后重试', { icon: 2 }); });
    }

    table.on('tool(dataTable)', function (obj) {
        if (obj.event === 'detail') { showBankDetail(obj.data); return; }
        openRowAction(obj.event, obj.data);
    });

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
