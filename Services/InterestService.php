<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Deposit;
use App\Apps\CmsproVbank\Models\InterestAccrual;
use App\Apps\CmsproVbank\Models\InterestRate;
use App\Apps\CmsproVbank\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 计息引擎
 *
 * 规则口径（与烧饼银行规则一致）：
 * - 活期按每日终余额逐日计息，日利率 = 年利率 ÷ 365，每月末汇总后只取整一次；
 * - 取整采用银行家舍入（四舍六入、逢五取偶）；
 * - 定期到期一次付息；提前支取改按存期内每日活期利率计息，结果不低于本金；
 * - 账号封禁（customer.status != 1）期间不计息；
 * - 基准利率每日小幅浮动，围绕 2%，范围 -1%～8%，可由管理员覆盖。
 */
class InterestService
{
    public function __construct(
        private SettingsService $settings,
        private LedgerService $ledger
    ) {
    }

    /**
     * 设置/覆盖某日利率（幂等）
     */
    public function setRate(string $date, float $demandRate, int $source = 1, int $operatorId = 0): InterestRate
    {
        $rate = $this->clampRate($demandRate);

        return InterestRate::updateOrCreate(
            ['rate_date' => $date],
            [
                'demand_rate' => $rate,
                'base_rate' => $rate,
                'source' => $source,
                'operator_id' => $operatorId,
            ]
        );
    }

    /**
     * 取某日活期年利率；无记录时回退最近一条，再回退配置默认值
     */
    public function rateFor(string $date): float
    {
        $record = InterestRate::where('rate_date', '<=', $date)->orderBy('rate_date', 'desc')->first();

        return $record ? (float) $record->demand_rate : $this->clampRate($this->settings->floatVal('demand_annual_rate'));
    }

    /**
     * 日切时生成当日基准利率：围绕 2% 均值回归 + 每日小幅随机浮动
     */
    public function ensureDailyRate(string $date): float
    {
        $existing = InterestRate::where('rate_date', $date)->first();
        if ($existing) {
            return (float) $existing->demand_rate;
        }

        $previous = InterestRate::where('rate_date', '<', $date)->orderBy('rate_date', 'desc')->first();
        $base = $previous ? (float) $previous->demand_rate : $this->settings->floatVal('demand_annual_rate');
        $drift = (2.0 - $base) * 0.05 + (mt_rand(-15, 15) / 100);

        return (float) $this->setRate($date, $base + $drift, 3)->demand_rate;
    }

    /**
     * 逐日计提活期利息：精确值放大 ACCRUAL_SCALE 倍存整数，避免逐日取整失真
     *
     * @return int 计提账户数
     */
    public function accrueDaily(string $date): int
    {
        $rate = $this->ensureDailyRate($date);
        $dayBase = $this->settings->intVal('interest_day_base') ?: 365;
        $count = 0;

        // 同日重复执行先清理，保证幂等
        InterestAccrual::where('accrual_date', $date)
            ->where('status', 1)
            ->delete();

        // 预取有效客户集合 + 分批读账户，消除 N+1 与全量加载（P3/P4）
        $activeCustomers = \App\Apps\CmsproVbank\Models\Customer::where('status', 1)
            ->pluck('id')->flip()->all();

        Account::where('account_type', 1)->where('status', 1)
            ->chunkById(200, function ($accounts) use ($activeCustomers, $rate, $dayBase, $date, &$count) {
                foreach ($accounts as $account) {
                    if (! isset($activeCustomers[$account->customer_id])) {
                        continue; // 封禁或注销客户不计息
                    }

                    $balance = (int) $account->balance;
                    if ($balance <= 0) {
                        continue;
                    }

                    InterestAccrual::create([
                        'accrual_date' => $date,
                        'account_id' => $account->id,
                        'deposit_id' => 0,
                        'balance_snapshot' => $balance,
                        'daily_rate' => $rate / $dayBase,
                        'interest_amount' => (int) round(Money::dailyInterest($balance, $rate, $dayBase) * Money::ACCRUAL_SCALE),
                        'status' => 1,
                    ]);
                    $count++;
                }
            });

        return $count;
    }

