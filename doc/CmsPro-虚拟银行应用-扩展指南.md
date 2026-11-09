# CmsPro 虚拟银行应用扩展指南

> 版本：1.1.14 | 更新日期：2026-11-10
> 适用应用：`CmsproVbank` v1.1.14+（应用 ID `cmspro.vbank`）
> 官方文档：https://www.cmspro.cn/apps/cmspro.vbank

---

## 一、概述

本指南说明其他应用如何调用虚拟银行的 Service 层、监听其钩子、复用金额工具与模型，以及如何新增一种资金底座驱动。

扩展入口按优先级排列：

| 优先级 | 方式 | 适用场景 |
|--------|------|---------|
| 1 | `BankService` 门面 | 其他应用需要开户、查询余额、发起存入/取出/转账、触发批处理 |
| 2 | 自定义 Action 钩子 | 需要在银行交易发生后被动接收通知（不侵入银行业务代码） |
| 3 | `Money` 静态工具 | 复用分/元换算、银行家舍入、计息公式与单号生成 |
| 4 | 应用模型 | 只读查询银行数据（写入务必走 Service 层） |
| 5 | `WalletDriver` 契约 | 需要把客户钱包接到第四套资金账本 |

> **重要原则**：任何涉及资金变动的写入都必须通过 Service 层，不要直接 `Model::create()` 修改余额或总账。Service 层负责事务、复式凭证、风控检查与审计留痕，绕过它会破坏借贷平衡与账表一致。

---

## 二、前置检查

调用前先确认应用已安装并启用，避免在表不存在时抛异常：

```php
use App\Apps\CmsproVbank\Services\BankService;
use Illuminate\Support\Facades\Schema;

if (! class_exists(BankService::class)
    || ! Schema::hasTable('app_cmspro_vbank_accounts')) {
    throw new \RuntimeException('虚拟银行应用未安装或未启用');
}

$bank = app(BankService::class);
```

若需要判断「已启用」而非仅「已安装」，请通过框架的 `AppManagerService` 查询应用状态；本应用自身不缓存启用状态。

`manifest.json` 中 `dependencies.app_ids` 为空、`optional_app_ids` 为 `["points", "finance"]`，因此本应用可以独立安装。若你的应用把银行能力作为强依赖，请在自己的 `manifest.json` 中声明 `app_ids: ["cmspro.vbank"]`。

---

## 三、Service 层调用

### 3.1 服务类清单

| 服务 | 获取方式 | 主要职责 |
|------|---------|---------|
| `BankService` | `app(BankService::class)` | 对外统一门面 |
| `BankInstitutionService` | `$bank->banks()` | 银行机构与开设申请：官方直开、审批、状态机、公开名录（v1.1.0） |
| `SettingsService` | `$bank->settings()` | 参数读取/保存（单例）；`meta()` 提供中文名称与提示（v1.1.1） |
| `WalletService` | `$bank->wallet()` | 资金底座门面（单例） |
| `LedgerService` | `$bank->ledger()` | 复式总账（单例） |
| `CustomerService` | `$bank->customers()` | 客户、KYC |
| `AccountService` | `$bank->accounts()` | 账户、存取、定期 |
| `InterestService` | `$bank->interest()` | 利率、计提、结息 |
| `TransferService` | `$bank->transfers()` | 转账、冲正 |
| `CardService` | `$bank->cards()` | 卡片、账单、分期 |
| `LoanService` | `$bank->loans()` | 信贷全流程 |
| `FxService` | `$bank->fx()` | 币种、牌价、外汇委托 |
| `WealthService` | `$bank->wealth()` | 理财申赎 |
| `TradeService` | `$bank->trade()` | 票据与贸易融资 |
| `RiskService` | `$bank->risk()` | 风控、审计 |
| `BatchService` | `$bank->batch()` | 日终批处理 |
| `ReportService` | `$bank->reports()` | 财务报表 |

### 3.2 BankService 门面公开方法

