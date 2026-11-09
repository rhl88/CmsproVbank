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
        :root { --vbank-primary: var(--global-primary-color); --vbank-radius: var(--global-border-radius); --vbank-border: #e6e6e6; --vbank-text: #5f5f5f; --vbank-surface: #fff; }
        .layui-form-label { white-space: nowrap; }
        body { padding: 15px; }
        .vbank-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .vbank-stat { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; }
        .vbank-stat strong { display: block; font-size: 20px; margin-top: 8px; color: var(--global-primary-color); }
        .vbank-card { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; margin-bottom: 15px; }
        .vbank-card h3 { font-size: 14px; font-weight: 500; margin-bottom: 10px; }
        .vbank-card p, .vbank-card li { font-size: 13px; line-height: 1.9; color: #5f5f5f; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">

    <div class="vbank-card"><h3>资产负债表</h3><div id="balanceSheet">加载中…</div></div>
    <div class="vbank-card"><h3>损益表</h3><div id="incomeSheet">加载中…</div></div>
    <div class="vbank-card"><h3>监管指标</h3><div id="indicators">加载中…</div></div>
    <div class="vbank-card"><h3>报表快照</h3><table id="snapshotTable" lay-filter="snapshotTable"></table></div>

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
    function render(id, url, keys) {
        $.getJSON(url, function (res) {
            if (res.code !== 0) { $('#' + id).text('加载失败'); return; }
            var d = res.data, rows = [];
            keys.forEach(function (k) { rows.push('<p>' + k[0] + '：<strong>' + (d[k[1]] === undefined ? 0 : d[k[1]]) + '</strong></p>'); });
            $('#' + id).html(rows.join(''));
        });
    }
    render('balanceSheet', '/api/admin/cmspro/vbank/reports/balance-sheet', [['资产合计（分）','assets'],['负债合计（分）','liabilities'],['所有者权益（分）','equity'],['本期损益（分）','profit'],['负债与权益合计（分）','liabilities_and_equity'],['是否平衡','balanced']]);
    render('incomeSheet', '/api/admin/cmspro/vbank/reports/income', [['收入合计（分）','income'],['支出合计（分）','expense'],['净利润（分）','net_profit']]);
    render('indicators', '/api/admin/cmspro/vbank/reports/indicators', [['存贷比 %','loan_to_deposit'],['流动性比例 %','liquidity_ratio'],['资本充足率 %','capital_adequacy'],['保障基金（分）','insurance_fund']]);
    table.render({ elem: '#snapshotTable', url: '/api/admin/cmspro/vbank/reports/snapshots',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30] }, skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        cols: [[{field:'id',title:'ID',width:80},{field:'report_date',title:'报表日期',width:130},{field:'report_type',title:'类型',width:100},{field:'create_time',title:'生成时间',minWidth:170}]],
        parseData: function (res) { return { code: res.code === 0 ? 0 : 1, msg: '', count: res.count || 0, data: res.data || [] }; } });
});

</script>
</body>
</html>
