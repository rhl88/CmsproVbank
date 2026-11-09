# 虚拟银行应用 · 特性清单

> 版本：1.1.14 | 更新日期：2026-11-10
> 应用版本：1.1.14 | 应用 ID：`cmspro.vbank`
> 官方文档：https://www.cmspro.cn/apps/cmspro.vbank

> 本文档系统整理 CmsPro v5 应用开发框架的应用特性，并逐项标注本应用中的对应实现位置，作为应用开发、验收与二次开发的官方参考。

---

## 一、应用体系架构

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 1 | 目录隔离 | 应用代码统一存放在 `app/Apps/CmsproVbank/`，框架层零改动 | `app/Apps/CmsproVbank/` |
| 2 | 命名空间隔离 | 命名空间为 `App\Apps\CmsproVbank`，由 `app_id_to_class_name('cmspro.vbank') = CmsproVbank` 推导 | 全部 `.php` 文件 |
| 3 | 数据库隔离 | 34 张业务表统一以 `app_cmspro_vbank_` 为前缀（含 v1.1.0 新增的银行机构表与开设申请表） | `Migrations/*.php`、`Models/*.php` |
| 4 | 视图隔离 | 视图命名空间 `cmspro.vbank::`，控制器统一用 `page()` 渲染 | `ServiceProvider::loadViews()`、`Views/` |
| 5 | 配置隔离 | 配置键 `apps.cmspro.vbank`，数据库配置项 code 前缀 `app_cmspro_vbank_` | `Config/vbank.php`、`manifest.json` |
| 6 | manifest.json | 应用元数据唯一声明源（菜单、配置组、权限、路由、依赖） | `manifest.json` |
| 7 | 服务提供者 | 注册三终端路由、视图命名空间、三个单例服务与钩子 | `ServiceProvider.php` |
| 8 | 生命周期脚本 | 安装 / 卸载 / 升级统一入口 | `Install.php` |
| 9 | 钩子注册器 | 系统 Filter / Action 注册，均传第 4 参 `app_id` | `Hooks.php` |

### 1.1 分层架构

```mermaid
flowchart TD
    A["三终端<br/>后台 admin / 用户中心 user / 前台 home"] --> B["路由层 Routes/*.php<br/>6 组前缀"]
    B --> C["控制器层 Controllers/*<br/>22 个控制器 / 139 个方法"]
    C --> D["服务门面 BankService"]
    D --> E["领域服务层 Services/*<br/>23 个服务类（含 BankInstitutionService）"]
    E --> F["复式总账内核 LedgerService"]
    E --> G["资金底座 WalletService<br/>internal / points / finance"]
    F --> H["数据层 Models/*<br/>34 张 app_cmspro_vbank_ 表"]
    G --> H
    G -.可选依赖.-> I["Points 积分钱包 / Finance 多币种账户"]
    E --> J["风控 RiskService / 审计 AuditLog"]
    E --> K["批处理 BatchService / 报表 ReportService"]
```

### 1.2 资金与账务口径

| 口径 | 约定 | 实现位置 |
|------|------|---------|
| 金额单位 | 全系统以「分」为最小单位，落库 `BIGINT` | `Services/Money.php`、`Migrations/*.php` |
| 利率单位 | 百分比数值，`1.83` 表示 `1.83%` | `Config/vbank.php` |
| 舍入规则 | 银行家舍入（四舍六入、逢五取偶，`PHP_ROUND_HALF_EVEN`） | `Money::bankersRound()` |
| 计息精度 | 逐日利息放大 10000 倍存整数，月末汇总后只取整一次 | `Money::ACCRUAL_SCALE`、`InterestService` |
| 存款性质 | 存款是银行负债，利息由银行自有资金支付 | `LedgerService::DEPOSITS` / `INTEREST_EXPENSE` |
| 凭证约束 | 每张凭证借方合计必须等于贷方合计，否则整笔拒绝 | `LedgerService::post()` |
| 时间格式 | 模型统一 `create_time` / `update_time`，序列化 `Y-m-d H:i:s` | `Models/*` 继承 `BaseModel` |

