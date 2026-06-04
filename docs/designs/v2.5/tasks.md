# Tasks - v2.5

## task-01 · 增加夹具客户端配置与鉴权上下文
- 状态: done
- 依赖: 无
- 文件范围:
  - config/params.php
  - common/services/infosec/InfosecDnsApiAuthService.php
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能移除或破坏现有单 client 环境变量 `ICP_PLATFORM_INFOSEC_API_CLIENT_APP_KEY`、`ICP_PLATFORM_INFOSEC_API_CLIENT_SECRET`、`ICP_PLATFORM_INFOSEC_API_CLIENT_MERCHANT_ID`、`ICP_PLATFORM_INFOSEC_API_CLIENT_STATUS`。
  - 必须保证 `allow_fixture_state_fields` 只作为鉴权上下文能力标记，不参与签名 base string、nonce 校验或商户 ID 来源判断。
  - 不能在配置文件提交任何真实 app key、secret 或生产商户信息。
- 任务目的: 满足设计中多测试商户 client 配置和受保护夹具状态字段鉴权的目标。
- 实现入口: common/services/infosec/InfosecDnsApiAuthService.php:15, common/services/infosec/InfosecDnsApiAuthService.php:64, common/services/infosec/InfosecDnsApiAuthService.php:175, config/params.php:21, config/params.php:56
- 期望行为: `params.php` 兼容单 client 配置并可从 `ICP_PLATFORM_INFOSEC_API_CLIENTS_JSON` 合并多个 client；鉴权成功返回 `allow_fixture_state_fields` 布尔值，且仅当 client 配置开启该字段时为 true；新增 `infosecDnsFixture` 配置段用于 console 发送。
- 范围边界:
  - 必须: 新增配置键至少包含 `infosecDnsFixture.baseUrl`、`receivePath`、`timeout`、`batchLimit`、`clients`，并保留 `infosecApi.clients` 当前结构。
  - 不能: 不能修改 `InfosecDnsApiAuthService::baseString()` 的 METHOD/path/timestamp/nonce/body-sha256 语义。
  - 不做: 不实现 console 造数命令和 HTTP 请求发送逻辑。
- 验收标准:
  1. `php -l config/params.php && php -l common/services/infosec/InfosecDnsApiAuthService.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -n "ICP_PLATFORM_INFOSEC_API_CLIENTS_JSON\\|infosecDnsFixture\\|allow_fixture_state_fields" config/params.php common/services/infosec/InfosecDnsApiAuthService.php` → 能命中新 JSON 配置、夹具配置段和鉴权上下文字段
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出静态检查通过信息且无 stderr

## task-02 · 支持授权夹具状态字段解析与保存
- 状态: done
- 依赖: task-01
- 文件范围:
  - common/services/infosec/InfosecDnsPayloadService.php
  - common/services/infosec/InfosecDnsReceiveService.php
  - common/services/infosec/InfosecDnsStatus.php
  - common/models/infosec/InfosecDns.php
  - tests/infosec/InfosecDnsPayloadSmoke.php
- 关键约束:
  - 不能让默认生产接收模式保存 `is_export`、`filter_status`、`status`。
  - 必须使用 `InfosecDnsStatus::exportStatusOptions()`、`filterStatusOptions()`、`statusOptions()` 校验状态枚举，非法值返回 `PARAM_INVALID`。
  - 不能改变同商户 `third_id` 重复时返回 `DUPLICATE` 且不更新已有记录的幂等语义。
- 任务目的: 满足 PRD 中测试数据可预置导出状态、业务状态和处理状态，同时生产调用方默认不可写这些字段的目标。
- 实现入口: common/services/infosec/InfosecDnsPayloadService.php:68, common/services/infosec/InfosecDnsPayloadService.php:99, common/services/infosec/InfosecDnsReceiveService.php:70, common/services/infosec/InfosecDnsReceiveService.php:84, common/services/infosec/InfosecDnsReceiveService.php:156
- 期望行为: payload 服务在显式 fixture mode 下解析 `is_export`、`filter_status`、`status`，默认模式忽略这些字段；receive 服务根据 auth context 决定是否启用 fixture mode 和状态保存白名单，未授权 client 只能保存普通字段。
- 范围边界:
  - 必须: 普通字段白名单和夹具状态字段白名单分离，`receiveWithAuth()` 从 auth context 判断是否允许夹具状态字段。
  - 不能: 不能使用 `setAttributes($data, null)` 或其它无限制批量赋值。
  - 不做: 不新增数据集、HTTP client 或 console 命令。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsPayloadService.php && php -l common/services/infosec/InfosecDnsReceiveService.php && php -l tests/infosec/InfosecDnsPayloadSmoke.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -n "fixture\\|is_export\\|filter_status\\|statusOptions\\|filterStatusOptions\\|exportStatusOptions" common/services/infosec/InfosecDnsPayloadService.php common/services/infosec/InfosecDnsReceiveService.php tests/infosec/InfosecDnsPayloadSmoke.php` → 能命中 fixture mode、状态字段和枚举校验
  3. `php tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 smoke passed 且覆盖默认忽略、授权解析和非法枚举失败

