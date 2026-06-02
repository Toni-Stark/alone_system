# Tasks - v2.2

## task-01 · 新增日志查询服务
- 状态: done
- 依赖: 无
- 文件范围:
  - common/services/applog/AppLogQueryService.php (新建)
  - common/models/applog/AppAccessLog.php
  - common/models/applog/AppErrLogs.php
- 关键约束:
  - 不能修改 `AppAccessLog`、`AppErrLogs` 的表映射、字段规则和 `attributeLabels()`。
  - 必须通过 ActiveRecord 查询构造器拼接条件，不能拼接原始 SQL 字符串。
  - 必须对调用方传入的最终商户 ID 做强制约束，普通员工不能通过 `merchant_id` 参数越权。
- 任务目的: 对应 design 中“查询逻辑下沉到轻量服务”和 PRD 中“访问日志/错误日志按筛选分页只读展示”的目标。
- 实现入口: 新建；字段来源为 common/models/applog/AppAccessLog.php:24 `class AppAccessLog` 和 common/models/applog/AppErrLogs.php:21 `class AppErrLogs`
- 期望行为: `AppLogQueryService` 能分别构造访问日志和错误日志查询，统一归一化非负整数、日期、标量字符串；未填写日期时不限制时间范围，并按 `id DESC` 排序展示最新记录。
- 范围边界:
  - 必须: 提供 `buildAccessLogQuery(array $filters, int $merchantId)`、`buildErrorLogQuery(array $filters, int $merchantId)`、日期范围归一化、文本筛选和商户强制过滤。
  - 不能: 不能新增表、迁移、导出逻辑或修改 `AppLogService` 写入/脱敏/忽略规则。
  - 不做: 不实现登录日志查询，不引入全文检索、异步检索或额外索引。
- 验收标准:
  1. `php -l common/services/applog/AppLogQueryService.php` → 输出 `No syntax errors detected`
  2. `grep -n "buildAccessLogQuery\|buildErrorLogQuery\|created_time\|orderBy" common/services/applog/AppLogQueryService.php` → 能命中两个查询入口、时间筛选和倒序排序
  3. `grep -n "AppAccessLog\|AppErrLogs\|merchant_id" common/services/applog/AppLogQueryService.php` → 能命中两个日志模型和商户约束

## task-02 · 新增系统日志控制器
- 状态: done
- 依赖: task-01
- 文件范围:
  - modules/icp/controllers/SystemController.php (新建)
  - modules/icp/controllers/BaseController.php
  - modules/icp/controllers/InfosecDnsController.php
  - common/services/applog/AppLogQueryService.php
- 关键约束:
  - 不能在控制器中新增 POST 写操作、导出操作、删除操作或日志重写能力。
  - 必须继承 ICP `BaseController`，复用员工登录、应用访问控制、RBAC action 权限和后台布局注入。
  - 必须将 `page_size` 默认值限制为 20，最大值限制为 100。
- 任务目的: 对应 design 中“通过 `/icp/system/access-log` 和 `/icp/system/error-log` 提供两个 GET 页面动作”的目标。
- 实现入口: modules/icp/controllers/BaseController.php:8 `class BaseController extends StaffBaseController`；参考 modules/icp/controllers/InfosecDnsController.php:41 `actionIndex`、modules/icp/controllers/InfosecDnsController.php:155 `merchantContext`、modules/icp/controllers/InfosecDnsController.php:209 `pageSize`
- 期望行为: `SystemController` 提供 `actionAccessLog()` 与 `actionErrorLog()`，读取 GET 参数、计算商户上下文、创建 `ActiveDataProvider`，并分别渲染 `system/access-log` 与 `system/error-log`。
- 范围边界:
  - 必须: 实现 `verbs()` 时两个动作只允许 GET；视图参数包含 `dataProvider`、`pagination`、`filters`、`merchantContext`、`pageSizeOptions`。
  - 不能: 不能修改 `BaseController` 的权限链路，不能信任请求中的商户 ID 作为最终查询边界。
  - 不做: 不新增 API 接口、AJAX 接口、导出接口或异常捕获后拼接 SQL/堆栈到页面。
- 验收标准:
  1. `php -l modules/icp/controllers/SystemController.php` → 输出 `No syntax errors detected`
  2. `grep -n "class SystemController extends BaseController\|actionAccessLog\|actionErrorLog\|ActiveDataProvider" modules/icp/controllers/SystemController.php` → 能命中继承、两个 action 和分页数据提供器
  3. `grep -n "MAX_PAGE_SIZE = 100\|page_size\|merchantContext\|isSuperAdmin" modules/icp/controllers/SystemController.php` → 能命中分页上限和超级管理员商户选择逻辑

