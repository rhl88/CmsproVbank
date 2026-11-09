<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>理财外汇</title>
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
        <div class="layui-card-header"><strong>理财外汇</strong></div>
<div class="layui-card-body vbank-tip">理财申购需通过风险等级适配；结售汇按当日牌价成交；票据由后台办理贴现、承兑与兑付。</div>        <div class="layui-card-body">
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
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="fx"><i class="fa fa-exchange"></i> 结售汇</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="instrument"><i class="fa fa-file-text-o"></i> 申请票据</button>
                <span class="vbank-tip" style="margin-left:8px;">申购与持仓请使用列表右侧「操作」列的按钮。</span>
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
                    <label class="layui-form-label">持仓 ID</label>
                    <div class="layui-input-block"><input type="number" name="holding_id" placeholder="请输入持仓 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">赎回份额</label>
                    <div class="layui-input-block"><input type="number" name="shares" placeholder="请输入赎回份额" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">卖出币种</label>
                    <div class="layui-input-block"><input type="text" name="from_currency" placeholder="请输入卖出币种" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">买入币种</label>
                    <div class="layui-input-block"><input type="text" name="to_currency" placeholder="请输入买入币种" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">票据类型</label>
                    <div class="layui-input-block"><input type="number" name="instrument_type" placeholder="请输入票据类型" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">出票人</label>
                    <div class="layui-input-block"><input type="text" name="drawer" placeholder="请输入出票人" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">收款人</label>
                    <div class="layui-input-block"><input type="text" name="payee" placeholder="请输入收款人" class="layui-input" autocomplete="off" lay-verify="required"></div>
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
    // 产品名/编码等来自接口，拼进 HTML 前统一转义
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
    var actions = {"subscribe": {"label": "申购", "url": "/api/user/cmspro/vbank/wealth/subscribe", "method": "POST", "fields": ["account_id", "product_id", "amount"]}, "redeem": {"label": "赎回", "url": "/api/user/cmspro/vbank/wealth/redeem", "method": "POST", "fields": ["holding_id", "shares"]}, "fx": {"label": "结售汇", "url": "/api/user/cmspro/vbank/fx-orders", "method": "POST", "fields": ["account_id", "from_currency", "to_currency", "amount"]}, "instrument": {"label": "申请票据", "url": "/api/user/cmspro/vbank/instruments", "method": "POST", "fields": ["amount", "instrument_type", "drawer", "payee"]}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/user/cmspro/vbank/wealth-products',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'code',title:'编码',width:140},{field:'name',title:'名称'},{field:'risk_level',title:'风险等级',width:100},{field:'net_value',title:'净值',width:110},{field:'annual_yield',title:'基准收益 %',width:120},{field:'status',title:'状态',minWidth:90,templet:function(d){var m={1:['green','正常'],2:['blue','处理中'],3:['orange','异常'],4:['gray','已结清']};var v=m[Number(d.status)]||['gray','停用'];return '<span class="layui-badge layui-bg-'+v[0]+'">'+v[1]+'</span>';}},{title:'操作', width:170, fixed:'right', align:'center', templet:function(d){return '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal row-op" lay-event="subscribe" data-id="'+d.id+'">申购</button>'+ '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="holding" data-id="'+d.id+'">持仓</button>';}}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null, submitting = false, confirming = false, currentProduct = null;

    // 打开操作弹窗；product 为当前行产品（结售汇/票据时为 null）
    function openAction(action, product) {
        var cfg = actions[action];
        if (!cfg) return;
        currentCfg = cfg;
        currentProduct = product || null;

        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        var visible = cfg.fields.concat(cfg.optional || []);
        visible.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });

        // 申购针对当前产品：自动带入并锁定产品 ID
        var $pid = $('#opForm [name="product_id"]');
        if (product && product.id && cfg.fields.indexOf('product_id') !== -1) {
            $pid.val(product.id).attr('readonly', true).addClass('layui-disabled');
        } else {
            $pid.val('').attr('readonly', false).removeClass('layui-disabled');
        }

        var tip = '';
        if (product) {
            tip = '<div style="padding:8px 10px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;margin-bottom:12px;font-size:13px;color:#3c5a8a;line-height:1.7;">'
                + '操作产品：<b>' + esc(product.name) + '</b>（' + esc(product.code) + '，ID ' + product.id + '）<br>'
                + '净值 ' + product.net_value + '，基准收益 ' + product.annual_yield + '%，风险等级 R' + product.risk_level
                + '</div>';
        }
        $('#opForm .vbank-row-tip').remove();
        if (tip) $('#opForm').prepend('<div class="vbank-row-tip">' + tip + '</div>');

        form.render();
        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '500px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    }

    // 行内操作
    table.on('tool(dataTable)', function (obj) {
        if (obj.event === 'holding') { openHoldings(obj.data); return; }
        openAction(obj.event, obj.data);
    });

    // 顶部只剩结售汇与票据
    $('.op-btn').on('click', function () { openAction($(this).data('action'), null); });

    // ---------- 持仓弹窗：列出该产品的我的持仓，并支持赎回 ----------
    function openHoldings(product) {
        var loadIdx = layer.load(2);
        $.getJSON('/api/user/cmspro/vbank/wealth-holdings?product_id=' + product.id + '&per_page=50', function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '持仓加载失败', { icon: 2 }); return; }

            var rows = res.data || [];
            var body;
            if (!rows.length) {
                body = '<div style="padding:32px 12px;text-align:center;color:#999;">'
                    + '<i class="fa fa-inbox" style="display:block;font-size:32px;margin-bottom:8px;color:#d2d6dc;"></i>'
                    + '<span>尚未持有该产品，可点击列表中的「申购」买入</span></div>';
            } else {
                body = '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
                    + '<thead><tr style="background:#fafbfc;">'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">持仓 ID</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">份额</th>'
                    + '<th style="padding:9px 10px;text-align:right;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">成本（分）</th>'
                    + '<th style="padding:9px 10px;text-align:left;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">买入时间</th>'
                    + '<th style="padding:9px 10px;text-align:center;color:#8a8f99;font-weight:600;border-bottom:1px solid #eee;">操作</th>'
                    + '</tr></thead><tbody>';

                rows.forEach(function (h) {
                    body += '<tr>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;">' + esc(h.id) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(h.shares).toFixed(2) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:right;">' + Number(h.cost_amount).toLocaleString('zh-CN') + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;">' + esc(h.create_time) + '</td>'
                        + '<td style="padding:9px 10px;border-bottom:1px solid #f5f5f5;text-align:center;white-space:nowrap;">'
                        + '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger hold-op" data-holding="' + h.id + '"'
                        + ' data-shares="' + h.shares + '">赎回</button></td>'
                        + '</tr>';
                });
                body += '</tbody></table>';
            }

            var html = '<div style="padding:14px 16px;">'
                + '<div style="margin-bottom:10px;font-size:13px;color:#3c5a8a;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;padding:8px 10px;">'
                + '产品 <b>' + esc(product.name) + '</b> 的我的持仓；金额单位为分。赎回按当前净值折算到绑定账户。'
                + '</div>' + body + '</div>';

            var holdIdx = layer.open({
                type: 1,
                title: '我的持仓 · ' + product.name,
                area: ['760px', '520px'],
                shade: [0.5, '#000'],
                shadeClose: 1,
                content: html,
                success: function (layero) {
                    layero.find('.hold-op').on('click', function () {
                        var holdingId = Number($(this).data('holding'));
                        var maxShares = Number($(this).data('shares'));
                        layer.prompt({
                            formType: 0,
                            title: '赎回份额（最多 ' + maxShares + '，留空为全部赎回）',
                            value: ''
                        }, function (val, idx) {
                            layer.close(idx);
                            var shares = val === '' ? 0 : parseFloat(val);
                            if (shares !== 0 && (!isFinite(shares) || shares <= 0)) {
                                layer.msg('请输入正确的份额', { icon: 2 }); return;
                            }
                            if (shares > maxShares) { layer.msg('超出可赎回份额', { icon: 2 }); return; }
                            layer.confirm('确认赎回该持仓吗？该操作将写入业务账务，不可撤销。', { icon: 3 }, function (i) {
                                layer.close(i);
                                doRedeem(holdingId, shares, holdIdx, product);
                            });
                        });
                    });
                }
            });
        }).fail(function () {
            layer.close(loadIdx);
            layer.msg('持仓加载失败，请稍后重试', { icon: 2 });
        });
    }

    function doRedeem(holdingId, shares, holdIdx, product) {
        layer.load(2);
        $.ajax({
            url: '/api/user/cmspro/vbank/wealth/redeem',
            type: 'POST',
            data: { holding_id: holdingId, shares: shares },
            success: function (res) {
                if (res.code === 0) {
                    layer.msg('赎回成功', { icon: 1 });
                    layer.close(holdIdx);
                    tableIns.reload();
                } else {
                    layer.msg(res.message || res.msg || '赎回失败', { icon: 2 });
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