## task-03 · 新建固定覆盖矩阵数据集服务
- 状态: done
- 依赖: task-02
- 文件范围:
  - common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php (新建)
  - common/services/infosec/InfosecDnsStatus.php
  - common/services/infosec/InfosecDnsQueryService.php
  - common/models/infosec/InfosecDns.php
  - tests/infosec/InfosecDnsFixtureSmoke.php (新建)
- 关键约束:
  - 不能生成随机 `third_id`、随机批次或依赖当前数据库已有数据。
  - 必须保证每条样例同商户内 `third_id` 唯一，商户 A 使用固定区间如 `25000001` 起，商户 B 使用固定区间如 `25010001` 起。
  - 不能让 `purpose` 进入接收 payload 的业务字段。
- 任务目的: 满足 PRD 中多商户、运营商、省市、批次、IP、端口、域名、状态和日期窗口覆盖的基础测试数据目标。
- 实现入口: 新建；参考 common/services/infosec/InfosecDnsStatus.php:17, common/services/infosec/InfosecDnsStatus.php:29, common/services/infosec/InfosecDnsQueryService.php:68, common/models/infosec/InfosecDns.php:48
- 期望行为: 数据集服务返回确定性的 base profile，包含两个商户、多运营商、多省市、普通批次和空批次、IPv4/IPv6/未知 IP、空端口/单端口/多端口、单域名/多域名/无域名/无协议域名/http/https/危险协议/无效 URL、导出状态、业务状态、处理状态、默认日期窗口内外样例，并为每条样例保留验证目的。
- 范围边界:
  - 必须: 提供按 profile 获取样例、按商户分组、生成覆盖矩阵摘要和去除 `purpose` 后 payload 的公开方法。
  - 不能: 不能直接查询或写入 `infosec_dns` 表。
  - 不做: 不发送 HTTP 请求，不实现命令行参数解析。
- 验收标准:
  1. `php -l common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php && php -l tests/infosec/InfosecDnsFixtureSmoke.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "25000001\\|25010001\\|V25-LC\\|purpose\\|javascript:\\|file://" common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php` → 能命中固定 ID 区间、批次前缀、目的说明和危险协议样例
  3. `php tests/infosec/InfosecDnsFixtureSmoke.php` → 输出 fixture smoke passed 且覆盖商户数、矩阵摘要、日期窗口、third_id 唯一性

## task-04 · 封装夹具 HTTP 发送与结果报告服务
- 状态: done
- 依赖: task-01, task-03
- 文件范围:
  - common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php (新建)
  - common/services/infosec/fixture/InfosecDnsFixtureReportService.php (新建)
  - common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php
  - common/services/infosec/InfosecDnsApiAuthService.php
  - tests/infosec/InfosecDnsFixtureSmoke.php
- 关键约束:
  - 不能复用固定 nonce；每次请求必须生成新 nonce，避免被重放保护拒绝。
  - 必须使用与 `InfosecDnsApiAuthService::baseString()` 一致的 METHOD、路径、timestamp、nonce、raw body sha256、HMAC-SHA256 签名语义。
  - 不能把 app secret、签名或完整敏感 header 输出到报告明细。
- 任务目的: 满足设计中 console 通过 HTTP POST 真实接收链路造数，并汇总成功、重复和失败明细的目标。
- 实现入口: 新建；参考 common/services/infosec/InfosecDnsApiAuthService.php:73
- 期望行为: HTTP client 可按配置 baseUrl、receivePath、timeout、client app key/secret 发起 POST 并解析 JSON 响应；report 服务汇总请求批次、商户影响条数、OK、DUPLICATE、失败项、返回 ID、覆盖矩阵命中和失败 index/third_id/code/message。
- 范围边界:
  - 必须: 支持 `/api/infosec/received` 和 `/api/icp/infosec/received` 路径，HTTP/JSON/签名错误归类为可报告失败项。
  - 不能: 不能绕过 HTTP 直接调用 `InfosecDnsReceiveService` 或 ActiveRecord 保存。
  - 不做: 不实现 Yii console controller 的 action 输出。
