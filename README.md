# 虚拟银行 应用文档

> 应用ID：`cmspro.vbank` | 文档版本：1.1.1 | 应用版本：1.1.1 | 依赖：PHP ≥ 8.3、CmsPro ≥ 5.0.0；可选：Points、Finance

- 官方地址：https://www.cmspro.cn/apps/cmspro.vbank
- 本应用基于 CMSPRO 运行，请先安装 [CMSPRO](https://www.cmspro.cn/help/2)

## 1. 应用概述

以「烧饼银行」规则为业务灵感、按现实银行完整功能闭环实现的 CMSPRO v5 应用。核心口径：**存款是银行负债，利息由银行自有资金支付；现金不足时提款进入队列按申请先后补付；存款保障基金有限保障且整个存续期只处置一次。**

全系统金额以「分」为最小单位存 `BIGINT`，利率为百分比数值，舍入统一采用银行家舍入（四舍六入、逢五取偶）；所有资金运动都登记借贷平衡的复式凭证。

### 1.1 业务模块

| 域 | 能力 |
|----|------|
| 客户与 KYC | 开户、实名审核、冻结/注销、黑名单、风险等级 |
| 账户与存款 | 钱包⇄活期、定期开立/提前支取/到期、利率产品、提款队列 |
| 复式总账 | 12 个会计科目、借贷平衡校验、红字冲正、试算平衡 |
| 计息引擎 | 每日基准利率、逐日计提、月末只取整一次、封禁不计息、年结清退 |
| 支付结算 | 行内转账、跨行汇款与手续费、清算批次、整笔冲正 |
| 银行卡 | 借记卡、信用卡授信、账单、最低还款、分期、透支利息 |
| 信贷 | 产品、申请、审批、放款、四种还款计划、还款冲抵、逾期与核销 |
| 理财 / 外汇 / 票据 | 产品净值与申赎、币种牌价与结售汇、票据背书/贴现/兑付 |
| 风控合规 | 单笔/单日限额、AML 大额事件、审计日志 |
| 财务报表 | 资产负债表、损益表、监管指标、报表快照 |
| 日终批处理 | 日切、月结、年结、清退、队列补付、存款保障基金一次性处置 |
| 银行机构与开设 | 官方后台直开、用户申请开设、后台审批通过/驳回、撤销、机构状态机、所有者资料维护、公开银行名录 |

### 1.2 资金底座可切换

后台「系统设置 → 资金底座」可在三种实现间切换，业务代码无需改动：

| 模式 | 钱包落点 | 依赖 |
|------|---------|------|
| `internal`（默认） | 应用自有 `wallets` 表（独立账本，行级锁） | 无 |
| `points` | Points 积分钱包，1 积分 = 1 分 | 可选应用 `points` |
| `finance` | Finance 多币种账户，元⇄分按 100 换算 | 可选应用 `finance` |

依赖不可用时切换会被明确拒绝，不会静默降级。

### 1.3 交付规模

| 项目 | 数量 |
|------|------|
| 数据库表 / Eloquent 模型 | 34 / 34（v1.1.0 新增机构表与申请表） |
| 迁移组 | 10（8 组建表 + 1 组补列 + 1 组机构层建表） |
| 服务类 | 23（含 3 个资金底座驱动、1 个契约与 1 个机构服务） |
| 控制器 / 公开方法 | 22 / 139 |
| Blade 页面 | 24（后台 14 + 用户中心 7 + 前台 3） |
| 路由组 | 6（三终端页面 + 三终端 API），共 138 条路由 |
| 权限码 / 配置项 | 12 / 24 |
| 后台 / 用户中心菜单 | 14 / 7 |
| 应用级测试 | 17 个文件（含 1 个基类）、140 个用例、1361 个断言，全部通过 |
| 框架全量回归 | 341 个用例、1052 个断言，全部通过 |
| 框架层改动 | 0 |

### 1.4 开设银行（v1.1.0）

系统从「单一官方银行」扩展为「多机构准入」模型，两条路径共用同一张机构表与同一套审批服务：

| 路径 | 入口 | 结果 |
|------|------|------|
| 官方直开 | 后台「虚拟银行 → 银行机构 → 官方开设银行」 | 立即生成 `bank_type=1` 官方银行，`owner_user_id=0`，状态可直接设为营业中 |
| 用户申请 | 用户中心「我的银行 → 开设银行」 | 生成待审申请；后台「开设审批」通过后事务内生成 `bank_type=2` 用户银行，申请人成为所有者 |

约束：机构代码 3~16 位大写字母/数字且全局唯一；银行全称唯一；最低申报注册资本、申请开关、每人可开设数量均由后台配置控制；同一用户只允许一条待审申请；仅待审申请可撤销或审批；驳回必须填写意见；已注销机构为终态。所有关键动作写入审计日志并触发自定义 Action 钩子。

**业务边界**：机构层负责准入、归属、生命周期与品牌展示，所有机构**共用同一套复式总账与资金底座**，`capital` 仅为登记信息、不进入总账。独立资金池 / 独立科目余额 / 按机构隔离报表属于后续扩展点，扩展路径见[扩展指南](doc/CmsPro-虚拟银行应用-扩展指南.md)。

## 2. 快速开始

```bash
# 在 CMSPRO 项目根目录执行
php artisan app:install cmspro.vbank
```

安装完成后：

1. 后台「虚拟银行 → 系统设置」确认资金底座、实收资本、限额与利率参数。
2. 前台游客访问 `/cmspro/vbank` 查看公开利率与产品。
3. 用户在「用户中心 → 我的银行」开户（带证件号即视为 KYC 通过），给钱包注入仿真资金后即可存入。
4. 后台「日终批处理」可手动触发日切 / 月结 / 年结 / 清退 / 队列补付 / 保障处置，每次执行留痕执行摘要。
5. 安装时自动生成 `OFFICIAL` 官方银行；管理员可在「银行机构」直开新银行，用户可在「用户中心 → 开设银行」提交申请，后台「开设审批」处理。

运行测试：

```bash
php artisan test app/Apps/CmsproVbank/Tests
```

## 3. 三终端入口

| 终端 | 页面前缀 | 数据接口前缀 | 认证 |
|------|---------|-------------|------|
| 后台管理端 | `/admin/cmspro/vbank` | `/api/admin/cmspro/vbank` | 页面 `auth:admin` + `permission:admin`；API 另挂 `EnsureVbankPermission` 与 `ForceJsonResponse` |
| 用户中心端 | `/user/cmspro/vbank` | `/api/user/cmspro/vbank` | `auth:web`，按当前用户隔离 |
| 前台展示端 | `/cmspro/vbank` | `/api/cmspro/vbank` | 游客可访问，公开接口限流 60/分钟 |

后台页面：总览、客户、账户、存款与利率、交易结算、银行卡、信贷、财富与外汇、风控审计、财务报表、日终批处理、系统设置、银行机构、开设审批。
用户中心页面：总览、账户、交易、卡片、贷款、财富市场、开设银行。
前台页面：银行首页（含银行机构名录）、利率汇率、产品一览。

## 4. 目录结构

```
CmsproVbank/
├── manifest.json                  # 应用声明（菜单/配置组/权限/路由/依赖）
├── ServiceProvider.php            # 服务提供者（三终端路由/视图/单例/钩子）
├── Install.php                    # 安装/卸载/升级（迁移兜底+配置三向同步+种子）
├── Hooks.php                      # 系统 Filter / Action 注册
├── Config/vbank.php               # 默认参数兜底（apps.cmspro.vbank）
├── Routes/                        # admin / admin_api / user / user_api / home / home_api
├── Controllers/                   # Controller 基类 + Admin/User/Home/HomeApi
├── Services/
│   ├── BankService.php            # 对外服务门面
│   ├── BankInstitutionService.php # 银行机构与开设申请（官方直开/审批/名录）
│   ├── Money.php                  # 金额、舍入、计息公式、单号工具
│   ├── LedgerService.php          # 复式总账内核
│   ├── WalletService.php          # 资金底座门面
│   ├── Contracts/WalletDriver.php # 资金底座契约
│   ├── Drivers/                   # Internal / Points / Finance 三种实现
│   └── ...                        # 客户、账户、计息、结算、卡片、信贷、财富、外汇、票据、风控、报表、批处理
├── Models/                        # 34 个 Eloquent 模型（含 Bank / BankApplication）
├── Migrations/                    # 10 组幂等迁移（8 组建表 + 1 组补列 + 1 组机构层建表）
├── Http/Middleware/               # ForceJsonResponse / EnsureVbankPermission
├── Views/                         # Admin / User / Home 共 24 个 Blade 页面
├── Tests/                         # Unit + Feature 应用级测试（含 BankInstitutionTest）
├── sql/
│   ├── migrations/V1_0_0__init_bank_schema.sql   # MySQL 全量建表基线（同步至 v1.1.0，34 张表）
│   ├── migrations/V1_0_1__add_status_columns.sql # v1.0.1 增量升级脚本
│   ├── migrations/V1_1_0__add_bank_institution_tables.sql # v1.1.0 增量升级脚本
│   ├── rollback/R1_0_0__drop_bank_schema.sql    # 全量回滚脚本（执行前必须备份）
│   ├── rollback/R1_0_1__drop_status_columns.sql # v1.0.1 增量回滚脚本
│   └── rollback/R1_1_0__drop_bank_institution_tables.sql # v1.1.0 增量回滚脚本
├── Assets/                        # 静态资源预留
├── Console/                       # 命令预留
└── doc/                           # 三类应用文档
```

## 5. 应用文档

| 文档 | 说明 |
|------|------|
| [CmsPro-虚拟银行应用-特性清单.md](doc/CmsPro-虚拟银行应用-特性清单.md) | 框架特性逐项对照实现位置、架构图、数据表、路由、钩子、配置、权限、菜单与视图规范 |
| [CmsPro-虚拟银行应用-使用指南.md](doc/CmsPro-虚拟银行应用-使用指南.md) | 安装、配置、三终端验证、核心业务流程、批处理、公开 API、测试、卸载与常见问题 |
| [CmsPro-虚拟银行应用-扩展指南.md](doc/CmsPro-虚拟银行应用-扩展指南.md) | Service 门面与方法签名、调用示例、钩子扩展点、金额工具、模型引用、自定义资金底座与注意事项 |

## 6. 质量与规范

- 应用代码全部位于 `app/Apps/CmsproVbank/`，框架层零改动；表前缀 `app_cmspro_vbank_`、配置 code 前缀 `app_cmspro_vbank_`、视图命名空间 `cmspro.vbank::`。
- 模型继承 `BaseModel`，`create_time` / `update_time` 统一序列化为 `Y-m-d H:i:s`。
- 迁移 `up()` 幂等、字段与表带中文 COMMENT，`ALTER TABLE ... COMMENT` 仅非 SQLite 执行，保证 `:memory:` SQLite 测试可跑。
- 数据库变更随代码交付 MySQL 升级与回滚脚本；回滚前必须备份。
- 测试使用项目根目录 `phpunit.xml`，不得用 `phpunit --no-configuration` 绕过配置。
- 142 个 PHP 文件 `php -l` 全部通过。
- 后台设置页表单名称与提示取自 `config_items.name` / `config_items.tips`（由 manifest 中文 `title` 三向同步），不在前端硬编码 key → 中文映射；数据库缺失时回退配置键本身。
- 后台 API 由 `EnsureVbankPermission` 按 12 个业务域权限码兜底校验，三组 API 统一挂 `ForceJsonResponse`（`validate()` 失败恒返回 422 JSON）。
- 机构层新增两张表不改动任何既有业务表；全新安装走基线 SQL，已安装库走 `V1_1_0` 增量迁移与 SQL 脚本，卸载/回滚均可逆。
- 设置接口只接收 `SettingsService::ALLOWED_KEYS` 白名单；用户端开户只接收身份资料字段，KYC/状态由服务层决定。
- 日终批处理、计息、逾期检查与净值重估全部使用 `chunkById` 分批，关键聚合走单次 SQL，避免 N+1。
- 三张流水表补齐 `status` 基础字段，配套增量迁移、MySQL 升级/回滚脚本与卸载可逆回归。

## 7. 版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-08 | 初始版本：三终端全覆盖、32 张表、22 个服务、完整银行业务闭环、SQL 脚本与应用级测试 |
| 1.0.1 | 2026-11-09 | 验收整改：后台 API 强制 JSON 与业务域权限中间件、设置白名单、三终端视图规范与交互整改、批处理改 chunkById、三张表补 status 基础字段（含增量迁移与 SQL 升级/回滚脚本）、补充 17 个回归用例 |
| 1.1.0 | 2026-11-10 | 新增「开设银行」：银行机构表 / 申请表、官方直开与用户申请审批闭环、机构状态机与所有者资料维护、公开银行名录、3 个后台参数、新权限码与三终端菜单/页面/API、审计与钩子待办、增量迁移与 SQL 升级/回滚脚本、20 个新测试用例 |
| 1.1.1 | 2026-11-10 | 修复后台「系统设置」表单项显示英文配置键的问题：新增 `SettingsService::meta()` 提供 manifest 中文名称与提示，设置页改为中文 label + 中文说明、加 HTML 转义与窄屏布局；新增 `SettingsLabelTest` 3 例回归 |
