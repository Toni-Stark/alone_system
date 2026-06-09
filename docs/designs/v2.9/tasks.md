# Tasks - v2.9

## task-01 · 统一 module-admin 后台壳层视觉
- 状态: pending
- 依赖: 无
- 文件范围:
  - web/css/module-admin.css
  - views/layouts/module-admin.php
  - views/layouts/module-admin/_navbar.php
  - views/layouts/module-admin/_sidebar.php
  - views/layouts/module-admin/_breadcrumbs.php
- 关键约束:
  - 不能改动 `common/services/menu/AppMenuService.php` 的 ICP 菜单结构、路由、activeRoutes、placeholder 或 RBAC group 注入规则。
  - 必须继续保留 body 上的 `module-admin`、`module-admin-icp` 等上下文类和 AdminLTE `sidebar-mini` 行为。
  - 不能引入全局 reset、远程字体或新的前端构建链路。
- 任务目的: 对应 PRD 的“ICP 后台壳层视觉统一”和导航/顶部栏/面包屑一致性目标。
- 实现入口: web/css/module-admin.css:1; views/layouts/module-admin.php:27; views/layouts/module-admin/_navbar.php:155; views/layouts/module-admin/_sidebar.php:201; views/layouts/module-admin/_breadcrumbs.php:76
- 期望行为: ICP 后台任意页面的顶部栏、侧边栏、品牌区、页面标题、面包屑、内容背景和折叠侧边栏状态呈现统一后台视觉层级，placeholder 菜单仍是禁用态，长用户名和长菜单文案不会撑破布局。
- 范围边界:
  - 必须: 只通过现有布局 class、AdminLTE 语义 class 和 `body.module-admin`/`body.module-admin-icp` 作用域补强视觉样式。
  - 不能: 修改员工登录态、应用切换、退出入口、权限过滤、菜单 active 计算或侧边栏 treeview 数据结构。
  - 不做: 不新增后台模块、不替换 AdminLTE、不修改 `ModuleAdminContextResolver` 的上下文解析。
- 验收标准:
  1. `php -l views/layouts/module-admin.php && php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php && php -l views/layouts/module-admin/_breadcrumbs.php` → 均输出 `No syntax errors detected`
  2. `grep -n "module-admin-icp\\|module-admin-navbar\\|module-admin-sidebar\\|module-admin-page-title" web/css/module-admin.css` → 至少命中 ICP 上下文、顶部栏、侧边栏和标题样式
  3. `grep -n "nav-link.*disabled\\|placeholder" views/layouts/module-admin/_sidebar.php` → 能命中 placeholder 禁用态渲染逻辑

## task-02 · 沉淀后台通用组件样式
- 状态: pending
- 依赖: task-01
- 文件范围:
  - web/css/module-admin.css
  - assets/ModuleAdminAsset.php
  - assets/IcpAsset.php
  - modules/home/views/rbac/_status.php
- 关键约束:
  - 不能改动表单字段名、HTTP method、提交地址、CSRF、AJAX data-role、JS 选择器或接口响应解析逻辑。
  - 必须继续通过 `ModuleAdminAsset` 加载 `css/module-admin.css`，通过 `IcpAsset` 加载 `css/icp/admin.css`。
  - 不能把业务页面专属布局强行写成全局规则，避免影响登录页和普通站点页。
- 任务目的: 对应 PRD 的“内容区组件样式统一”，让卡片、筛选区、表格、按钮、徽章、空态和分页形成可复用后台视觉语言。
- 实现入口: web/css/module-admin.css:403; web/css/module-admin.css:418; web/css/module-admin.css:451; web/css/module-admin.css:547; web/css/module-admin.css:628; assets/ModuleAdminAsset.php:13; assets/IcpAsset.php:13; modules/home/views/rbac/_status.php:10
- 期望行为: `card`、筛选 toolbar、表格容器、长文本单元格、按钮、状态 badge、空态、分页和批量操作在 ICP 页面与 RBAC 页面中有一致的间距、边框、颜色语义、hover/focus/disabled 状态，并在窄屏下纵向堆叠不重叠。
- 范围边界:
  - 必须: 使用 `body.module-admin` 作用域和现有 `admin-*`、`rbac-*`、`icp-*` class 扩展样式。
  - 不能: 修改 ActiveDataProvider、分页参数、筛选参数、导出逻辑或批量状态处理逻辑。
  - 不做: 不重构业务 JS，不新增 CSS 预处理器，不创建新的 AssetBundle。
