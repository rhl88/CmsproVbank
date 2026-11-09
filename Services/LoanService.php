<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Loan;
use App\Apps\CmsproVbank\Models\LoanProduct;
use App\Apps\CmsproVbank\Models\LoanRepayment;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 信贷服务
 *
 * 全流程：产品定价 → 申请 → 审批 → 放款 → 生成还款计划 → 按期还款 → 逾期罚息 → 五级分类 → 核销。
 * 支持等额本息、等额本金、先息后本、一次性还本付息四种还款方式。
 */
class LoanService
{
    public function __construct(
        private AccountService $accounts,
        private CustomerService $customers,
        private RiskService $risk,
        private LedgerService $ledger,
        private SettingsService $settings
    ) {
    }

    public function products(array $params = []): array
    {
        return ['items' => LoanProduct::where('status', 1)->orderBy('id')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function storeProduct(array $data): LoanProduct
    {
        foreach (['code', 'name'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                throw new BankException('缺少必填字段：' . $field);
            }
        }

        return LoanProduct::create([
            'code' => (string) $data['code'],
            'name' => (string) $data['name'],
            'annual_rate' => (float) ($data['annual_rate'] ?? $this->settings->floatVal('loan_annual_rate')),
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'max_amount' => (int) ($data['max_amount'] ?? 0),
            'min_periods' => (int) ($data['min_periods'] ?? 1),
            'max_periods' => (int) ($data['max_periods'] ?? 36),
            'repayment_method' => (int) ($data['repayment_method'] ?? 1),
            'status' => (int) ($data['status'] ?? 1),
        ]);
    }

    public function apply(int $userId, int $accountId, int $productId, int $amountFen, int $periods): Loan
    {
        [, $account] = $this->accounts->ownedAccount($userId, $accountId);
        $customer = $this->customers->findByUser($userId);
        $this->customers->assertUsable($customer);

        $product = LoanProduct::findOrFail($productId);
        if ((int) $product->status !== 1) {
            throw new BankException('该贷款产品已停售');
        }
        if ($amountFen < (int) $product->min_amount || ((int) $product->max_amount > 0 && $amountFen > (int) $product->max_amount)) {
            throw new BankException('申请金额不在产品额度范围内');
        }
        if ($periods < (int) $product->min_periods || $periods > (int) $product->max_periods) {
            throw new BankException('期数不在产品允许范围内');
        }
        if ((int) $customer->risk_level >= 5) {
            throw new BankException('客户风险等级过高，授信被拒绝');
        }

        return Loan::create([
            'loan_no' => Money::number('LON'),
            'customer_id' => $customer->id,
            'account_id' => $account->id,
            'product_id' => $product->id,
            'principal' => $amountFen,
            'outstanding_principal' => $amountFen,
            'annual_rate' => (float) $product->annual_rate,
            'periods' => $periods,
            'period_index' => 0,
            'repayment_method' => (int) $product->repayment_method,
            'status' => 1,
            'disbursed_at' => null,
            'maturity_date' => null,
            'overdue_days' => 0,
            'five_level' => 1,
        ]);
    }

    public function approve(int $id): Loan
    {
        $loan = Loan::findOrFail($id);
        if ((int) $loan->status !== 1) {
            throw new BankException('只有申请中的贷款可以审批');
        }
        $loan->status = 2;
        $loan->save();
        $this->risk->audit('loan', '授信审批通过', $id, '合同 ' . $loan->loan_no, 1, 0);

        return $loan;
    }

    /**
     * 放款：贷款资金进入客户活期账户，同步生成完整还款计划
     */
    public function disburse(int $id): Loan
    {
        $loan = Loan::findOrFail($id);
        if ((int) $loan->status !== 2) {
            throw new BankException('只有审批通过的贷款可以放款');
        }
        $account = \App\Apps\CmsproVbank\Models\Account::findOrFail($loan->account_id);

        return DB::transaction(function () use ($loan, $account) {
            $before = (int) $account->balance;
            $account->balance = $before + (int) $loan->principal;
            $account->available = (int) $account->available + (int) $loan->principal;
            $account->save();
            $this->accounts->record($account, 7, 1, (int) $loan->principal, 0, $before, 1, '贷款放款');

            $this->ledger->post('loan', [
                ['code' => LedgerService::LOANS, 'direction' => 1, 'amount' => (int) $loan->principal],
                ['code' => LedgerService::DEPOSITS, 'direction' => 2, 'amount' => (int) $loan->principal],
            ], '放款 ' . $loan->loan_no);

            $this->buildSchedule($loan);
            $loan->status = 3;
            $loan->disbursed_at = now()->format('Y-m-d H:i:s');
            $loan->maturity_date = gmdate('Y-m-d', strtotime('+' . (int) $loan->periods . ' months'));
            $loan->save();

            return $loan;
        });
    }

    /**
     * 生成还款计划，最后一期吸收舍入尾差，保证本息合计等于合同应收
     */
    private function buildSchedule(Loan $loan): void
    {
        $principal = (int) $loan->principal;
        $periods = (int) $loan->periods;
        $monthlyRate = (float) $loan->annual_rate / 100 / 12;
        $method = (int) $loan->repayment_method;
        $remaining = $principal;
        $totalPrincipal = 0;
        $totalInterest = 0;

        $monthlyPayment = $monthlyRate > 0
            ? $principal * $monthlyRate * pow(1 + $monthlyRate, $periods) / (pow(1 + $monthlyRate, $periods) - 1)
            : $principal / $periods;

        for ($i = 1; $i <= $periods; $i++) {
            $interest = Money::bankersRound($remaining * $monthlyRate);
            $principalPart = match ($method) {
                1 => Money::bankersRound($monthlyPayment) - $interest,
                2 => intdiv($principal, $periods),
                3 => 0,
                default => 0,
            };

            if ($method === 1 || $method === 2) {
                if ($i === $periods) {
                    $principalPart = $principal - $totalPrincipal;
                }
            } elseif ($i === $periods) {
                // 先息后本 / 一次性还本付息：最后一期归还全部本金
                $principalPart = $principal;
                if ($method === 4) {
                    $interest = Money::bankersRound($principal * $monthlyRate * $periods) - $totalInterest;
                }
            }

            $principalPart = max(0, min($principalPart, $remaining));
            $remaining -= $principalPart;
            $totalPrincipal += $principalPart;
            $totalInterest += $interest;

            LoanRepayment::create([
                'loan_id' => $loan->id,
                'period_no' => $i,
                'due_date' => gmdate('Y-m-d', strtotime('+' . $i . ' months')),
                'principal' => $principalPart,
                'interest' => $interest,
                'penalty' => 0,
                'paid_principal' => 0,
                'paid_interest' => 0,
                'paid_penalty' => 0,
                'status' => 1,
                'paid_at' => null,
            ]);
        }
    }

    public function schedule(int $loanId): array
    {
        return ['items' => LoanRepayment::where('loan_id', $loanId)->orderBy('period_no')->get()->toArray()];
    }

    /**
     * 还款：按「罚息 → 利息 → 本金」顺序冲抵最靠前的未结清期次
     */
    public function repay(int $userId, int $loanId, int $amountFen): array
    {
        $customer = $this->customers->findByUser($userId);
        $loan = Loan::where('id', $loanId)->where('customer_id', $customer?->id ?? 0)->firstOrFail();
        if (! in_array((int) $loan->status, [3, 4, 5], true)) {
            throw new BankException('该贷款当前状态不可还款');
        }
        $account = \App\Apps\CmsproVbank\Models\Account::findOrFail($loan->account_id);
        $this->risk->checkTransaction($customer, $account, $amountFen, 2);
        if ((int) $account->available < $amountFen) {
            throw new BankException('还款账户余额不足');
        }

        return DB::transaction(function () use ($loan, $account, $amountFen) {
            $before = (int) $account->balance;
            $account->balance = $before - $amountFen;
            $account->available = (int) $account->available - $amountFen;
            $account->save();
            $this->accounts->record($account, 8, 2, $amountFen, 0, $before, 2, '贷款还款 ' . $loan->loan_no);

            $rest = $amountFen;
            $paidPrincipal = 0;
            $paidInterest = 0;
            $plans = LoanRepayment::where('loan_id', $loan->id)
                ->whereIn('status', [1, 2, 4])
                ->orderBy('period_no')
                ->get();

            foreach ($plans as $plan) {
                if ($rest <= 0) {
                    break;
                }
                $duePenalty = (int) $plan->penalty - (int) $plan->paid_penalty;
                $dueInterest = (int) $plan->interest - (int) $plan->paid_interest;
                $duePrincipal = (int) $plan->principal - (int) $plan->paid_principal;

                $payPenalty = min($rest, max(0, $duePenalty));
                $rest -= $payPenalty;
                $payInterest = min($rest, max(0, $dueInterest));
                $rest -= $payInterest;
                $payPrincipal = min($rest, max(0, $duePrincipal));
                $rest -= $payPrincipal;

                $plan->paid_penalty += $payPenalty;
                $plan->paid_interest += $payInterest;
                $plan->paid_principal += $payPrincipal;
                $paidInterest += $payInterest + $payPenalty;
                $paidPrincipal += $payPrincipal;

                $full = $plan->paid_principal >= $plan->principal
                    && $plan->paid_interest >= $plan->interest
                    && $plan->paid_penalty >= $plan->penalty;
                $plan->status = $full ? 3 : 2;
                $plan->paid_at = $full ? now()->format('Y-m-d H:i:s') : null;
                $plan->save();
            }

            $loan->outstanding_principal = max(0, (int) $loan->outstanding_principal - $paidPrincipal);
            $loan->period_index = LoanRepayment::where('loan_id', $loan->id)->where('status', 3)->count();
            $loan->status = $loan->outstanding_principal <= 0 ? 6 : 4;
            $loan->save();

            if ($amountFen > 0) {
                $lines = [
                    ['code' => LedgerService::DEPOSITS, 'direction' => 1, 'amount' => $amountFen],
                    ['code' => LedgerService::LOANS, 'direction' => 2, 'amount' => $paidPrincipal],
                ];
                if ($paidInterest > 0) {
                    $lines[] = ['code' => LedgerService::INTEREST_INCOME, 'direction' => 2, 'amount' => $paidInterest];
                }
                $this->ledger->post('loan', $lines, '贷款还款 ' . $loan->loan_no);
            }

            return [
                'loan' => $loan->toArray(),
                'paid_principal' => $paidPrincipal,
                'paid_interest' => $paidInterest,
                'unused' => $rest,
            ];
        });
    }

    /**
     * 逾期检查：计罚息、更新逾期天数与五级分类
     */
    public function overdueCheck(string $date): int
    {
        $count = 0;
        // 逾期检查按主键分批，避免还款计划表全量载入内存（P3）
        LoanRepayment::whereIn('status', [1, 2, 4])->where('due_date', '<', $date)
            ->chunkById(200, function ($plans) use ($date, &$count) {
                foreach ($plans as $plan) {
            $days = max(1, (int) floor((strtotime($date) - strtotime((string) $plan->due_date)) / 86400));
            $due = (int) $plan->principal + (int) $plan->interest;
            $penalty = Money::bankersRound(
                Money::daysInterest($due, $this->settings->floatVal('penalty_annual_rate'), $days)
            );
            $plan->penalty = (int) $plan->penalty + $penalty;
            $plan->status = 4;
            $plan->save();
            $count++;

            $loan = Loan::find($plan->loan_id);
            if ($loan) {
                $loan->overdue_days = $days;
                $loan->status = 5;
                $loan->five_level = $days > 180 ? 5 : ($days > 90 ? 4 : ($days > 30 ? 3 : 2));
                $loan->save();
            }
                }
            });

        return $count;
    }

    public function writeOff(int $id): Loan
    {
        $loan = Loan::findOrFail($id);
        if ((int) $loan->five_level < 4) {
            throw new BankException('仅可疑或损失类贷款可以核销');
        }
        $loan->status = 7;
        $loan->five_level = 5;
        $loan->save();
        $this->risk->audit('loan', '贷款核销', $id, '核销本金 ' . Money::format((int) $loan->outstanding_principal), 1, 0);

        return $loan;
    }

    public function list(array $params = []): array
    {
        $query = Loan::query();
        foreach (['customer_id', 'status', 'five_level'] as $field) {
            if (($params[$field] ?? '') !== '') {
                $query->where($field, (int) $params[$field]);
            }
        }

        $paginator = $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20));

        return ['items' => $this->attachLoanText($paginator->toArray())];
    }