---

## 二、三终端全覆盖

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 10 | 后台管理端（admin） | 中间件 `['web','auth:admin','permission:admin']`，14 个页面 | `Routes/admin.php`、`Views/Admin/` |
| 11 | 后台数据接口 | 中间件 `['web','auth:admin','ForceJsonResponse','EnsureVbankPermission']`，75 个接口按 12 个业务域分组鉴权 | `Routes/admin_api.php`、`Http/Middleware/`、`Controllers/Admin/` |
| 12 | 用户中心端（user） | 中间件 `['web','auth:web']`，7 个页面，数据按当前用户隔离 | `Routes/user.php`、`Controllers/User/` |
| 13 | 用户中心数据接口 | 中间件 `['web','auth:web','ForceJsonResponse']`，35 个接口；账户类强制 `customer_id`，机构类强制 `user_id` | `Routes/user_api.php` |
| 14 | 前台展示端（home） | 中间件 `['web']`，游客可访问，3 个页面 | `Routes/home.php`、`Views/Home/` |
| 15 | 前台公开 API | 中间件 `['web','throttle:60,1','ForceJsonResponse']`，4 个接口，仅返回公开信息 | `Routes/home_api.php`、`Controllers/HomeApi/PublicController.php` |

三终端页面清单：

| 终端 | 页面 URL | 视图文件 |
|------|----------|---------|
| 后台 | `/admin/cmspro/vbank/dashboard` 等 14 个 | `Views/Admin/{dashboard,customers,accounts,deposits,transactions,cards,loans,markets,risks,reports,batches,settings}/index.blade.php` + `Views/Admin/banks/{index,applications}.blade.php` |
| 用户中心 | `/user/cmspro/vbank/overview` 等 7 个 | `Views/User/{overview,accounts,transactions,cards,loans,markets}/index.blade.php` + `Views/User/banks/index.blade.php` |
| 前台 | `/cmspro/vbank`、`/rates`、`/products` | `Views/Home/{index,rates,products}.blade.php` |

---

## 三、路由系统

| # | 路由组 | 前缀 | 中间件 | 路由文件 |
|---|--------|------|--------|---------|
| 16 | 后台页面 | `/admin/cmspro/vbank` | `web, auth:admin, permission:admin` | `Routes/admin.php` |
| 17 | 后台 API | `/api/admin/cmspro/vbank` | `web, auth:admin, ForceJsonResponse, EnsureVbankPermission:<业务域>` | `Routes/admin_api.php` |
| 18 | 用户页面 | `/user/cmspro/vbank` | `web, auth:web` | `Routes/user.php` |
| 19 | 用户 API | `/api/user/cmspro/vbank` | `web, auth:web, ForceJsonResponse` | `Routes/user_api.php` |
| 20 | 前台页面 | `/cmspro/vbank` | `web` | `Routes/home.php` |
| 21 | 公开 API | `/api/cmspro/vbank` | `web, throttle:60,1, ForceJsonResponse` | `Routes/home_api.php` |

其他路由特性：

- 路由命名统一 `cmspro.vbank.{terminal}.{name}`，由 `ServiceProvider::registerRoutes()` 的 `->name()` 前缀统一生成。
- 带 `{id}` 的路由均加 `->whereNumber('id')` 约束。
- 后台页面路由使用 `permission:admin` 做终端级鉴权。
- 后台 API 由 `EnsureVbankPermission:<权限码>` 中间件按 12 个业务域分组兜底校验（`AdminUser::hasPermission()`，超管直通，拒绝返回 40101 / HTTP 403）；前端 `data-permission` + `hidePermButtons()` 只控制按钮显隐，不替代后端校验。
- 三组数据接口统一挂载 `ForceJsonResponse`，在路由执行前补 `Accept: application/json`，保证 `$request->validate()` 失败恒返回 422 JSON，避免 `fetch()` 拿到 302 HTML。
- `SettingController::save()` 仅接收 `SettingsService::ALLOWED_KEYS` 白名单内的配置键，不使用 `$request->all()`；`BankController`（后台/用户端）同样使用 `$request->only()` 白名单。
- 公开接口只返回利率、汇率、产品、客户/账户计数与**营业中银行机构的品牌字段**（不含所有者、联系人、审批信息），不返回任何客户明细。
- 用户端账户类接口一律以 `Controller::customerId()` 覆盖请求中的 `customer_id`；机构类接口以 `Controller::userId()` 为准，服务层再做所有者校验，避免越权。