| 方法 | 签名 | 返回 |
|------|------|------|
| `settings()` | `settings(): SettingsService` | 参数服务 |
| `wallet()` | `wallet(): WalletService` | 资金底座门面 |
| `ledger()` | `ledger(): LedgerService` | 总账服务 |
| `customers()` | `customers(): CustomerService` | 客户服务 |
| `accounts()` | `accounts(): AccountService` | 账户服务 |
| `interest()` | `interest(): InterestService` | 计息服务 |
| `transfers()` | `transfers(): TransferService` | 结算服务 |
| `cards()` / `loans()` / `fx()` / `wealth()` / `trade()` | 无参，返回对应服务 | 领域服务 |
| `risk()` / `batch()` / `reports()` | 无参，返回对应服务 | 领域服务 |
| `banks()` | `banks(): BankInstitutionService` | 银行机构与开设申请服务（v1.1.0） |
| `demandBalance()` | `demandBalance(int $userId): int` | 该用户活期余额（分） |
| `walletBalance()` | `walletBalance(int $userId): int` | 该用户钱包余额（分，受当前底座影响） |

类常量：`BankService::APP_ID = 'cmspro.vbank'`。

### 3.3 常用领域方法签名

```php
// 客户与 KYC
CustomerService::open(int $userId, array $data = []): Customer
CustomerService::getOrCreate(int $userId, array $data = []): Customer
CustomerService::findByUser(int $userId): ?Customer
CustomerService::audit(int $id, int $kycStatus, int $riskLevel = 1): Customer
CustomerService::updateStatus(int $id, int $status): Customer
CustomerService::assertUsable(Customer $customer): void

// 账户与存款（金额单位：分）
AccountService::openAccount(int $customerId, int $type = 1, string $currency = 'CNY'): Account
AccountService::deposit(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
AccountService::withdraw(int $userId, int $accountId, int $amountFen, int $channel = 2, string $description = ''): Transaction
AccountService::openDeposit(int $userId, int $accountId, int $productId, int $amountFen): Deposit
AccountService::withdrawDeposit(int $userId, int $depositId, bool $early = true): Deposit
AccountService::ownedAccount(int $userId, int $accountId): array // [Customer, Account]

// 资金底座
WalletService::mode(): string
WalletService::driver(): WalletDriver
WalletService::balance(int $userId): int
WalletService::credit(int $userId, int $amountFen, string $description): void
WalletService::debit(int $userId, int $amountFen, string $description): void
WalletService::availableModes(): array
WalletService::switchMode(string $mode, int $operatorId = 0): string

// 复式总账
LedgerService::post(string $type, array $lines, string $summary, int $operatorId = 0, ?string $businessDate = null): LedgerVoucher
LedgerService::reverse(int $voucherId, int $operatorId = 0): LedgerVoucher
LedgerService::balanceOf(string $code): int
LedgerService::trialBalance(): array // ['debit', 'credit', 'balanced']

// 计息
InterestService::setRate(string $date, float $demandRate, int $source = 1, int $operatorId = 0): InterestRate
InterestService::rateFor(string $date): float
InterestService::accrueDaily(string $date): int
InterestService::settleMonth(string $month): array // ['accounts', 'interest']

// 支付结算
TransferService::transfer(int $userId, int $fromAccountId, string $toAccountNo, int $amountFen,
                          string $purpose = '', string $toBankCode = '', int $channel = 2): Transfer
TransferService::reverse(int $transferId, int $operatorId = 0): Transfer

// 报表与批处理
ReportService::balanceSheet(): array
ReportService::income(): array
ReportService::indicators(): array
ReportService::snapshot(string $date): array
BatchService::run(int $runType, string $date, int $operatorId = 0): BatchRun
BatchService::processQueue(): array
BatchService::seedFund(int $amountFen, int $operatorId = 0): InsuranceFund
BatchService::fundBalance(): int

// 银行机构与开设申请（v1.1.0）
BankInstitutionService::ensureOfficialBank(): Bank
BankInstitutionService::createOfficial(array $data, int $adminId): Bank
BankInstitutionService::submit(int $userId, array $data): BankApplication
BankInstitutionService::cancel(int $userId, int $id): BankApplication
BankInstitutionService::approve(int $id, int $adminId, string $remark = ''): Bank
BankInstitutionService::reject(int $id, int $adminId, string $remark): BankApplication
BankInstitutionService::updateStatus(int $id, int $status, int $adminId): Bank
BankInstitutionService::updateProfile(int $userId, int $bankId, array $data): Bank
BankInstitutionService::overview(int $userId): array
BankInstitutionService::publicBanks(array $params = []): array
BankInstitutionService::pendingCount(): int
BankInstitutionService::stats(): array
BankInstitutionService::list(array $params = []): array
BankInstitutionService::applications(array $params = []): array
```

