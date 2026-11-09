<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>银行总览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        :root { --vbank-primary: var(--global-primary-color); --vbank-radius: var(--global-border-radius); --vbank-border: #e6e6e6; --vbank-text: #5f5f5f; --vbank-surface: #fff; }
        .layui-form-label { white-space: nowrap; }
        body { padding: 15px; }
        /* 9 张统计卡固定单行：1352px 起为 9 列，窄屏按断点降级为 5 / 3 / 2 列 */
        .vbank-grid { display: grid; grid-template-columns: repeat(9, minmax(0, 1fr)); gap: 10px; margin-bottom: 15px; }
        .vbank-stat { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 12px; overflow: hidden; }
        .vbank-stat span { display: block; font-size: 12px; color: #5f5f5f; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vbank-stat strong { display: block; font-size: clamp(11px, 0.86vw, 18px); margin-top: 6px; color: var(--global-primary-color); font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; }
        @media (max-width: 1352px) { .vbank-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
        @media (max-width: 860px) { .vbank-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 560px) { .vbank-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .vbank-card { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; margin-bottom: 15px; }
        .vbank-card h3 { font-size: 14px; font-weight: 500; margin-bottom: 10px; }
        .vbank-card p, .vbank-card li { font-size: 13px; line-height: 1.9; color: #5f5f5f; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">

    <div class="vbank-grid" id="statGrid"></div>
    <div class="vbank-card">
        <h3>总账科目余额</h3>
        <table id="ledgerTable" lay-filter="ledgerTable"></table>
    </div>
    <div class="vbank-card">
        <h3>业务闭环说明</h3>
        <p>资金只有一条进出银行的路：客户钱包 ⇄ 活期账户；定期从活期开立，本息回到活期。每笔资金运动均登记借贷平衡的复式凭证。</p>
        <p>存款是银行欠客户的钱（吸收存款负债），由实收资本与存款保障基金提供偿付保障；银行现金不足时取款进入提款队列按序补付。</p>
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
    $.getJSON('/api/admin/cmspro/vbank/dashboard', function (res) {
        if (res.code !== 0) return;
        var d = res.data;
        var items = [['客户数', d.customers], ['账户数', d.accounts], ['交易流水', d.transactions], ['库存现金（分）', d.cash], ['吸收存款（分）', d.deposits], ['发放贷款（分）', d.loans], ['存贷比 %', d.loan_to_deposit], ['流动性比例 %', d.liquidity_ratio], ['保障基金（分）', d.insurance_fund]];
        var html = items.map(function (i) {
            var val = (i[1] === undefined ? 0 : i[1]);
            return '<div class="vbank-stat" title="' + i[0] + '：' + val + '"><span>' + i[0] + '</span><strong>' + val + '</strong></div>';
        }).join('');
        $('#statGrid').html(html);
    });
    table.render({ elem: '#ledgerTable', url: '/api/admin/cmspro/vbank/ledger/accounts',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50] }, skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        cols: [[{field:'code',title:'科目编码',width:120},{field:'name',title:'科目名称'},{field:'category',title:'类别',width:100},{field:'direction',title:'余额方向',width:110},{field:'balance',title:'余额（分）',minWidth:180}]],
        parseData: function (res) { return { code: res.code === 0 ? 0 : 1, msg: '', count: res.count || 0, data: res.data || [] }; } });
});

</script>
</body>
</html>