---

## 四、数据层

### 4.1 数据表（34 张，按业务域分组）

| 业务域 | 表（`app_cmspro_vbank_` 前缀） | 迁移文件 |
|--------|-------------------------------|---------|
| 核心 | `customers`、`wallets`、`accounts`、`currencies`、`exchange_rates` | `..._000001_..._core_tables.php` |
| 总账与结算 | `ledger_accounts`、`ledger_vouchers`、`ledger_entries`、`transactions`、`transfers` | `..._000002_..._ledger_tables.php` |
| 存款 | `deposit_products`、`deposits`、`interest_rates`、`interest_accruals`、`withdrawal_queues`、`insurance_fund` | `..._000003_..._deposit_tables.php` |
| 银行卡 | `cards`、`credit_bills`、`installments` | `..._000004_..._card_tables.php` |
| 信贷 | `loan_products`、`loans`、`loan_repayments` | `..._000005_..._loan_tables.php` |
| 财富/外汇/票据 | `wealth_products`、`wealth_holdings`、`wealth_orders`、`fx_orders`、`trade_instruments` | `..._000006_..._market_tables.php` |
| 风控/清算 | `risk_events`、`audit_logs`、`clearing_batches` | `..._000007_..._risk_tables.php` |
| 批处理/报表 | `batch_runs`、`report_snapshots` | `..._000008_..._batch_tables.php` |
| 银行机构（v1.1.0） | `banks`、`bank_applications` | `2026_11_10_000001_..._bank_institution_tables.php` |

迁移特性：

- `up()` 用 `Schema::hasTable()` 做幂等保护，`down()` 用 `dropIfExists()` 逆序删表。
- 所有字段与表均带中文 `COMMENT`；`ALTER TABLE ... COMMENT` 仅在非 SQLite 驱动下执行，保证应用级测试可在 `:memory:` SQLite 下跑通。
- `create_time` / `update_time` 统一命名；业务日期使用 `business_date` / `accrual_date` 等独立字段。
- 安装脚本会把已执行的迁移名写入框架 `migrations` 表，避免 `php artisan migrate` 重复执行。
- v1.1.0 机构层两张表为**纯新增**，不修改任何既有业务表；`down()` 逆序删除，卸载可逆性由 `test_uninstall_is_reversible_on_in_memory_database` 与 `test_uninstall_drops_institution_tables` 双重回归保证。

### 4.2 模型

- 34 个 Eloquent 模型与 34 张表一一对应，位于 `Models/`（新增 `Bank`、`BankApplication`）。
- 全部继承 `App\Models\BaseModel`，声明 `CREATED_AT = 'create_time'`、`UPDATED_AT = 'update_time'`。
- `$casts` 中 `create_time` / `update_time` 统一 `datetime:Y-m-d H:i:s`。
- 金额字段 cast 为 `integer`，利率/份额字段 cast 为 `float`，日期字段 cast 为 `date:Y-m-d`。

### 4.3 服务层（23 个类）

| 类别 | 服务 | 职责 |
|------|------|------|
| 门面 | `BankService` | 对外统一入口，其他应用只需依赖此类 |
| 工具 | `Money`、`BankException` | 金额/舍入/单号、统一业务异常 |
| 基础设施 | `SettingsService`、`WalletService`、`LedgerService` | 参数、资金底座、复式总账 |
| 银行机构（v1.1.0） | `BankInstitutionService` | 官方直开、用户申请、审批通过/驳回、撤销、状态机、所有者资料、公开名录、待审统计 |
| 客户与风控 | `CustomerService`、`RiskService` | KYC/冻结/黑名单、限额/AML/审计 |
| 存款与计息 | `AccountService`、`InterestService` | 钱包⇄活期、定期、逐日计提、月末结息 |
| 支付与银行卡 | `TransferService`、`CardService` | 行内/跨行转账、冲正、借记卡、信用卡账单与分期 |
| 信贷与财富 | `LoanService`、`WealthService`、`FxService`、`TradeService` | 信贷全流程、理财申赎、结售汇、票据贴现 |
| 报表与批处理 | `ReportService`、`BatchService` | 资产负债表/损益/监管指标、日切月结年结/清退/保障处置 |
| 资金底座驱动 | `Contracts/WalletDriver`、`Drivers/InternalWalletDriver`、`Drivers/PointsWalletDriver`、`Drivers/FinanceWalletDriver` | 三种可切换的资金账本 |

