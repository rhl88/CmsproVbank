<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>财务报表</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        :root {
            --vb-primary: var(--global-primary-color);
            --vb-radius: var(--global-border-radius);
            --vb-border: #e6e6e6;
            --vb-text: #5f5f5f;
            --vb-text-light: #999;
            --vb-surface: #fff;
            --vb-success: #16b777;
            --vb-danger: #ff5722;
            --vb-warning: #ffb800;
            --vb-info: #1e9fff;
        }
        .layui-form-label { white-space: nowrap; }
        body { padding: 15px; background: #f5f5f5; }

        /* 报表栅格：两列，避免三个报表纵向堆叠 */
        .vb-report-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 15px; align-items: start; }
        .vb-report-col { display: grid; gap: 15px; min-width: 0; }

        .vb-card { background: var(--vb-surface); border: 1px solid var(--vb-border); border-radius: var(--vb-radius); min-width: 0; }
        .vb-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border-bottom: 1px solid #f0f0f0; }
        .vb-card-head h3 { font-size: 14px; font-weight: 600; color: #333; margin: 0; display: flex; align-items: center; white-space: nowrap; }
        .vb-card-head h3 i { margin-right: 7px; color: var(--vb-primary); font-size: 15px; }
        .vb-card-body { padding: 16px; }
        /* 表格容器允许横向滚动，避免窄屏下固定列宽撑破页面 */
        .vb-card-body.is-table { padding: 0; overflow-x: auto; }

        /* 统计卡：数字 26px / 700 / 主色，白卡已由外层提供 */
        .vb-stat-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .vb-stat { position: relative; padding: 12px 13px; border: 1px solid #eef0f3; border-radius: 6px; background: #fafbfc; overflow: hidden; transition: border-color .2s, transform .2s; }
        .vb-stat:hover { border-color: var(--vb-primary); transform: translateY(-2px); }
        .vb-stat-label { display: block; font-size: 12px; color: var(--vb-text-light); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vb-stat-value { display: block; margin-top: 6px; font-size: clamp(14px, 1.15vw, 22px); font-weight: 700; color: var(--vb-primary); font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vb-stat-sub { display: block; margin-top: 3px; font-size: 11px; color: var(--vb-text-light); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vb-stat.is-success .vb-stat-value { color: var(--vb-success); }
        .vb-stat.is-danger .vb-stat-value { color: var(--vb-danger); }
        .vb-stat.is-warning .vb-stat-value { color: var(--vb-warning); }

        /* 平衡校验条 */
        .vb-balance { display: flex; align-items: center; gap: 8px; margin-top: 14px; padding: 9px 12px; border-radius: 6px; font-size: 13px; }
        .vb-balance.ok { background: rgba(22, 183, 119, .08); color: #0e8f5d; border: 1px solid rgba(22, 183, 119, .22); }
        .vb-balance.bad { background: rgba(255, 87, 34, .08); color: #c9401a; border: 1px solid rgba(255, 87, 34, .22); }
        .vb-balance i { font-size: 14px; }

        /* 占比条 */
        .vb-bar-item { margin-bottom: 14px; }
        .vb-bar-item:last-child { margin-bottom: 0; }
        .vb-bar-top { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 6px; font-size: 12px; color: var(--vb-text); }
        .vb-bar-top b { font-size: 13px; color: #333; font-variant-numeric: tabular-nums; }
        .vb-bar-track { height: 8px; border-radius: 999px; background: #eef0f3; overflow: hidden; }
        .vb-bar-fill { height: 100%; border-radius: 999px; width: 0; transition: width .6s ease; }

        /* 监管指标 */
        .vb-indicator { margin-bottom: 16px; }
        .vb-indicator:last-child { margin-bottom: 0; }
        .vb-ind-top { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
        .vb-ind-name { font-size: 13px; color: var(--vb-text); }
        .vb-ind-value { font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .vb-ind-value.ok { color: var(--vb-success); }
        .vb-ind-value.warn { color: var(--vb-warning); }
        .vb-ind-value.bad { color: var(--vb-danger); }
        .vb-ind-track { position: relative; height: 8px; border-radius: 999px; background: #eef0f3; overflow: hidden; }
        .vb-ind-fill { height: 100%; border-radius: 999px; width: 0; transition: width .6s ease; }
        .vb-ind-mark { position: absolute; top: -2px; bottom: -2px; width: 2px; background: #c9cdd4; }
        .vb-ind-foot { display: flex; justify-content: space-between; margin-top: 5px; font-size: 11px; color: var(--vb-text-light); }

        /* 空状态 */
        .vb-empty { padding: 28px 12px; text-align: center; color: var(--vb-text-light); }
        .vb-empty i { display: block; font-size: 32px; margin-bottom: 8px; color: #d2d6dc; }
        .vb-empty span { font-size: 13px; }

        .vb-loading { padding: 26px 12px; text-align: center; color: var(--vb-text-light); font-size: 13px; }
        .vb-loading i { margin-right: 6px; }

        .vb-sub-title { display: flex; align-items: center; justify-content: space-between; margin: 16px 0 8px; padding-top: 14px; border-top: 1px dashed #eceff2; font-size: 13px; font-weight: 600; color: #333; }
        .vb-sub-title small { font-weight: 400; font-size: 12px; color: var(--vb-text-light); }

        @media (max-width: 1200px) {
            .vb-report-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 640px) {
            .vb-stat-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">

    <div class="vb-report-grid">
        <!-- 左列：资产负债表（含科目明细） -->
        <div class="vb-report-col">
            <div class="vb-card">
                <div class="vb-card-head">
                    <h3><i class="fa fa-balance-scale"></i>资产负债表</h3>
                    <span style="font-size:12px;color:#999;" id="balanceTime">实时</span>
                </div>
                <div class="vb-card-body">
                    <div id="balanceSheet"><div class="vb-loading"><i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate layui-anim-loop"></i>加载中…</div></div>
                </div>
            </div>

            <div class="vb-card">
                <div class="vb-card-head">
                    <h3><i class="fa fa-list-alt"></i>科目余额明细</h3>
                    <span style="font-size:12px;color:#999;" id="ledgerCount"></span>
                </div>
                <div class="vb-card-body is-table">
                    <table id="ledgerTable" lay-filter="ledgerTable"></table>
                </div>
            </div>
        </div>

        <!-- 右列：损益表 + 监管指标 -->
        <div class="vb-report-col">
            <div class="vb-card">
                <div class="vb-card-head">
                    <h3><i class="fa fa-line-chart"></i>损益表</h3>
                </div>
                <div class="vb-card-body">
                    <div id="incomeSheet"><div class="vb-loading"><i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate layui-anim-loop"></i>加载中…</div></div>
                </div>
            </div>

            <div class="vb-card">
                <div class="vb-card-head">
                    <h3><i class="fa fa-dashboard"></i>监管指标</h3>
                </div>
                <div class="vb-card-body">
                    <div id="indicators"><div class="vb-loading"><i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate layui-anim-loop"></i>加载中…</div></div>
                </div>
            </div>

            <div class="vb-card">
                <div class="vb-card-head">
                    <h3><i class="fa fa-camera"></i>报表快照</h3>
                </div>
                <div class="vb-card-body is-table">
                    <table id="snapshotTable" lay-filter="snapshotTable"></table>
                </div>
            </div>
        </div>
    </div>

</div>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>

layui.use(['table', 'layer', 'jquery'], function () {
    var table = layui.table, layer = layui.layer, $ = layui.$;

    function hidePermButtons() {
        if (typeof window.hasPermission !== 'function') return;
        $('[data-permission]').each(function () {
            if (!window.hasPermission($(this).data('permission'))) $(this).hide();
        });
    }
    hidePermButtons();

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname); }); } },
        error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }
    });

    // 金额单位：分 → 亿元 / 万元 / 元（报表口径，便于阅读）
    // 换算关系：1 元 = 100 分、1 万元 = 1e6 分、1 亿元 = 1e10 分
    function fmtMoney(fen) {
        var n = Number(fen);
        if (!isFinite(n)) n = 0;
        var abs = Math.abs(n);
        if (abs >= 1e10) return (n / 1e10).toFixed(2) + '<em style="font-style:normal;font-size:.72em;font-weight:500;margin-left:2px;">亿元</em>';
        if (abs >= 1e6) return (n / 1e6).toFixed(2) + '<em style="font-style:normal;font-size:.72em;font-weight:500;margin-left:2px;">万元</em>';
        return (n / 100).toFixed(2) + '<em style="font-style:normal;font-size:.72em;font-weight:500;margin-left:2px;">元</em>';
    }
    function fmtYuan(fen) {
        var n = Number(fen) || 0;
        return '¥ ' + (n / 100).toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function fmtPct(v) {
        var n = Number(v);
        if (!isFinite(n)) n = 0;
        return n.toFixed(2) + '%';
    }
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // ---------- 资产负债表 ----------
    $.getJSON('/api/admin/cmspro/vbank/reports/balance-sheet', function (res) {
        var box = $('#balanceSheet');
        if (res.code !== 0) { box.html('<div class="vb-empty"><i class="fa fa-exclamation-triangle"></i><span>数据加载失败</span></div>'); return; }
        var d = res.data || {};
        var balanced = d.balanced === true;

        var cards = [
            { label: '资产合计', value: d.assets, sub: fmtYuan(d.assets), cls: '' },
            { label: '负债合计', value: d.liabilities, sub: fmtYuan(d.liabilities), cls: 'is-warning' },
            { label: '所有者权益', value: d.equity, sub: fmtYuan(d.equity), cls: 'is-success' },
            { label: '本期损益', value: d.profit, sub: fmtYuan(d.profit), cls: Number(d.profit) < 0 ? 'is-danger' : 'is-success' },
            { label: '负债与权益合计', value: d.liabilities_and_equity, sub: fmtYuan(d.liabilities_and_equity), cls: '' },
            { label: '平衡校验', value: balanced ? '平衡' : '不平', sub: balanced ? '借贷一致' : '存在差额', cls: balanced ? 'is-success' : 'is-danger' }
        ];
        var html = '<div class="vb-stat-row">' + cards.map(function (c) {
            var val = (c.label === '平衡校验') ? c.value : fmtMoney(c.value);
            return '<div class="vb-stat ' + c.cls + '" title="' + esc(c.label) + '：' + esc(c.sub) + '">'
                + '<span class="vb-stat-label">' + esc(c.label) + '</span>'
                + '<span class="vb-stat-value">' + val + '</span>'
                + '<span class="vb-stat-sub">' + esc(c.sub) + '</span>'
                + '</div>';
        }).join('') + '</div>';

        html += '<div class="vb-balance ' + (balanced ? 'ok' : 'bad') + '">'
            + '<i class="fa ' + (balanced ? 'fa-check-circle' : 'fa-times-circle') + '"></i>'
            + '<span>' + (balanced
                ? '资产合计与「负债 + 权益 + 损益」一致，账务平衡'
                : '资产合计与「负债 + 权益 + 损益」不一致，请检查凭证') + '</span></div>';

        box.html(html);

        // 科目明细数量
        var items = Array.isArray(d.items) ? d.items : [];
        $('#ledgerCount').text('共 ' + items.length + ' 个科目');
    });

    // ---------- 损益表 ----------
    $.getJSON('/api/admin/cmspro/vbank/reports/income', function (res) {
        var box = $('#incomeSheet');
        if (res.code !== 0) { box.html('<div class="vb-empty"><i class="fa fa-exclamation-triangle"></i><span>数据加载失败</span></div>'); return; }
        var d = res.data || {};
        var income = Number(d.income) || 0;
        var expense = Number(d.expense) || 0;
        var net = Number(d.net_profit) || 0;

        var total = Math.abs(income) + Math.abs(expense);
        var incomePct = total > 0 ? (Math.abs(income) / total * 100) : 0;
        var expensePct = total > 0 ? (Math.abs(expense) / total * 100) : 0;

        var html = '<div class="vb-stat-row" style="grid-template-columns:repeat(3,minmax(0,1fr));">'
            + '<div class="vb-stat is-success" title="收入合计：' + esc(fmtYuan(income)) + '"><span class="vb-stat-label">收入合计</span><span class="vb-stat-value">' + fmtMoney(income) + '</span><span class="vb-stat-sub">' + esc(fmtYuan(income)) + '</span></div>'
            + '<div class="vb-stat is-warning" title="支出合计：' + esc(fmtYuan(expense)) + '"><span class="vb-stat-label">支出合计</span><span class="vb-stat-value">' + fmtMoney(expense) + '</span><span class="vb-stat-sub">' + esc(fmtYuan(expense)) + '</span></div>'
            + '<div class="vb-stat ' + (net < 0 ? 'is-danger' : 'is-success') + '" title="净利润：' + esc(fmtYuan(net)) + '"><span class="vb-stat-label">净利润</span><span class="vb-stat-value">' + fmtMoney(net) + '</span><span class="vb-stat-sub">' + esc(fmtYuan(net)) + '</span></div>'
            + '</div>';

        html += '<div class="vb-sub-title">收支结构 <small>按绝对值占比</small></div>';
        if (total > 0) {
            html += '<div class="vb-bar-item">'
                + '<div class="vb-bar-top"><span>收入占比</span><b>' + fmtPct(incomePct) + '</b></div>'
                + '<div class="vb-bar-track"><div class="vb-bar-fill" style="background:linear-gradient(90deg,#16b777,#0e8f5d);width:' + incomePct.toFixed(2) + '%;"></div></div>'
                + '</div>'
                + '<div class="vb-bar-item">'
                + '<div class="vb-bar-top"><span>支出占比</span><b>' + fmtPct(expensePct) + '</b></div>'
                + '<div class="vb-bar-track"><div class="vb-bar-fill" style="background:linear-gradient(90deg,#ffb800,#e09600);width:' + expensePct.toFixed(2) + '%;"></div></div>'
                + '</div>';
        } else {
            html += '<div class="vb-empty" style="padding:18px 12px;"><i class="fa fa-inbox"></i><span>本期暂无收入与支出发生额</span></div>';
        }
        box.html(html);
    });

    // ---------- 监管指标 ----------
    $.getJSON('/api/admin/cmspro/vbank/reports/indicators', function (res) {
        var box = $('#indicators');
        if (res.code !== 0) { box.html('<div class="vb-empty"><i class="fa fa-exclamation-triangle"></i><span>数据加载失败</span></div>'); return; }
        var d = res.data || {};

        // 监管参考线：存贷比 ≤75%（越低越稳健）、流动性比例 ≥25%、资本充足率 ≥8%
        var specs = [
            { key: 'loan_to_deposit', name: '存贷比', value: Number(d.loan_to_deposit) || 0, limit: 75, compare: 'le', max: 100, good: '≤ 75%' },
            { key: 'liquidity_ratio', name: '流动性比例', value: Number(d.liquidity_ratio) || 0, limit: 25, compare: 'ge', max: 100, good: '≥ 25%' },
            { key: 'capital_adequacy', name: '资本充足率', value: Number(d.capital_adequacy) || 0, limit: 8, compare: 'ge', max: 100, good: '≥ 8%' }
        ];

        var html = specs.map(function (s) {
            var ratio = Math.max(0, Math.min(100, s.value));
            var pass = s.compare === 'le' ? (s.value <= s.limit) : (s.value >= s.limit);
            // 未达标但接近阈值 → 警告；明显不达标 → 危险
            var cls = pass ? 'ok' : (Math.abs(s.value - s.limit) <= s.limit * 0.2 ? 'warn' : 'bad');
            var color = cls === 'ok' ? '#16b777' : (cls === 'warn' ? '#ffb800' : '#ff5722');
            var markLeft = Math.max(0, Math.min(100, (s.limit / s.max) * 100));

            return '<div class="vb-indicator" title="参考标准 ' + esc(s.good) + '">'
                + '<div class="vb-ind-top"><span class="vb-ind-name">' + esc(s.name) + '</span>'
                + '<span class="vb-ind-value ' + cls + '">' + fmtPct(s.value) + '</span></div>'
                + '<div class="vb-ind-track">'
                + '<div class="vb-ind-fill" style="background:linear-gradient(90deg,' + color + 'cc,' + color + ');width:' + ratio.toFixed(2) + '%;"></div>'
                + '<div class="vb-ind-mark" style="left:calc(' + markLeft.toFixed(2) + '% - 1px);" title="参考线 ' + esc(s.good) + '"></div>'
                + '</div>'
                + '<div class="vb-ind-foot"><span>当前 ' + fmtPct(s.value) + '</span><span>参考 ' + esc(s.good) + '</span></div>'
                + '</div>';
        }).join('');

        // 保障基金 + 关键余额
        var fund = Number(d.insurance_fund) || 0;
        html += '<div class="vb-sub-title">保障与余额 <small>金额口径</small></div>';
        html += '<div class="vb-stat-row" style="grid-template-columns:repeat(2,minmax(0,1fr));">'
            + '<div class="vb-stat" title="存款保障基金：' + esc(fmtYuan(fund)) + '"><span class="vb-stat-label">存款保障基金</span><span class="vb-stat-value">' + fmtMoney(fund) + '</span><span class="vb-stat-sub">' + esc(fmtYuan(fund)) + '</span></div>'
            + '<div class="vb-stat" title="库存现金：' + esc(fmtYuan(d.cash)) + '"><span class="vb-stat-label">库存现金</span><span class="vb-stat-value">' + fmtMoney(d.cash) + '</span><span class="vb-stat-sub">' + esc(fmtYuan(d.cash)) + '</span></div>'
            + '</div>';

        box.html(html);
    });

    // ---------- 科目余额明细 ----------
    table.render({
        elem: '#ledgerTable',
        url: '/api/admin/cmspro/vbank/reports/balance-sheet',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 10, limits: [10, 20, 50] },
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        cols: [[
            { field: 'code', title: '科目编码', width: 110 },
            { field: 'name', title: '科目名称', minWidth: 170 },
            { field: 'category', title: '类别', width: 100, align: 'center', templet: function (d) {
                var m = { 1: ['blue', '资产'], 2: ['orange', '负债'], 3: ['green', '权益'], 4: ['cyan', '收入'], 5: ['red', '支出'] };
                var v = m[Number(d.category)] || ['gray', '其他'];
                return '<span class="layui-badge layui-bg-' + v[0] + '">' + v[1] + '</span>';
            } },
            { field: 'direction', title: '余额方向', width: 100, align: 'center', templet: function (d) {
                return Number(d.direction) === 1
                    ? '<span class="layui-badge layui-bg-blue">借</span>'
                    : '<span class="layui-badge layui-bg-orange">贷</span>';
            } },
            { field: 'balance', title: '余额', minWidth: 190, align: 'right', templet: function (d) {
                var n = Number(d.balance) || 0;
                return '<span title="' + esc(fmtYuan(n)) + '" style="font-variant-numeric:tabular-nums;">' + fmtMoney(n) + '</span>';
            } }
        ]],
        parseData: function (res) {
            // 资产负债表接口返回对象，取其中的 items 数组
            var list = (res.code === 0 && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
            return { code: res.code === 0 ? 0 : 1, msg: '', count: list.length, data: list };
        },
        text: { none: '暂无科目数据' }
    });

    // ---------- 报表快照 ----------
    table.render({
        elem: '#snapshotTable',
        url: '/api/admin/cmspro/vbank/reports/snapshots',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 8, limits: [8, 15, 30] },
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        cols: [[
            { field: 'report_date', title: '报表日期', width: 120 },
            { field: 'report_type', title: '类型', width: 120, align: 'center', templet: function (d) {
                var m = { 1: ['blue', '资产负债表'], 2: ['green', '损益表'], 3: ['orange', '监管指标'] };
                var v = m[Number(d.report_type)] || ['gray', '其他'];
                return '<span class="layui-badge layui-bg-' + v[0] + '">' + v[1] + '</span>';
            } },
            { field: 'create_time', title: '生成时间', minWidth: 170 }
        ]],
        parseData: function (res) { return { code: res.code === 0 ? 0 : 1, msg: '', count: res.count || 0, data: res.data || [] }; },
        text: { none: '暂无快照，可在日终批处理中生成' }
    });
});

</script>
</body>
</html>