    /**
     * 五级分类中文映射（与 loans.five_level 注释一致）。
     *
     * @return array<int, string>
     */
    public function fiveLevelMap(): array
    {
        return [
            1 => '正常', 2 => '关注', 3 => '次级', 4 => '可疑', 5 => '损失',
        ];
    }

    /**
     * 贷款状态中文映射（与 loans.status 注释一致）。
     *
     * 注意：贷款状态语义与账户/卡片都不同，不能复用它们的
     * 「处理中 / 异常 / 已结清」映射，否则「已放款」会被误显示成「异常」。
     *
     * @return array<int, string>
     */
    public function loanStatusMap(): array
    {
        return [
            1 => '申请中', 2 => '审批通过', 3 => '已放款',
            4 => '正常还款', 5 => '逾期', 6 => '已结清', 7 => '核销',
        ];
    }

    /**
     * 为贷款列表补填五级分类与状态的中文描述，避免前端回显数字。
     */
    private function attachLoanText(array $payload): array
    {
        $rows = $payload['data'] ?? [];
        if ($rows === []) {
            return $payload;
        }

        $levelMap = $this->fiveLevelMap();
        $statusMap = $this->loanStatusMap();

        foreach ($rows as $index => $row) {
            $rows[$index]['five_level_text'] = $levelMap[(int) ($row['five_level'] ?? 0)] ?? '未分类';
            $rows[$index]['status_text'] = $statusMap[(int) ($row['status'] ?? 0)] ?? '未知';
        }

        $payload['data'] = $rows;

        return $payload;
    }

    public function repayments(array $params = []): array
    {
        $query = LoanRepayment::query();
        if (($params['loan_id'] ?? '') !== '') {
            $query->where('loan_id', (int) $params['loan_id']);
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }

        return ['items' => $query->orderBy('id', 'desc')->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }
}
