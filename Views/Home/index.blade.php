<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>首页 · 虚拟银行</title>
    <style>
        :root {
            --vbank-brand: #1e9fff;
            --vbank-success: #16b777;
            --vbank-danger: #ff5722;
            --vbank-warning: #ffb800;
            --vbank-text: #5f5f5f;
            --vbank-border: #e6e6e6;
            --vbank-bg: whitesmoke;
            --vbank-surface: #fff;
            --vbank-muted: #999;
            --vbank-radius: 8px;
            --vbank-space-xs: 5px;
            --vbank-space-sm: 10px;
            --vbank-space-md: 15px;
            --vbank-space-lg: 20px;
            --vbank-font-sm: 12px;
            --vbank-font-base: 14px;
            --vbank-font-lg: 16px;
            --vbank-font-xl: 20px;
            --dur-fast: .15s;
            --dur-base: .25s;
            --dur-slow: .35s;
            --ease-out: ease-out;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif; color: var(--vbank-text); background: var(--vbank-bg); font-size: var(--vbank-font-base); }
        .vbank-skip { position: absolute; left: -9999px; }
        .vbank-skip:focus { left: var(--vbank-space-sm); top: var(--vbank-space-sm); padding: var(--vbank-space-sm) var(--vbank-space-md); background: var(--vbank-surface); border-radius: var(--vbank-radius); z-index: 10000; }
        .wrap { max-width: 1000px; margin: 0 auto; padding: 24px var(--vbank-space-lg) 60px; }
        header { background: var(--vbank-surface); border-bottom: 1px solid var(--vbank-border); }
        header .wrap { padding-top: var(--vbank-space-lg); padding-bottom: var(--vbank-space-lg); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: var(--vbank-space-sm); }
        .brand { font-size: var(--vbank-font-xl); font-weight: 500; color: var(--vbank-text); }
        nav a { margin-left: var(--vbank-space-lg); color: var(--vbank-brand); text-decoration: none; font-size: var(--vbank-font-base); transition: color var(--dur-base) var(--ease-out); }
        nav a:hover, nav a[aria-current="page"] { color: var(--vbank-text); }
        .card { background: var(--vbank-surface); border: 1px solid var(--vbank-border); border-radius: var(--vbank-radius); padding: var(--vbank-space-lg); margin-bottom: var(--vbank-space-md); }
        .card h2 { font-size: var(--vbank-font-lg); font-weight: 500; margin: 0 0 var(--vbank-space-sm); color: var(--vbank-text); }
        .card p, .card li { font-size: var(--vbank-font-base); line-height: 1.9; color: var(--vbank-text); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--vbank-space-md); }
        .vbank-table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: var(--vbank-font-base); }
        th, td { padding: var(--vbank-space-sm); border-bottom: 1px solid var(--vbank-border); text-align: left; }
        th { color: var(--vbank-text); font-weight: 500; white-space: nowrap; }
        .muted { color: var(--vbank-muted); font-size: var(--vbank-font-sm); }
        footer { text-align: center; color: var(--vbank-muted); font-size: var(--vbank-font-sm); padding: var(--vbank-space-lg); }
        .vbank-sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
        .vbank-skeleton { background: var(--vbank-border); border-radius: var(--vbank-radius); opacity: 1; animation: vbank-pulse var(--dur-slow) var(--ease-out) infinite alternate; }
        .vbank-skeleton-line { height: var(--vbank-font-base); margin-bottom: var(--vbank-space-sm); }
        .vbank-skeleton-short { width: 60%; }
        @keyframes vbank-pulse { from { opacity: 1; } to { opacity: .45; } }
        .vbank-toast { position: fixed; left: 50%; bottom: var(--vbank-space-lg); transform: translateX(-50%); padding: var(--vbank-space-sm) var(--vbank-space-lg); border-radius: var(--vbank-radius); color: var(--vbank-surface); font-size: var(--vbank-font-base); opacity: 0; transition: opacity var(--dur-base) var(--ease-out); pointer-events: none; z-index: 9999; }
        .vbank-toast.is-visible { opacity: 1; }
        .vbank-toast.is-success { background: var(--vbank-success); }
        .vbank-toast.is-error { background: var(--vbank-danger); }
        @media (max-width: 640px) {
            .wrap { padding: var(--vbank-space-md) var(--vbank-space-md) 40px; }
            header .wrap { padding-top: var(--vbank-space-md); padding-bottom: var(--vbank-space-md); }
            nav a { margin-left: var(--vbank-space-sm); }
            .card { padding: var(--vbank-space-md); }
        }
    </style>
</head>
<body>
<a class="vbank-skip" href="#main-content">跳转到主要内容</a>
<header><div class="wrap"><span class="brand">虚拟银行</span><nav aria-label="站点导航">
    <a href="/cmspro/vbank" aria-current="page">首页</a><a href="/cmspro/vbank/rates">利率汇率</a><a href="/cmspro/vbank/products">产品一览</a><a href="/user/cmspro/vbank/banks">申请开设银行</a>
