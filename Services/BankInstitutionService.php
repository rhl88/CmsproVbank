<?php

namespace App\Apps\CmsproVbank\Services;

use App\Apps\CmsproVbank\Models\Bank;
use App\Apps\CmsproVbank\Models\BankApplication;
use Illuminate\Support\Facades\DB;

/**
 * 虚拟银行 · 银行机构与开设申请服务
 *
 * 两条开设路径共用本服务与同一张机构表：
 * - 官方直开：后台管理员 createOfficial()，source=1、owner_user_id=0，可直接设为营业中；
 * - 用户申请：用户中心 submit() → 后台 approve()/reject()，通过后事务内生成
 *   source=2、owner_user_id=申请人 的机构并回写 application.bank_id。
 *
 * 业务边界：机构层负责准入、归属、生命周期与品牌展示；所有机构共用同一套
 * 复式总账与资金底座，机构注册资本为登记信息，不进入统一总账。
 * 独立资金池 / 独立科目余额属于后续扩展点，见 doc/扩展指南。
 */
class BankInstitutionService
{
    /** 系统内置官方银行机构代码，安装时由 Install 种子生成 */
    public const OFFICIAL_BANK_CODE = 'OFFICIAL';

    /** 银行机构代码规则：3~16 位，首位大写字母，其余大写字母或数字 */
    private const CODE_PATTERN = '/^[A-Z][A-Z0-9]{2,15}$/';

    /** 机构名称长度（按字符计） */
    private const NAME_MIN = 2;

    private const NAME_MAX = 50;

    /** 用户可自行维护的资料字段白名单（状态、资本、归属、代码一律不可改） */
    public const PROFILE_FIELDS = [
        'short_name', 'logo', 'intro', 'contact_name', 'contact_phone', 'remark',
    ];

    /** 机构生命周期状态 */
    public const VALID_STATUSES = [
        Bank::STATUS_PREPARING,
        Bank::STATUS_OPERATING,
        Bank::STATUS_SUSPENDED,
        Bank::STATUS_CLOSED,
    ];

    public function __construct(
        private SettingsService $settings,
        private RiskService $risk
    ) {
    }

    // ------------------------------------------------------------------
    // 一、安装种子与统计
    // ------------------------------------------------------------------

    /**
     * 幂等保证系统内置官方银行存在；全新安装与版本升级都会调用。
     */
    public function ensureOfficialBank(): Bank
    {
        return Bank::firstOrCreate(
            ['bank_code' => self::OFFICIAL_BANK_CODE],
            [
                'name' => 'CmsPro 官方银行',
                'short_name' => '官方银行',
                'logo' => '',
                'bank_type' => Bank::TYPE_OFFICIAL,
                'owner_user_id' => 0,
                'capital' => $this->settings->intVal('bank_capital'),
                'contact_name' => '系统管理员',
                'contact_phone' => '',
                'intro' => '系统内置的官方银行机构，承载全站统一总账与资金底座。',
                'source' => Bank::SOURCE_ADMIN,
                'application_id' => 0,
                'status' => Bank::STATUS_OPERATING,
                'open_date' => gmdate('Y-m-d'),
                'remark' => '安装时自动生成，不可删除',
            ]
        );
    }

    public function pendingCount(): int
    {
        return BankApplication::where('status', BankApplication::STATUS_PENDING)->count();
    }

    public function stats(): array
    {
        return [
            'banks' => Bank::count(),
            'operating_banks' => Bank::where('status', Bank::STATUS_OPERATING)->count(),
            'official_banks' => Bank::where('bank_type', Bank::TYPE_OFFICIAL)->count(),
            'user_banks' => Bank::where('bank_type', Bank::TYPE_USER)->count(),
            'pending_applications' => $this->pendingCount(),
            'approved_applications' => BankApplication::where('status', BankApplication::STATUS_APPROVED)->count(),
        ];
    }

    // ------------------------------------------------------------------
    // 二、后台查询
    // ------------------------------------------------------------------