- 验收标准:
  1. `php -l common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php && php -l common/services/infosec/fixture/InfosecDnsFixtureReportService.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "hash_hmac\\|sha256\\|X-App-Key\\|X-Timestamp\\|X-Nonce\\|X-Sign\\|DUPLICATE" common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php common/services/infosec/fixture/InfosecDnsFixtureReportService.php` → 能命中签名头、HMAC 和重复项汇总
  3. `php tests/infosec/InfosecDnsFixtureSmoke.php` → 输出 fixture smoke passed 且覆盖签名 base string 和报告聚合

## task-05 · 新建 infosec-dns-fixture console 命令
- 状态: done
- 依赖: task-03, task-04
- 文件范围:
  - commands/InfosecDnsFixtureController.php (新建)
  - commands/HelloController.php
  - common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php
  - common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php
  - common/services/infosec/fixture/InfosecDnsFixtureReportService.php
- 关键约束:
  - 不能在 `preview`、`send`、`duplicate` 或 `cleanup-plan` 中直接写 `infosec_dns` 表。
  - 必须让 `cleanup-plan` 只输出条件和 SQL 建议，不默认执行删除。
  - 不能在 `preview` 输出 secret、签名或其它敏感配置值。
- 任务目的: 满足 PRD 中运维或测试人员可通过 Yii console 预览、发送、重放重复样例和获取清理建议的目标。
- 实现入口: commands/HelloController.php:8；commands/InfosecDnsFixtureController.php 新建
- 期望行为: `php yii infosec-dns-fixture/preview --profile=base` 输出商户、批次、状态、地域、域名和验证目的摘要；`send` 按商户与批次切分为不超过接收上限的请求并汇总 OK/DUPLICATE/失败项；`duplicate` 只重放少量固定 third_id 样例；`cleanup-plan` 输出按测试商户、third_id 区间和 `V25-LC-*` 批次前缀匹配的清理 SQL 建议。
- 范围边界:
  - 必须: 命令退出码 `0` 表示全部成功或全部预期重复，参数错误、鉴权错误、HTTP 错误或非预期失败返回非 0。
  - 不能: 不能依赖 `cms_v2` 运行时服务、表结构或配置。
  - 不做: 不实现真实删除型清理命令。
- 验收标准:
  1. `php -l commands/InfosecDnsFixtureController.php` → 输出 `No syntax errors detected`
  2. `grep -n "actionPreview\\|actionSend\\|actionDuplicate\\|actionCleanupPlan\\|cleanup-plan\\|ExitCode" commands/InfosecDnsFixtureController.php` → 能命中四个 action 和退出码处理
  3. `php yii help infosec-dns-fixture` → 能列出 `preview`、`send`、`duplicate`、`cleanup-plan` 子命令

## task-06 · 扩充 payload 与静态 smoke 覆盖
- 状态: done
- 依赖: task-02, task-05
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - common/services/infosec/InfosecDnsPayloadService.php
  - common/services/infosec/InfosecDnsReceiveService.php
  - commands/InfosecDnsFixtureController.php
- 关键约束:
  - 不能只检查 grep 命中而不覆盖默认模式忽略状态字段和 fixture mode 授权解析。
  - 必须覆盖非法 `is_export`、`filter_status`、`status` 枚举返回 `PARAM_INVALID`。
  - 不能要求真实数据库或真实 HTTP 服务才能跑 smoke。
- 任务目的: 为夹具状态字段受控解析、保存白名单和 console 命令结构提供轻量可重复验证。
- 实现入口: tests/infosec/InfosecDnsPayloadSmoke.php:67, tests/infosec/InfosecDnsPayloadSmoke.php:120, tests/infosec/InfosecDnsStaticCheck.php:301, tests/infosec/InfosecDnsStaticCheck.php:334, tests/infosec/InfosecDnsStaticCheck.php:494
- 期望行为: payload smoke 能证明默认 normalize 不产生状态字段、fixture normalize 可产生状态字段、非法状态枚举失败、receive 保存白名单默认排除状态字段且授权时包含状态字段；静态检查覆盖多 client 配置、夹具配置、fixture 服务和 console action。
- 范围边界:
  - 必须: 测试可在 `Yii::$app = null` 或无数据库连接情况下完成关键逻辑校验。
  - 不能: 不能把测试改成依赖外部 HTTP endpoint。
  - 不做: 不验证后台页面交互或真实导出文件下载。
