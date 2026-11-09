<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的账户</title>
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
        <div class="layui-card-header"><strong>我的账户</strong></div>
<div class="layui-card-body vbank-tip">金额单位为分（100 分 = 1 元）。存款前需完成实名认证；取出时如银行现金不足，未付部分自动进入提款队列按序补付。<b>双击列表任意一行可查看该账号详情。</b></div>        <div class="layui-card-body">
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
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnOpenAccount"><i class="fa fa-plus"></i> 开户</button>
                <span class="vbank-tip" style="margin-left:8px;">其余操作请使用列表右侧「操作」列的按钮，直接作用于该行账户。</span>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" lay-filter="vbankForm" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">开户银行</label>
                    <div class="layui-input-block">
                        <select name="bank_id" lay-filter="bankIdSel"><option value="0">默认（官方银行）</option></select>
                        <div class="vbank-field-tip" style="color:#999;font-size:12px;margin-top:4px;">选择营业中的银行后，账户将开立在该行名下；不选则归属默认银行。</div>
                    </div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">实名名称</label>
                    <div class="layui-input-block"><input type="text" name="real_name" placeholder="请输入实名名称" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">证件号码</label>
                    <div class="layui-input-block"><input type="text" name="cert_no" placeholder="请输入证件号码" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">联系电话</label>
                    <div class="layui-input-block"><input type="text" name="phone" placeholder="请输入联系电话" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">邮箱</label>
                    <div class="layui-input-block"><input type="text" name="email" placeholder="请输入邮箱" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">账户 ID</label>
                    <div class="layui-input-block"><input type="number" name="account_id" placeholder="从列表操作列进入会自动带入" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">金额（分）</label>
                    <div class="layui-input-block"><input type="number" name="amount" placeholder="请输入金额（分）" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品 ID</label>
                    <div class="layui-input-block"><input type="number" name="product_id" placeholder="请输入产品 ID" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">存单 ID</label>
                    <div class="layui-input-block"><input type="number" name="id" placeholder="提前支取需填写定期存单 ID，可在「定期存款」页查看" class="layui-input" autocomplete="off" lay-verify="required"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">付款账户 ID</label>
                    <div class="layui-input-block"><input type="number" name="from_account_id" placeholder="从列表操作列进入会自动带入" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">收款账号</label>
                    <div class="layui-input-block"><input type="text" name="to_account_no" placeholder="请输入收款方账号" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">收款行代码</label>
                    <div class="layui-input-block"><input type="text" name="to_bank_code" placeholder="留空为行内转账（免手续费）；填写则按跨行汇款办理" class="layui-input" autocomplete="off"><div class="vbank-field-tip" style="color:#999;font-size:12px;margin-top:4px;">留空 = 行内转账，免手续费；填写收款行代码 = 跨行汇款，按费率收取手续费。</div></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">用途</label>
                    <div class="layui-input-block"><input type="text" name="purpose" placeholder="选填，如：货款、还款、生活费" class="layui-input" autocomplete="off"></div>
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
    var actions = {"open": {"label": "开户", "url": "/api/user/cmspro/vbank/accounts", "method": "POST", "fields": ["bank_id", "real_name", "cert_no", "phone", "email"]}, "deposit": {"label": "存入", "url": "/api/user/cmspro/vbank/deposit", "method": "POST", "fields": ["account_id", "amount"]}, "withdraw": {"label": "取出", "url": "/api/user/cmspro/vbank/withdraw", "method": "POST", "fields": ["account_id", "amount"], "confirm": "确认执行「取出」吗？该操作将写入业务账务，不可撤销。"}, "time": {"label": "开立定期", "url": "/api/user/cmspro/vbank/deposits", "method": "POST", "fields": ["account_id", "product_id", "amount"]}, "transfer": {"label": "转账", "url": "/api/user/cmspro/vbank/transfers", "method": "POST", "fields": ["from_account_id", "to_account_no", "amount"], "optional": ["to_bank_code", "purpose"], "confirm": "确认发起转账吗？该操作将立即从付款账户扣款，不可撤销。"}, "early": {"label": "提前支取", "url": "/api/user/cmspro/vbank/deposits/{id}/withdraw", "method": "POST", "fields": ["id"], "confirm": "确认执行「提前支取」吗？该操作将写入业务账务，不可撤销。"}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/user/cmspro/vbank/accounts',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        request: { pageName: 'page', limitName: 'per_page' },
        skin: false,
        cols: [[{field:'id',title:'ID',width:70},{field:'account_no',title:'账号',width:200},{field:'bank_name',title:'所属银行',minWidth:150, templet:function(d){var v=d.bank_name||'未分配机构';return '<span title="'+esc(v)+'">'+esc(v)+'</span>';}},{field:'account_type',title:'类型',width:100, templet:function(d){return esc(d.account_type_text||'其他');}},{field:'balance',title:'余额（分）',width:150},{field:'available',title:'可用（分）',width:150},{field:'status',title:'状态',width:90,templet:function(d){var m={1:['green','正常'],2:['blue','处理中'],3:['orange','异常'],4:['gray','已结清']};var v=m[Number(d.status)]||['gray','停用'];return '<span class="layui-badge layui-bg-'+v[0]+'">'+v[1]+'</span>';}},{field:'open_date',title:'开户日',minWidth:120},
            {title:'操作', width:310, fixed:'right', align:'center', templet: function (d) {
                // 行内按钮直接作用于当前账户；提前支取面向定期存单，故只带行信息用于提示
                return '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal row-op" lay-event="deposit" data-id="' + d.id + '">存入</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="withdraw" data-id="' + d.id + '">取出</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="time" data-id="' + d.id + '">开立定期</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary row-op" lay-event="transfer" data-id="' + d.id + '">转账</button>'
                    + '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger row-op" lay-event="early" data-id="' + d.id + '">提前支取</button>';
            }}
        ]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null, submitting = false, confirming = false, currentRow = null;

    // 打开操作弹窗：row 为当前行数据（开户时为 null）
    // 存入 / 取出 / 开立定期 需要 account_id，直接带入当前行；提前支取作用于存单，需填存单 ID
    function openAction(action, row) {
        var cfg = actions[action];
        if (!cfg) return;
        currentCfg = cfg;
        currentRow = row || null;

        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        // fields 为必填项，optional 为选填项；两者都要展示
        var visible = cfg.fields.concat(cfg.optional || []);
        visible.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });

        // 自动带入账户 ID，并置为只读，避免用户改成别的账户
        // 存入/取出/开立定期用 account_id；转账用 from_account_id，语义相同
        ['account_id', 'from_account_id'].forEach(function (key) {
            if (cfg.fields.indexOf(key) === -1) return;
            var $input = $('#opForm [name="' + key + '"]');
            if (row && row.id) {
                $input.val(row.id).attr('readonly', true).addClass('layui-disabled');
            } else {
                $input.val('').attr('readonly', false).removeClass('layui-disabled');
            }
        });

        // 账号提示：让用户确认操作对象
        var hasAccount = cfg.fields.indexOf('account_id') !== -1;
        var hasFromAccount = cfg.fields.indexOf('from_account_id') !== -1;
        var tip = '';
        if (row) {
            var hint = hasAccount || hasFromAccount
                ? '操作账户：<b>' + esc(row.account_no) + '</b>（ID ' + row.id + '）'
                : '当前账户：<b>' + esc(row.account_no) + '</b>；提前支取请填写要支取的<b>定期存单 ID</b>';
            if (hasFromAccount) {
                hint += '<br>付款账户为当前行；收款行代码留空即行内转账（免手续费）。';
            }
            tip = '<div style="padding:8px 10px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;margin-bottom:12px;font-size:13px;color:#3c5a8a;line-height:1.7;">'
                + hint + '</div>';
        }
        $('#opForm .vbank-row-tip').remove();
        if (tip) $('#opForm').prepend('<div class="vbank-row-tip">' + tip + '</div>');

        form.render();

        // 开户时加载营业中的银行列表供选择；失败不阻塞开户（保留默认选项）
        if (action === 'open') {
            var $sel = $('#opForm [name="bank_id"]');
            $sel.html('<option value="0">默认（官方银行）</option>');
            $.getJSON('/api/user/cmspro/vbank/banks', { per_page: 100 }, function (res) {
                if (res.code !== 0 || !res.data || !res.data.items || !res.data.items.data) return;
                var html = '<option value="0">默认（官方银行）</option>';
                res.data.items.data.forEach(function (b) {
                    html += '<option value="' + b.id + '">' + esc(b.name) + '（' + esc(b.bank_code) + '）</option>';
                });
                $sel.html(html);
                form.render('select');
            });
        }

        currentIndex = layer.open({ shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1, type: 1, title: cfg.label, area: ['560px', '620px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    }

    // 行内操作按钮
    table.on('tool(dataTable)', function (obj) {
        openAction(obj.event, obj.data);
    });

    // 双击行查看账户详情
    table.on('rowDouble(dataTable)', function (obj) {
        showAccountDetail(obj.data.id);
    });

    function showAccountDetail(accountId) {
        var loadIdx = layer.load(2);
        $.getJSON('/api/user/cmspro/vbank/accounts/' + accountId, function (res) {
            layer.close(loadIdx);
            if (res.code !== 0) {
                layer.msg(res.message || '详情加载失败', { icon: 2 });
                return;
            }
            layer.open({
                type: 1,
                title: '账户详情 · ' + esc(res.data.account_no),
                area: ['640px', '560px'],
                shade: [0.5, '#000'],
                shadeClose: 1,
                content: renderDetail(res.data)
            });
        }).fail(function () {
            layer.close(loadIdx);
            layer.msg('详情加载失败，请稍后重试', { icon: 2 });
        });
    }

    function fen(v) {
        var n = Number(v) || 0;
        return n.toLocaleString('zh-CN') + ' <span style="color:#999;font-size:12px;">分</span>';
    }

    function renderDetail(d) {
        var rows = [
            ['账号', esc(d.account_no)],
            ['账户类型', esc(d.account_type_text || d.account_type)],
            ['币种', esc(d.currency || 'CNY')],
            ['账户状态', esc(d.status_text || d.status)],
            ['开户日期', esc(d.open_date || '-')],
            ['所属网点', esc(d.branch_code || '未分配')],
            ['账户余额', fen(d.balance)],
            ['可用余额', fen(d.available)],
            ['冻结金额', fen(d.frozen)],
            ['透支额度', fen(d.overdraft_limit)],
            ['当日累计交易额', fen(d.daily_turnover)],
            ['最后更新', esc(d.update_time || d.create_time || '-')]
        ];
        var html = '<div style="padding:18px 20px;">'
            + '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
            + rows.map(function (r, i) {
                var bg = i % 2 === 0 ? '#fafbfc' : '#fff';
                return '<tr style="background:' + bg + ';">'
                    + '<td style="padding:10px 12px;width:140px;color:#8a8f99;border-bottom:1px solid #f0f0f0;white-space:nowrap;">' + r[0] + '</td>'
                    + '<td style="padding:10px 12px;color:#333;border-bottom:1px solid #f0f0f0;word-break:break-all;">' + r[1] + '</td>'
                    + '</tr>';
            }).join('')
            + '</table>'
            + '<div style="margin-top:14px;padding:10px 12px;background:#f6f9ff;border:1px solid #dbe7ff;border-radius:4px;font-size:12px;color:#3c5a8a;line-height:1.7;">'
            + '金额单位为「分」，100 分 = 1 元。可用余额 = 账户余额 − 冻结金额；当日累计交易额在日终批处理后重置。'
            + '</div></div>';
        return html;
    }

    // 开户入口（顶部保留）
    $('#btnOpenAccount').on('click', function () { openAction('open', null); });

    $('#btnCancel').on('click', function () { layer.close(currentIndex); });
    function doSubmit() {
        if (!currentCfg || submitting) return;
        var data = {};
        // 必填 + 选填都要提交；选填为空时不带该键，交给后端按默认语义处理
        currentCfg.fields.concat(currentCfg.optional || []).forEach(function (name) {
            var v = $('#opForm [name="' + name + '"]').val();
            if (v !== '' && v !== null && v !== undefined) data[name] = v;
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
