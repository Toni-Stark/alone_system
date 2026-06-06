# v2.7 设计文档

## 1. 整体方案概述

本版本采用“配置职责分层 + 公共入口收敛 + 控制器瘦身”的方式推进：全局稳定默认值保留在 `config/params.php`，部署环境差异继续通过 Yii 现有 `params-local.php` 合并机制覆盖；应用、菜单、公共路由和 URL 规则分别抽成明确的 PHP 配置入口，再由现有服务或组件消费；信安 API 服务端鉴权只信任 `isp_merchant` 表；信安漏覆盖控制器保留 action、HTTP method、响应格式和视图编排，把插件票据、任务、结果、防重放、公共后台上下文和基础参数清洗抽到可复用服务。这样可以在不改变既有 URL、响应结构和授权语义的前提下，降低配置双写和控制器私有方法堆积。

## 2. 涉及模块与改动范围

- 修改 `config/params.php`
  - 删除 `$envInt`、`$envBool`、`$envJsonArray`、`getenv()` 运行配置解析和 `infosecApi.clients` 旧服务端凭证配置。
  - 删除全局 `infosecDnsFixture` 配置段。
  - 保留安全可启动的稳定默认值：`systemName`、`version`、`static`、`visibleApps`、认证公共结构、公共路由入口等。
  - 不在该文件中提交真实外部地址、secret 或生产凭证。

- 修改 `config/web.php`
  - 保留 `params-local.php` 的 `array_replace_recursive` 合并机制。
  - 引入 `config/web-router.php` 返回的 Web 组件配置，并通过 `array_replace_recursive` 合并到 `components`。
  - `globalLoginGuard` 和 `urlManager` 都由 `web-router.php` 提供，`web.php` 不再直接维护公开路由或 URL rules。

- 修改 `config/console.php`
  - 保留与 web 一致的 `params-local.php` 合并机制。
  - 确保 console 夹具命令只从本地或测试覆盖配置读取 `infosecDnsFixture`，缺配置时继续抛出明确错误。

- 修改 `environments/dev/config/params-local.php`
  - 增加开发环境可覆盖的 `wccOpenApi`、`infosecApi.receiveBatchLimit`、`infosecDns` 和 `infosecDnsFixture` 示例结构。
  - 示例值只使用本地或占位信息，不放真实生产地址和 secret。

- 修改 `environments/test/config/params-local.php`
  - 增加测试环境的运行配置覆盖和夹具发送端配置。
  - 保证 smoke/static check 在没有真实外部服务时仍可构造安全默认结构。

- 新建 `common/services/AppService.php`
  - 集中维护应用基础定义获取能力，包含 app_id、module、label、brand、homeUrl、description。
  - 兼容历史形态：数组 key 是 app_id 或配置内包含 `app_id`。
  - 应用定义只描述应用本身，不做员工授权过滤。

- 修改 `common/services/menu/AppMenuService.php`
  - `applications()` 改为从 `AppService` 读取并标准化，不再把 `Yii::$app->params['applications']` 作为长期业务配置来源。
  - 保持 `config()`、`groups()`、`modules()`、`moduleItems()` 等菜单读取能力和现有 ICP/ISP 菜单输出不变。
  - 保留单请求静态缓存，避免引入远程配置或数据库菜单依赖。

- 修改 `common/services/auth/ApplicationAccessService.php`
  - 继续通过 `AppMenuService::applications()` 获取标准化应用定义。
  - 保持员工状态、授权 app_id 和模块注册状态过滤，不把应用配置集中化误用成授权结果。

- 修改 `common/components/GlobalLoginGuard.php`
  - 移除组件内部硬编码的 `jsonPublicRoutes` 默认来源，改由 `config/web-router.php` 中的 `globalLoginGuard` 组件配置注入。
  - 保留 JSON/API 未登录时返回 `401 + UNAUTHENTICATED` 的响应结构。
  - 保持不依赖模块控制器类，继续通过 path/route 判断公开范围和 JSON 响应期望。

- 新建 `config/web-router.php`
  - 作为 Web 路由与路由守卫组件的专用配置文件，返回 `components` 数组。
  - 在文件内统一维护公开页面、外部 API 公开入口、JSON 公开入口三类路由，并配置到 `globalLoginGuard`。
  - 在文件内按 home/rbac、ICP 兼容、插件、API、默认模块等职责分组组装 `urlManager.rules`。
  - 输出最终仍是 Yii components 可消费的配置，不改变 pretty URL、HTTP method 限制、兼容路径或路由目标。

- 修改 `common/services/infosec/InfosecDnsApiAuthService.php`
  - `client()` 只查询 `IspMerchant::findByAppKey()`，删除 `configuredClient()` 和 `Yii::$app->params['infosecApi']['clients']` 回退。
  - 保持签名时间窗口、nonce 防重放、签名 base string、敏感日志过滤和错误码不变。
  - 认证成功后的可信 `merchant_id`、`secret`、启用状态和 `allow_fixture_state_fields` 只来自商户凭证记录。