### 4.4 复式总账科目（12 个）

| 编码 | 科目 | 类别 | 余额方向 |
|------|------|------|---------|
| `1001` | 库存现金 | 资产 | 借 |
| `1002` | 存放同业及保障基金专户 | 资产 | 借 |
| `1201` | 发放贷款 | 资产 | 借 |
| `2001` | 吸收存款 | 负债 | 贷 |
| `2002` | 应付利息 | 负债 | 贷 |
| `2003` | 应付待付提款 | 负债 | 贷 |
| `2004` | 同业拆入 | 负债 | 贷 |
| `3001` | 实收资本 | 权益 | 贷 |
| `4001` | 利息收入 | 收入 | 贷 |
| `4002` | 手续费收入 | 收入 | 贷 |
| `5001` | 利息支出 | 费用 | 借 |
| `5002` | 手续费支出 | 费用 | 借 |

`2003` / `2004` 为提款排队场景专用：现金不足时未付金额挂 `2003`，批处理补付时先同业拆入（`1001` 借 / `2004` 贷）再冲销（`2003` 借 / `1001` 贷），全程试算平衡。

### 4.5 数据库变更脚本

| 文件 | 用途 |
|------|------|
| `sql/migrations/V1_0_0__init_bank_schema.sql` | MySQL 全量建表基线（已同步至 v1.1.0，34 张表），`CREATE TABLE IF NOT EXISTS` + 中文 COMMENT |
| `sql/migrations/V1_0_1__add_status_columns.sql` | v1.0.1 增量升级：为三张流水表补 `status` 列与索引 |
| `sql/migrations/V1_1_0__add_bank_institution_tables.sql` | v1.1.0 增量升级：新建 `banks` 与 `bank_applications` 两张表 |
| `sql/rollback/R1_0_1__drop_status_columns.sql` | v1.0.1 增量回滚：移除上述列与索引，执行前必须备份 |
| `sql/rollback/R1_1_0__drop_bank_institution_tables.sql` | v1.1.0 增量回滚：删除两张机构层表，执行前必须备份 |
| `sql/rollback/R1_0_0__drop_bank_schema.sql` | 逆序 `DROP TABLE IF EXISTS` 全量回滚脚本（34 张表），执行前必须备份 |

---

## 五、钩子系统

| # | 类型 | 钩子名 | 本应用角色 | 实现位置 |
|---|------|--------|-----------|---------|
| 22 | 系统 Filter | `dashboard.stats` | 监听，注入 `vbank_accounts` / `vbank_banks` / `vbank_pending_bank_applications` / `vbank_pending_risk` / `vbank_queued_withdrawals` | `Hooks::filterDashboardStats()` |
| 23 | 系统 Filter | `admin.notifications.todos` | 监听，注入待审开设银行申请、风控待办与提款队列待办 | `Hooks::filterTodos()` |
| 24 | 系统 Action | `app.installed` | 监听，保留安装后扩展点 | `Hooks::onAppInstalled()` |
| 25 | 自定义 Action | `cmspro.vbank.deposit.created` | 触发，用户端存入成功后广播交易对象 | `Controllers/User/AccountController.php` |
| 26 | 自定义 Action | `cmspro.vbank.transfer.created` | 触发，用户端/后台转账成功后广播转账对象 | `Controllers/User/TransactionController.php`、`Controllers/Admin/TransactionController.php` |
| 26a | 自定义 Action | `cmspro.vbank.bank.created` | 触发，后台官方直开银行成功后广播机构对象 | `Controllers/Admin/BankController.php` |
| 26b | 自定义 Action | `cmspro.vbank.bank.application.submitted` | 触发，用户提交开设申请后广播申请对象 | `Controllers/User/BankController.php` |
| 26c | 自定义 Action | `cmspro.vbank.bank.application.cancelled` | 触发，用户撤销待审申请后广播申请对象 | `Controllers/User/BankController.php` |
| 26d | 自定义 Action | `cmspro.vbank.bank.application.approved` | 触发，后台审批通过后广播新生成的机构对象 | `Controllers/Admin/BankController.php` |
| 26e | 自定义 Action | `cmspro.vbank.bank.application.rejected` | 触发，后台驳回申请后广播申请对象 | `Controllers/Admin/BankController.php` |