## task-03 · 新增访问日志列表视图
- 状态: done
- 依赖: task-02
- 文件范围:
  - modules/icp/views/system/access-log.php (新建)
  - common/models/applog/AppAccessLog.php
  - assets/IcpAsset.php
- 关键约束:
  - 不能在视图中输出未编码的动态字段，所有数据库内容和 URL/参数文本必须经 `Html::encode()` 或 Yii HTML helper 安全输出。
  - 必须使用 AdminLTE 3 card、Bootstrap v4 表单表格、`table-responsive` 和 `LinkPager`。
  - 必须对 `query_params`、`ua`、`note` 等长文本做摘要或 `<details>` 展开，不能直接铺满表格。
- 任务目的: 对应 PRD 中“在 ICP 后台系统管理中查看员工访问日志，并支持筛选、分页、空状态和长文本展示”的目标。
- 实现入口: 新建；字段来源为 common/models/applog/AppAccessLog.php:47 `attributeLabels`
- 期望行为: 访问日志页面包含开始/结束日期、应用、员工 ID、员工展示名、目标 URL、客户端 IP、每页条数筛选，并展示 ID、应用名称、员工、目标/来源 URL、IP、IP 归属地、创建时间及请求参数/User-Agent/备注摘要；应用名称展示为 ICP/ISP 等业务名称，不直接展示应用 ID。
- 范围边界:
  - 必须: 商户 ID 仅用于后台查询隔离，不在页面筛选区和列表中展示；无数据时输出 `tbody` 空状态行。
  - 不能: 不能新增前端插件、内联脚本或内联样式，不能把访问日志页面误实现为登录日志页面。
  - 不做: 不实现新增、编辑、删除、导出、JSON 编辑器或弹窗详情组件。
- 验收标准:
  1. `php -l modules/icp/views/system/access-log.php` → 输出 `No syntax errors detected`
  2. `grep -n "Html::encode\|table-responsive\|LinkPager\|details" modules/icp/views/system/access-log.php` → 能命中安全输出、响应式表格、分页和长文本展开
  3. `grep -n "date_begin\|date_end\|app_id\|staff_id\|staff_name\|target_url\|page_size" modules/icp/views/system/access-log.php` → 能命中访问日志筛选字段

## task-04 · 新增错误日志列表视图
- 状态: done
- 依赖: task-02
- 文件范围:
  - modules/icp/views/system/error-log.php (新建)
  - common/models/applog/AppErrLogs.php
  - assets/IcpAsset.php
- 关键约束:
  - 不能在视图中输出未编码的 `content`、`ua`、`cookies`、`request_uri`、`referer` 等动态字段。
  - 必须与访问日志页保持一致的筛选 card、列表 card、分页和空状态骨架。
  - 必须对 `content`、`ua`、`cookies` 使用摘要或 `<details>` 展开，不能新增复杂 JSON 格式化/编辑组件。
- 任务目的: 对应 PRD 中“在 ICP 后台系统管理中查看错误日志，并支持按应用、请求地址、错误摘要、IP、时间筛选”的目标。
- 实现入口: 新建；字段来源为 common/models/applog/AppErrLogs.php:43 `attributeLabels`
- 期望行为: 错误日志页面包含开始/结束日期、应用或模块名称、请求 URI、错误摘要、客户端 IP、每页条数筛选，并展示 ID、应用名称、请求 URI、来源 URL、错误摘要、IP、User-Agent、Cookie 摘要、创建时间；应用名称优先展示为 ICP/ISP 等业务名称。
- 范围边界:
  - 必须: 商户 ID 仅用于后台查询隔离，不在页面筛选区和列表中展示；空值统一显示 `-`。
  - 不能: 不能展示数据库异常堆栈，不能反查或展示未入库的原始敏感值。
  - 不做: 不实现新增、编辑、删除、导出、重新脱敏或错误日志写入改造。
- 验收标准:
  1. `php -l modules/icp/views/system/error-log.php` → 输出 `No syntax errors detected`
  2. `grep -n "Html::encode\|table-responsive\|LinkPager\|details" modules/icp/views/system/error-log.php` → 能命中安全输出、响应式表格、分页和长文本展开
  3. `grep -n "date_begin\|date_end\|app_name\|request_uri\|content\|ip\|page_size" modules/icp/views/system/error-log.php` → 能命中错误日志筛选字段