`updateProfile()` 只接受 `BankInstitutionService::PROFILE_FIELDS` 白名单（`short_name` / `logo` / `intro` / `contact_name` / `contact_phone` / `remark`）；所有写接口抛 `BankException`，由控制器统一转成 `code=40001`。`approve()` 内含 `DB::transaction()` + `lockForUpdate()`，重复审批会被拒绝。

### 3.4 调用示例

**示例 1：为当前用户开户并存入仿真资金**

```php
use App\Apps\CmsproVbank\Services\BankException;
use App\Apps\CmsproVbank\Services\BankService;

$bank = app(BankService::class);
$userId = auth('web')->id();

try {
    // 带 cert_no 开户会直接视为 KYC 通过；不带则为待审核
    $customer = $bank->customers()->getOrCreate($userId, [
        'real_name' => '张三',
        'cert_no'   => '110101199001011234',
        'phone'     => '13800000000',
    ]);

    $account = \App\Apps\CmsproVbank\Models\Account::where('customer_id', $customer->id)
        ->where('account_type', 1)->firstOrFail();

    // 演示环境：先给客户钱包注入仿真资金（生产环境应走真实充值通道）
    $bank->wallet()->credit($userId, 100000, '积分兑换入账'); // 100000 分 = 1000.00 元

    $txn = $bank->accounts()->deposit($userId, $account->id, 50000, 2, '来自外部应用的存入');
    $balance = $bank->demandBalance($userId); // 50000
} catch (BankException $e) {
    // 业务异常：KYC 未通过、限额、余额不足等
    report($e->getMessage());
}
```

**示例 2：读取报表并触发日切**

```php
$bank = app(\App\Apps\CmsproVbank\Services\BankService::class);

$sheet = $bank->reports()->balanceSheet();
if (! $sheet['balanced']) {
    throw new \RuntimeException('银行账表不平衡，请检查凭证');
}

$batch = $bank->batch()->run(1, gmdate('Y-m-d'), auth('admin')->id());
$summary = json_decode((string) $batch->summary, true); // 执行摘要 JSON
```

**示例 3：在总账中登记一笔借贷平衡凭证**

```php
use App\Apps\CmsproVbank\Services\LedgerService;

$bank->ledger()->post('custom', [
    ['code' => LedgerService::CASH,    'direction' => 1, 'amount' => 1200],
    ['code' => LedgerService::CAPITAL, 'direction' => 2, 'amount' => 1200],
], '外部应用注资');
```

`direction`：`1` = 借，`2` = 贷。借方合计必须等于贷方合计，任一分录金额 `<= 0` 或方向非法都会抛出 `BankException` 并整笔拒绝。

**示例 4：以编程方式开设银行并审批用户申请（v1.1.0）**

```php
use App\Apps\CmsproVbank\Models\BankApplication;
use App\Apps\CmsproVbank\Services\BankService;

$bank = app(BankService::class);
$institutions = $bank->banks();

// ① 管理员官方直开（机构类型/归属由服务层强制，不接受客户端指定）
$official = $institutions->createOfficial([
    'bank_code' => 'CITYBANK',
    'bank_name' => '城市商业银行',
    'capital'   => 500000000,
], auth('admin')->id());

// ② 用户提交申请 → 后台审批通过
$application = $institutions->submit(auth('web')->id(), [
    'bank_code'     => 'MYBANK01',
    'bank_name'     => '我的第一家银行',
    'capital'       => 100000000,
    'contact_name'  => '张三',
    'contact_phone' => '13800000000',
]);

$userBank = $institutions->approve($application->id, auth('admin')->id(), '资料齐全');
// $userBank->owner_user_id === 申请人 user_id；$application->fresh()->bank_id === $userBank->id

// ③ 前台公开名录（仅 status=2，且字段已裁剪）
$directory = $institutions->publicBanks(['per_page' => 20]);
```