所有 `registerFilter` / `registerAction` 均传入第 4 个参数 `cmspro.vbank`，保证应用禁用或卸载时可被批量摘除。控制器通过 `Controller::hook()` 触发 Action，钩子异常被吞掉，不影响主业务。

---

## 六、配置系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 27 | 默认配置兜底 | `Config/vbank.php` 通过 `mergeConfigFrom()` 合并到 `apps.cmspro.vbank` | `ServiceProvider::register()` |
| 28 | 配置组 | `basic`（基础参数，15 项）与 `rates`（利率费率，9 项）两组，共 24 项 | `manifest.json → config_groups` |
| 29 | 三向同步 | manifest 有/DB 无则写入；有/有则只同步结构并**保留用户 value**；manifest 无/DB 有则删除残留 | `Install::seedDefaultConfigs()` |
| 30 | 读取优先级 | `config_items.value` > `Config/vbank.php` 默认值；数据库不可用时自动回退 | `SettingsService::get()` |
| 31 | 写入约束 | 只更新 `value`，白名单外键直接忽略，并写审计日志 | `SettingsService::save()` |
| 31a | 中文表单名称（v1.1.1） | 设置页 label 与提示取自 `config_items.name` / `.tips`（manifest 中文 title 同步），由 `SettingsService::meta()` 一次查询提供；记录缺失回退配置键 | `SettingsService::meta()`、`SettingController::show()`、`Views/Admin/settings/index.blade.php` |

24 个配置项：`ledger_mode`、`points_type_id`、`currency_type_id`、`base_currency`、`interest_day_base`、`bank_capital`、`insurance_limit`、`single_limit`、`daily_limit`、`aml_threshold`、`allow_negative_rate`、`batch_enabled`、`bank_apply_enabled`、`bank_min_capital`、`bank_max_per_user`、`demand_annual_rate`、`time_3m_rate`、`time_6m_rate`、`time_12m_rate`、`loan_annual_rate`、`penalty_annual_rate`、`transfer_fee_rate`、`card_annual_fee`、`credit_apr`。

v1.1.0 新增 3 项开设银行参数：`bank_apply_enabled`（是否开放用户申请，默认 1）、`bank_min_capital`（最低申报注册资本，默认 100000000 分 = 100 万元）、`bank_max_per_user`（每人可拥有的未注销机构数，默认 3）。三者与 `SettingsService::ALLOWED_KEYS`、`Config/vbank.php`、manifest 严格一一对应，并由 `test_settings_endpoint_drops_keys_outside_whitelist` 比对回归。

### 6.1 资金底座可切换

| 模式 | 驱动 | 钱包落在哪套账 | 依赖 |
|------|------|---------------|------|
| `internal`（默认） | `InternalWalletDriver` | 应用自有 `wallets` 表，行级锁保护 | 无 |
| `points` | `PointsWalletDriver` | Points 积分钱包，1 积分 = 1 分 | 可选应用 `points` |
| `finance` | `FinanceWalletDriver` | Finance 多币种账户，元⇄分按 100 换算 | 可选应用 `finance` |