## task-05 · 调整系统管理菜单与日志列表样式
- 状态: done
- 依赖: task-03, task-04
- 文件范围:
  - config/admin-menu.php
  - web/css/icp/admin.css
  - assets/IcpAsset.php
- 关键约束:
  - 不能保留 ICP 系统管理下“登录日志”占位入口，也不能把登录日志误指向访问日志或错误日志。
  - 必须将“访问日志”和“错误日志”配置为真实 route，依赖现有 `ModuleMenuResolver::filter()` 权限过滤。
  - 样式只能补充日志列表专用类，不能覆盖全局 AdminLTE 行为。
- 任务目的: 对应 PRD 中“系统管理下新增访问日志和错误日志真实菜单入口，并保持后台列表样式可读”的目标。
- 实现入口: config/admin-menu.php:132 `系统管理` 分组；web/css/icp/admin.css:347 `infosec-dns-filter-grid` 现有筛选网格样式；assets/IcpAsset.php:12 `css/icp/admin.css`
- 期望行为: ICP 系统管理菜单显示“访问日志”和“错误日志”，路由分别指向 `/icp/system/access-log` 与 `/icp/system/error-log`，页面样式具备日志筛选网格、长文本换行、表格最小宽度、空状态和分页摘要类。
- 范围边界:
  - 必须: `activeRoutes` 分别包含 `icp/system/access-log` 与 `icp/system/error-log`；CSS 包含 `.icp-log-filter-grid`、`.icp-log-long-cell`、`.icp-log-empty`、`.icp-log-page-summary`。
  - 不能: 不能新增 `cms_v2`、旧 AdminLTE 2、Bootstrap 3 或旧静态资源 helper 依赖。
  - 不做: 不新增 RBAC 数据迁移，不新增前端 JS 或导出按钮样式。
- 验收标准:
  1. `php -l config/admin-menu.php` → 输出 `No syntax errors detected`
  2. `grep -n "'访问日志'\|'错误日志'\|/icp/system/access-log\|/icp/system/error-log" config/admin-menu.php` → 能命中两个菜单文案和两个真实 route
  3. `grep -n "icp-log-filter-grid\|icp-log-long-cell\|icp-log-empty\|icp-log-page-summary\|overflow-wrap" web/css/icp/admin.css` → 能命中日志列表样式和长文本换行

## task-06 · 扩展 applog 静态验收检查
- 状态: done
- 依赖: task-01, task-02, task-03, task-04, task-05
- 文件范围:
  - tests/applog/AppLogStaticCheck.php
- 关键约束:
  - 不能让静态检查依赖数据库连接、浏览器或真实后台登录态。
  - 必须继续保留现有日志表模型、写入服务、脱敏和接入点检查。
  - 必须覆盖新增控制器、两个视图、菜单 route、CSS 类和 `page_size` 最大 100。
- 任务目的: 对应 design 中“修改或新增静态检查/验收测试，保持无数据库依赖”的目标。
- 实现入口: tests/applog/AppLogStaticCheck.php:119 `$targets`；参考 tests/infosec/InfosecDnsStaticCheck.php:490 `$viewRules`
- 期望行为: `AppLogStaticCheck.php` 能检查 `SystemController` 继承 `BaseController`、`actionAccessLog`/`actionErrorLog` 存在、查询服务调用日志模型、菜单 route 存在、视图使用 `Html::encode()` 和分页、CSS 包含日志类、`page_size` 上限为 100。
- 范围边界:
  - 必须: 新增检查失败时按现有 `$failures` 汇总输出，成功时仍输出 `App log static check passed.`。
  - 不能: 不能删除或放宽现有对 `AppLogService`、模型、脱敏、忽略规则和登录/错误日志接入点的检查。
  - 不做: 不新增 PHPUnit 配置、Composer 脚本、数据库 fixture 或端到端浏览器测试。
- 验收标准:
  1. `php -l tests/applog/AppLogStaticCheck.php` → 输出 `No syntax errors detected`
  2. `php tests/applog/AppLogStaticCheck.php` → 输出 `App log static check passed.` 并以 0 退出
  3. `grep -n "SystemController\|access-log\|error-log\|icp-log-long-cell\|MAX_PAGE_SIZE" tests/applog/AppLogStaticCheck.php` → 能命中新日志页面静态检查规则