- 验收标准:
  1. `php -l assets/ModuleAdminAsset.php && php -l assets/IcpAsset.php && php -l modules/home/views/rbac/_status.php` → 均输出 `No syntax errors detected`
  2. `grep -n "admin-filter-toolbar\\|admin-table-container\\|admin-empty-state\\|admin-status-badge\\|admin-pagination" web/css/module-admin.css` → 五类通用组件样式均能命中
  3. `grep -n "css/module-admin.css" assets/ModuleAdminAsset.php && grep -n "css/icp/admin.css" assets/IcpAsset.php` → 两个资源入口仍加载原 CSS 文件

## task-03 · 优化 ICP 仪表盘与工具查询页
- 状态: pending
- 依赖: task-02
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/default/index.php
  - modules/icp/views/tool/ip-query.php
  - modules/icp/views/tool/icp-query.php
  - web/js/icp/tools/icp-query.js
- 关键约束:
  - 不能改动 IP 查询本地处理算法、备案查询 AJAX 地址、请求 method、`data-role` 名称或结果解析结构。
  - 必须保留 `modules/icp/views/tool/ip-query.php` 和 `modules/icp/views/tool/icp-query.php` 中现有 JS 注册依赖 `IcpAsset::class`。
  - 不能把“暂未接入”的工具入口变为可点击链接。
- 任务目的: 对应 PRD 的“ICP 关键业务页面视觉优化”，覆盖工具集合、IP 查询和备案查询的输入区、结果区、提示状态与空态可读性。
- 实现入口: modules/icp/controllers/DefaultController.php:7; modules/icp/controllers/ToolController.php:12; modules/icp/views/default/index.php:40; modules/icp/views/tool/ip-query.php:13; modules/icp/views/tool/icp-query.php:18; web/css/icp/admin.css:29; web/css/icp/admin.css:114; web/css/icp/admin.css:197
- 期望行为: 工具集合页以清晰入口卡片区分已接入和暂未接入工具；IP 查询保持左右输入/结果布局并强化告警与命中操作层级；备案查询保持域名输入、数量提示、查询中、空态、失败态和结果表格流程，所有状态在桌面和手机宽度下不重叠。
- 范围边界:
  - 必须: 保留 `data-icp-ip-query`、`data-icp-icp-query`、`data-role="ranges"`、`data-role="targets"`、`data-role="domains"`、`data-role="result-body"` 等 JS 钩子。
  - 不能: 修改 `ToolController::actionIcpQuerySearch()` 的接口契约或前端 fetch 参数。
  - 不做: 不实现机构查询或其他暂未接入工具，不新增远程图片、营销式 hero 或装饰背景。
- 验收标准:
  1. `php -l modules/icp/views/default/index.php && php -l modules/icp/views/tool/ip-query.php && php -l modules/icp/views/tool/icp-query.php` → 均输出 `No syntax errors detected`
  2. `grep -n "data-role=\"ranges\"\\|data-role=\"targets\"\\|data-role=\"domains\"\\|data-role=\"result-body\"" modules/icp/views/tool/ip-query.php modules/icp/views/tool/icp-query.php` → 四类 JS 钩子均能命中
  3. `grep -n "icp-tool-entry-card\\|icp-ip-query-layout\\|icp-query-result-surface\\|@media (max-width: 575.98px)" web/css/icp/admin.css` → 工具页、查询页和移动端规则均能命中

## task-04 · 优化信安漏覆盖列表视觉与宽表格
- 状态: pending
- 依赖: task-02
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能改动信安漏覆盖筛选、导出、批量处理、插件研判的接口 URL、请求参数、CSRF 或 `data-role` 钩子。
  - 必须保持表格横向滚动限制在 `.infosec-dns-table-wrap` 内，不能造成页面级横向溢出。
  - 不能修改 `InfosecDnsStatus` 状态映射和控制器业务逻辑。