    public function list(array $params = []): array
    {
        $query = Bank::query();

        if (($params['keyword'] ?? '') !== '') {
            $keyword = (string) $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('bank_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
                    ->orWhere('short_name', 'like', "%{$keyword}%");
            });
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['bank_type'] ?? '') !== '') {
            $query->where('bank_type', (int) $params['bank_type']);
        }
        if (($params['source'] ?? '') !== '') {
            $query->where('source', (int) $params['source']);
        }

        return ['items' => $query->orderBy('id', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20))->toArray()];
    }

    public function applications(array $params = []): array
    {
        $query = BankApplication::query();

        if (($params['keyword'] ?? '') !== '') {
            $keyword = (string) $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('application_no', 'like', "%{$keyword}%")
                    ->orWhere('bank_code', 'like', "%{$keyword}%")
                    ->orWhere('bank_name', 'like', "%{$keyword}%");
            });
        }
        if (($params['status'] ?? '') !== '') {
            $query->where('status', (int) $params['status']);
        }
        if (($params['user_id'] ?? '') !== '') {
            $query->where('user_id', (int) $params['user_id']);
        }

        $paginator = $query->orderBy('id', 'desc')
            ->paginate((int) ($params['per_page'] ?? 20));

        return ['items' => $this->attachApplicantNames($paginator->toArray())];
    }

    /**
     * 为申请列表补填申请人用户名与昵称。
     *
     * 后台需要展示「用户名 + 悬停看昵称」，但申请表单只存 user_id。这里按当前页
     * 一次性批量取用户，避免逐行查询造成 N+1；用户已被删除时回退为空串，
     * 由前端降级显示（不改变 user_id 字段本身，保证其它调用方不受影响）。
     *
     * @param  array  $payload  paginate()->toArray() 的结果
     * @return array
     */
    private function attachApplicantNames(array $payload): array
    {
        $rows = $payload['data'] ?? [];
        if ($rows === []) {
            return $payload;
        }

        $userIds = [];
        foreach ($rows as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            if ($uid > 0) {
                $userIds[$uid] = true;
            }
        }

        $users = $userIds === []
            ? collect()
            : \App\Models\User::whereIn('id', array_keys($userIds))
                ->get(['id', 'username', 'nickname'])
                ->keyBy('id');

        foreach ($rows as $index => $row) {
            $user = $users->get((int) ($row['user_id'] ?? 0));
            $rows[$index]['username'] = $user ? (string) ($user->username ?? '') : '';
            $rows[$index]['nickname'] = $user ? (string) ($user->nickname ?? '') : '';
        }

        $payload['data'] = $rows;

        return $payload;
    }

    public function find(int $id): Bank
    {
        return Bank::findOrFail($id);
    }

    public function findApplication(int $id): BankApplication
    {
        return BankApplication::findOrFail($id);
    }

    // ------------------------------------------------------------------
    // 三、官方直开与状态管理（后台）
    // ------------------------------------------------------------------

    /**
     * 管理员直接开设银行：机构类型强制为官方，不允许通过参数提升权限或伪造归属。
     */
    public function createOfficial(array $data, int $adminId): Bank
    {
        $normalized = $this->normalize($data, true);
        $this->assertCodeAvailable($normalized['bank_code']);
        $this->assertNameAvailable($normalized['bank_name']);

        $bank = DB::transaction(function () use ($normalized, $data) {
            $status = (int) ($data['status'] ?? Bank::STATUS_OPERATING);
            if (! in_array($status, self::VALID_STATUSES, true)) {
                throw new BankException('银行机构状态非法');
            }

            return Bank::create([
                'bank_code' => $normalized['bank_code'],
                'name' => $normalized['bank_name'],
                'short_name' => $normalized['short_name'],
                'logo' => $normalized['logo'],
                'bank_type' => Bank::TYPE_OFFICIAL,
                'owner_user_id' => 0,
                'capital' => $normalized['capital'],
                'contact_name' => $normalized['contact_name'],
                'contact_phone' => $normalized['contact_phone'],
                'intro' => $normalized['intro'],
                'source' => Bank::SOURCE_ADMIN,
                'application_id' => 0,
                'status' => $status,
                'open_date' => $status === Bank::STATUS_OPERATING ? gmdate('Y-m-d') : null,
                'remark' => $normalized['remark'],
            ]);
        });

        $this->risk->audit('bank', '官方开设银行', $bank->id,
            '管理员开设银行 ' . $bank->bank_code . ' / ' . $bank->name, 1, $adminId);

        return $bank;
    }

    /**
     * 状态变更：已注销为终态，不允许复活；其余状态可自由流转。
     */
    public function updateStatus(int $id, int $status, int $adminId): Bank
    {
        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw new BankException('银行机构状态非法');
        }

        $bank = $this->find($id);
        if ((int) $bank->status === Bank::STATUS_CLOSED) {
            throw new BankException('已注销的银行机构不可再变更状态');
        }

        $bank->status = $status;
        if ($status === Bank::STATUS_OPERATING && ! $bank->open_date) {
            $bank->open_date = gmdate('Y-m-d');
        }
        $bank->save();

        $this->risk->audit('bank', '变更银行状态', $bank->id,
            '银行 ' . $bank->bank_code . ' 状态改为 ' . $status, 1, $adminId);

        return $bank;
    }

    // ------------------------------------------------------------------
    // 四、用户申请与审批（核心闭环）
    // ------------------------------------------------------------------

    /**
     * 用户提交开设申请：受开关、最低资本、每人机构数、重复在审与代码/名称唯一性约束。
     */
    public function submit(int $userId, array $data): BankApplication
    {
        if ($userId <= 0) {
            throw new BankException('请先登录后再提交开设申请');
        }
        if ((int) $this->settings->intVal('bank_apply_enabled') !== 1) {
            throw new BankException('当前未开放用户申请开设银行');
        }

        $normalized = $this->normalize($data, false);

        $minCapital = $this->settings->intVal('bank_min_capital');
        if ($normalized['capital'] < $minCapital) {
            throw new BankException('申报注册资本不得低于 ' . Money::format($minCapital) . ' 元');
        }

        $maxPerUser = max(1, $this->settings->intVal('bank_max_per_user'));
        $owned = Bank::where('owner_user_id', $userId)
            ->where('status', '!=', Bank::STATUS_CLOSED)->count();
        if ($owned >= $maxPerUser) {
            throw new BankException('已达到每人可开设银行数量上限（' . $maxPerUser . ' 家）');
        }

        $pending = BankApplication::where('user_id', $userId)
            ->where('status', BankApplication::STATUS_PENDING)->count();
        if ($pending > 0) {
            throw new BankException('已有待审的开设申请，请等待审批或先撤销');
        }

        $this->assertCodeAvailable($normalized['bank_code']);
        $this->assertNameAvailable($normalized['bank_name']);

        $application = BankApplication::create(array_merge($normalized, [
            'application_no' => Money::number('BKA'),
            'user_id' => $userId,
            'status' => BankApplication::STATUS_PENDING,
            'reviewer_id' => 0,
            'review_time' => null,
            'review_remark' => '',
            'bank_id' => 0,
        ]));

        $this->risk->audit('bank', '提交开设申请', $application->id,
            '用户 ' . $userId . ' 申请开设 ' . $application->bank_name, 2, $userId);

        return $application;
    }

    /**
     * 申请人撤销：仅本人、仅待审可撤销，撤销后机构代码释放。
     */
    public function cancel(int $userId, int $id): BankApplication
    {
        $application = $this->findApplication($id);
        if ((int) $application->user_id !== $userId) {
            throw new BankException('只能撤销本人提交的开设申请');
        }
        if ((int) $application->status !== BankApplication::STATUS_PENDING) {
            throw new BankException('仅待审申请可以撤销');
        }

        $application->status = BankApplication::STATUS_CANCELLED;
        $application->save();

        $this->risk->audit('bank', '撤销开设申请', $application->id,
            '用户 ' . $userId . ' 撤销申请 ' . $application->application_no, 2, $userId);

        return $application;
    }

    /**
     * 审批通过：事务内二次校验状态与代码唯一性，生成机构并回写申请，杜绝重复审批。
     */
    public function approve(int $id, int $adminId, string $remark = ''): Bank
    {
        return DB::transaction(function () use ($id, $adminId, $remark) {
            /** @var BankApplication|null $application */
            $application = BankApplication::where('id', $id)->lockForUpdate()->first();
            if (! $application) {
                throw new BankException('开设申请不存在');
            }
            if ((int) $application->status !== BankApplication::STATUS_PENDING) {
                throw new BankException('该申请已处理，不可重复审批');
            }

            // 待审期间管理员可能已用同一代码/名称直开机构，此处必须重新校验
            $this->assertCodeAvailable($application->bank_code, $application->id);
            $this->assertNameAvailable($application->bank_name, $application->id);

            $bank = Bank::create([
                'bank_code' => $application->bank_code,
                'name' => $application->bank_name,
                'short_name' => $application->short_name,
                'logo' => '',
                'bank_type' => Bank::TYPE_USER,
                'owner_user_id' => $application->user_id,
                'capital' => $application->capital,
                'contact_name' => $application->contact_name,
                'contact_phone' => $application->contact_phone,
                'intro' => $application->intro,
                'source' => Bank::SOURCE_APPLICATION,
                'application_id' => $application->id,
                'status' => Bank::STATUS_OPERATING,
                'open_date' => gmdate('Y-m-d'),
                'remark' => '由开设申请 ' . $application->application_no . ' 审批生成',
            ]);

            $application->status = BankApplication::STATUS_APPROVED;
            $application->reviewer_id = $adminId;
            $application->review_time = now()->format('Y-m-d H:i:s');
            $application->review_remark = mb_substr(trim($remark), 0, 255);
            $application->bank_id = $bank->id;
            $application->save();

            $this->risk->audit('bank', '审批通过开设申请', $application->id,
                '生成银行 ' . $bank->bank_code . '（ID ' . $bank->id . '），所有者用户 ' . $bank->owner_user_id,
                1, $adminId);

            return $bank;
        });
    }

    /**
     * 审批驳回：仅待审可驳回，意见必填。
     */
    public function reject(int $id, int $adminId, string $remark): BankApplication
    {
        $remark = trim($remark);
        if ($remark === '') {
            throw new BankException('驳回时必须填写审批意见');
        }

        return DB::transaction(function () use ($id, $adminId, $remark) {
            /** @var BankApplication|null $application */
            $application = BankApplication::where('id', $id)->lockForUpdate()->first();
            if (! $application) {
                throw new BankException('开设申请不存在');
            }
            if ((int) $application->status !== BankApplication::STATUS_PENDING) {
                throw new BankException('该申请已处理，不可重复审批');
            }

            $application->status = BankApplication::STATUS_REJECTED;
            $application->reviewer_id = $adminId;
            $application->review_time = now()->format('Y-m-d H:i:s');
            $application->review_remark = mb_substr($remark, 0, 255);
            $application->save();

            $this->risk->audit('bank', '驳回开设申请', $application->id,
                '驳回申请 ' . $application->application_no . '：' . mb_substr($remark, 0, 100),
                1, $adminId);

            return $application;
        });
    }

    // ------------------------------------------------------------------
    // 五、用户中心：我的申请、我的银行与资料维护
    // ------------------------------------------------------------------

    public function overview(int $userId): array
    {
        return [
            'apply_enabled' => (int) $this->settings->intVal('bank_apply_enabled') === 1,
            'min_capital' => $this->settings->intVal('bank_min_capital'),
            'max_per_user' => max(1, $this->settings->intVal('bank_max_per_user')),
            'my_banks' => Bank::where('owner_user_id', $userId)->orderBy('id', 'desc')->get()->toArray(),
            'my_applications' => BankApplication::where('user_id', $userId)
                ->orderBy('id', 'desc')->limit(50)->get()->toArray(),
        ];
    }

    /**
     * 银行经营面板：仅机构所有者本人可查看。
     *
     * 统计口径全部按 accounts.bank_id 过滤，只统计本行账户，不掺入其它机构；
     * 账户与客户列表同样限定本行，避免所有者看到全站数据。
     */
    public function console(int $userId, int $bankId): array
    {
        $bank = Bank::find($bankId);
        if (! $bank) {
            throw new BankException('银行机构不存在');
        }
        if ($userId <= 0 || (int) $bank->owner_user_id !== $userId) {
            throw new BankException('只能查看本人名下银行的经营面板');
        }

        // 本行账户：只统计状态正常的活期账户余额作为存款规模
        $accountQuery = \App\Apps\CmsproVbank\Models\Account::where('bank_id', $bankId);

        $accounts = (clone $accountQuery)->orderBy('id', 'desc')->limit(200)
            ->get(['id', 'account_no', 'customer_id', 'bank_id', 'account_type', 'balance', 'available', 'status', 'open_date'])
            ->toArray();

        $accountCount = (clone $accountQuery)->count();
        $depositBalance = (int) (clone $accountQuery)->where('status', 1)->sum('balance');

        // 客户数：本行账户去重后的客户数
        $customerIds = (clone $accountQuery)->distinct()->pluck('customer_id')->filter()->all();
        $customers = $customerIds === []
            ? []
            : \App\Apps\CmsproVbank\Models\Customer::whereIn('id', $customerIds)
                ->orderBy('id', 'desc')->limit(200)
                ->get(['id', 'customer_no', 'real_name', 'customer_type', 'kyc_status', 'status', 'create_time'])
                ->toArray();

        // 贷款余额：本行客户名下未结清贷款的剩余本金合计
        $loanBalance = $customerIds === []
            ? 0
            : (int) \App\Apps\CmsproVbank\Models\Loan::whereIn('customer_id', $customerIds)
                ->whereIn('status', [3, 4, 5])->sum('outstanding_principal');

        // 今日交易笔数：本行账户当天的流水
        $accountIds = (clone $accountQuery)->pluck('id')->all();
        $today = gmdate('Y-m-d');
        $todayTransactions = $accountIds === []
            ? 0
            : \App\Apps\CmsproVbank\Models\Transaction::whereIn('account_id', $accountIds)
                ->where('business_date', $today)->count();

        return [
            'bank' => $bank->toArray(),
            'stats' => [
                'customers' => count($customerIds),
                'accounts' => $accountCount,
                'deposit_balance' => $depositBalance,
                'loan_balance' => $loanBalance,
                'today_transactions' => $todayTransactions,
            ],
            'customers' => $customers,
            'accounts' => $accounts,
        ];
    }

    /**
     * 管理员维护银行机构资料：与所有者白名单一致，状态/资本/归属/代码仍由专用流程管理。
     */
    public function adminUpdate(int $bankId, array $data, int $adminId): Bank
    {
        $bank = $this->find($bankId);
        if ((int) $bank->status === Bank::STATUS_CLOSED) {
            throw new BankException('已注销的银行机构不可维护');
        }

        foreach ($data as $field => $value) {
            if (! in_array($field, self::PROFILE_FIELDS, true)) {
                continue;
            }
            $value = trim((string) $value);
            if ($field === 'short_name' && mb_strlen($value) > 25) {
                throw new BankException('银行简称不得超过 25 个字符');
            }
            if (in_array($field, ['logo', 'intro', 'remark'], true) && mb_strlen($value) > 500) {
                throw new BankException('资料内容长度超出限制');
            }
            $bank->{$field} = $value;
        }
        $bank->save();

        $this->risk->audit('bank', '维护银行资料', $bank->id,
            '管理员 ' . $adminId . ' 更新银行 ' . $bank->bank_code . ' 的资料', 2, $adminId);

        return $bank;
    }

    /**
     * 银行所有者维护资料：严格白名单，状态/资本/代码/归属由后台与审批流程决定。
     */
    public function updateProfile(int $userId, int $bankId, array $data): Bank
    {
        $bank = $this->find($bankId);
        if ((int) $bank->owner_user_id !== $userId || $userId <= 0) {
            throw new BankException('只能维护本人名下的银行机构');
        }
        if ((int) $bank->status === Bank::STATUS_CLOSED) {
            throw new BankException('已注销的银行机构不可维护');
        }

        foreach ($data as $field => $value) {
            if (! in_array($field, self::PROFILE_FIELDS, true)) {
                continue;
            }
            $value = trim((string) $value);
            if ($field === 'short_name' && mb_strlen($value) > 25) {
                throw new BankException('银行简称不得超过 25 个字符');
            }
            if (in_array($field, ['logo', 'intro', 'remark'], true) && mb_strlen($value) > 500) {
                throw new BankException('资料内容长度超出限制');
            }
            $bank->{$field} = $value;
        }
        $bank->save();

        $this->risk->audit('bank', '维护银行资料', $bank->id,
            '所有者用户 ' . $userId . ' 更新银行 ' . $bank->bank_code . ' 的资料', 2, $userId);

        return $bank;
    }

    // ------------------------------------------------------------------
    // 六、前台公开名录
    // ------------------------------------------------------------------

    /**
     * 只返回营业中机构的公开品牌字段，绝不外泄联系人、所有者与审批信息。
     */
    public function publicBanks(array $params = []): array
    {
        $query = Bank::where('status', Bank::STATUS_OPERATING)
            ->select([
                'id', 'bank_code', 'name', 'short_name', 'logo', 'bank_type',
                'capital', 'intro', 'open_date', 'status', 'create_time',
            ]);

        if (($params['keyword'] ?? '') !== '') {
            $keyword = (string) $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('bank_code', 'like', "%{$keyword}%");
            });
        }

        return [
            'items' => $query->orderBy('id', 'asc')
                ->paginate((int) ($params['per_page'] ?? 20))->toArray(),
            'operating' => Bank::where('status', Bank::STATUS_OPERATING)->count(),
        ];
    }

    // ------------------------------------------------------------------
    // 七、私有校验
    // ------------------------------------------------------------------

    /**
     * 统一规范化申请/直开资料，字段取值只来自显式白名单。
     */
    private function normalize(array $data, bool $official): array
    {
        $code = strtoupper(trim((string) ($data['bank_code'] ?? '')));
        if (! preg_match(self::CODE_PATTERN, $code)) {
            throw new BankException('银行机构代码须为 3~16 位大写字母或数字，且以字母开头');
        }

        $name = trim((string) ($data['bank_name'] ?? $data['name'] ?? ''));
        $length = mb_strlen($name);
        if ($length < self::NAME_MIN || $length > self::NAME_MAX) {
            throw new BankException('银行全称须为 2~50 个字符');
        }

        $shortName = trim((string) ($data['short_name'] ?? ''));
        if ($shortName === '') {
            $shortName = mb_substr($name, 0, 10);
        }
        if (mb_strlen($shortName) > 25) {
            throw new BankException('银行简称不得超过 25 个字符');
        }

        $capital = (int) ($data['capital'] ?? 0);
        if ($capital < 0 || $capital > 1000000000000000) {
            throw new BankException('注册资本金额非法');
        }

        $intro = trim((string) ($data['intro'] ?? ''));
        if (mb_strlen($intro) > 500) {
            throw new BankException('银行简介不得超过 500 个字符');
        }

        $result = [
            'bank_code' => $code,
            'bank_name' => $name,
            'short_name' => $shortName,
            'capital' => $capital,
            'contact_name' => mb_substr(trim((string) ($data['contact_name'] ?? '')), 0, 50),
            'contact_phone' => mb_substr(trim((string) ($data['contact_phone'] ?? '')), 0, 32),
            'intro' => $intro,
            'logo' => mb_substr(trim((string) ($data['logo'] ?? '')), 0, 255),
            'remark' => mb_substr(trim((string) ($data['remark'] ?? '')), 0, 255),
        ];

        // 用户申请必须填写负责人与联系电话；官方直开由管理员自行掌握，可留空
        if (! $official && ($result['contact_name'] === '' || $result['contact_phone'] === '')) {
            throw new BankException('请填写负责人姓名与联系电话');
        }

        return $result;
    }

    /**
     * 机构代码在「已存在的银行」与「待审/已通过的申请」范围内全局唯一；
     * 驳回与撤销的申请释放代码，允许他人再次使用。
     */
    private function assertCodeAvailable(string $code, int $ignoreApplicationId = 0): void
    {
        if (Bank::where('bank_code', $code)->exists()) {
            throw new BankException('银行机构代码已被占用：' . $code);
        }

        $query = BankApplication::where('bank_code', $code)
            ->whereIn('status', [BankApplication::STATUS_PENDING, BankApplication::STATUS_APPROVED]);
        if ($ignoreApplicationId > 0) {
            $query->where('id', '!=', $ignoreApplicationId);
        }
        if ($query->exists()) {
            throw new BankException('该银行机构代码已在申请流程中：' . $code);
        }
    }

    private function assertNameAvailable(string $name, int $ignoreApplicationId = 0): void
    {
        if (Bank::where('name', $name)->exists()) {
            throw new BankException('银行全称已被占用：' . $name);
        }

        $query = BankApplication::where('bank_name', $name)
            ->where('status', BankApplication::STATUS_PENDING);
        if ($ignoreApplicationId > 0) {
            $query->where('id', '!=', $ignoreApplicationId);
        }
        if ($query->exists()) {
            throw new BankException('该银行全称已有待审申请：' . $name);
        }
    }
}