- 修改 `commands/InfosecDnsFixtureController.php`
  - 继续从 `Yii::$app->params['infosecDnsFixture']` 读取本地发送端配置，但该配置只允许由 `params-local.php` 提供。
  - 缺少 `baseUrl`、`clients`、`batchLimit` 等必要项时保持明确错误，不回退到服务端鉴权 client。
  - `batchLimit` 仍可受 `infosecApi.receiveBatchLimit` 约束，但只读取运行限制，不读取服务端可信凭证。

- 新建 `common/services/backend/BackendRequestContextService.php` 或等价公共上下文服务
  - 提供 `requestParams()`、`staffIdentity()`、`merchantContext()`、`operatorContext()`、`pageSize()`、`positiveInteger()`、`trimScalar()` 等公共能力。
  - 支持 GET、POST 和可选 JSON body 合并；默认分页大小 20、最大 100。
  - 普通员工强制使用自身商户 ID，超级管理员才允许按请求选择商户。

- 修改 `modules/icp/controllers/SystemController.php`
  - 移除重复的请求参数、商户上下文、员工身份、分页和整数清洗私有方法。
  - 改为调用公共上下文服务，访问日志和错误日志查询入参、分页参数和商户筛选结果保持不变。

- 新建 `common/services/plugin/ChromePlugService.php`
  - 作为 Chrome 插件通用服务入口，当前先承接信安漏覆盖插件 token 签发、ticket 标准化与校验、任务 payload 构造、submit nonce 防重放、结果决策、备注追加、插件事件日志和 JSON 结果结构构造。
  - 服务命名不绑定 `InfosecDns`，为后续其他模块接入 Chrome 插件能力保留扩展空间；本版本不引入其他模块的插件业务。
  - 保持 token TTL、submit nonce TTL、缓存 key 语义、默认 `data_type`、结果判定和错误码不变。

- 修改 `modules/icp/controllers/InfosecDnsController.php`
  - 保留 `actionIndex`、`actionExport`、`actionBatchStatus`、`actionAuditHelper`、`actionVerifyIframe`、`actionPluginTask`、`actionPluginResult` 入口。
  - 列表、导出、批量状态继续复用现有 `InfosecDnsQueryService`、`InfosecDnsExportService`、`InfosecDnsAuditHelperService`。
  - 插件相关 action 改为调用 `ChromePlugService`，控制器只负责读取参数、调用服务、设置响应格式和渲染视图。
  - 公共上下文逻辑改为调用 `BackendRequestContextService`，删除重复私有方法。

- 修改 `tests/auth/GlobalLoginGuardStaticCheck.php`
  - 调整断言为统一公共路由配置来源。
  - 增加受保护页面不能进入公开路由、插件/API JSON 语义不退化的静态检查。

- 修改 `tests/menu/AppMenuServiceSmoke.php`
  - 将应用定义 fixture 调整为统一应用配置入口或等价注入方式。
  - 保持 app_id 标准化、无效项过滤、排序和 lookup 断言。

- 修改 `tests/infosec/InfosecDnsStaticCheck.php`
  - 增加 `config/params.php` 不含 `getenv()` 运行配置解析、不含 `infosecApi.clients`、不含 `infosecDnsFixture` 的检查。
  - 增加 `InfosecDnsApiAuthService` 不再读取 `params['infosecApi']['clients']` 的检查。
  - 增加插件服务存在、控制器瘦身和公共上下文复用的静态检查。

- 修改 `tests/infosec/InfosecDnsFixtureSmoke.php`
  - 调整夹具配置来源为 `params-local.php` 覆盖后的 `Yii::$app->params['infosecDnsFixture']`。
  - 保留发送端 client、本地 batchLimit、receiveBatchLimit 上限和缺配置错误的覆盖。

- 新建或修改 `tests/backend/BackendRequestContextSmoke.php`
  - 覆盖 GET/POST/JSON 合并、分页上限、普通员工商户隔离、超级管理员商户选择和异常兜底。

- 新建或修改 `tests/plugin/ChromePlugServiceSmoke.php`
  - 覆盖 token/ticket、任务 payload、submit nonce、结果决策、JSON 成功/失败结构和事件日志上下文字段。

## 3. 数据设计

不涉及，跳过。

现有 `isp_merchant` 表和 `IspMerchant` 模型已经包含本版本需要的 `merchant_id`、`app_key`、`secret`、`status`、`allow_fixture_state_fields` 等字段；本版本只清理鉴权服务的配置回退，不新增表、字段或索引。

## 4. 接口设计

不涉及，跳过。