- 验收标准:
  1. `php tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 payload/auth/idempotency/audit-helper smoke passed 且新增状态字段断言通过
  2. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出静态检查通过信息且无 stderr
  3. `grep -n "allow_fixture_state_fields\\|infosecDnsFixture\\|InfosecDnsFixtureController\\|fixture mode" tests/infosec/InfosecDnsPayloadSmoke.php tests/infosec/InfosecDnsStaticCheck.php` → 能命中新覆盖点

## task-07 · 增加夹具矩阵与命令切批 smoke
- 状态: done
- 依赖: task-03, task-04, task-05
- 文件范围:
  - tests/infosec/InfosecDnsFixtureSmoke.php
  - common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php
  - common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php
  - common/services/infosec/fixture/InfosecDnsFixtureReportService.php
  - commands/InfosecDnsFixtureController.php
- 关键约束:
  - 不能依赖真实 `/api/infosec/received` 服务可用才能通过 smoke。
  - 必须校验命令切批数量不超过 `receiveBatchLimit` 或 fixture 配置 batchLimit。
  - 不能遗漏空批次、危险协议、无域名、默认日期窗口外样例的覆盖断言。
- 任务目的: 为 PRD 中测试数据覆盖矩阵、重复执行策略和批量上限提供机械验证。
- 实现入口: tests/infosec/InfosecDnsFixtureSmoke.php 新建；参考 common/services/infosec/InfosecDnsPayloadService.php:387, common/services/infosec/InfosecDnsQueryService.php:68
- 期望行为: fixture smoke 校验基础数据集覆盖矩阵、每商户 third_id 唯一、默认日期窗口内外样例、payload 不含 `purpose`、切批不超过限制、duplicate 样例属于固定数据集、报告服务可汇总 OK/DUPLICATE/PARTIAL_FAILED。
- 范围边界:
  - 必须: 使用服务内部纯函数或 mock/fake 响应测试 HTTP/report 行为。
  - 不能: 不能在测试中写业务表或执行清理 SQL。
  - 不做: 不进行浏览器页面验证。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsFixtureSmoke.php && php tests/infosec/InfosecDnsFixtureSmoke.php` → 语法检查通过并输出 fixture smoke passed
  2. `grep -n "merchant\\|third_id\\|batchLimit\\|default date\\|DUPLICATE\\|PARTIAL_FAILED" tests/infosec/InfosecDnsFixtureSmoke.php` → 能命中矩阵、切批和报告断言
  3. `php tests/infosec/InfosecDnsPayloadSmoke.php && php tests/infosec/InfosecDnsStaticCheck.php` → 两个既有 smoke 均通过

## task-08 · 补充 v2.5 使用文档
- 状态: done
- 依赖: task-05, task-06, task-07
- 文件范围:
  - docs/designs/v2.5/README.md
  - docs/designs/v2.5/tasks.md
  - config/params.php
  - commands/InfosecDnsFixtureController.php
- 关键约束:
  - 不能把真实 app key、secret、baseUrl 或商户信息写入文档。
  - 必须明确重复执行只返回 `DUPLICATE`，不会重置已导出或已处理记录。
  - 不能描述 `cleanup-plan` 为可自动删除数据的命令。
- 任务目的: 满足设计中测试数据命令示例、必要环境变量、重复执行语义和清理建议可维护记录的目标。
- 实现入口: docs/designs/v2.5/README.md:1, config/params.php:56, commands/InfosecDnsFixtureController.php 新建
- 期望行为: README 说明 `preview`、`send`、`duplicate`、`cleanup-plan` 用法，列出必需环境变量和 JSON client 配置示例，解释 client 授权、重复执行语义、状态字段保护、清理 SQL 建议和基础数据集覆盖目的。
- 范围边界:
  - 必须: 文档示例使用占位符 secret 和测试商户 ID，并提示生产环境不应配置 `allow_fixture_state_fields=true`。
  - 不能: 不能要求引入 `cms_v2` 或直接写表造数。
  - 不做: 不编写对后台页面筛选和导出的人工测试报告。
- 验收标准:
  1. `grep -n "infosec-dns-fixture/preview\\|infosec-dns-fixture/send\\|infosec-dns-fixture/duplicate\\|infosec-dns-fixture/cleanup-plan" docs/designs/v2.5/README.md` → 能命中四个命令示例
  2. `grep -n "ICP_PLATFORM_INFOSEC_API_CLIENTS_JSON\\|allow_fixture_state_fields\\|DUPLICATE\\|cleanup-plan" docs/designs/v2.5/README.md` → 能命中配置、授权、重复语义和清理说明
  3. `grep -n "总数：8" docs/designs/v2.5/README.md` → README 任务总数更新为 8

