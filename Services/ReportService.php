<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\LedgerAccount;
use App\Apps\CmsproVbank\Models\ReportSnapshot;

/**
 * 虚拟银行 · 财务报表与监管指标服务
 *
 * 数据全部来自复式总账科目余额，报表不另设一套口径，保证账表一致。
 */
class ReportService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    /**
     * 资产负债表：资产 = 负债 + 权益 + 本期损益
     */
    public function balanceSheet(): array
    {
        $assets = $this->sumByCategory(1);
        $liabilities = $this->sumByCategory(2);
        $equity = $this->sumByCategory(3);
        $profit = $this->sumByCategory(4) - $this->sumByCategory(5);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'profit' => $profit,
            'liabilities_and_equity' => $liabilities + $equity + $profit,
            'balanced' => $assets === $liabilities + $equity + $profit,
            'items' => LedgerAccount::where('status', 1)->orderBy('code')->get()->toArray(),
        ];
    }

    /**
     * 损益表：利息收入 + 手续费收入 − 利息支出 − 手续费支出
     */
    public function income(): array
    {
        $interestIncome = $this->sumByCategory(4);
        $interestExpense = $this->sumByCategory(5);

        return [
            'income' => $interestIncome,
            'expense' => $interestExpense,
            'net_profit' => $interestIncome - $interestExpense,
        ];
    }

    /**
     * 监管指标：存贷比、流动性比例、资本充足率、存款保障覆盖
     */
    public function indicators(): array
    {
        $cash = max(0, $this->ledger->balanceOf(LedgerService::CASH));
        $loans = max(0, $this->ledger->balanceOf(LedgerService::LOANS));
        $deposits = max(0, $this->ledger->balanceOf(LedgerService::DEPOSITS));
        $capital = max(0, $this->ledger->balanceOf(LedgerService::CAPITAL));
        // 基金余额 = 实缴合计 − 赔付合计，两次独立查询避免复用 Builder 叠加条件
        $fundIn = (int) \App\Apps\CmsproVbank\Models\InsuranceFund::where('status', 1)->where('direction', 1)->sum('amount');
        $fundOut = (int) \App\Apps\CmsproVbank\Models\InsuranceFund::where('status', 1)->where('direction', 2)->sum('amount');
        $fund = max(0, $fundIn - $fundOut);

        return [
            'loan_to_deposit' => $deposits > 0 ? round($loans / $deposits * 100, 2) : 0.0,
            'liquidity_ratio' => $deposits > 0 ? round($cash / $deposits * 100, 2) : 0.0,
            'capital_adequacy' => $loans > 0 ? round($capital / $loans * 100, 2) : 0.0,
            'insurance_fund' => (int) $fund,
            'deposits' => $deposits,
            'loans' => $loans,
            'cash' => $cash,
        ];
    }

    /**
     * 保存报表快照（月结/年结由批处理调用）
     */
    public function snapshot(string $date): array
    {
        $reports = [
            1 => $this->balanceSheet(),
            2 => $this->income(),
            3 => $this->indicators(),
        ];

        foreach ($reports as $type => $content) {
            ReportSnapshot::create([
                'report_date' => $date,
                'report_type' => $type,
                'content' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'status' => 1,
            ]);
        }

        return $reports;
    }

    public function snapshots(array $params = []): array
    {
        return ['items' => ReportSnapshot::orderBy('id', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    private function sumByCategory(int $category): int
    {
        return (int) LedgerAccount::where('category', $category)->where('status', 1)->sum('balance');
    }
}
