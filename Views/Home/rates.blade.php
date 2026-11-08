<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>利率汇率 · 虚拟银行</title>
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

    <div class="card"><h2>活期基准利率</h2><table><thead><tr><th>日期（UTC）</th><th>活期年利率</th><th>基准利率</th><th>来源</th></tr></thead><tbody id="rateRows"></tbody></table></div>
    <div class="card"><h2>外汇牌价</h2><table><thead><tr><th>货币对</th><th>买入价</th><th>卖出价</th><th>中间价</th><th>生效日</th></tr></thead><tbody id="fxRows"></tbody></table></div>
    <p class="muted">基准利率每日小幅浮动，长期围绕 2%，范围 -1%～8%，可由管理员覆盖；日切作业生成当日利率。</p>

</main>
<footer>虚拟银行为站内仿真应用，不涉及真实法币与真实资金清算。</footer>
<script>

fetch('/api/cmspro/vbank/rates').then(function (r) { return r.json(); }).then(function (res) {
    if (res.code !== 0) return;
    var d = res.data;
    document.getElementById('rateRows').innerHTML = d.interest_rates.map(function (x) {
        return '<tr><td>' + x.rate_date + '</td><td>' + x.demand_rate + '%</td><td>' + x.base_rate + '%</td><td>' + x.source + '</td></tr>';
    }).join('') || '<tr><td colspan="4">暂无数据</td></tr>';
    document.getElementById('fxRows').innerHTML = d.exchange_rates.map(function (x) {
        return '<tr><td>' + x.from_currency + '/' + x.to_currency + '</td><td>' + x.buy_rate + '</td><td>' + x.sell_rate + '</td><td>' + x.middle_rate + '</td><td>' + x.effective_date + '</td></tr>';
    }).join('') || '<tr><td colspan="5">暂无数据</td></tr>';
});

</script>
</body>
</html>
