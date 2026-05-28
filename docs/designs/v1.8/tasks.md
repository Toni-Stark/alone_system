# Tasks - v1.8

## task-01 · 接通备案查询导航入口
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/admin-menu.php
  - modules/icp/views/default/index.php
  - tests/rbac/ModuleMenuResolverSmoke.php
- 关键约束:
  - 不能改动 IP 查询和机构查询的既有菜单配置语义。
  - 不能保留备案查询菜单项的 placeholder 状态。
  - 必须让工具集合在备案查询路由下展开并高亮当前项。
- 任务目的: 对应 PRD/design 中“工具集合备案查询入口”目标，把占位入口改成当前 ICP 模块内的真实页面入口。
- 实现入口: config/admin-menu.php:109；modules/icp/views/default/index.php:19
- 期望行为: 左侧菜单“ICP / 工具集合 / 备案查询”和 ICP 默认工具页均指向 `/icp/tool/icp-query`，菜单 activeRoutes 覆盖页面路由和查询接口路由。
- 范围边界:
  - 必须: 备案查询菜单 route 使用 `['/icp/tool/icp-query']`，activeRoutes 覆盖 `icp/tool/icp-query`、`icp/tool/icp-query/*`、`icp/tool/icp-query-search`。
  - 不能: 修改“IP 查询”的 route、activeRoutes 或可用状态。
  - 不做: 不恢复机构查询真实路由，不新增旧 `/tools/beian` 或 `/icp/tools/beian` 兼容入口。
- 验收标准:
  1. `grep -n "'route' => \\['/icp/tool/icp-query'\\]" config/admin-menu.php` → 至少输出 1 行。
  2. `grep -n "icp/tool/icp-query-search" config/admin-menu.php` → 至少输出 1 行。
  3. `php tests/rbac/ModuleMenuResolverSmoke.php` → 输出 smoke check 通过信息且退出码为 0。

## task-02 · 新增 WCC OpenAPI 配置与客户端
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - common/services/icp/WccOpenApiClient.php (新建)
- 关键约束:
  - 不能在配置、客户端、测试或响应中硬编码真实 API 地址、app_id、app_key。
  - 不能把 appKey、签名串、完整第三方请求参数或堆栈返回给浏览器。
  - 必须支持配置缺失时短路返回明确错误。
- 任务目的: 对应 PRD/design 中“后端 OpenAPI/WCC 查询服务”目标，为备案号查询提供当前项目自己的可配置 OpenAPI 封装。
- 实现入口: config/params.php:21；新建 common/services/icp/WccOpenApiClient.php
- 期望行为: `Yii::$app->params['wccOpenApi']` 从 `ICP_PLATFORM_WCC_API_BASE_URL`、`ICP_PLATFORM_WCC_API_APP_ID`、`ICP_PLATFORM_WCC_API_APP_KEY`、`ICP_PLATFORM_WCC_API_TIMEOUT` 读取配置，客户端将 `query_beian_no` 映射到 `/beian/status`，按受控参数签名并以 POST 请求返回稳定结果结构。
- 范围边界:
  - 必须: 客户端封装配置校验、action 路径映射、签名参数构造、HTTP POST、状态码检查、JSON 解析和错误摘要。
  - 不能: 复制 `cms_v2` 命名空间、旧 `ToolsService`、旧 `AppHelper`、旧 `HttpClient` 或旧静态资源依赖。
  - 不做: 不实现备案详情、机构查询、IP 查询或批量详情链路。
- 验收标准:
  1. `php -l config/params.php && php -l common/services/icp/WccOpenApiClient.php` → 均输出 `No syntax errors detected`。
  2. `grep -n "ICP_PLATFORM_WCC_API_APP_KEY" config/params.php` → 至少输出 1 行。
  3. `grep -n "/beian/status" common/services/icp/WccOpenApiClient.php` → 至少输出 1 行。

## task-03 · 实现备案批量查询服务与域名规范化
- 状态: pending
- 依赖: task-02
- 文件范围:
  - common/services/icp/IcpBeianQueryService.php (新建)
  - common/services/icp/WccOpenApiClient.php
  - tests/icp/IcpBeianQueryServiceSmoke.php (新建)
- 关键约束:
  - 不能让单个域名查询失败中断整批结果。
  - 不能把空行提交给 WCC/OpenAPI。
  - 必须保持返回 items 与清洗后的非空输入顺序一致。