后台「系统设置 → 资金底座」调用 `WalletService::availableModes()` 预检、`switchMode()` 切换；依赖不可用时明确拒绝，不做静默降级。业务层只依赖 `WalletService` 门面，切换底座无需改动任何业务代码。

---

## 七、权限系统

`manifest.json → permissions` 声明 12 个权限：

| 权限码 | 名称 |
|--------|------|
| `cmspro.vbank.dashboard.view` | 银行总览查看 |
| `cmspro.vbank.customer.manage` | 客户与 KYC 管理 |
| `cmspro.vbank.account.manage` | 账户与存款管理 |
| `cmspro.vbank.transaction.manage` | 交易结算管理 |
| `cmspro.vbank.card.manage` | 银行卡管理 |
| `cmspro.vbank.loan.manage` | 信贷管理 |
| `cmspro.vbank.market.manage` | 财富外汇与票据管理 |
| `cmspro.vbank.risk.manage` | 风控审计管理 |
| `cmspro.vbank.report.view` | 财务报表查看 |
| `cmspro.vbank.batch.run` | 日终批处理执行 |
| `cmspro.vbank.setting.manage` | 银行参数设置 |
| `cmspro.vbank.bank.manage` | 银行机构与开设审批管理（v1.1.0 新增） |

- 后台页面由 `permission:admin` 统一鉴权；后台 API 由上表 12 个权限码经 `EnsureVbankPermission` 中间件兜底校验。
- 后台视图在 `</style>` 之后引入 `@include('admin.partials.permission-script')`，工具栏按钮带 `data-permission`，由 `hidePermButtons()` 控制显隐；危险操作追加 `layer.confirm` 二次确认。
- 待办注入使用的 `permission_code` 与上表 code 一致（`cmspro.vbank.risk.manage`、`cmspro.vbank.batch.run`、`cmspro.vbank.bank.manage`）。
- 用户中心不依赖后台权限码，改为按 `user_id → customer_id → account_id` 强制归属校验。

---

## 八、用户扩展字段

本应用**未使用**框架的用户扩展字段机制，因此 `manifest.json` 中不含 `user_fields` 声明。

原因：银行客户信息（实名、证件、KYC 状态、风险等级、黑名单）属于强一致性的业务主体数据，且需要参与交易风控与审计，故由应用自有 `app_cmspro_vbank_customers` 表独立管理，与系统 `users` 表通过 `user_id` 一对一关联。这样既保持应用数据隔离，也避免扩展字段在应用卸载后残留。

---

## 九、安装 / 卸载 / 升级

| 阶段 | 动作 | 实现位置 |
|------|------|---------|
| `install()` | 迁移兜底 → 配置三向同步 → 种子数据 → 实收资本注入 | `Install.php` |
| `upgrade()` | 增量迁移补执行 → 配置三向同步（不覆盖用户 value）→ 幂等种子数据 | `Install.php` |
| `uninstall()` | 清理配置项与配置组 → 逆序回滚迁移删表 → 清缓存 | `Install.php` |

种子数据（全部 `firstOrCreate` / `updateOrCreate`，重复执行幂等）：

- 12 个会计科目 + 一次性实收资本注入（`capitalize()` 有余额则跳过）。
- v1.1.0 起幂等生成 `OFFICIAL` 内置官方银行机构（`BankInstitutionService::ensureOfficialBank()`），保证全新安装与升级都有一家营业中的机构。
- 5 个币种（CNY 本位币、USD、EUR、HKD、JPY）与 CNY/USD、USD/CNY 当日牌价。
- 5 个存款产品、3 个贷款产品、2 个理财产品、当日基准利率。

---

## 十、视图规范

| # | 特性 | 实现位置 |
|---|------|---------|
| 32 | 后台/用户端页面均为独立完整 HTML（`<!DOCTYPE html>` / `<head>` / `<body>`），不继承 `layouts.user` | `Views/Admin/*`、`Views/User/*` |
| 33 | 后台引入公共 CSS/JS 与 `@include('admin.partials.permission-script')` | `Views/Admin/*` 第 5～12 行 |
| 34 | 所有 AJAX 请求带 `X-CSRF-TOKEN`，401 统一跳转登录页 | `Views/Admin/*`、`Views/User/*` |
| 35 | Layui `table.render` 使用完整 `page` 配置（`layout/groups/limit/limits`）与 `parseData` 适配统一响应 | `Views/*/index.blade.php` |
| 36 | Layui 模板语法置于 `@verbatim` 块内，避免与 Blade 冲突 | `Views/*/index.blade.php` |
| 37 | 前台门户使用轻量自定义 HTML + `fetch()`，无框架依赖 | `Views/Home/*` |