> 调用 `submit()` / `approve()` 时请捕获 `BankException`：机构代码或全称重复、注册资本低于下限、申请开关关闭、重复审批、驳回未填意见等都会抛业务异常。

---

## 四、钩子扩展点

### 4.1 本应用触发的自定义 Action

| 钩子名 | 触发时机 | 载荷 |
|--------|---------|------|
| `cmspro.vbank.deposit.created` | 用户端存入成功后 | `App\Apps\CmsproVbank\Models\Transaction` 对象 |
| `cmspro.vbank.transfer.created` | 用户端或后台转账成功后 | `App\Apps\CmsproVbank\Models\Transfer` 对象 |
| `cmspro.vbank.bank.created` | 后台官方直开银行成功后 | `App\Apps\CmsproVbank\Models\Bank` 对象 |
| `cmspro.vbank.bank.application.submitted` | 用户提交开设申请后 | `BankApplication` 对象（`status=1`） |
| `cmspro.vbank.bank.application.cancelled` | 用户撤销待审申请后 | `BankApplication` 对象（`status=4`） |
| `cmspro.vbank.bank.application.approved` | 后台审批通过后 | **新生成的 `Bank` 对象**（`source=2`，含 `application_id` 与 `owner_user_id`） |
| `cmspro.vbank.bank.application.rejected` | 后台驳回申请后 | `BankApplication` 对象（含 `review_remark`） |

Action 通过 `Controller::hook()` 触发，内部调用 `HookManager::doAction()`；钩子回调抛异常不会影响银行主业务。

> 注意 `...approved` 载荷是**机构**而非申请；如需申请编号，可用 `$bank->application_id` 回查 `BankApplication`。需监听完整审批链路时，建议同时订阅 `submitted` / `approved` / `rejected` / `cancelled` 四个钩子。

### 4.2 监听示例

在其他应用的 `Hooks.php` 中注册（第 4 参务必传自己的 `app_id`）：

```php
use App\Services\HookManager;

class Hooks
{
    private const APP_ID = 'vendor.myapp';

    public function register(HookManager $hooks): void
    {
        $hooks->registerAction('cmspro.vbank.deposit.created', [$this, 'onDeposit'], 10, self::APP_ID);
        $hooks->registerAction('cmspro.vbank.transfer.created', [$this, 'onTransfer'], 10, self::APP_ID);
        $hooks->registerAction('cmspro.vbank.bank.application.approved', [$this, 'onBankApproved'], 10, self::APP_ID);
    }

    public function onDeposit($txn): void
    {
        // $txn->amount 单位为「分」
        \Illuminate\Support\Facades\Log::info('[myapp] 银行存入', [
            'txn_no' => $txn->txn_no,
            'amount_fen' => (int) $txn->amount,
        ]);
    }

    public function onTransfer($transfer): void
    {
        // 同步积分、发通知、写自己的业务表等
    }

    public function onBankApproved($bank): void
    {
        // 审批通过：为用户开设的银行同步初始化自己的业务数据
        \Illuminate\Support\Facades\Log::info('[myapp] 新银行开业', [
            'bank_code' => $bank->bank_code,
            'owner_id' => (int) $bank->owner_user_id,
        ]);
    }
}
```

### 4.3 本应用监听的系统钩子

| 钩子 | 类型 | 本应用行为 |
|------|------|-----------|
| `dashboard.stats` | Filter | 追加 `vbank_accounts`、`vbank_banks`、`vbank_pending_bank_applications`、`vbank_pending_risk`、`vbank_queued_withdrawals` |
| `admin.notifications.todos` | Filter | 追加「待审开设银行申请」「待处理风控事件」「提款队列待补付」待办 |
| `app.installed` | Action | 保留安装后扩展点（种子初始化由 `Install.php` 完成） |

其他应用可以继续监听这些系统钩子，读取上述统计键或待办 `key`（`cmspro.vbank.bank_application_pending`、`cmspro.vbank.risk.pending`、`cmspro.vbank.withdrawal_queue`）。新增待办均带 `permission_code`，无对应权限的管理员不会看到。

### 4.4 系统 Filter 返回值约定

