<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的贷款</title>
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
        <div class="layui-card-header"><strong>我的贷款</strong></div>
<div class="layui-card-body vbank-tip">申请后由后台审批放款；系统按期生成还款计划，还款按罚息 → 利息 → 本金顺序冲抵。</div>        <div class="layui-card-body">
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
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="apply"><i class="fa fa-plus"></i> 申请贷款</button>
                <span class="vbank-tip" style="margin-left:8px;">还款与还款计划请使用列表右侧「操作」列的按钮。</span>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" lay-filter="vbankForm" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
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
    // 借据号/日期等来自接口，拼进 HTML 前统一转义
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
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/login'; }); } }
    });
    form.render();
    var actions = {"apply": {"label": "申请贷款", "url": "/api/user/cmspro/vbank/loans", "method": "POST", "fields": ["account_id", "product_id", "amount", "periods"]}, "repay": {"label": "还款", "url": "/api/user/cmspro/vbank/loans/{id}/repay", "method": "POST", "fields": ["id", "amount"], "confirm": "确认执行「还款」吗？该操作将写入业务账务，不可撤销。"}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/user/cmspro/vbank/loans',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'loan_no',title:'借据号',width:220},{field:'principal',title:'本金（分）',width:140},{field:'outstanding_principal',title:'剩余本金',width:140},{field:'periods',title:'期数',width:90},{field:'status',title:'状态',width:110,templet:function(d){// 文案由服务层 status_text 提供，这里只决定徽章配色
var m={1:'blue',2:'cyan',3:'green',4:'green',5:'red',6:'gray',7:'gray'};var color=m[Number(d.status)]||'gray';var text=d.status_text||'未知';return '<span class="layui-badge layui-bg-'+color+'">'+esc(text)+'</span>';}},{field:'five_level',title:'五级分类',width:110,templet:function(d){// 文案由服务层 five_level_text 提供，避免前后端两套映射不一致；这里只决定徽章配色
var m={1:'green',2:'blue',3:'orange',4:'red',5:'gray'};var color=m[Number(d.five_level)]||'gray';var text=d.five_level_text||'未分类';return '<span class="layui-badge layui-bg-'+color+'">'+esc(text)+'</span>';}},{title:'操作', width:200, fixed:'right', align:'center', templet:function(d){return '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal row-op" lay-event="repay" data-id="'+d.id+'">还款</button>'+ '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="schedule" data-id="'+d.id+'">还款计划</button>';}}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null, submitting = false, confirming = false, currentLoan = null;

    // 打开操作弹窗；loan 为当前行贷款（申请贷款时为 null）
    function openAction(action, loan) {
        var cfg = actions[action];
        if (!cfg) return;
        currentCfg = cfg;
        currentLoan = loan || null;

        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        var visible = cfg.fields.concat(cfg.optional || []);
        visible.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });

        // 还款针对当前贷款：自动带入并锁定贷款 ID
        var $loanId = $('#opForm [name="id"]');
        if (loan && loan.id && cfg.fields.indexOf('id') !== -1) {
            $loanId.val(loan.id).attr('readonly', true).addClass('layui-disabled');
        } else {
            $loanId.val('').attr('readonly', false).removeClass('layui-disabled');
        }

        var tip = '';
        if (loan) {
            tip = '<div style="padding:8px 10px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;margin-bottom:12px;font-size:13px;color:#3c5a8a;line-height:1.7;">'
                + '操作贷款：<b>' + esc(loan.loan_no) + '</b>（ID ' + loan.id + '）<br>'
                + '剩余本金 ' + Number(loan.outstanding_principal).toLocaleString('zh-CN') + ' 分；还款按「罚息 → 利息 → 本金」顺序冲抵。'
                + '</div>';
        }
        $('#opForm .vbank-row-tip').remove();
        if (tip) $('#opForm').prepend('<div class="vbank-row-tip">' + tip + '</div>');

        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '470px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    }

    // 行内操作
    table.on('tool(dataTable)', function (obj) {
        if (obj.event === 'schedule') { openSchedule(obj.data); return; }
        openAction(obj.event, obj.data);
    });

    // 顶部仅剩申请贷款
    $('.op-btn').on('click', function () { openAction($(this).data('action'), null); });

    // ---------- 还款计划弹窗（只读） ----------
    function openSchedule(loan) {
        var loadIdx = layer.load(2);
        $.getJSON('/api/user/cmspro/vbank/loans/' + loan.id + '/schedule', function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '计划加载失败', { icon: 2 }); return; }

            var rows = res.data || [];
            var body;
            if (!rows.length) {
                body = '<div style="padding:32px 12px;text-align:center;color:#999;">'
                    + '<i class="fa fa-inbox" style="display:block;font-size:32px;margin-bottom:8px;color:#d2d6dc;"></i>'
                    + '<span>该笔贷款暂无还款计划</span></div>';
            } else {
                // 期次状态：1-未还 2-部分还 3-已还 4-逾期
                var stMap = {1: ['blue', '未还'], 2: ['orange', '部分还'], 3: ['green', '已还'], 4: ['red', '逾期']};
                body = '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
                    + '<thead><tr style="background:#fafbfc;">'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">期次</th>'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">应还日</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">本金</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">利息</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">已还本金</th>'
                    + '<th style="padding:9px 10px;text-align:center;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">状态</th>'
                    + '</tr></thead><tbody>';

                rows.forEach(function (r) {
                    var st = stMap[Number(r.status)] || ['gray', '未知'];
                    body += '<tr>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;">第 ' + esc(r.period_no) + ' 期</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;">' + esc(r.due_date) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(r.principal).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(r.interest).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(r.paid_principal).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:center;">'
                        + '<span class="layui-badge layui-bg-' + st[0] + '">' + st[1] + '</span></td>'
                        + '</tr>';
                });
                body += '</tbody></table>';
            }

            layer.open({
                type: 1,
                title: '还款计划 · ' + loan.loan_no,
                area: ['820px', '560px'],
                shade: [0.5, '#000'],
                shadeClose: 1,
                content: '<div style="padding:14px 16px;">'
                    + '<div style="margin-bottom:10px;font-size:13px;color:#3c5a8a;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;padding:8px 10px;">'
                    + '贷款 <b>' + esc(loan.loan_no) + '</b> 的按期还款计划；金额单位为分。'
                    + '</div>' + body + '</div>'
            });
        }).fail(function () {
            layer.close(loadIdx);
            layer.msg('计划加载失败，请稍后重试', { icon: 2 });
        });
    }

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