---

## 十一、菜单系统

| 声明 | 内容 | 实现位置 |
|------|------|---------|
| `menus` | 后台父菜单「虚拟银行」+ 14 个子菜单（原 12 项 + 银行机构、开设审批） | `manifest.json → menus` |
| `user_menus` | 用户中心父菜单「我的银行」+ 7 个子菜单（原 6 项 + 开设银行） | `manifest.json → user_menus` |
| `home_menus` | 银行首页、利率汇率、产品一览 | `manifest.json → home_menus` |
| `home_routes` | `/cmspro/vbank`、`/cmspro/vbank/rates`、`/cmspro/vbank/products`，与 `Routes/home.php` 完全一致 | `manifest.json → home_routes` |
| `dependencies` | `app_ids: []`；`optional_app_ids: ["points","finance"]` | `manifest.json → dependencies` |

---

## 十二、业务模块地图

| 域 | 能力 | 主要实现 |
|----|------|---------|
| 客户与 KYC | 开户、实名审核、冻结/注销、黑名单、风险等级 | `CustomerService` |
| 账户与存款 | 活期账户、钱包⇄活期、定期开立/提前支取/到期、利率产品 | `AccountService` |
| 复式总账 | 借贷平衡校验、红字冲正、科目余额、试算平衡 | `LedgerService` |
| 计息引擎 | 每日基准利率、逐日计提、月末只取整一次、封禁不计息、年结清退 | `InterestService` |
| 支付结算 | 行内转账、跨行汇款与手续费、清算批次、整笔冲正 | `TransferService` |
| 银行卡 | 借记卡、信用卡授信、账单、最低还款、分期、透支利息 | `CardService` |
| 信贷 | 产品、申请、审批、放款、四种还款计划、还款冲抵、逾期、核销 | `LoanService` |
| 理财 | 产品、净值、申购、持仓、赎回 | `WealthService` |
| 外汇 | 币种、牌价、结售汇、跨境汇款 | `FxService` |
| 票据与贸易融资 | 票据登记、背书/承兑/作废、贴现、兑付 | `TradeService` |
| 风控合规 | 单笔/单日限额、AML 大额事件、审计日志 | `RiskService` |
| 财务报表 | 资产负债表（含科目余额明细表）、损益表（含收支占比条）、监管指标（含参考线与阈值着色）、报表快照；双列网格布局，金额按亿元/万元/元自适应 | `ReportService`、`Views/Admin/reports/index.blade.php` |
| 日终批处理 | 日切、月结、年结、清退、提款队列补付、存款保障基金一次性处置 | `BatchService` |
| 银行机构与开设（v1.1.0） | 官方直开、用户申请、后台审批/驳回、撤销、状态机、所有者资料维护、公开名录、待审待办 | `BankInstitutionService`、`Controllers/{Admin,User}/BankController.php` |

**机构层边界**：所有机构共用同一套复式总账与资金底座；机构注册资本是准入登记信息，不进入总账；客户与账户仍按 `user_id → customer_id` 归属，未按 `bank_id` 分账。如需独立资金池/独立科目余额，扩展路径见《扩展指南》「已知边界」。

---

## 十三、测试与验收