`dashboard.stats` 与 `admin.notifications.todos` 的回调必须**返回**修改后的数组，不能只做追加后 `return;`。本应用的 `Hooks::filterDashboardStats()` / `filterTodos()` 已按此约定实现，且在应用未安装（表不存在）时静默返回原值，不会拖垮系统仪表盘。

---

## 五、辅助函数

本应用**未注册任何全局 `helpers.php` 辅助函数**，所有能力以静态工具类或 Service 方法形式提供，避免函数名污染全局命名空间。

`App\Apps\CmsproVbank\Services\Money` 公开静态方法：

| 方法 | 签名 | 说明 |
|------|------|------|
| `format()` | `format(int $fen): string` | 分转元字符串，保留两位小数 |
| `fromYuan()` | `fromYuan(float\|int\|string $yuan): int` | 元转分 |
| `bankersRound()` | `bankersRound(float $value): int` | 银行家舍入（四舍六入、逢五取偶） |
| `dailyInterest()` | `dailyInterest(int $balanceFen, float $annualRate, int $dayBase = 365): float` | 单日利息（未取整） |
| `termInterest()` | `termInterest(int $principalFen, float $annualRate, int $months): float` | 定期整期利息 |
| `daysInterest()` | `daysInterest(int $principalFen, float $annualRate, int $days, int $dayBase = 365): float` | 按天数计息 |
| `number()` | `number(string $prefix): string` | 业务单号，前缀 + UTC 时间 + 随机串 |
| `accountNumber()` | `accountNumber(string $prefix = '6222'): string` | 19 位账号/卡号 |

常量：`Money::SCALE = 100`、`Money::ACCRUAL_SCALE = 10000`。

示例：

```php
use App\Apps\CmsproVbank\Services\Money;

Money::format(12345);                       // "123.45"
Money::fromYuan(12.34);                     // 1234
Money::bankersRound(2.5);                   // 2（逢五取偶）
Money::bankersRound(3.5);                   // 4
Money::dailyInterest(36500, 1.0, 365);     // 1.0 分
```

---

## 六、模型引用

34 个模型均位于 `App\Apps\CmsproVbank\Models\`，全部继承 `App\Models\BaseModel`，时间字段为 `create_time` / `update_time`。

| 分组 | 模型 |
|------|------|
| 核心 | `Customer`、`Wallet`、`Account`、`Currency`、`ExchangeRate` |
| 总账与结算 | `LedgerAccount`、`LedgerVoucher`、`LedgerEntry`、`Transaction`、`Transfer` |
| 存款 | `DepositProduct`、`Deposit`、`InterestRate`、`InterestAccrual`、`WithdrawalQueue`、`InsuranceFund` |
| 卡片 | `Card`、`CreditBill`、`Installment` |
| 信贷 | `LoanProduct`、`Loan`、`LoanRepayment` |
| 财富/外汇/票据 | `WealthProduct`、`WealthHolding`、`WealthOrder`、`FxOrder`、`TradeInstrument` |
| 风控/清算 | `RiskEvent`、`AuditLog`、`ClearingBatch` |
| 批处理/报表 | `BatchRun`、`ReportSnapshot` |
| 银行机构（v1.1.0） | `Bank`、`BankApplication` |

`Bank` 常用常量：`TYPE_OFFICIAL=1` / `TYPE_USER=2`、`SOURCE_ADMIN=1` / `SOURCE_APPLICATION=2`、`STATUS_PREPARING=1` / `STATUS_OPERATING=2` / `STATUS_SUSPENDED=3` / `STATUS_CLOSED=4`；`BankApplication` 常用常量：`STATUS_PENDING=1` / `STATUS_APPROVED=2` / `STATUS_REJECTED=3` / `STATUS_CANCELLED=4`。

只读查询示例：

```php
use App\Apps\CmsproVbank\Models\Account;
use App\Apps\CmsproVbank\Models\Transaction;

$accounts = Account::where('customer_id', $customerId)->where('status', 1)->get();
$recent = Transaction::where('account_id', $accountId)
    ->orderBy('id', 'desc')->limit(20)->get();
