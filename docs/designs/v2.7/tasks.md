# Tasks - v2.7

## task-01 · 规整全局与环境配置边界
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - config/params-local.php
  - config/console.php
  - environments/dev/config/params-local.php
  - environments/test/config/params-local.php
- 关键约束:
  - 不能在 config/params.php 中继续使用 getenv()、$envInt、$envBool、$envJsonArray 或 infosecApi.clients。
  - 不能提交真实生产地址、secret、appKey 或生产商户凭证。
  - 必须保留 Yii 现有 params-local.php 的 array_replace_recursive 合并机制。
- 任务目的: 对应 PRD/design 的配置文件职责规整目标，让全局默认值与部署环境运行配置分离。
- 实现入口: config/params.php:3; config/console.php:3; environments/dev/config/params-local.php:3; environments/test/config/params-local.php:3
- 期望行为: config/params.php 只保留安全可启动的稳定默认结构，wccOpenApi、infosecApi.receiveBatchLimit、infosecDns 和 infosecDnsFixture 由本地或环境 params-local.php 覆盖，console 夹具命令缺少本地夹具配置时仍能得到明确错误。
- 范围边界:
  - 必须: 在 dev/test params-local.php 中提供占位的 wccOpenApi、infosecApi.receiveBatchLimit、infosecDns、infosecDnsFixture 示例结构。
  - 不能: 不能把 infosecDnsFixture 或服务端可信 clients 留在 config/params.php。
  - 不做: 不改 config/db.php 中数据库环境变量读取方式。
- 验收标准:
  1. php -l config/params.php && php -l environments/dev/config/params-local.php && php -l environments/test/config/params-local.php -> 均输出 No syntax errors detected
  2. grep -n "getenv\\|infosecApi.*clients\\|infosecDnsFixture" config/params.php -> 无匹配
  3. php -r '$p=require "config/params.php"; if (!isset($p["auth"], $p["systemName"])) exit(1);' -> 退出码 0

## task-02 · 建立应用配置单一入口
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/config/AppConfig.php (新建)
  - common/services/menu/AppMenuService.php
  - common/services/auth/ApplicationAccessService.php
  - tests/menu/AppMenuServiceSmoke.php
  - tests/auth/ApplicationAccessSmoke.php
- 关键约束:
  - 不能让应用配置承担员工授权过滤，授权仍由 ApplicationAccessService、staffAuth 和 RBAC 逻辑处理。
  - 不能删除 AppMenuService::config()、groups()、modules()、moduleItems() 的现有菜单能力。
  - 必须兼容数字 app_id key 和配置内 app_id 两种历史形态。
- 任务目的: 对应应用与菜单配置维护入口统一目标，消除 Yii::$app->params['applications'] 作为长期业务配置来源。
- 实现入口: common/services/menu/AppMenuService.php:253; common/services/auth/ApplicationAccessService.php:107
- 期望行为: AppMenuService::applications() 从 AppConfig 标准化应用定义并保持单请求静态缓存，ApplicationAccessService 继续只消费标准化定义并执行员工状态、授权 app_id 和模块注册过滤。
- 范围边界:
  - 必须: AppConfig 暴露 ICP app_id=1 和 ISP app_id=2 的 app_id、module、label、brand、homeUrl、description。
  - 不能: 不能在视图或授权服务中新增直接读取 Yii::$app->params['applications'] 的散落入口。
  - 不做: 不迁移菜单 groups/modules 到数据库或远程配置。
- 验收标准:
  1. php -l common/config/AppConfig.php && php -l common/services/menu/AppMenuService.php -> 均输出 No syntax errors detected
  2. grep -n "params\\[['\"]applications['\"]\\]" common/services/menu/AppMenuService.php common/services/auth/ApplicationAccessService.php -> 无匹配
  3. php tests/menu/AppMenuServiceSmoke.php -> 输出 AppMenuService smoke passed.

## task-03 · 收敛公共路由与 URL 规则入口
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/config/PublicRouteConfig.php (新建)
  - common/config/UrlRules.php (新建)
  - common/components/GlobalLoginGuard.php
  - config/web.php
  - tests/auth/GlobalLoginGuardStaticCheck.php
