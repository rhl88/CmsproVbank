<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>首页 · 虚拟银行</title>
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

    <div class="card"><h2>一家功能完整的虚拟银行</h2>
        <p>账户与存款、复式总账、逐日计息、支付结算、银行卡与信用卡、信贷、理财外汇、票据贸易融资、风控合规、日终批处理与财务报表，全部在站内仿真运行。</p>
        <p class="muted">存款是银行欠你的钱；银行以实收资本与独立的存款保障基金承担偿付责任。所有金额以「分」为最小单位记账。</p>
    </div>
    <div class="grid">
        <div class="card"><h2>存款</h2><p>活期随存随取、按月结息；定期 3 / 6 / 12 / 36 个月，提前支取改按逐日活期利率，收益不低于本金。</p></div>
        <div class="card"><h2>信贷与卡片</h2><p>等额本息、等额本金、先息后本与一次性还本付息；借记卡实时扣账，信用卡支持账单、最低还款与分期。</p></div>
        <div class="card"><h2>资金底座可切换</h2><p>后台可在内置独立账本、Points 积分钱包、Finance 多币种账户之间切换，业务代码无需改动。</p></div>
    </div>
    <div class="card"><h2>今日概览</h2><div id="summary" class="muted">加载中…</div></div>

</main>
<footer>虚拟银行为站内仿真应用，不涉及真实法币与真实资金清算。</footer>
<script>

fetch('/api/cmspro/vbank/summary').then(function (r) { return r.json(); }).then(function (res) {
    if (res.code === 0) {
        document.getElementById('summary').textContent = '客户 ' + res.data.customers + ' 位 · 账户 ' + res.data.accounts + ' 个 · 当前活期年利率 ' + res.data.rate + '%';
    } else { document.getElementById('summary').textContent = '数据暂不可用'; }
}).catch(function () { document.getElementById('summary').textContent = '数据暂不可用'; });

</script>
</body>
</html>
