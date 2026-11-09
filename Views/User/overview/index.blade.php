<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>网银首页</title>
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

    <div class="vbank-grid" id="statGrid"></div>
    <div class="vbank-card"><h3>我的账户</h3><div id="accountList">加载中…</div></div>
    <div class="vbank-card"><h3>快捷入口</h3>
        <p>左侧菜单可办理：账户存取与定期、转账、银行卡与信用卡、贷款、理财外汇与票据。</p>
        <p>所有金额以「分」为单位，利率按年化百分比展示；活期利息于每月末结算一次。</p>
    </div>

</div>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>

layui.use(['layer', 'jquery'], function () {
    var layer = layui.layer, $ = layui.$;
    function hidePermButtons() {
        if (typeof window.hasPermission !== 'function') return;
        $('[data-permission]').each(function () {
            if (!window.hasPermission($(this).data('permission'))) $(this).hide();
        });
    }
    hidePermButtons();
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/user/login?redirect=' + encodeURIComponent(window.location.pathname); }); } },
        error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }
    });
    $.getJSON('/api/user/cmspro/vbank/overview', function (res) {
        if (res.code !== 0) { $('#statGrid').html('<div class="vbank-stat">请先开户</div>'); return; }
        var d = res.data;
        var items = [['钱包余额（分）', d.wallet_balance], ['活期余额（分）', d.demand_balance], ['账户数', d.accounts.length], ['定期存单', d.deposits], ['银行卡', d.cards], ['贷款', d.loans]];
        $('#statGrid').html(items.map(function (i) { return '<div class="vbank-stat"><span>' + i[0] + '</span><strong>' + i[1] + '</strong></div>'; }).join(''));
        $('#accountList').html(d.accounts.map(function (a) { return '<p>账号 ' + a.account_no + ' · 余额 ' + a.balance + ' 分 · 状态 ' + a.status + '</p>'; }).join('') || '<p>暂无账户，请在「我的账户」页开户</p>');
    });
});

</script>
</body>
</html>