- 任务目的: 对应 PRD/design 中“域名输入与查询页面”和“后端域名规范化”目标，为控制器提供稳定批量查询能力。
- 实现入口: 新建 common/services/icp/IcpBeianQueryService.php
- 期望行为: 服务接收字符串或数组形式的 domains，去空行并限制单次查询数量，普通域名去协议/路径/端口后取主域名，IP 保持原值，`.gov.cn` 子域名按特例保留，逐条调用客户端并汇总 `input`、`domain`、`beianNo`、`error`。
- 范围边界:
  - 必须: 覆盖空输入、配置缺失、域名规范化、`.gov.cn` 特例、单项失败不中断和结果顺序稳定。
  - 不能: 引入 Composer、npm 或第三方公共后缀解析库。
  - 不做: 不保存查询历史，不新增数据库模型、迁移、队列任务或离线重试。
- 验收标准:
  1. `php -l common/services/icp/IcpBeianQueryService.php` → 输出 `No syntax errors detected`。
  2. `grep -n "function normalizeDomain" common/services/icp/IcpBeianQueryService.php` → 至少输出 1 行。
  3. `php tests/icp/IcpBeianQueryServiceSmoke.php` → 输出 smoke check 通过信息且退出码为 0。

## task-04 · 增加备案查询页面与 JSON 查询接口 action
- 状态: pending
- 依赖: task-03
- 文件范围:
  - modules/icp/controllers/ToolController.php
  - common/services/icp/IcpBeianQueryService.php
  - common/services/icp/WccOpenApiClient.php
- 关键约束:
  - 不能绕过 `BaseController` / `StaffBaseController` 的登录态、应用访问控制和 RBAC 校验。
  - 不能关闭 Yii CSRF 校验来规避 JSON 提交问题。
  - 必须只返回稳定 JSON，不透传第三方完整响应。
- 任务目的: 对应 PRD/design 中“页面路由”和“查询接口”目标，在现有 ToolController 内承载页面渲染和 Ajax 查询接口。
- 实现入口: modules/icp/controllers/ToolController.php:5；modules/icp/controllers/ToolController.php:7
- 期望行为: `actionIcpQuery()` 渲染 `icp-query` 视图；`actionIcpQuerySearch()` 仅接受 POST，从 JSON body 或普通表单读取 domains，调用备案查询服务，按 `success/code/message/data.items` 返回 JSON。
- 范围边界:
  - 必须: 支持 `application/json` 和普通表单提交，空输入返回 `EMPTY_DOMAIN`，配置缺失返回 `CONFIG_MISSING`，非法请求返回 `REQUEST_INVALID`。
  - 不能: 在控制器内拼签名、直接发第三方 HTTP 请求或暴露 appKey。
  - 不做: 不新增独立登录入口，不新增独立模块，不兼容旧 `cms_v2` 路由。
- 验收标准:
  1. `php -l modules/icp/controllers/ToolController.php` → 输出 `No syntax errors detected`。
  2. `grep -n "function actionIcpQuery" modules/icp/controllers/ToolController.php` → 同时命中页面 action 和搜索 action。
  3. `grep -n "Response::FORMAT_JSON" modules/icp/controllers/ToolController.php` → 至少输出 1 行。

## task-05 · 新增备案查询视图、脚本与页面样式
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/icp/views/tool/icp-query.php (新建)
  - web/js/icp/tools/icp-query.js (新建)
  - web/css/icp/admin.css
- 关键约束:
  - 不能使用 `innerHTML`、`outerHTML` 或 `insertAdjacentHTML` 拼接用户输入和 OpenAPI 返回值。
  - 不能照搬 Bootstrap 3 的 `box`、`col-xs-*`、旧 `common_ops`、`layer` 或 `cms_v2` 静态资源。
  - 必须通过页面根节点和单次初始化保护隔离脚本作用域。
- 任务目的: 对应 PRD/design 中“域名输入与查询页面”目标，提供当前 AdminLTE 3 / Bootstrap 4 风格的备案号查询交互。
- 实现入口: 新建 modules/icp/views/tool/icp-query.php；新建 web/js/icp/tools/icp-query.js
- 期望行为: 页面显示“备案查询”标题、面包屑、域名多行输入、实时非空行数、查询按钮、加载态、页面内提示和响应式结果表格；脚本从根节点 `data-icp-icp-query` 初始化，携带 Yii CSRF token 提交 Ajax 请求，并使用 DOM text API 渲染域名、备案号和错误摘要。
- 范围边界:
  - 必须: 视图使用 `Html::textarea()`、`Html::encode()`、`Url::to()` 和 `IcpAsset::class` 注册 `@web/js/icp/tools/icp-query.js`。
  - 不能: 在视图里写内联 `<script>` 或内联 style。
  - 不做: 不导出 Excel/CSV，不保存查询历史，不改动 IP 查询页面行为。
