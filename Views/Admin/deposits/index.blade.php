<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>存款与利率</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        body { padding: 15px; }
        .vbank-tip { color: #666; font-size: 13px; line-height: 1.8; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        #formPanel .layui-form-item { margin-bottom: 12px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header"><strong>存款与利率</strong></div>
<div class="layui-card-body" style="color:#666;font-size:13px;">活期按日终余额逐日计息、月末只取整一次；定期提前支取改按每日活期利率，结果不低于本金。</div>        <div class="layui-card-body">
            <form class="layui-form" id="searchForm">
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
<button type="button" class="layui-btn layui-btn-sm layui-btn-normal op-btn" data-action="product">新增产品</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="open">开立定期</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="withdraw">提前支取</button><button type="button" class="layui-btn layui-btn-sm layui-btn-primary op-btn" data-action="rate">设置利率</button>
            </div>
            <table id="dataTable" lay-filter="dataTable"></table>
        </div>
    </div>
</div>

<div id="formPanel" style="display:none;">
    <form class="layui-form" id="opForm" style="height:calc(100% - 52px);overflow-y:auto;padding:15px 15px 0;">
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品编码</label>
                    <div class="layui-input-block"><input type="text" name="code" placeholder="请输入产品编码" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品名称</label>
                    <div class="layui-input-block"><input type="text" name="name" placeholder="请输入产品名称" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">期限（月）</label>
                    <div class="layui-input-block"><input type="number" name="term_months" placeholder="请输入期限（月）" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">加点 %</label>
                    <div class="layui-input-block"><input type="number" name="rate_spread" placeholder="请输入加点 %" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">起存（分）</label>
                    <div class="layui-input-block"><input type="number" name="min_amount" placeholder="请输入起存（分）" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">上限（分）</label>
                    <div class="layui-input-block"><input type="number" name="max_amount" placeholder="请输入上限（分）" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">活期账户 ID</label>
                    <div class="layui-input-block"><input type="number" name="account_id" placeholder="请输入活期账户 ID" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">产品 ID</label>
                    <div class="layui-input-block"><input type="number" name="product_id" placeholder="请输入产品 ID" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">金额（分）</label>
                    <div class="layui-input-block"><input type="number" name="amount" placeholder="请输入金额（分）" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">存单 ID</label>
                    <div class="layui-input-block"><input type="number" name="id" placeholder="请输入存单 ID" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">活期年利率 %</label>
                    <div class="layui-input-block"><input type="number" name="demand_rate" placeholder="请输入活期年利率 %" class="layui-input" autocomplete="off"></div>
                </div>
                <div class="layui-form-item dynamic-field">
                    <label class="layui-form-label">利率日期</label>
                    <div class="layui-input-block"><input type="text" name="rate_date" placeholder="请输入利率日期" class="layui-input" autocomplete="off"></div>
                </div>
    </form>
    <div class="bottom"><div class="button-container">
        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSubmit">提交</button>
        <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel">取消</button>
    </div></div>
</div>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.$;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });
    form.render();
    var actions = {"product": {"label": "新增产品", "url": "/api/admin/cmspro/vbank/deposit-products", "method": "POST", "fields": ["code", "name", "term_months", "rate_spread", "min_amount", "max_amount"]}, "open": {"label": "开立定期", "url": "/api/admin/cmspro/vbank/deposits", "method": "POST", "fields": ["account_id", "product_id", "amount"]}, "withdraw": {"label": "提前支取", "url": "/api/admin/cmspro/vbank/deposits/{id}/withdraw", "method": "POST", "fields": ["id"]}, "rate": {"label": "设置利率", "url": "/api/admin/cmspro/vbank/rates", "method": "POST", "fields": ["rate_date", "demand_rate"]}};
    var tableIns = table.render({
        elem: '#dataTable',
        url: '/api/admin/cmspro/vbank/deposits',
        page: {"layout": ["count", "prev", "page", "next", "limit"], "groups": 5, "limit": 15, "limits": [15, 30, 50, 100]},
        skin: false,
        cols: [[{field:'id',title:'ID',width:80},{field:'deposit_no',title:'存单号',width:220},{field:'principal',title:'本金（分）',width:140},{field:'locked_rate',title:'锁定利率 %',width:120},{field:'term_months',title:'期限（月）',width:110},{field:'maturity_date',title:'到期日',width:120},{field:'status',title:'状态',width:90},{field:'start_date',title:'起息日',width:120}]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });
    $('#btnSearch').on('click', function () {
        var params = {};
        $('#searchForm').serializeArray().forEach(function (item) { if (item.value !== '') params[item.name] = item.value; });
        tableIns.reload({ where: params, page: { curr: 1 } });
    });
    var currentIndex = null, currentCfg = null;
    $('.op-btn').on('click', function () {
        var cfg = actions[$(this).data('action')];
        if (!cfg) return;
        currentCfg = cfg;
        $('#opForm')[0].reset();
        $('#opForm .dynamic-field').hide();
        cfg.fields.forEach(function (name) { $('#opForm [name="' + name + '"]').closest('.dynamic-field').show(); });
        form.render();
        currentIndex = layer.open({ type: 1, title: cfg.label, area: ['560px', '470px'], content: $('#formPanel'), success: function () { $('#formPanel').show(); } });
    });
    $('#btnCancel').on('click', function () { layer.close(currentIndex); });
    $('#btnSubmit').on('click', function () {
        if (!currentCfg) return;
        var data = {};
        currentCfg.fields.forEach(function (name) {
            var v = $('#opForm [name="' + name + '"]').val();
            if (v !== '' && v !== null) data[name] = v;
        });
        var url = currentCfg.url.replace('{id}', data.id || '0');
        $.ajax({ url: url, type: currentCfg.method, data: data, success: function (res) {
            if (res.code === 0) { layer.msg('操作成功', { icon: 1 }); layer.close(currentIndex); tableIns.reload(); }
            else { layer.msg(res.message || res.msg || '操作失败', { icon: 2 }); }
        }, error: function () { layer.msg('请求失败，请检查参数', { icon: 2 }); } });
    });
});
</script>
</body>
</html>