- 关键约束:
  - 不能把 home/default/application 或 home/default/forbidden 加入匿名公共路由。
  - 不能改变现有 pretty URL、HTTP method 限制、兼容路径或路由目标。
  - 必须保留 JSON/API 未登录时 401 + UNAUTHENTICATED 响应结构。
- 任务目的: 对应公共路由与 URL 规则拆分目标，把公开页面、外部 API、JSON 公共入口和 URL rules 统一到明确配置入口。
- 实现入口: common/components/GlobalLoginGuard.php:13; common/components/GlobalLoginGuard.php:22; config/web.php:45; config/web.php:64
- 期望行为: GlobalLoginGuard 不再自带 jsonPublicRoutes 默认来源，web 配置从 PublicRouteConfig 注入公开路由和 JSON 路由，urlManager.rules 从 UrlRules 的 home/rbac、ICP 兼容、插件、API、默认模块分组组合得到。
- 范围边界:
  - 必须: 插件路由 icp/infosec-dns/plugin-task 和 icp/infosec-dns/plugin-result 仍作为 JSON 公共入口参与未登录 JSON 判断。
  - 不能: 不能让公共路由配置依赖模块控制器类。
  - 不做: 不新增或删除业务 URL，只做结构拆分。
- 验收标准:
  1. php -l common/config/PublicRouteConfig.php && php -l common/config/UrlRules.php && php -l config/web.php -> 均输出 No syntax errors detected
  2. php tests/auth/GlobalLoginGuardStaticCheck.php -> 输出 GlobalLoginGuard static check passed.
  3. grep -n "jsonPublicRoutes = \\[" common/components/GlobalLoginGuard.php -> 无匹配

## task-04 · 清理信安 API 服务端凭证回退
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/infosec/InfosecDnsApiAuthService.php
  - commands/InfosecDnsFixtureController.php
  - tests/infosec/InfosecDnsFixtureSmoke.php
  - tests/infosec/InfosecDnsPayloadSmoke.php
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能继续读取 Yii::$app->params['infosecApi']['clients'] 作为服务端可信鉴权来源。
  - 不能信任请求体 merchant_id 作为认证成功后的商户来源。
  - 必须保持签名时间窗口、nonce 防重放、base string、敏感日志过滤和错误码不变。
- 任务目的: 对应信安 API 凭证来源清理目标，服务端接收鉴权只信任 isp_merchant 表。
- 实现入口: common/services/infosec/InfosecDnsApiAuthService.php:179; common/services/infosec/InfosecDnsApiAuthService.php:200; commands/InfosecDnsFixtureController.php:157
- 期望行为: InfosecDnsApiAuthService::client() 仅通过 IspMerchant::findByAppKey() 获取 merchant_id、secret、status、allow_fixture_state_fields；fixture controller 仍只从 infosecDnsFixture 本地配置读取发送端 clients，并继续受 infosecApi.receiveBatchLimit 运行限制约束。
- 范围边界:
  - 必须: 删除 configuredClient() 及其所有调用，测试改为准备或模拟 isp_merchant 凭证。
  - 不能: 不能把 fixture 发送端 clients 复用为服务端接收鉴权 clients。
  - 不做: 不改外部 API 路径、签名字段、HTTP method 或响应结构。
- 验收标准:
  1. php -l common/services/infosec/InfosecDnsApiAuthService.php && php -l commands/InfosecDnsFixtureController.php -> 均输出 No syntax errors detected
  2. grep -n "configuredClient\\|infosecApi.*clients" common/services/infosec/InfosecDnsApiAuthService.php -> 无匹配
  3. php tests/infosec/InfosecDnsFixtureSmoke.php -> 输出 InfosecDnsFixture smoke passed.

## task-05 · 新建公共后台请求上下文服务
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/backend/BackendRequestContextService.php (新建)
  - common/models/isp/IspMerchant.php
  - common/services/auth/StaffIdentity.php
  - tests/backend/BackendRequestContextSmoke.php (新建)