    /**
     * 月末结息：按账户汇总当月精确利息，只取整一次后计入活期余额
     *
     * @return array{accounts:int,interest:int}
     */
    public function settleMonth(string $month): array
    {
        // 按账户聚合当月精确利息，避免一次性加载整月计提明细（P3）
        $sums = InterestAccrual::where('status', 1)
            ->where('accrual_date', 'like', $month . '%')
            ->selectRaw('account_id, SUM(interest_amount) AS precise')
            ->groupBy('account_id')
            ->pluck('precise', 'account_id');

        $total = 0;
        $accounts = 0;

        DB::transaction(function () use ($sums, &$total, &$accounts, $month) {
            foreach ($sums as $accountId => $precise) {
                $interest = Money::bankersRound((int) $precise / Money::ACCRUAL_SCALE);
                if ($interest === 0) {
                    continue;
                }

                $account = Account::find($accountId);
                if (! $account) {
                    continue;
                }

                $before = (int) $account->balance;
                $account->balance = $before + $interest;
                $account->available = (int) $account->available + $interest;
                $account->save();

                Transaction::create([
                    'txn_no' => Money::number('INT'),
                    'account_id' => $account->id,
                    'counterparty_account_id' => 0,
                    'customer_id' => $account->customer_id,
                    'type' => 5,
                    'direction' => 1,
                    'amount' => abs($interest),
                    'balance_before' => $before,
                    'balance_after' => (int) $account->balance,
                    'fee' => 0,
                    'currency' => $account->currency,
                    'channel' => 5,
                    'status' => 1,
                    'reference_no' => $month,
                    'description' => $month . ' 活期利息结算',
                    'business_date' => gmdate('Y-m-d'),
                ]);

                $total += $interest;
                $accounts++;
            }

            // 整月计提明细统一标记为已结算，与逐条 save() 等价
            InterestAccrual::where('status', 1)
                ->where('accrual_date', 'like', $month . '%')
                ->update(['status' => 2]);

            if ($total > 0) {
                $this->ledger->post('interest', [
                    ['code' => LedgerService::INTEREST_EXPENSE, 'direction' => 1, 'amount' => $total],
                    ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => $total],
                ], $month . ' 活期利息结算');
            }
        });

        return ['accounts' => $accounts, 'interest' => $total];
    }

    /**
     * 定期利息结算
     *
     * 到期按整期公式；提前支取按存期内每日活期利率逐日计息，结果不低于 0（即不低于本金）。
     */
    public function settleDeposit(Deposit $deposit, bool $early = false): int
    {
        if (! $early) {
            return Money::bankersRound(
                Money::termInterest((int) $deposit->principal, (float) $deposit->locked_rate, (int) $deposit->term_months)
            );
        }

        $start = strtotime((string) $deposit->start_date);
        // 计息截止日按「当日零点」而非当前时刻，否则当天开当天取会多算一天利息
        $end = min(
            strtotime((string) $deposit->maturity_date),
            strtotime(gmdate('Y-m-d') . ' 00:00:00')
        );
        if ($start === false || $end === false || $end <= $start) {
            return 0; // 当天开当天取不计息
        }

        $dayBase = $this->settings->intVal('interest_day_base') ?: 365;
        $precise = 0.0;
        for ($day = $start; $day < $end; $day += 86400) {
            $precise += Money::dailyInterest(
                (int) $deposit->principal,
                $this->rateFor(gmdate('Y-m-d', $day)),
                $dayBase
            );
        }

        return max(0, Money::bankersRound($precise));
    }

    /**
     * 按天数计息（年结清退口径：首尾两天都算）
     */
    public function interestByDays(Deposit $deposit, string $endDate): int
    {
        $start = strtotime((string) $deposit->start_date);
        $end = strtotime($endDate);
        if ($start === false || $end === false || $end < $start) {
            return 0;
        }

        $days = (int) floor(($end - $start) / 86400) + 1;

        return Money::bankersRound(Money::daysInterest(
            (int) $deposit->principal,
            (float) $deposit->locked_rate,
            $days,
            $this->settings->intVal('interest_day_base') ?: 365
        ));
    }

    public function rates(array $params = []): array
    {
        return ['items' => InterestRate::orderBy('rate_date', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    private function clampRate(float $rate): float
    {
        $min = $this->settings->boolVal('allow_negative_rate') ? -1.0 : 0.0;

        return round(max($min, min(8.0, $rate)), 4);
    }
}