```

> 模型用于**读**；余额、状态、凭证、队列等**写**操作请一律走 Service 层，否则会绕过风控与总账导致账表失衡。

---

## 七、新增一种资金底座驱动

`WalletService::driver()` 通过 `match ($this->mode())` 选择驱动。当前内置 `internal` / `points` / `finance`。若需接入第四套账本，步骤如下：

1. 在 `Services/Drivers/` 新建类，实现 `Services\Contracts\WalletDriver`：

   ```php
   interface WalletDriver
   {
       public function mode(): string;
       public function available(): bool;
       public function balance(int $userId): int;                     // 返回「分」
       public function credit(int $userId, int $amountFen, string $description): void;
       public function debit(int $userId, int $amountFen, string $description): void;
   }
   ```

2. 在 `WalletService::driver()` 的 `match` 中新增分支；在 `availableModes()` 中加入标签与预检；在 `mode()` 的白名单数组中登记新模式。
3. 在 `manifest.json → config_groups.basic.items` 中为 `ledger_mode` 的 `options` 增加选项，并在 `Config/vbank.php` 补充所需参数键（否则 `SettingsService::save()` 会忽略该键）。
4. `available()` 必须真实反映依赖是否可用（如类/表是否存在），否则后台会误判并允许切换到不可用底座。
5. 余额单位必须与银行一致（**分**）。若外部账本以「元」计，参照 `FinanceWalletDriver` 做 `×100` / `÷100` 换算。
6. 补充应用级测试：至少覆盖 `mode()` 切换、`available()` 预检、`credit/debit` 的余额变化与余额不足异常。

---

## 八、注意事项

| 事项 | 要求 |
|------|------|
| 金额单位 | 所有接口与数据库金额均为「分」；展示时统一用 `Money::format()` |
| 舍入 | 落库一律用 `Money::bankersRound()`，不要在各应用自行 `round()`，否则月末对账会差 1 分 |
| 事务 | 资金写入必须包在 `DB::transaction()` 内；`WalletService` 的驱动内部已有行级锁，嵌套事务使用 savepoint |
| 借贷平衡 | 直接调用 `LedgerService::post()` 时，借方合计必须等于贷方合计，且每行金额 > 0 |
| 数据隔离 | 表名 `app_cmspro_vbank_*`、配置 code `app_cmspro_vbank_*`、视图 `cmspro.vbank::`，不要跨应用直接引用框架表 |
| 用户归属 | 用户端调用必须传当前登录 `user_id`，由 `AccountService::ownedAccount()` 校验归属 |
| 配置缓存 | `SettingsService` 有请求内缓存；同请求内通过 `save()` 改值会同步刷新缓存；若直接改 `config_items` 表需调用 `SettingsService::flush()`，跨请求请重新解析服务 |
| 钩子归属 | 注册钩子务必传第 4 参自己的 `app_id`，保证禁用/卸载时可批量摘除 |
| 依赖声明 | 强依赖本应用时在自己 `manifest.json` 的 `dependencies.app_ids` 中声明 `cmspro.vbank` |
| 测试 | 二次开发后运行 `php artisan test app/Apps/CmsproVbank/Tests`，不要绕过项目 `phpunit.xml` |
| 文档同步 | 修改表结构、配置项、接口或钩子后，必须同步更新本应用 `doc/` 下三类文档 |

### HTTP 中间件扩展点

| 中间件 | 挂载位置 | 作用 | 扩展约定 |
|--------|---------|------|---------|
| `Http\Middleware\ForceJsonResponse` | 后台 / 用户 / 前台三组 API | 路由执行前补 `Accept: application/json`，使 `$request->validate()` 失败恒返回 422 JSON | 新增 API 路由组时务必一并挂载；不要改用 `postJson()` 规避 302 问题 |
| `Http\Middleware\EnsureVbankPermission` | 后台 API 的 12 个业务域分组 | 按 manifest 权限码调用 `AdminUser::hasPermission()` 兜底，拒绝返回 40101 / HTTP 403 | 新增后台路由必须归入某个已声明权限码的分组；新增权限码需同步 `manifest.json`、菜单与前端 `data-permission` |

应用级中间件只在 `ServiceProvider::registerRoutes()` 中注册，不修改框架 `bootstrap/app.php` 或 `app/Http/Kernel.php`。若二次开发新增中间件，同样放在应用 `Http/Middleware/` 下，为保持白名单隔离，不要改动框架全局中间件栈。

### 增量数据库变更

v1.0.1 起，任何表结构变更须同时交付：Laravel 增量迁移（`hasColumn()` / `hasTable()` 幂等 + `down()` 可逆）、`sql/migrations/` 下的 MySQL 升级脚本、`sql/rollback/` 下的回滚脚本，并在 `Install::DEPRECATED_FILES` 登记被删除或重命名的文件。全新安装的建表迁移与 `V1_0_0__init_bank_schema.sql` 也要同步补上新列/新表，避免「升级」与「新装」两条路径结构不一致。

v1.1.0 的机构层是这一规范的范例：新增 `Migrations/2026_11_10_000001_...php`（纯新增表，`down()` 逆序删除）、`V1_1_0__add_bank_institution_tables.sql`（升级）、`R1_1_0__drop_bank_institution_tables.sql`（回滚），并同步把两张表写进全量建表基线与全量回滚脚本；`DEPRECATED_FILES` 仍为空，因为本版没有删除或重命名文件。

### 新增业务域的接线清单（v1.1.0 实践）

在应用内新增一个业务域（如「开设银行」）时，以下位置必须成套改动，缺一项就会在验收中被判不一致：

1. `Migrations/` + `sql/migrations/` + `sql/rollback/`（含全量基线同步）；`Models/` 增模型并继承 `BaseModel`。
2. `Services/` 增领域服务，`BankService` 门面加转发方法；`Config/vbank.php`、`SettingsService::ALLOWED_KEYS`、`manifest.json → config_groups` 三处同步新增配置键。
3. `Routes/` 六个文件按页面 / API 分别登记；后台 API 必须归入某个 `EnsureVbankPermission` 权限码分组，并在 `manifest.json → permissions` 声明该权限码（`SecurityRegressionTest` 会做「路由实际使用集合 == manifest 声明集合」比对）。
4. `manifest.json → menus / user_menus` 增菜单，`Views/` 增完整 HTML 页面（权限脚本、CSRF、Layui 完整 `page` 配置、二次确认与防重复提交）。
5. `Hooks.php` 注入统计与待办；控制器用 `$request->only()` 白名单 + `requireFields()` 保证普通 `post()` 也返回 422 JSON。
6. `Tests/Feature/` 增回归用例，并同步更新既有 `SecurityRegressionTest::requiredFieldCases()` 与 `RouteTest` 的路由期望。
7. `README.md` 与 `doc/` 三类文档同步版本、规模数字、SQL 清单与版本历史。

### 已知边界

- **银行机构共用统一账本（v1.1.0）**：机构层只负责准入、归属、生命周期与品牌展示，所有机构共用同一套复式总账、资金底座、利率与报表；`Bank::capital` 是登记信息，不进入总账；32 张原有业务表**没有** `bank_id`，客户与账户仍按 `user_id → customer_id` 归属。
  - 若需做成「每家银行独立资金池」，推荐路径：给 `customers` / `accounts` / `deposits` / `ledger_vouchers` / `ledger_entries` / `transactions` 等表加 `bank_id`（默认 1 = 官方银行），在 `LedgerService` 增加按机构分账的科目维度（`code + bank_id` 复合键），并为所有领域服务的查询加 `bank_id` 作用域；同时提供数据迁移脚本把存量记录归到官方银行。该改造影响全部领域服务与报表口径，须单独立项并重写相关测试，不建议在增量版本里顺带完成。
- 仿真环境不含真实支付通道、征信对接与监管报送；跨行清算、外汇牌价、理财产品均为站内模拟数据。
- 存款保障基金处置在整个存续期只做一次，一旦执行不可撤销。
- 切换资金底座不自动迁移存量钱包余额，需人工做迁移与对账。
- 负利率模式下，若月末结息结果为负数，`LedgerService::post()` 会拒绝金额非正的分录；需要负利率场景时请先做专项适配。

---

## 九、版本与更新日志

| 版本 | 日期 | 更新人 | 说明 |
|------|------|--------|------|
| 1.0.0 | 2026-11-08 | 开发团队 | 初始版本：Service 门面、资金底座契约、自定义 Action 钩子、金额工具与扩展约束 |
| 1.0.1 | 2026-11-09 | 开发团队 | 补充 HTTP 中间件扩展点、权限码分组约定与增量迁移规范 |
| 1.1.0 | 2026-11-10 | 开发团队 | 补充 `BankInstitutionService` 门面与方法签名、开设银行调用示例、5 个新 Action 钩子、机构层数据模型与常量、新增业务域接线清单、多银行独立账本扩展路径 |
| 1.1.1 | 2026-11-10 | 开发团队 | 新增 `SettingsService::meta()` 元信息接口约定：新增配置项时必须同时声明 manifest `title` / `tips`，否则设置页回退显示配置键 |
| 1.1.2 | 2026-11-10 | 开发团队 | 报表页 UI 约定：`balance-sheet` 接口的 `items` 直接作为科目明细数据源；新增报表可视化时沿用 `.vb-card` / `.vb-stat` / `.vb-ind-*` 组件类与「分 → 亿元/万元/元」金额口径 |
| 1.1.3 | 2026-11-10 | 开发团队 | `SettingsService::meta()` 对 `type=select` 的配置项回传 `options`（归一化为 `[{label,value}]`）；新增 select 类型配置时只改 manifest，设置页自动渲染下拉框 |
| 1.1.4 | 2026-11-10 | 开发团队 | 跨应用下拉选项约定：`resolveDynamicOptions()` 中登记的字段实时查询目标应用业务表，未安装/表缺失时降级为空；这些字段的控件类型由代码固定为 select，不受 `config_items.type` 同步状态影响 |
| 1.1.5 | 2026-11-10 | 开发团队 | 列表页关联用户展示约定：只关联 user_id 的列表在服务层用 `whereIn` 批量补 username/nickname，禁止逐行查询；展示层用 username，nickname 作 title 提示 |
| 1.1.6 | 2026-11-10 | 开发团队 | 列表行内操作约定：操作列按钮用 `lay-event` 触发 `table.on('tool')`，把当前行 `obj.data` 传给统一弹窗；作用于当前行的字段自动带入并置只读，跨实体操作（如按存单支取）单独留空 |
| 1.1.7 | 2026-11-10 | 开发团队 | 用户端详情接口约定：`AccountService::detail($userId, $accountId)` 复用 `ownedAccount()` 做归属校验，非本人账户抛 `BankException`，不靠前端过滤；枚举字段一并返回 `*_text` 中文描述 |
| 1.1.8 | 2026-11-10 | 开发团队 | 账户银行归属约定：`accounts.bank_id` 指向 `banks.id`，开户时由 `AccountService::currentBankId()` 取官方银行真实主键（不硬编码 1）；列表用 `whereIn` 批量取银行名，缺失显示「未分配机构」 |
| 1.1.9 | 2026-11-10 | 开发团队 | 行内操作字段约定：动作配置的 `fields` 为必填、`optional` 为选填，二者都会展示与提交；`to_bank_code` 属选填，留空即行内转账，标为必填会导致行内转账无法提交 |
| 1.1.11 | 2026-11-10 | 开发团队 | 账单查询支持 `card_id` 参数：必须与 `customer_id` 同时生效，避免通过 card_id 越权读取他人卡账单；卡片页账单弹窗依赖该参数定位当前卡 |
| 1.1.12 | 2026-11-10 | 开发团队 | 枚举文案统一由服务层返回（`*_text`），前端只决定徽章配色：避免前后端两套映射不一致。贷款/卡片/账户的状态语义各不相同，禁止跨实体复用映射 |
| 1.1.14 | 2026-11-10 | 银行经营与开户归属 + 后台银行操作列：用户端银行卡片新增「经营面板」（本行客户/账户/存贷/交易统计）；开户可指定营业中银行（账户归属打通）；后台银行列表新增操作列（详情/状态/资料）并新增管理员维护资料接口 |
| 1.1.13 | 2026-11-10 | 理财产品列表新增操作列（申购/持仓）；持仓接口支持按 product_id 筛选（须与 customer_id 同时生效） |