- 关键约束:
  - 不能强依赖 Web 控制器实例，console/static smoke 场景不能因缺控制器失败。
  - 不能允许普通员工通过请求参数选择其他商户。
  - 必须保留默认 pageSize=20、最大 pageSize=100 的约束。
- 任务目的: 对应公共后台上下文与基础清洗逻辑复用目标，为 SystemController 和 InfosecDnsController 提供统一参数、身份、商户和分页能力。
- 实现入口: modules/icp/controllers/SystemController.php:71; modules/icp/controllers/InfosecDnsController.php:320; modules/icp/controllers/InfosecDnsController.php:336
- 期望行为: BackendRequestContextService 提供 requestParams()、staffIdentity()、merchantContext()、operatorContext()、pageSize()、positiveInteger()、trimScalar()，支持 GET、POST 和可选 JSON body 合并，商户列表异常时返回安全兜底。
- 范围边界:
  - 必须: merchantContext 输出 merchant_id、identity_merchant_id、can_select_merchant、merchant_options。
  - 不能: 不能复制 InfosecDnsQueryService 或 AppLogQueryService 的查询逻辑。
  - 不做: 不修改页面视图字段名和筛选表单参数名。
- 验收标准:
  1. php -l common/services/backend/BackendRequestContextService.php && php -l tests/backend/BackendRequestContextSmoke.php -> 均输出 No syntax errors detected
  2. php tests/backend/BackendRequestContextSmoke.php -> 输出 BackendRequestContext smoke passed.
  3. grep -n "function pageSize\\|function positiveInteger\\|function trimScalar" common/services/backend/BackendRequestContextService.php -> 至少命中 3 行

## task-06 · 迁移系统日志控制器到公共上下文
- 状态: pending
- 依赖: task-05
- 文件范围:
  - modules/icp/controllers/SystemController.php
  - common/services/backend/BackendRequestContextService.php
  - tests/applog/AppLogStaticCheck.php
  - tests/backend/BackendRequestContextSmoke.php
- 关键约束:
  - 不能改变访问日志和错误日志视图参数名、分页参数名 page_size 或 AppLogQueryService 调用语义。
  - 不能保留 requestParams、merchantContext、staffIdentity、pageSize、positiveInteger 的控制器私有重复实现。
  - 必须保持普通员工只看自身商户日志的约束。
- 任务目的: 对应公共后台上下文复用目标，先让 SystemController 移除重复私有方法并复用公共服务。
- 实现入口: modules/icp/controllers/SystemController.php:23; modules/icp/controllers/SystemController.php:47; modules/icp/controllers/SystemController.php:71
- 期望行为: SystemController 的 actionAccessLog() 和 actionErrorLog() 通过 BackendRequestContextService 读取 filters、merchantContext、pageSize 和 pageSizeOptions，渲染输出结构与迁移前一致。
- 范围边界:
  - 必须: 访问日志和错误日志仍分别调用 buildAccessLogQuery()、buildErrorLogQuery()。
  - 不能: 不能把日志查询或敏感字段过滤逻辑搬进控制器。
  - 不做: 不改 modules/icp/views/system/access-log.php 和 modules/icp/views/system/error-log.php 的 HTML。
- 验收标准:
  1. php -l modules/icp/controllers/SystemController.php -> 输出 No syntax errors detected
  2. grep -n "private function requestParams\\|private function merchantContext\\|private function pageSize" modules/icp/controllers/SystemController.php -> 无匹配
  3. php tests/applog/AppLogStaticCheck.php -> 输出 AppLog static check passed.

## task-07 · 抽取信安漏覆盖插件服务
- 状态: pending
- 依赖: task-05
- 文件范围:
  - common/services/infosec/InfosecDnsPluginService.php (新建)
  - modules/icp/controllers/InfosecDnsController.php
  - common/services/infosec/InfosecDnsStatus.php
  - tests/infosec/InfosecDnsPluginServiceSmoke.php (新建)
  - tests/infosec/InfosecDnsPayloadSmoke.php
