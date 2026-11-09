<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>开设银行 · 我的银行</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        :root { --vbank-primary: var(--global-primary-color); --vbank-radius: var(--global-border-radius); --vbank-border: #e6e6e6; --vbank-text: #5f5f5f; --vbank-surface: #fff; }
        .layui-form-label { white-space: nowrap; }
        body { padding: 15px; }
        .vbank-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .vbank-stat { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; }
        .vbank-stat strong { display: block; font-size: 18px; margin-top: 8px; color: var(--global-primary-color); }
        .vbank-card { background: #fff; border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 15px; margin-bottom: 15px; }
        .vbank-card h3 { font-size: 15px; font-weight: 500; margin: 0 0 12px; }
        .vbank-card p, .vbank-card li { font-size: 13px; line-height: 1.9; color: #5f5f5f; }
        .vbank-bank { border: 1px solid #e6e6e6; border-radius: var(--global-border-radius); padding: 12px; margin-bottom: 10px; }
        .vbank-bank strong { font-size: 15px; }
        .vbank-bank .vbank-meta { color: #999; font-size: 12px; margin-top: 4px; }
        table.vbank-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.vbank-table th, table.vbank-table td { padding: 8px 10px; border-bottom: 1px solid #e6e6e6; text-align: left; white-space: nowrap; }
        table.vbank-table th { font-weight: 500; color: #5f5f5f; }
        .vbank-table-wrap { overflow-x: auto; }
        .vbank-empty { color: #999; font-size: 13px; padding: 10px 0; }
        #editPanel .layui-form-item { margin-bottom: 12px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">

    <div class="vbank-grid" id="statGrid"></div>

    <div class="vbank-card">
        <h3><i class="fa fa-university"></i> 我开设的银行</h3>
        <div id="bankList"><div class="vbank-empty">加载中…</div></div>
    </div>

    <div class="vbank-card">
        <h3><i class="fa fa-file-text-o"></i> 我的开设申请</h3>
        <div class="vbank-table-wrap">
            <table class="vbank-table">
                <thead><tr><th>编号</th><th>机构代码</th><th>银行全称</th><th>注册资本</th><th>状态</th><th>审批意见</th><th>提交时间</th><th>操作</th></tr></thead>
                <tbody id="applicationRows"><tr><td colspan="8" class="vbank-empty">加载中…</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="vbank-card">
        <h3><i class="fa fa-plus-circle"></i> 申请开设银行</h3>
        <p>提交后由后台管理员在「虚拟银行 → 开设审批」中审核；通过后银行机构立即生成，你将成为该机构所有者并可维护机构资料。同一时间只允许一条待审申请。</p>
        <form class="layui-form" lay-filter="applyForm" id="applyForm" style="margin-top: 12px;">
            <div class="layui-form-item layui-row layui-col-space15">
                <div class="layui-col-md4">
                    <label class="layui-form-label">机构代码</label>
                    <div class="layui-input-block"><input type="text" name="bank_code" placeholder="3~16 位大写字母或数字" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-col-md4">
                    <label class="layui-form-label">银行全称</label>
                    <div class="layui-input-block"><input type="text" name="bank_name" placeholder="2~50 字符，全局唯一" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-col-md4">
                    <label class="layui-form-label">银行简称</label>
                    <div class="layui-input-block"><input type="text" name="short_name" placeholder="选填" class="layui-input" autocomplete="off"></div>
                </div>
            </div>
            <div class="layui-form-item layui-row layui-col-space15">
                <div class="layui-col-md4">
                    <label class="layui-form-label">注册资本（分）</label>
                    <div class="layui-input-block"><input type="number" name="capital" placeholder="金额以分为单位" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-col-md4">
                    <label class="layui-form-label">负责人</label>
                    <div class="layui-input-block"><input type="text" name="contact_name" placeholder="必填" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-col-md4">
                    <label class="layui-form-label">联系电话</label>
                    <div class="layui-input-block"><input type="text" name="contact_phone" placeholder="必填" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">设立说明</label>
                <div class="layui-input-block"><textarea name="intro" placeholder="选填，最多 500 字" class="layui-textarea" autocomplete="off"></textarea></div>
            </div>
            <div class="layui-form-item">
                <div class="layui-input-block" style="margin-left: 0; text-align: right;">
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnApply" lay-submit lay-filter="vbankApply"><i class="fa fa-send"></i> 提交申请</button>
                    <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">重置</button>
                </div>
            </div>
        </form>
    </div>

</div>

<div id="consolePanel" style="display:none; padding: 15px;">
    <div class="vbank-grid" id="consoleStats" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));"></div>
    <div class="vbank-card" style="margin-top: 10px;">
        <h3><i class="fa fa-users"></i> 本行客户（最近 200 名）</h3>
        <div class="vbank-table-wrap" style="max-height: 180px; overflow-y: auto;">
            <table class="vbank-table">
                <thead><tr><th>客户号</th><th>姓名</th><th>类型</th><th>KYC</th><th>状态</th><th>开户时间</th></tr></thead>
                <tbody id="consoleCustomers"><tr><td colspan="6" class="vbank-empty">加载中…</td></tr></tbody>
            </table>
        </div>
    </div>
    <div class="vbank-card" style="margin-top: 10px;">
        <h3><i class="fa fa-credit-card"></i> 本行账户（最近 200 个）</h3>
        <div class="vbank-table-wrap" style="max-height: 180px; overflow-y: auto;">
            <table class="vbank-table">
                <thead><tr><th>账号</th><th>客户</th><th>类型</th><th>余额（元）</th><th>可用（元）</th><th>状态</th><th>开户日期</th></tr></thead>
                <tbody id="consoleAccounts"><tr><td colspan="7" class="vbank-empty">加载中…</td></tr></tbody>
            </table>
        </div>
    </div>
    <div style="text-align:right; margin-top: 8px;">
        <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCloseConsole">关闭</button>
    </div>
</div>

<div id="editPanel" style="display:none; padding: 15px;">
    <form class="layui-form" id="editForm">
        <input type="hidden" name="id" value="0">
        <div class="layui-form-item">
            <label class="layui-form-label">银行简称</label>
            <div class="layui-input-block"><input type="text" name="short_name" class="layui-input" lay-verify="required" autocomplete="off"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">负责人</label>
            <div class="layui-input-block"><input type="text" name="contact_name" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">联系电话</label>
            <div class="layui-input-block"><input type="text" name="contact_phone" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">机构标识</label>
            <div class="layui-input-block"><input type="text" name="logo" placeholder="图片 URL，选填" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">银行简介</label>
            <div class="layui-input-block"><textarea name="intro" class="layui-textarea" autocomplete="off"></textarea></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">备注</label>
            <div class="layui-input-block"><input type="text" name="remark" class="layui-input" autocomplete="off"></div>
        </div>
        <div class="layui-form-item" style="text-align:right;">
            <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnSaveBank">保存</button>
            <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCloseEdit">取消</button>
        </div>
    </form>
</div>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.$;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/user/login?redirect=' + encodeURIComponent(window.location.pathname); }); } }
    });
    form.render();

    var statusText = {1: '待审', 2: '已通过', 3: '已驳回', 4: '已撤销'};
    var bankStatusText = {1: '筹建', 2: '营业中', 3: '暂停营业', 4: '已注销'};
    var applying = false, saving = false, editIndex = null;

    function esc(s) {
        return $('<div>').text(s === null || s === undefined ? '' : String(s)).html();
    }
    function yuan(fen) { return (Number(fen || 0) / 100).toFixed(2); }

    function renderOverview(d) {
        $('#statGrid').html([
            ['申请通道', d.apply_enabled ? '开放' : '已关闭'],
            ['最低注册资本（元）', yuan(d.min_capital)],
            ['每人可开设（家）', d.max_per_user],
            ['我的银行（家）', d.my_banks.length],
            ['我的申请（条）', d.my_applications.length]
        ].map(function (i) {
            return '<div class="vbank-stat"><span>' + i[0] + '</span><strong>' + esc(i[1]) + '</strong></div>';
        }).join(''));

        var banks = d.my_banks || [];
        $('#bankList').html(banks.length ? banks.map(function (b) {
            return '<div class="vbank-bank"><strong>' + esc(b.name) + '</strong> ' +
                '<span class="layui-badge layui-bg-green">' + esc(bankStatusText[b.status] || '未知') + '</span>' +
                '<div class="vbank-meta">代码 ' + esc(b.bank_code) + ' · 注册资本 ' + yuan(b.capital) + ' 元 · 开业 ' + esc(b.open_date || '—') + '</div>' +
                '<div class="vbank-meta">' + esc(b.intro || '暂无简介') + '</div>' +
                '<div style="margin-top:8px;">' +
                '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal btn-console-bank" data-id="' + b.id + '" data-name="' + esc(b.name) + '"><i class="fa fa-dashboard"></i> 经营面板</button>' +
                '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary btn-edit-bank" ' +
                'data-id="' + b.id + '" data-short="' + esc(b.short_name) + '" data-contact="' + esc(b.contact_name) + '" ' +
                'data-phone="' + esc(b.contact_phone) + '" data-logo="' + esc(b.logo) + '" data-intro="' + esc(b.intro) + '" ' +
                'data-remark="' + esc(b.remark) + '">维护资料</button></div></div>';
        }).join('') : '<div class="vbank-empty">你还没有开设银行，可在下方提交申请。</div>');

        var apps = d.my_applications || [];
        $('#applicationRows').html(apps.length ? apps.map(function (a) {
            var op = Number(a.status) === 1
                ? '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary btn-cancel" data-id="' + a.id + '">撤销</button>'
                : '—';
            return '<tr><td>' + esc(a.application_no) + '</td><td>' + esc(a.bank_code) + '</td><td>' + esc(a.bank_name) +
                '</td><td>' + yuan(a.capital) + ' 元</td><td>' + esc(statusText[a.status] || '未知') + '</td><td>' +
                esc(a.review_remark || '—') + '</td><td>' + esc(a.create_time || '—') + '</td><td>' + op + '</td></tr>';
        }).join('') : '<tr><td colspan="8" class="vbank-empty">暂无开设申请。</td></tr>');
    }

    function loadOverview() {
        $.getJSON('/api/user/cmspro/vbank/banks/overview', function (res) {
            if (res.code !== 0) { layer.msg(res.message || '数据加载失败', { icon: 2 }); return; }
            renderOverview(res.data);
        }).fail(function () { layer.msg('数据加载失败，请稍后重试', { icon: 2 }); });
    }
    loadOverview();

    $(document).on('click', '.btn-cancel', function () {
        var id = $(this).data('id');
        layer.confirm('确认撤销这条待审申请吗？撤销后机构代码将被释放。', { icon: 3 }, function (idx) {
            layer.close(idx);
            $.post('/api/user/cmspro/vbank/bank-applications/' + id + '/cancel', {}, function (res) {
                if (res.code === 0) { layer.msg('申请已撤销', { icon: 1 }); loadOverview(); }
                else { layer.msg(res.message || '操作失败', { icon: 2 }); }
            }, 'json').fail(function () { layer.msg('请求失败，请稍后重试', { icon: 2 }); });
        });
    });

    var consoleIndex = null, consoleLoading = null;
    var kycText = {0: '未认证', 1: '待审核', 2: '已认证', 3: '已驳回'};
    var custTypeText = {1: '个人', 2: '企业'};
    var acctTypeText = {1: '活期', 2: '定期', 3: '贷款'};
    var acctStatusText = {0: '销户', 1: '正常', 2: '冻结', 3: '止付'};

    $(document).on('click', '.btn-console-bank', function () {
        var id = $(this).data('id'), name = $(this).data('name');
        consoleIndex = layer.open({ type: 1, shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, title: '经营面板 · ' + name, area: ['860px', '620px'], content: $('#consolePanel'), success: function () { $('#consolePanel').show(); } });
        $('#consoleStats').html('<div class="vbank-empty">统计加载中…</div>');
        $('#consoleCustomers').html('<tr><td colspan="6" class="vbank-empty">加载中…</td></tr>');
        $('#consoleAccounts').html('<tr><td colspan="7" class="vbank-empty">加载中…</td></tr>');
        consoleLoading = layer.load(2);
        $.getJSON('/api/user/cmspro/vbank/banks/' + id + '/console', function (res) {
            if (res.code !== 0) { layer.msg(res.message || '面板加载失败', { icon: 2 }); layer.close(consoleIndex); return; }
            var d = res.data, s = d.stats;
            $('#consoleStats').html([
                ['客户数', s.customers],
                ['账户数', s.accounts],
                ['存款余额（元）', yuan(s.deposit_balance)],
                ['贷款余额（元）', yuan(s.loan_balance)],
                ['今日交易（笔）', s.today_transactions]
            ].map(function (i) {
                return '<div class="vbank-stat"><span>' + i[0] + '</span><strong>' + esc(i[1]) + '</strong></div>';
            }).join(''));

            var cs = d.customers || [];
            $('#consoleCustomers').html(cs.length ? cs.map(function (c) {
                return '<tr><td>' + esc(c.customer_no) + '</td><td>' + esc(c.real_name) + '</td><td>' +
                    esc(custTypeText[c.customer_type] || '未知') + '</td><td>' + esc(kycText[c.kyc_status] || '未知') +
                    '</td><td>' + (Number(c.status) === 1 ? '<span class="layui-badge layui-bg-green">正常</span>' : '<span class="layui-badge layui-bg-gray">停用</span>') +
                    '</td><td>' + esc(c.create_time || '—') + '</td></tr>';
            }).join('') : '<tr><td colspan="6" class="vbank-empty">本行暂无客户，引导客户开户时选择本行即可。</td></tr>');

            var as_ = d.accounts || [];
            $('#consoleAccounts').html(as_.length ? as_.map(function (a) {
                return '<tr><td>' + esc(a.account_no) + '</td><td>' + esc(a.customer_id) + '</td><td>' +
                    esc(acctTypeText[a.account_type] || '未知') + '</td><td>' + yuan(a.balance) +
                    '</td><td>' + yuan(a.available) + '</td><td>' + esc(acctStatusText[a.status] || '未知') +
                    '</td><td>' + esc(a.open_date || '—') + '</td></tr>';
            }).join('') : '<tr><td colspan="7" class="vbank-empty">本行暂无账户。</td></tr>');
        }).fail(function () { layer.msg('请求失败，请稍后重试', { icon: 2 }); layer.close(consoleIndex); })
        .always(function () { layer.close(consoleLoading); });
    });
    $('#btnCloseConsole').on('click', function () { layer.close(consoleIndex); });

    $(document).on('click', '.btn-edit-bank', function () {
        var el = $(this);
        var f = $('#editForm');
        f.find('[name="id"]').val(el.data('id'));
        ['short_name', 'contact_name', 'contact_phone', 'logo', 'intro', 'remark'].forEach(function (name) {
            f.find('[name="' + name + '"]').val(el.data(name) || '');
        });
        form.render();
        editIndex = layer.open({ type: 1, shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, title: '维护银行机构资料', area: ['560px', '480px'], content: $('#editPanel'), success: function () { $('#editPanel').show(); } });
    });
    $('#btnCloseEdit').on('click', function () { layer.close(editIndex); });

    $('#btnSaveBank').on('click', function () {
        if (saving) return;
        var f = $('#editForm'), id = f.find('[name="id"]').val();
        if (!id || Number(id) <= 0) { layer.msg('缺少机构 ID', { icon: 2 }); return; }
        if (!f.find('[name="short_name"]').val()) { layer.msg('请填写银行简称', { icon: 2 }); return; }
        var data = {};
        ['short_name', 'contact_name', 'contact_phone', 'logo', 'intro', 'remark'].forEach(function (name) {
            data[name] = f.find('[name="' + name + '"]').val();
        });
        saving = true;
        $('#btnSaveBank').addClass('layui-btn-disabled').attr('disabled', true);
        var loadIndex = layer.load(2);
        $.ajax({ url: '/api/user/cmspro/vbank/banks/' + id, type: 'PUT', data: data, success: function (res) {
            if (res.code === 0) { layer.msg('资料已更新', { icon: 1 }); layer.close(editIndex); loadOverview(); }
            else { layer.msg(res.message || '保存失败', { icon: 2 }); }
        }, error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }, complete: function () { saving = false; $('#btnSaveBank').removeClass('layui-btn-disabled').removeAttr('disabled'); layer.close(loadIndex); } });
    });

    function handleApply() {
        if (applying) return false;
        var data = {};
        $('#applyForm').serializeArray().forEach(function (item) { data[item.name] = item.value; });
        var required = ['bank_code', 'bank_name', 'capital', 'contact_name', 'contact_phone'];
        var missing = required.filter(function (name) { return !data[name]; });
        if (missing.length) { layer.msg('请填写全部必填项', { icon: 2 }); return false; }
        applying = true;
        $('#btnApply').addClass('layui-btn-disabled').attr('disabled', true);
        var loadIndex = layer.load(2);
        $.ajax({ url: '/api/user/cmspro/vbank/bank-applications', type: 'POST', data: data, success: function (res) {
            if (res.code === 0) { layer.msg('申请已提交，请等待后台审批', { icon: 1 }); $('#applyForm')[0].reset(); form.render(); loadOverview(); }
            else { layer.msg(res.message || '提交失败', { icon: 2 }); }
        }, error: function (xhr) {
            if (xhr.status === 401) return;
            var msg = '请求失败，请稍后重试';
            try { var body = JSON.parse(xhr.responseText); msg = body.message || body.msg || msg; } catch (e) {}
            layer.msg(msg, { icon: 2 });
        }, complete: function () { applying = false; $('#btnApply').removeClass('layui-btn-disabled').removeAttr('disabled'); layer.close(loadIndex); } });
        return false;
    }
    $('#btnApply').on('click', handleApply);
    form.on('submit(vbankApply)', handleApply);
});
</script>
</body>
</html>
