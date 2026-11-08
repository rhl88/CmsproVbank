<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>产品一览 · 虚拟银行</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Helvetica Neue, Helvetica, PingFang SC, Tahoma, Arial, sans-serif; color: #2c2c2a; background: #f7f8fa; }
        .wrap { max-width: 1000px; margin: 0 auto; padding: 24px 20px 60px; }
        header { background: #fff; border-bottom: 1px solid #e6e6e6; }
        header .wrap { padding-top: 18px; padding-bottom: 18px; display: flex; align-items: center; justify-content: space-between; }
        .brand { font-size: 20px; font-weight: 500; }
        nav a { margin-left: 18px; color: #185FA5; text-decoration: none; font-size: 14px; }
        .card { background: #fff; border: 1px solid #e6e6e6; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        .card h2 { font-size: 16px; font-weight: 500; margin: 0 0 12px; }
        .card p, .card li { font-size: 14px; line-height: 1.9; color: #555; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #eee; text-align: left; }
        th { color: #666; font-weight: 500; }
        .muted { color: #888; font-size: 13px; }
        footer { text-align: center; color: #999; font-size: 12px; padding: 20px; }
    </style>
</head>
<body>
<header><div class="wrap"><span class="brand">虚拟银行</span><nav aria-label="站点导航">
    <a href="/cmspro/vbank">首页</a><a href="/cmspro/vbank/rates">利率汇率</a><a href="/cmspro/vbank/products">产品一览</a>
</nav></div></header>
<main class="wrap">

    <div class="card"><h2>存款产品</h2><table><thead><tr><th>名称</th><th>期限</th><th>加点</th><th>起存（分）</th></tr></thead><tbody id="depositRows"></tbody></table></div>
    <div class="card"><h2>贷款产品</h2><table><thead><tr><th>名称</th><th>年利率</th><th>期数范围</th><th>还款方式</th></tr></thead><tbody id="loanRows"></tbody></table></div>
    <div class="card"><h2>理财产品</h2><table><thead><tr><th>名称</th><th>风险等级</th><th>业绩比较基准</th><th>存续天数</th></tr></thead><tbody id="wealthRows"></tbody></table></div>

</main>
<footer>虚拟银行为站内仿真应用，不涉及真实法币与真实资金清算。</footer>
<script>

fetch('/api/cmspro/vbank/products').then(function (r) { return r.json(); }).then(function (res) {
    if (res.code !== 0) return;
    var d = res.data;
    document.getElementById('depositRows').innerHTML = d.deposit_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + (x.term_months == 0 ? '活期' : x.term_months + ' 个月') + '</td><td>' + x.rate_spread + '%</td><td>' + x.min_amount + '</td></tr>';
    }).join('');
    document.getElementById('loanRows').innerHTML = d.loan_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + x.annual_rate + '%</td><td>' + x.min_periods + '～' + x.max_periods + '</td><td>' + x.repayment_method + '</td></tr>';
    }).join('');
    document.getElementById('wealthRows').innerHTML = d.wealth_products.map(function (x) {
        return '<tr><td>' + x.name + '</td><td>' + x.risk_level + '</td><td>' + x.annual_yield + '%</td><td>' + x.term_days + '</td></tr>';
    }).join('');
});

</script>
</body>
</html>