既有路径、HTTP method、请求字段、响应结构和错误码保持兼容，尤其是 `/api/infosec/received`、`/api/icp/infosec/received`、`/api/infosec/result`、`/api/icp/infosec/result`、`/api/icp/violation/info-sec-dns-sync`、`/icp/infosec-dns/plugin-task`、`/icp/infosec-dns/plugin-result`。实现只改变服务端内部鉴权凭证来源、公共路由配置来源和插件逻辑承载位置。

## 5. 关键技术决策

- 使用 Yii 现有 `params-local.php` 合并机制，不新增环境变量解析层或配置中心。
  - 原因：`config/web.php` 和 `config/console.php` 已经支持本地覆盖，继续使用同一机制可以减少启动路径变化。
  - 边界：`config/params.php` 只保留稳定默认结构，运行参数由本地或环境目录覆盖文件提供。

- 应用定义集中到业务配置入口，菜单仍由 `AppMenuService` 输出。
  - 原因：当前菜单结构已经沉淀在 `AppMenuService`，完全迁移为数据库或远端配置会扩大风险；本版本只解决应用基础定义和菜单元数据双入口问题。
  - 边界：`AppMenuService::applications()` 只标准化应用定义，`ApplicationAccessService` 仍负责员工授权和模块注册过滤。

- 公共路由按类别统一维护在 `config/web-router.php`，`GlobalLoginGuard` 只消费组件注入结果。
  - 原因：当前 `auth.publicRoutes` 和组件内 `jsonPublicRoutes` 分散，容易新增公开入口时漏改。
  - 边界：公开页面、外部 API、JSON 公开入口可以分类，但必须由 `web-router.php` 的 `globalLoginGuard` 配置输出；受保护后台页面不得进入公开集合。

- URL 规则只做结构拆分，不改最终规则语义，并放在 `config/web-router.php` 的 `urlManager` 组件配置中，而不是 `common/config`。
  - 原因：该版本目标是可维护性，不是重构路由行为。
  - 边界：pretty URL、HTTP method 限制、兼容路由目标和插件/API 路径必须逐项保持。

- 服务端信安 API 鉴权只信任 `isp_merchant`。
  - 原因：旧环境变量 client 和商户表凭证并存会造成误配置和越权风险。
  - 边界：请求体 `merchant_id` 仍不可信；缺 app key、禁用、缺 secret、缺有效 merchant_id 均鉴权失败；fixture 发送端 client 只服务本地发送，不参与服务端可信凭证判断。

- 信安漏覆盖控制器采用服务抽取，不做业务流重写。
  - 原因：控制器当前承担过多私有方法，但已有查询、导出、audit helper、payload、receive、result sync 等服务边界可复用。
  - 边界：action 名称、HTTP method、CSRF 边界、视图参数、JSON 结构、缓存 key、TTL、状态枚举和结果判定规则保持不变。

- 公共后台上下文使用独立 service，而不是只放控制器基类。
  - 原因：`SystemController` 和 `InfosecDnsController` 都需要复用，未来服务或测试也可能需要纯参数清洗能力；service 比控制器继承更容易单测。
  - 边界：service 不能强依赖 Web 控制器实例；需要允许显式传入请求对象或参数数组，console/static smoke 不应因缺 Web 请求上下文失败。

## 6. 风险与注意事项

- 配置迁移后，缺少本地覆盖时仍要有安全可启动结构；读取方必须对 `infosecDns`、`infosecApi.receiveBatchLimit`、`wccOpenApi` 缺省值保持容错。

- 环境目录里的 `params-local.php` 是示例覆盖，不得放真实生产 secret、真实外部 API 地址或生产商户凭证。

- 清理 `infosecApi.clients` 后，依赖旧环境变量 client 的测试或本地调用会失败；需要同步改为插入或模拟 `isp_merchant` 凭证，fixture 发送端另走 `infosecDnsFixture.clients`。

- 公共路由收敛时要逐项核对公开范围，尤其不能把应用选择页、forbidden 页、个人绑定/解绑接口误放为匿名访问。

- 插件路由既是公开 JSON 入口，又有独立 ticket/token 鉴权和 CSRF 边界；迁移到插件服务后必须保持未登录 JSON 响应、任务票据校验和结果提交防重放语义。

- URL 规则拆分容易产生顺序回归；兼容路由和具体插件/API 规则应排在默认模块入口规则之前，避免被宽泛规则吞掉。

- 控制器瘦身时不要复制查询逻辑到新服务；列表、筛选、导出和 audit helper 仍复用已有服务，新增服务只承接控制器私有插件逻辑和公共上下文逻辑。

- 公共商户上下文必须保持普通员工无法通过请求参数选择其他商户；超级管理员选择不存在或无效商户时保持现有兜底和安全语义。

- 静态检查需要随本版本同步更新，否则旧检查仍会要求 `jsonPublicRoutes` 留在 `GlobalLoginGuard` 或要求 `params.php` 保留旧配置段。