| 项目 | 结果 |
|------|------|
| 测试命令 | `php artisan test app/Apps/CmsproVbank/Tests`（使用项目 `phpunit.xml` 的 sqlite `:memory:`） |
| 测试规模 | 17 个测试文件（含 1 个基类）、140 个用例、1361 个断言，全部通过 |
| 框架全量回归 | `php artisan test`：341 个用例、1052 个断言，全部通过 |
| 回归重点 | `SecurityRegressionTest` 17 例：F61/F62 普通表单写接口非 3xx、F50 权限码与 manifest 比对、S8 白名单与 manifest 配置组比对、F52 四类验证、F41 卸载可逆、增量迁移幂等 |
| 新增覆盖 | `BankInstitutionTest` 20 例：官方直开、用户申请、准入规则、撤销、审批通过/驳回、状态机、归属隔离、权限兜底、公开名录、页面渲染、钩子待办、SQL 交付物、普通 `post()` 422；`SettingsLabelTest` 3 例：设置项中文名称、manifest 一致性、缺失兜底与视图回归 |
| 覆盖范围 | 安装/种子/幂等、金额与银行家舍入、复式总账与冲正、开户存取与风控、提款队列、计息、定期、转账、资金底座、批处理、报表、三终端路由与鉴权、银行卡/信贷/理财/外汇/票据、银行机构与开设审批 |
| PHP 语法 | 142 个 PHP 文件 `php -l` 全部通过 |
| 框架改动 | 0（全部改动位于 `app/Apps/CmsproVbank/`） |

---

## 十四、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-08 | 初始版本：三终端全覆盖、32 张表、22 个服务、完整银行业务闭环与应用级测试 |
| 1.0.1 | 2026-11-09 | 验收整改：后台 API 强制 JSON 与业务域权限中间件、设置白名单、三终端视图规范与交互整改、批处理改 chunkById、三张表补 status 基础字段（含增量迁移与 SQL 升级/回滚脚本）、补充 17 个回归用例 |
| 1.1.0 | 2026-11-10 | 新增「开设银行」：2 张机构层表与模型、官方直开 + 用户申请审批闭环、机构状态机与所有者资料、公开银行名录、3 个后台参数、新权限码与三终端菜单/页面/API、审计与钩子待办、增量迁移与 SQL 升级/回滚脚本、20 个新测试用例 |
| 1.1.1 | 2026-11-10 | 设置页表单项改为显示 manifest 中文名称与提示 |
| 1.1.2 | 2026-11-10 | 财务报表页改双列可视化布局（统计卡 + 明细表 + 进度条），金额自适应亿元/万元/元 |
| 1.1.3 | 2026-11-10 | 「资金底座」改为表单内下拉框；修复 disabled 选项导致提交丢失 |
| 1.1.4 | 2026-11-10 | 「积分类型」「资金类型」改为动态下拉框（选项取自 Points / Finance 真实数据） |
| 1.1.5 | 2026-11-10 | 开设申请列表「申请人」列显示用户名，悬停显示昵称 |
| 1.1.6 | 2026-11-10 | 「我的账户」新增行内操作列（存入/取出/开立定期/提前支取），移除顶部工具栏 |
| 1.1.7 | 2026-11-10 | 「我的账户」双击行查看账号详情（新增详情接口，含归属校验） |
| 1.1.8 | 2026-11-10 | 账户新增 `bank_id` 所属银行归属；列表新增「所属银行」列，类型列改中文 |
| 1.1.9 | 2026-11-10 | 「我的账户」操作列新增「转账」，收款行代码留空即行内转账（免手续费） |
| 1.1.10 | 2026-11-10 | 卡片列表类型改中文，状态改用卡片语义映射 |
| 1.1.11 | 2026-11-10 | 卡片列表新增操作列（消费/账单），账单接口支持按 card_id 筛选 |
| 1.1.12 | 2026-11-10 | 贷款列表新增操作列（还款/还款计划）；五级分类改为中文；贷款状态映射改用表注释语义 |
| 1.1.14 | 2026-11-10 | 银行经营与开户归属 + 后台银行操作列：用户端银行卡片新增「经营面板」（本行客户/账户/存贷/交易统计）；开户可指定营业中银行（账户归属打通）；后台银行列表新增操作列（详情/状态/资料）并新增管理员维护资料接口 |
| 1.1.13 | 2026-11-10 | 理财产品列表新增操作列（申购/持仓）；持仓接口支持按 product_id 筛选（须与 customer_id 同时生效） |