## task-09 · 新增独立商户凭证表并改造信安 API 鉴权
- 状态: done
- 依赖: task-01, task-06, task-08
- 文件范围:
  - migrations/m260604_000900_create_infosec_api_merchant_table.php (新建)
  - common/models/infosec/InfosecApiMerchant.php (新建)
  - common/services/infosec/InfosecDnsApiAuthService.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - docs/designs/v2.5/README.md
- 关键约束:
  - 不能继续把服务端接收鉴权的可信凭证只绑定到 `params['infosecApi']['clients']` 环境配置。
  - 不能引入旧系统商户表依赖，不能把商户信息混入 staff/RBAC 表。
  - 不能让请求体里的 `merchant_id` 成为可信来源，`merchant_id` 必须来自启用的商户凭证记录。
  - 不能提交真实生产 app key、secret、baseUrl 或商户信息。
  - 不能改动与本 bug 无关的模块。
- 任务目的: 修复 bugfix-01 描述的问题
- 原始描述: 当前 `/api/infosec/received` 的商户鉴权凭证只来自 `params['infosecApi']['clients']` 环境配置，导致商户信息、app key、secret、状态和夹具授权没有独立业务表维护；这会让 API 设计不可维护，也无法由商户资料提供登录凭证。期望新增独立商户信息/凭证表，至少包含 `merchant_id`、商户名称、`app_key`、`secret`、状态、是否允许夹具状态字段、备注和时间字段；`InfosecDnsApiAuthService` 优先从商户表读取启用凭证，解析出可信 `merchant_id`；fixture console 的发送端 client 可以保留环境变量作为本地发送配置，但服务端接收鉴权必须支持从商户表读取。边界是不引入旧系统商户表依赖；不把商户信息混入 staff/RBAC 表；不让请求体里的 `merchant_id` 成为可信来源；不提交真实生产 secret。验收需提供建表迁移、模型、鉴权服务改造、smoke/静态检查覆盖，并给出可执行的商户测试数据 SQL。
- 实现入口: common/services/infosec/InfosecDnsApiAuthService.php:43, common/services/infosec/InfosecDnsApiAuthService.php:176；参考 migrations/m260529_000700_create_infosec_dns_table.php:1, common/models/infosec/InfosecDns.php:43, tests/infosec/InfosecDnsStaticCheck.php:339
- 期望行为: 服务端 API 鉴权根据 app key 优先查询独立信安 API 商户凭证表，只接受启用且配置完整的凭证记录，使用表内 secret 校验签名并把表内 `merchant_id` 和 `allow_fixture_state_fields` 写入 auth context；仅当表内不存在匹配记录时才兼容回退到环境配置 client。fixture console 的本地发送端仍可使用 `infosecDnsFixture.clients` 环境变量配置 app key/secret，但请求体中的 `merchant_id` 不参与可信商户判定。
- 范围边界:
  - 必须: 新增建表迁移和 ActiveRecord 模型，字段至少包含 `merchant_id`、商户名称、`app_key`、`secret`、状态、是否允许夹具状态字段、备注、创建时间和更新时间；为 `app_key` 增加唯一索引；README 给出占位符形式的可执行测试商户 SQL。
  - 不能: 不能改动与本 bug 无关的模块；不能改变 `InfosecDnsApiAuthService::baseString()` 的 METHOD/path/timestamp/nonce/body-sha256 签名语义；不能让 `allow_fixture_state_fields` 参与签名 base string 或 nonce 校验。
  - 不做: 不实现后台商户资料管理页面，不迁移或依赖旧系统商户表，不移除 fixture console 的本地发送配置。
- 验收标准:
  1. `php -l migrations/m260604_000900_create_infosec_api_merchant_table.php && php -l common/models/infosec/InfosecApiMerchant.php && php -l common/services/infosec/InfosecDnsApiAuthService.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 四个文件均输出 `No syntax errors detected`
  2. `grep -n "infosec_api_merchant\\|InfosecApiMerchant\\|allow_fixture_state_fields\\|app_key\\|merchant_id" migrations/m260604_000900_create_infosec_api_merchant_table.php common/models/infosec/InfosecApiMerchant.php common/services/infosec/InfosecDnsApiAuthService.php tests/infosec/InfosecDnsStaticCheck.php docs/designs/v2.5/README.md` → 能命中独立表、模型、鉴权上下文字段和测试 SQL 说明
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出静态检查通过信息且覆盖商户凭证表优先鉴权、环境配置回退、请求体 merchant_id 不可信和敏感 secret 不落库到文档示例
