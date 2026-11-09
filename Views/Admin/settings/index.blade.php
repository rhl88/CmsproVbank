<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统设置</title>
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
        .vbank-card p, .vbank-card li { font-size: 14px; line-height: 1.9; color: #5f5f5f; }
        .vbank-hint { color: #5f5f5f; font-size: 12px; margin-left: 10px; }
        /* 中文名称比英文键名长，给 label 留出足够宽度并允许折行 */
        #settingForm .layui-form-label { width: 200px; white-space: normal; line-height: 1.4; text-align: right; }
        #settingForm .layui-input-block { margin-left: 230px; }
        .vbank-field-tip { color: #999; font-size: 12px; line-height: 1.7; margin-top: 4px; }
        @media (max-width: 640px) {
            #settingForm .layui-form-label { width: 100%; text-align: left; }
            #settingForm .layui-input-block { margin-left: 0; }
        }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">

    <div class="vbank-card"><h3>资金底座（后台可切换）</h3><div id="modeList"></div></div>
    <div class="vbank-card"><h3>银行参数设置</h3>
        <p>表单名称与说明取自应用配置声明（manifest.json），金额一律以「分」为单位，利率填百分比数值。</p>
        <form class="layui-form" lay-filter="vbankForm" id="settingForm" style="max-width:760px;"></form>
        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSave" data-permission="cmspro.vbank.setting.manage" style="margin-top:12px;">保存设置</button></div>

</div>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>

layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.$;
    // 名称/提示来自数据库，统一转义后再拼进 HTML，避免引号破坏属性或注入
    function esc(v) {
        return $('<div>').text(v === null || v === undefined ? '' : String(v)).html();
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
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname); }); } },
        error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }
    });
    $.getJSON('/api/admin/cmspro/vbank/settings', function (res) {
        if (res.code !== 0) { layer.msg(res.message || '加载失败', { icon: 2 }); return; }
        var d = res.data, html = '';
        d.modes.forEach(function (m) {
            html += '<p><label style="margin-right:10px;"><input type="radio" name="ledger_mode" value="' + m.mode + '"' + (m.current ? ' checked' : '') + (m.available ? '' : ' disabled') + '> ' + m.label + '</label><span class="vbank-hint">' + (m.available ? '可用' : '不可用：依赖应用未安装') + '</span></p>';
        });
        $('#modeList').html(html);
        var fields = '', meta = d.meta || {};
        Object.keys(d.settings).forEach(function (key) {
            if (key === 'ledger_mode') return;
            var item = meta[key] || {};
            var label = item.name || key;
            var tips = item.tips || '';
            var value = d.settings[key] === null ? '' : d.settings[key];
            fields += '<div class="layui-form-item">'
                + '<label class="layui-form-label" title="' + esc(label) + '">' + esc(label) + '</label>'
                + '<div class="layui-input-block">'
                + '<input type="text" name="' + esc(key) + '" value="' + esc(value) + '" class="layui-input" autocomplete="off">'
                + (tips ? '<div class="vbank-field-tip">' + esc(tips) + '</div>' : '')
                + '</div></div>';
        });
        $('#settingForm').html(fields);
        form.render();
    });
    var saving = false;
    $('#btnSave').on('click', function () {
        if (saving) return;
        var data = {};
        $('#settingForm').serializeArray().forEach(function (i) { data[i.name] = i.value; });
        var mode = $('input[name="ledger_mode"]:checked').val();
        if (mode) data.ledger_mode = mode;
        saving = true;
        $('#btnSave').addClass('layui-btn-disabled').attr('disabled', true);
        var loadIndex = layer.load(2);
        $.ajax({ url: '/api/admin/cmspro/vbank/settings', type: 'POST', data: data, success: function (res) {
            if (res.code === 0) { layer.msg('设置已保存', { icon: 1 }); }
            else { layer.msg(res.message || res.msg || '保存失败', { icon: 2 }); }
        }, complete: function () {
            saving = false;
            $('#btnSave').removeClass('layui-btn-disabled').removeAttr('disabled');
            layer.close(loadIndex);
        }});
    });
});

</script>
</body>
</html>
