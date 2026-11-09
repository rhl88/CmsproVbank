<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>产品一览 · 虚拟银行</title>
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
    <a href="/cmspro/vbank">首页</a><a href="/cmspro/vbank/rates">利率汇率</a><a href="/cmspro/vbank/products" aria-current="page">产品一览</a>
</nav></div></header>
<main class="wrap" id="main-content">

    <div class="card"><h2>存款产品</h2><div class="vbank-table-wrap"><table>
        <caption class="vbank-sr-only">存款产品列表</caption>
        <thead><tr><th scope="col">名称</th><th scope="col">期限</th><th scope="col">加点</th><th scope="col">起存（分）</th></tr></thead>
        <tbody id="depositRows"><tr aria-hidden="true"><td colspan="4"><div class="vbank-skeleton vbank-skeleton-line"></div><div class="vbank-skeleton vbank-skeleton-line vbank-skeleton-short"></div></td></tr></tbody></table></div></div>
    <div class="card"><h2>贷款产品</h2><div class="vbank-table-wrap"><table>
        <caption class="vbank-sr-only">贷款产品列表</caption>
        <thead><tr><th scope="col">名称</th><th scope="col">年利率</th><th scope="col">期数范围</th><th scope="col">还款方式</th></tr></thead>
        <tbody id="loanRows"><tr aria-hidden="true"><td colspan="4"><div class="vbank-skeleton vbank-skeleton-line"></div><div class="vbank-skeleton vbank-skeleton-line vbank-skeleton-short"></div></td></tr></tbody></table></div></div>
    <div class="card"><h2>理财产品</h2><div class="vbank-table-wrap"><table>
        <caption class="vbank-sr-only">理财产品列表</caption>
        <thead><tr><th scope="col">名称</th><th scope="col">风险等级</th><th scope="col">业绩比较基准</th><th scope="col">存续天数</th></tr></thead>
        <tbody id="wealthRows"><tr aria-hidden="true"><td colspan="4"><div class="vbank-skeleton vbank-skeleton-line"></div><div class="vbank-skeleton vbank-skeleton-line vbank-skeleton-short"></div></td></tr></tbody></table></div></div>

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

vbankFetch('/api/cmspro/vbank/products', function (d) {
    document.getElementById('depositRows').innerHTML = d.deposit_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + (x.term_months == 0 ? '活期' : x.term_months + ' 个月') + '</td><td>' + x.rate_spread + '%</td><td>' + x.min_amount + '</td></tr>';
    }).join('') || '<tr><td colspan="4">暂无数据</td></tr>';
    document.getElementById('loanRows').innerHTML = d.loan_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + x.annual_rate + '%</td><td>' + x.min_periods + '～' + x.max_periods + '</td><td>' + x.repayment_method + '</td></tr>';
    }).join('') || '<tr><td colspan="4">暂无数据</td></tr>';
    document.getElementById('wealthRows').innerHTML = d.wealth_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + x.risk_level + '</td><td>' + x.annual_yield + '%</td><td>' + x.term_days + '</td></tr>';
    }).join('') || '<tr><td colspan="4">暂无数据</td></tr>';
});

</script>
</body>
</html>