- 验收标准:
  1. `php -l modules/icp/views/tool/icp-query.php` → 输出 `No syntax errors detected`。
  2. `grep -n "@web/js/icp/tools/icp-query.js" modules/icp/views/tool/icp-query.php` → 至少输出 1 行。
  3. `! grep -n "innerHTML\\|outerHTML\\|insertAdjacentHTML" web/js/icp/tools/icp-query.js` → 无输出且退出码为 0。

## task-06 · 补充备案查询静态检查
- 状态: pending
- 依赖: task-01, task-04, task-05
- 文件范围:
  - tests/icp/IcpQueryStaticCheck.php (新建)
  - config/admin-menu.php
  - modules/icp/controllers/ToolController.php
  - modules/icp/views/tool/icp-query.php (新建)
  - web/js/icp/tools/icp-query.js (新建)
- 关键约束:
  - 不能让测试依赖真实 WCC/OpenAPI 请求或真实密钥。
  - 不能只检查文件存在，必须覆盖关键安全边界。
  - 必须检查未引用 `cms_v2`、`common_ops` 和 Bootstrap 3 页面结构。
- 任务目的: 对应 PRD/design 中“当前项目资源接入与测试边界”目标，用静态检查防止菜单、路由、脚本和安全渲染回退。
- 实现入口: 新建 tests/icp/IcpQueryStaticCheck.php
- 期望行为: 静态检查验证菜单真实路由、控制器继承和 action、视图脚本注册、页面根节点、CSRF/Ajax 边界、安全 DOM 渲染、响应式表格结构和旧系统依赖禁用项。
- 范围边界:
  - 必须: 检查 `data-icp-icp-query`、`__icpIcpQueryBound`、`textContent`、CSRF meta 读取、fetch 或 Ajax 提交、`IcpAsset::class` 依赖。
  - 不能: 在测试中放入真实 API 地址、app_id、app_key 或签名快照。
  - 不做: 不启动浏览器，不发真实 HTTP 请求，不验证第三方接口连通性。
- 验收标准:
  1. `php tests/icp/IcpQueryStaticCheck.php` → 输出 static check 通过信息且退出码为 0。
  2. `grep -n "cms_v2" tests/icp/IcpQueryStaticCheck.php` → 至少输出 1 行旧依赖禁用检查。
  3. `grep -n "innerHTML\\|insertAdjacentHTML" tests/icp/IcpQueryStaticCheck.php` → 至少输出 1 行安全渲染禁用检查。

## task-07 · 补充备案查询服务 smoke 测试
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - tests/icp/IcpBeianQueryServiceSmoke.php (新建)
  - common/services/icp/IcpBeianQueryService.php (新建)
  - common/services/icp/WccOpenApiClient.php (新建)
  - config/params.php
- 关键约束:
  - 不能在测试中发起真实第三方请求。
  - 不能让配置缺失路径继续尝试请求空地址。
  - 必须使用假客户端或可注入回调覆盖成功、失败和异常路径。
- 任务目的: 对应 PRD/design 中“服务错误处理和基础结果结构”目标，验证后端批量查询的核心边界。
- 实现入口: 新建 tests/icp/IcpBeianQueryServiceSmoke.php
- 期望行为: smoke 测试可在本地 CLI 下独立运行，覆盖空输入、配置缺失短路、普通域名规范化、IP 原值、`.gov.cn` 特例、单域名失败不影响整批和结果顺序稳定。
- 范围边界:
  - 必须: 测试断言响应结构包含 `success`、`code`、`message`、`data.items` 以及每项的 `input`、`domain`、`beianNo`、`error`。
  - 不能: 依赖数据库、登录态、RBAC 或真实 Yii Web 请求上下文。
  - 不做: 不测试浏览器交互，不测试真实 WCC/OpenAPI 认证。
- 验收标准:
  1. `php tests/icp/IcpBeianQueryServiceSmoke.php` → 输出 smoke check 通过信息且退出码为 0。
  2. `grep -n "gov\\.cn" tests/icp/IcpBeianQueryServiceSmoke.php` → 至少输出 1 行。
  3. `grep -n "CONFIG_MISSING" tests/icp/IcpBeianQueryServiceSmoke.php` → 至少输出 1 行。