- 任务目的: 对应 PRD 的“信安漏覆盖列表页需优化筛选表单、总数展示、批量打开、批量处理状态、数据表格、插件研判入口、分页和空态布局”。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:60; modules/icp/views/infosec-dns/index.php:224; modules/icp/views/infosec-dns/index.php:239; modules/icp/views/infosec-dns/index.php:360; modules/icp/views/infosec-dns/index.php:385; web/css/icp/admin.css:312
- 期望行为: 信安漏覆盖页面的筛选 grid、总数 badge、导出按钮、批量操作、notice、空态、状态堆叠、域名/批次/位置/长文本列和分页在大量列与窄屏下可扫读，插件研判按钮可见但不可用状态稳定。
- 范围边界:
  - 必须: 保留 `data-infosec-dns-page`、`data-role="select-all"`、`row-check`、`batch-status`、`batch-submit`、`batch-open`、`export-submit`、`plugin-verify`。
  - 不能: 修改 `web/js/icp/infosec-dns/index.js` 的选择器名称、fetch URL 读取方式或批量提交 payload。
  - 不做: 不新增信安漏覆盖字段、不改变数据库、不改导出上限和商户隔离逻辑。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "data-role=\"select-all\"\\|data-role=\"batch-submit\"\\|data-role=\"plugin-verify\"\\|data-role=\"notice\"" modules/icp/views/infosec-dns/index.php` → 关键 JS 钩子均能命中
  3. `grep -n "infosec-dns-filter-grid\\|infosec-dns-table-wrap\\|infosec-dns-status-stack\\|infosec-dns-empty" web/css/icp/admin.css` → 筛选、宽表格、状态和空态样式均能命中

## task-05 · 统一访问日志与错误日志页面
- 状态: pending
- 依赖: task-02
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/system/access-log.php
  - modules/icp/views/system/error-log.php
  - tests/applog/AppLogStaticCheck.php
- 关键约束:
  - 不能改动日志筛选字段名、GET 参数、分页参数、ActiveDataProvider 查询逻辑或日志模型。
  - 必须保留长 URL、请求参数、错误详情和堆栈摘要的可查看性，不能用 CSS 直接隐藏内容。
  - 不能把访问日志和错误日志拆成新的控制器或新路由。
- 任务目的: 对应 PRD 的“访问日志和错误日志页面需与 ICP 列表页保持一致的筛选、表格、长文本和分页体验”。
- 实现入口: modules/icp/controllers/SystemController.php:19; modules/icp/controllers/SystemController.php:44; modules/icp/views/system/access-log.php:105; modules/icp/views/system/access-log.php:199; modules/icp/views/system/error-log.php:142; modules/icp/views/system/error-log.php:237; web/css/icp/admin.css:634
- 期望行为: 访问日志和错误日志页面的筛选卡片、结果表格、来源/目标 badge、详情文本、空数据行、分页 footer 与信安列表共享后台视觉密度，长 URL 和错误内容在单元格内换行或滚动而不撑破页面。
- 范围边界:
  - 必须: 保留 `date_begin`、`date_end`、`app_id`、`staff_name`、`target_url`、`request_uri`、`content`、`ip`、`page_size` 等筛选参数。
  - 不能: 修改 `AppLogQueryService`、`AppAccessLog`、`AppErrLogs` 或控制器返回数据。
  - 不做: 不新增日志导出、详情弹窗、异步加载或新的日志分类。
- 验收标准:
  1. `php -l modules/icp/views/system/access-log.php && php -l modules/icp/views/system/error-log.php && php -l tests/applog/AppLogStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "name=\"date_begin\"\\|name=\"target_url\"\\|name=\"request_uri\"\\|name=\"content\"" modules/icp/views/system/access-log.php modules/icp/views/system/error-log.php` → 关键筛选参数仍在视图中
  3. `grep -n "icp-access-log-page\\|icp-access-log-details\\|table-responsive\\|pagination" web/css/icp/admin.css modules/icp/views/system/access-log.php modules/icp/views/system/error-log.php` → 日志页长文本、表格和分页样式/结构均能命中

## task-06 · 调整 ICP 下 RBAC 页面继承统一样式
- 状态: pending
- 依赖: task-02
- 文件范围:
  - web/css/module-admin.css
  - modules/home/views/rbac/staff/index.php
  - modules/home/views/rbac/staff/form.php
  - modules/home/views/rbac/auth/index.php
  - modules/home/views/rbac/_tree.php
- 关键约束:
  - 不能修改 RBAC 控制器、路由生成、权限校验、员工状态切换、岗位授权保存或 JS data-* 钩子。
  - 必须保持部门、岗位、员工、权限、岗位授权页面通过现有 module-admin 布局自然继承样式。
  - 不能把 `/home/rbac/*`、`/home/icp/rbac/*` 等硬编码旧入口写回视图。
- 任务目的: 对应 PRD 的“ICP 模块下复用的 RBAC 管理页面需自然继承通用后台组件风格，不出现明显割裂”。
- 实现入口: web/css/module-admin.css:674; web/css/module-admin.css:1205; web/css/module-admin.css:1310; web/css/module-admin.css:1418; modules/home/views/rbac/staff/index.php:30; modules/home/views/rbac/staff/form.php:24; modules/home/views/rbac/auth/index.php:13; modules/home/views/rbac/_tree.php:19
- 期望行为: RBAC 列表、树形层级、员工表单、授权页面、状态 badge、操作按钮和复选区域与 ICP 后台通用卡片/表格/表单规则一致，窄屏下按钮和树节点可以换行排列而不溢出。
- 范围边界:
  - 必须: 保留 `admin-filter-toolbar`、`rbac-admin-table`、`rbac-tree`、`rbac-auth-*`、`rbac-staff-form-*` 等现有 class 作为样式入口。
  - 不能: 修改 `data-role-url`、`data-actions-url`、`data-save-url`、`data-staff-status-submit`、`data-action-status-submit` 等 JS 钩子。
  - 不做: 不改 RBAC 数据模型、服务、权限资源、菜单组或 URL rule。
- 验收标准:
  1. `php -l modules/home/views/rbac/staff/index.php && php -l modules/home/views/rbac/staff/form.php && php -l modules/home/views/rbac/auth/index.php && php -l modules/home/views/rbac/_tree.php` → 均输出 `No syntax errors detected`
  2. `grep -n "rbac-admin-table\\|rbac-tree-card\\|rbac-auth-card\\|rbac-staff-form-card" web/css/module-admin.css` → RBAC 列表、树、授权、表单样式均能命中
  3. `! grep -R -n -E "['\\\"]?/home/(icp/)?rbac|module_name['\\\"]?[[:space:]]*=>[[:space:]]*['\\\"]icp" modules/home/views/rbac` → 无硬编码旧 RBAC 入口命中且命令退出码为 0

## task-07 · 补充 UI 静态检查与回归入口
- 状态: pending
- 依赖: task-03, task-04, task-05, task-06
- 文件范围:
  - tests/icp/IcpAdminUiStaticCheck.php (新建)
  - scripts/check-rbac.sh
  - tests/rbac/ModuleAdminLayoutSmoke.php
  - tests/icp/IpQueryStaticCheck.php
  - tests/icp/IcpQueryStaticCheck.php
- 关键约束:
  - 不能新增浏览器自动化依赖、前端构建依赖或需要真实数据库数据的测试。
  - 必须使用轻量静态断言覆盖布局资源、ICP 工具页、信安列表、日志页、RBAC 继承样式和关键 JS 钩子。
  - 不能让检查脚本误报合法权限资源字符串 `home/rbac/*` 为可点击旧 URL。
- 任务目的: 对应 PRD 的“样式升级不导致现有 smoke/static check 失败，并覆盖仪表盘/工具集合、IP 查询、备案查询、信安漏覆盖、访问日志、错误日志和至少一个 RBAC 页面”。
- 实现入口: scripts/check-rbac.sh:12; scripts/check-rbac.sh:290; tests/rbac/ModuleAdminLayoutSmoke.php; tests/icp/IpQueryStaticCheck.php; tests/icp/IcpQueryStaticCheck.php; tests/icp/IcpAdminUiStaticCheck.php (新建)
- 期望行为: 新增静态检查能机械验证 v2.9 UI 改造的资源加载、布局 class、关键 data-role、宽表格容器、长文本 class、移动端规则和 RBAC 样式入口；`scripts/check-rbac.sh` 纳入该检查，原有 smoke/static check 继续通过。
- 范围边界:
  - 必须: 新检查只读取文件内容并用正则/字符串断言，不访问外部网络、不启动浏览器。
  - 不能: 跳过现有 `IpQueryStaticCheck`、`IcpQueryStaticCheck`、`ModuleAdminLayoutSmoke` 或放宽它们已有断言。
  - 不做: 不做视觉截图对比、不访问真实后台、不创建测试数据库夹具。
- 验收标准:
  1. `php -l tests/icp/IcpAdminUiStaticCheck.php && php -l tests/rbac/ModuleAdminLayoutSmoke.php && php -l tests/icp/IpQueryStaticCheck.php && php -l tests/icp/IcpQueryStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "IcpAdminUiStaticCheck.php" scripts/check-rbac.sh` → 检查脚本至少 1 行命中新测试
  3. `php tests/icp/IcpAdminUiStaticCheck.php && bash scripts/check-rbac.sh` → 新 UI 静态检查退出码为 0，且脚本输出 `RBAC static checks passed.`
