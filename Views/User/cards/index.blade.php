<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的卡片</title>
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
        <div class="layui-card-header"><strong>我的卡片</strong></div>
<div class="layui-card-body vbank-tip">借记卡实时扣账户余额；信用卡消费占用授信，按月生成账单，支持最低还款与分期。</div>        <div class="layui-card-body">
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
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="issue"><i class="fa fa-plus"></i> 申请发卡</button>
                <span class="vbank-tip" style="margin-left:8px;">消费与账单请使用列表右侧「操作」列的按钮。</span>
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
                    <label class="layui-form-label">卡类型</label>
                    <div class="layui-input-block"><input type="number" name="card_type" placeholder="请输入卡类型" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">授信额度（分）</label>
                    <div class="layui-input-block"><input type="number" name="credit_limit" placeholder="请输入授信额度（分）" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">卡 ID</label>
                    <div class="layui-input-block"><input type="number" name="id" placeholder="请输入卡 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">金额（分）</label>
                    <div class="layui-input-block"><input type="number" name="amount" placeholder="请输入金额（分）" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">账单 ID</label>
                    <div class="layui-input-block"><input type="number" name="bill_id" placeholder="请输入账单 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">期数</label>
                    <div class="layui-input-block"><input type="number" name="periods" placeholder="请输入期数" class="layui-input" autocomplete="off" lay-verify="required"></div>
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
    var actions = {"issue": {"label": "申请发卡", "url": "/api/user/cmspro/vbank/cards", "method": "POST", "fields": ["account_id", "card_type", "credit_limit"]}, "consume": {"label": "刷卡消费", "url": "/api/user/cmspro/vbank/cards/{id}/consume", "method": "POST", "fields": ["id", "amount"]}, "repay": {"label": "账单还款", "url": "/api/user/cmspro/vbank/credit-bills/{id}/repay", "method": "POST", "fields": ["id", "amount"], "confirm": "确认执行「账单还款」吗？该操作将写入业务账务，不可撤销。"}, "install": {"label": "账单分期", "url": "/api/user/cmspro/vbank/installments", "method": "POST", "fields": ["bill_id", "periods"]}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/user/cmspro/vbank/cards',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'card_no',title:'卡号',width:210},{field:'card_type',title:'类型',width:100,templet:function(d){return esc(d.card_type_text||'其他');}},{field:'credit_limit',title:'额度（分）',width:130},{field:'used_limit',title:'已用（分）',width:130},{field:'status',title:'状态',minWidth:100,templet:function(d){var m={1:['orange','未激活'],2:['green','正常'],3:['red','挂失'],4:['gray','冻结'],5:['gray','注销']};var v=m[Number(d.status)]||['gray','未知'];return '<span class="layui-badge layui-bg-'+v[0]+'">'+v[1]+'</span>';}},{title:'操作', width:170, fixed:'right', align:'center', templet:function(d){return '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal row-op" lay-event="consume" data-id="'+d.id+'">消费</button>'+ '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="bill" data-id="'+d.id+'">账单</button>';}}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null, submitting = false, confirming = false, currentCard = null;

    // 打开操作弹窗；card 为当前行卡片（发卡时为 null）
    function openAction(action, card) {
        var cfg = actions[action];
        if (!cfg) return;
        currentCfg = cfg;
        currentCard = card || null;

        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        var visible = cfg.fields.concat(cfg.optional || []);
        visible.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });

        // 消费针对当前卡：自动带入并锁定卡片 ID
        var $cardId = $('#opForm [name="id"]');
        if (card && card.id && cfg.fields.indexOf('id') !== -1) {
            $cardId.val(card.id).attr('readonly', true).addClass('layui-disabled');
        } else {
            $cardId.val('').attr('readonly', false).removeClass('layui-disabled');
        }

        var tip = '';
        if (card) {
            tip = '<div style="padding:8px 10px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;margin-bottom:12px;font-size:13px;color:#3c5a8a;">'
                + '操作卡片：<b>' + esc(card.card_no) + '</b>（' + esc(card.card_type_text || '') + '，ID ' + card.id + '）'
                + '</div>';
        }
        $('#opForm .vbank-row-tip').remove();
        if (tip) $('#opForm').prepend('<div class="vbank-row-tip">' + tip + '</div>');

        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '470px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    }

    // 行内操作
    table.on('tool(dataTable)', function (obj) {
        if (obj.event === 'bill') { openBills(obj.data); return; }
        openAction(obj.event, obj.data);
    });

    // 顶部仅剩发卡
    $('.op-btn').on('click', function () { openAction($(this).data('action'), null); });

    // ---------- 账单弹窗：列出当前卡的账单，并提供还款与分期 ----------
    function openBills(card) {
        var loadIdx = layer.load(2);
        $.getJSON('/api/user/cmspro/vbank/credit-bills?card_id=' + card.id + '&per_page=50', function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '账单加载失败', { icon: 2 }); return; }

            var rows = res.data || [];
            var body;
            if (!rows.length) {
                body = '<div style="padding:32px 12px;text-align:center;color:#999;">'
                    + '<i class="fa fa-inbox" style="display:block;font-size:32px;margin-bottom:8px;color:#d2d6dc;"></i>'
                    + '<span>该卡暂无账单</span></div>';
            } else {
                var statusMap = {1: '未结清', 2: '已结清'};
                body = '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
                    + '<thead><tr style="background:#fafbfc;">'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">账单号</th>'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">账期</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">应还（分）</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">已还（分）</th>'
                    + '<th style="padding:9px 10px;text-align:center;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">状态</th>'
                    + '<th style="padding:9px 10px;text-align:center;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">操作</th>'
                    + '</tr></thead><tbody>';

                rows.forEach(function (b) {
                    var settled = Number(b.status) === 2;
                    var badge = settled
                        ? '<span class="layui-badge layui-bg-green">已结清</span>'
                        : '<span class="layui-badge layui-bg-orange">未结清</span>';
                    var ops = settled ? '<span style="color:#bbb;">—</span>'
                        : '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal bill-op" data-act="repay" data-bill="' + b.id + '" data-amount="' + (Number(b.total_amount) - Number(b.repaid_amount)) + '">还款</button>'
                          + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary bill-op" data-act="install" data-bill="' + b.id + '">分期</button>';
                    body += '<tr>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;word-break:break-all;">' + esc(b.bill_no) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;">' + esc(b.period) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(b.total_amount).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(b.repaid_amount).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:center;">' + badge + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:center;white-space:nowrap;">' + ops + '</td>'
                        + '</tr>';
                });
                body += '</tbody></table>';
            }

            var html = '<div style="padding:14px 16px;">'
                + '<div style="margin-bottom:10px;font-size:13px;color:#3c5a8a;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;padding:8px 10px;">'
                + '卡片 <b>' + esc(card.card_no) + '</b> 的账单；金额单位为分。还款从绑定账户扣款，分期将把应还金额拆分为多期。'
                + '</div>' + body + '</div>';

            var billIdx = layer.open({
                type: 1,
                title: '账单 · ' + card.card_no,
                area: ['820px', '560px'],
                shade: [0.5, '#000'],
                shadeClose: 1,
                content: html,
                success: function (layero) {
                    layero.find('.bill-op').on('click', function () {
                        var act = $(this).data('act');
                        var billId = Number($(this).data('bill'));
                        if (act === 'repay') {
                            var amt = Number($(this).data('amount'));
                            layer.prompt({
                                formType: 0,
                                title: '还款金额（分），应还 ' + amt,
                                value: amt
                            }, function (val, idx) {
                                layer.close(idx);
                                var amount = parseInt(val, 10);
                                if (!amount || amount <= 0) { layer.msg('请输入正确的还款金额', { icon: 2 }); return; }
                                layer.confirm('确认对该账单还款 ' + amount + ' 分吗？', { icon: 3 }, function (i) {
                                    layer.close(i);
                                    doBillRepay(billId, amount, billIdx, card);
                                });
                            });
                        } else {
                            layer.prompt({
                                formType: 0,
                                title: '分期期数（2 ~ 36）',
                                value: '12'
                            }, function (val, idx) {
                                layer.close(idx);
                                var periods = parseInt(val, 10);
                                if (!periods || periods < 2 || periods > 36) { layer.msg('期数须在 2 ~ 36 之间', { icon: 2 }); return; }
                                doInstall(billId, periods, billIdx, card);
                            });
                        }
                    });
                }
            });
        }).fail(function () {
            layer.close(loadIdx);
            layer.msg('账单加载失败，请稍后重试', { icon: 2 });
        });
    }

    function doBillRepay(billId, amount, billIdx, card) {
        var loadIdx = layer.load(2);
        $.ajax({
            url: '/api/user/cmspro/vbank/credit-bills/' + billId + '/repay',
            type: 'POST',
            data: { amount: amount },
            success: function (res) {
                if (res.code === 0) {
                    layer.msg('还款成功', { icon: 1 });
                    layer.close(billIdx);
                    tableIns.reload();
                    layer.closeAll('loading');
                } else {
                    layer.msg(res.message || res.msg || '还款失败', { icon: 2 });
                }
            },
            error: function (xhr) {
                if (xhr.status === 401) return;
                var msg = '请求失败，请稍后重试';
                try { var b = JSON.parse(xhr.responseText); msg = b.message || b.msg || msg; } catch (e) {}
                layer.msg(msg, { icon: 2 });
            },
            complete: function () { layer.closeAll('loading'); }
        });
    }

    function doInstall(billId, periods, billIdx, card) {
        var loadIdx = layer.load(2);
        $.ajax({
            url: '/api/user/cmspro/vbank/installments',
            type: 'POST',
            data: { bill_id: billId, periods: periods },
            success: function (res) {
                if (res.code === 0) {
                    layer.msg('分期申请成功', { icon: 1 });
                    layer.close(billIdx);
                    tableIns.reload();
                } else {
                    layer.msg(res.message || res.msg || '分期失败', { icon: 2 });
                }
            },
            error: function (xhr) {
                if (xhr.status === 401) return;
                var msg = '请求失败，请稍后重试';
                try { var b = JSON.parse(xhr.responseText); msg = b.message || b.msg || msg; } catch (e) {}
                layer.msg(msg, { icon: 2 });
            },
            complete: function () { layer.closeAll('loading'); }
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