</nav></div></header>
<main class="wrap" id="main-content">

    <div class="card"><h2>一家功能完整的虚拟银行</h2>
        <p>账户与存款、复式总账、逐日计息、支付结算、银行卡与信用卡、信贷、理财外汇、票据贸易融资、风控合规、日终批处理与财务报表，全部在站内仿真运行。</p>
        <p class="muted">存款是银行欠你的钱；银行以实收资本与独立的存款保障基金承担偿付责任。所有金额以「分」为最小单位记账。</p>
    </div>
    <div class="grid">
        <div class="card"><h2>存款</h2><p>活期随存随取、按月结息；定期 3 / 6 / 12 / 36 个月，提前支取改按逐日活期利率，收益不低于本金。</p></div>
        <div class="card"><h2>信贷与卡片</h2><p>等额本息、等额本金、先息后本与一次性还本付息；借记卡实时扣账，信用卡支持账单、最低还款与分期。</p></div>
        <div class="card"><h2>资金底座可切换</h2><p>后台可在内置独立账本、Points 积分钱包、Finance 多币种账户之间切换，业务代码无需改动。</p></div>
    </div>
    <div class="card"><h2>今日概览</h2>
        <div id="summary" role="status" aria-live="polite">
            <div class="vbank-skeleton vbank-skeleton-line" aria-hidden="true"></div>
            <div class="vbank-skeleton vbank-skeleton-line vbank-skeleton-short" aria-hidden="true"></div>
        </div>
    </div>
    <div class="card"><h2>银行机构名录</h2>
        <p class="muted">管理员可官方开设银行，用户也可在用户中心申请开设、经后台审批后挂牌营业。以下仅展示营业中的机构。</p>
        <div id="bankList" role="status" aria-live="polite">
            <div class="vbank-skeleton vbank-skeleton-line" aria-hidden="true"></div>
            <div class="vbank-skeleton vbank-skeleton-line vbank-skeleton-short" aria-hidden="true"></div>
        </div>
    </div>

</main>
<footer>虚拟银行为站内仿真应用，不涉及真实法币与真实资金清算。</footer>
<script>

(function () {
    var toastEl = null, toastTimer = null, lastText = '', lastAt = 0;
    window.vbankToast = function (text, type) {
        var now = Date.now();
        if (text === lastText && now - lastAt < 1500) return;
        lastText = text; lastAt = now;
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.className = 'vbank-toast';
            toastEl.setAttribute('role', 'status');
            toastEl.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastEl);
        }
        toastEl.textContent = text;
        toastEl.className = 'vbank-toast is-visible ' + (type === 'error' ? 'is-error' : 'is-success');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.className = 'vbank-toast'; }, 2500);
    };
    window.vbankFetch = function (url, onData, onError) {
        return fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (res) {
                if (res.code !== 0) { window.vbankToast(res.message || '数据暂不可用', 'error'); return; }
                onData(res.data);
            })
            .catch(function () {
                window.vbankToast('数据暂不可用', 'error');
                if (typeof onError === 'function') onError();
            });
    };
})();

vbankFetch('/api/cmspro/vbank/summary', function (d) {
    document.getElementById('summary').textContent = '客户 ' + d.customers + ' 位 · 账户 ' + d.accounts + ' 个 · 当前活期年利率 ' + d.rate + '%';
}, function () {
    document.getElementById('summary').textContent = '数据暂不可用';
});

vbankFetch('/api/cmspro/vbank/banks', function (d) {
    var list = (d.items && d.items.data) || [];
    var target = document.getElementById('bankList');
    if (!list.length) { target.textContent = '暂无营业中的银行机构'; return; }
    var html = '<div class="vbank-table-wrap"><table><caption class="vbank-sr-only">营业中的银行机构</caption>' +
        '<thead><tr><th>银行</th><th>机构代码</th><th>类型</th><th>注册资本（元）</th><th>开业日期</th></tr></thead><tbody>';
    list.forEach(function (b) {
        var name = document.createElement('div');
        name.textContent = b.name || '';
        var code = document.createElement('div');
        code.textContent = b.bank_code || '';
        var intro = document.createElement('div');
        intro.textContent = b.intro || '';
        html += '<tr><td>' + name.innerHTML + (b.intro ? '<div class="muted">' + intro.innerHTML + '</div>' : '') +
            '</td><td>' + code.innerHTML + '</td><td>' + (Number(b.bank_type) === 1 ? '官方银行' : '用户开设') +
            '</td><td>' + (Number(b.capital || 0) / 100).toFixed(2) + '</td><td>' + (b.open_date || '—') + '</td></tr>';
    });
    target.innerHTML = html + '</tbody></table></div><p class="muted">共 ' + (d.operating || list.length) + ' 家营业中机构。</p>';
}, function () {
    document.getElementById('bankList').textContent = '银行机构名录暂不可用';
});

</script>
</body>
</html>