- 关键约束:
  - 不能改变 plugin token TTL=300、submit nonce TTL=300、默认 data_type=40、缓存 key 语义或 FIND_IP_ msg 前缀。
  - 不能改变插件 JSON 成功/失败结构中的 success、code、message、data。
  - 必须保持结果判定：IP 匹配为 handled，IP 不一致为 discarded，网络错误为 failed + normal。
- 任务目的: 对应信安漏覆盖控制器职责拆分目标，将插件票据、任务 payload、防重放、结果决策、备注追加和事件日志沉淀到可测试服务。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:506; modules/icp/controllers/InfosecDnsController.php:532; modules/icp/controllers/InfosecDnsController.php:629; modules/icp/controllers/InfosecDnsController.php:641; modules/icp/controllers/InfosecDnsController.php:698
- 期望行为: InfosecDnsPluginService 承接 issuePluginToken、normalize/verify ticket、register submit nonce、pluginTaskPayload、pluginResultDecision、appendPluginNote、cleanPluginText、logPluginEvent 等插件逻辑，控制器只调用服务并负责 action 编排与响应格式。
- 范围边界:
  - 必须: smoke 覆盖 token/ticket、任务 payload、submit nonce、结果决策、JSON 成功/失败结构和事件日志上下文字段。
  - 不能: 不能改动外部插件接口路径、HTTP method 或 CSRF 边界。
  - 不做: 不重写 InfosecDnsReceiveService、InfosecDnsResultSyncService 或 audit helper 业务流。
- 验收标准:
  1. php -l common/services/infosec/InfosecDnsPluginService.php && php -l tests/infosec/InfosecDnsPluginServiceSmoke.php -> 均输出 No syntax errors detected
  2. php tests/infosec/InfosecDnsPluginServiceSmoke.php -> 输出 InfosecDnsPluginService smoke passed.
  3. grep -n "class InfosecDnsPluginService" common/services/infosec/InfosecDnsPluginService.php -> 命中 1 行

## task-08 · 瘦身信安漏覆盖控制器编排
- 状态: pending
- 依赖: task-05, task-07
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - common/services/backend/BackendRequestContextService.php
  - common/services/infosec/InfosecDnsPluginService.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - tests/infosec/InfosecDnsPayloadSmoke.php
- 关键约束:
  - 不能改变 actionIndex、actionExport、actionBatchStatus、actionAuditHelper、actionVerifyIframe、actionPluginTask、actionPluginResult 的入口名称。
  - 不能复制列表、筛选、导出或 audit-helper 查询逻辑到新服务。
  - 必须保留插件接口 JSON 响应和非插件后台动作的登录保护语义。
- 任务目的: 对应信安漏覆盖控制器职责拆分目标，让控制器只保留请求读取、服务调用、响应格式和视图渲染。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:68; modules/icp/controllers/InfosecDnsController.php:94; modules/icp/controllers/InfosecDnsController.php:120; modules/icp/controllers/InfosecDnsController.php:148; modules/icp/controllers/InfosecDnsController.php:192
- 期望行为: InfosecDnsController 列表、导出、批量状态和 audit-helper 继续复用既有 Query/Export/AuditHelper 服务，公共上下文逻辑调用 BackendRequestContextService，插件 action 和 iframe payload 调用 InfosecDnsPluginService，控制器私有插件与上下文方法被删除或缩减为薄包装。
- 范围边界:
  - 必须: beforeAction()、verbs()、视图参数 pluginVerifyUrls、导出 sendContentAsFile 行为保持兼容。
  - 不能: 不能改变 InfosecDns 状态枚举或 canPluginJudge() 业务判断。
  - 不做: 不修改 web/js/icp/infosec-dns/index.js 和插件 iframe 前端协议。
- 验收标准:
  1. php -l modules/icp/controllers/InfosecDnsController.php -> 输出 No syntax errors detected
  2. grep -n "private function issuePluginToken\\|private function verifyPluginTicket\\|private function pluginResultDecision\\|private function merchantContext\\|private function requestParams" modules/icp/controllers/InfosecDnsController.php -> 无匹配
  3. php tests/infosec/InfosecDnsPayloadSmoke.php -> 输出 InfosecDnsPayload smoke passed.

