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
    @include('admin.partials.permission-script')
    <style>
        body { padding: 15px; }
        .vbank-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .vbank-stat { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; }
        .vbank-stat strong { display: block; font-size: 20px; margin-top: 8px; color: var(--global-primary-color); }
        .vbank-card { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; margin-bottom: 15px; }
        .vbank-card h3 { font-size: 14px; font-weight: 500; margin-bottom: 10px; }
        .vbank-card p, .vbank-card li { font-size: 13px; line-height: 1.9; color: #555; }
    </style>
</head>
<body>
<div class="pear-container">

    <div class="vbank-card"><h3>资金底座（后台可切换）</h3><div id="modeList"></div></div>
    <div class="vbank-card"><h3>银行参数</h3><form class="layui-form" id="settingForm" style="max-width:760px;"></form>
        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSave" style="margin-top:12px;">保存设置</button></div>

</div>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>

layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.$;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
    $.getJSON('/api/admin/cmspro/vbank/settings', function (res) {
        if (res.code !== 0) { layer.msg(res.message || '加载失败', { icon: 2 }); return; }
        var d = res.data, html = '';
        d.modes.forEach(function (m) {
            html += '<p><label style="margin-right:10px;"><input type="radio" name="ledger_mode" value="' + m.mode + '"' + (m.current ? ' checked' : '') + (m.available ? '' : ' disabled') + '> ' + m.label + '</label><span style="color:#888;">' + (m.available ? '可用' : '不可用：依赖应用未安装') + '</span></p>';
        });
        $('#modeList').html(html);
        var fields = '';
        Object.keys(d.settings).forEach(function (key) {
            if (key === 'ledger_mode') return;
            fields += '<div class="layui-form-item"><label class="layui-form-label" style="width:190px;">' + key + '</label><div class="layui-input-block" style="margin-left:220px;"><input type="text" name="' + key + '" value="' + d.settings[key] + '" class="layui-input"></div></div>';
        });
        $('#settingForm').html(fields);
        form.render();
    });
    $('#btnSave').on('click', function () {
        var data = {};
        $('#settingForm').serializeArray().forEach(function (i) { data[i.name] = i.value; });
        var mode = $('input[name="ledger_mode"]:checked').val();
        if (mode) data.ledger_mode = mode;
        $.ajax({ url: '/api/admin/cmspro/vbank/settings', type: 'POST', data: data, success: function (res) {
            layer.msg(res.code === 0 ? '设置已保存' : (res.message || '保存失败'), { icon: res.code === 0 ? 1 : 2 });
        }});
    });
});

</script>
</body>
</html>