## task-09 · 更新公共路由与配置相关静态检查
- 状态: pending
- 依赖: task-02, task-03, task-04
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
  - tests/auth/GlobalLoginGuardStaticCheck.php
  - tests/auth/WechatOpenLoginStaticCheck.php
  - tests/auth/LoginStaticCheck.php
  - tests/menu/AppMenuServiceSmoke.php
- 关键约束:
  - 不能让测试继续要求 GlobalLoginGuard 内部保留 jsonPublicRoutes 默认数组。
  - 不能让测试继续依赖 config/params.php 中的 applications 或 infosecApi.clients。
  - 必须新增受保护页面不得进入公共路由、插件/API JSON 语义不退化的检查。
- 任务目的: 对应可观测性与验收目标，使静态检查覆盖新配置入口、公共路由入口和应用配置入口。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:651; tests/auth/GlobalLoginGuardStaticCheck.php:43; tests/auth/WechatOpenLoginStaticCheck.php:135; tests/auth/LoginStaticCheck.php:154; tests/menu/AppMenuServiceSmoke.php:147
- 期望行为: 静态检查验证 PublicRouteConfig、UrlRules、AppConfig 为新入口，确认 config/params.php 不含 getenv 运行配置解析、infosecApi.clients、infosecDnsFixture，且 protected route 不匿名公开。
- 范围边界:
  - 必须: 保留登录、微信开放平台、菜单和信安漏覆盖既有 smoke 覆盖。
  - 不能: 不能通过放宽断言掩盖行为回归。
  - 不做: 不新增数据库依赖型集成测试。
- 验收标准:
  1. php tests/auth/GlobalLoginGuardStaticCheck.php -> 输出 GlobalLoginGuard static check passed.
  2. php tests/menu/AppMenuServiceSmoke.php -> 输出 AppMenuService smoke passed.
  3. php tests/auth/LoginStaticCheck.php -> 输出 Login static check passed.

## task-10 · 更新信安与后台上下文验收检查
- 状态: pending
- 依赖: task-04, task-06, task-08, task-09
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
  - tests/infosec/InfosecDnsFixtureSmoke.php
  - tests/infosec/InfosecDnsPluginServiceSmoke.php
  - tests/backend/BackendRequestContextSmoke.php
  - tests/applog/AppLogStaticCheck.php
- 关键约束:
  - 不能保留旧检查中要求插件私有方法留在 InfosecDnsController 的断言。
  - 不能跳过 infosec API 鉴权、夹具配置来源、控制器瘦身和公共上下文复用的检查。
  - 必须保证所有新增 smoke 在无真实外部服务时可运行。
- 任务目的: 对应可观测性与验收目标，补齐配置迁移、商户表鉴权、夹具发送端、插件服务和公共上下文的机械验证。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:655; tests/infosec/InfosecDnsStaticCheck.php:661; tests/infosec/InfosecDnsFixtureSmoke.php:179; tests/applog/AppLogStaticCheck.php:325
- 期望行为: InfosecDnsStaticCheck 断言新服务存在、控制器复用公共上下文和插件服务、params.php 清理旧运行配置、auth service 不读 params clients；FixtureSmoke 使用 params-local 覆盖后的 infosecDnsFixture；BackendRequestContextSmoke 和 PluginServiceSmoke 覆盖关键边界。
- 范围边界:
  - 必须: smoke 覆盖 GET/POST/JSON 合并、分页上限、普通员工商户隔离、超级管理员商户选择和插件 token/result 语义。
  - 不能: 不能要求真实生产 secret、真实外部 API 地址或远程服务可用。
  - 不做: 不新增端到端浏览器测试。
- 验收标准:
  1. php tests/infosec/InfosecDnsStaticCheck.php -> 输出 InfosecDns static check passed.
  2. php tests/backend/BackendRequestContextSmoke.php && php tests/infosec/InfosecDnsPluginServiceSmoke.php -> 均输出对应 smoke passed.
  3. php tests/infosec/InfosecDnsFixtureSmoke.php && php tests/applog/AppLogStaticCheck.php -> 均输出对应 passed.
