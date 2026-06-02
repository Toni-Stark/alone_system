# Tasks - v2.1

## task-01 · 沉淀后台通用样式组件
- 状态: pending
- 依赖: 无
- 文件范围:
  - web/css/module-admin.css
- 关键约束:
  - 不能修改 assets/AdminLteAsset.php、assets/ModuleAdminAsset.php 或引入 AdminLTE 2 / Bootstrap 3 资源。
  - 必须限定选择器作用域，优先使用 body.module-admin、.admin-*、.rbac-*、.application-* 等业务类名。
- 任务目的: 为 RBAC、应用入口、辅助页提供统一筛选区、列表、空状态、树形、授权双栏和表单视觉基础。
- 实现入口: web/css/module-admin.css:1
- 期望行为: 后台通用 CSS 中具备可复用的卡片头操作区、筛选工具栏、表格容器、长文本单元格、状态 badge、空状态、分页区、批量操作条、入口卡片、树形列表、授权双栏和表单页样式。
- 范围边界:
  - 必须: 保留现有 body.module-admin、侧边栏、导航、面包屑和内容区布局规则。
  - 不能: 直接全局重写 .table、.card、.btn、.badge 等 Bootstrap/AdminLTE 类导致非后台页面受影响。
  - 不做: 不调整任何路由、控制器、AssetBundle 依赖或 JS 行为。
- 验收标准:
  1. `grep -n "admin-filter-toolbar" web/css/module-admin.css` -> 至少输出 1 行。
  2. `grep -n "rbac-tree" web/css/module-admin.css` -> 至少输出 1 行。
  3. `grep -n "admin-empty-state" web/css/module-admin.css` -> 至少输出 1 行。

## task-02 · 统一 RBAC 员工与权限列表页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/home/views/rbac/staff/index.php
  - modules/home/views/rbac/action/index.php
  - modules/home/views/rbac/_status.php
  - web/js/rbac/staff.js
  - web/js/rbac/action.js
- 关键约束:
  - 不能把员工或权限状态变更从 POST 表单改为 GET 链接。
  - 必须保留 staff/index.php 的 keyword、dept_id、status 参数名和 action/index.php 的 level1_name、level2_name、title 参数名。
- 任务目的: 对应 PRD 中 RBAC 列表页筛选、表格、状态标签、操作按钮和空状态统一目标。
- 实现入口: modules/home/views/rbac/staff/index.php:28; modules/home/views/rbac/action/index.php:25; modules/home/views/rbac/_status.php:1; web/js/rbac/staff.js:1; web/js/rbac/action.js:1
- 期望行为: 员工管理和权限管理页面使用统一筛选工具栏、响应式表格、长文本换行类、紧凑操作按钮和统一空状态；状态 badge 颜色语义一致，原有 JS 选择器和确认逻辑仍可绑定。
- 范围边界:
  - 必须: 保留新增、编辑、复制、停用、恢复、启用、禁用的原 href、form action、method 和 data-* 属性。
  - 不能: 删除现有 flash 提示、CSRF 保护、rbacRoute/rbacUrl 调用或 Yii HTML 编码。
  - 不做: 不修改 Staff、Action 模型、控制器、查询服务或 RBAC 权限判断。
- 验收标准:
  1. `php -l modules/home/views/rbac/staff/index.php && php -l modules/home/views/rbac/action/index.php && php -l modules/home/views/rbac/_status.php` -> 均输出 No syntax errors detected。
  2. `grep -n "admin-filter-toolbar" modules/home/views/rbac/staff/index.php modules/home/views/rbac/action/index.php` -> 两个文件均有命中。
  3. `grep -n "method.*post\\|beginForm(.*'post'" modules/home/views/rbac/staff/index.php modules/home/views/rbac/action/index.php` -> 状态变更 POST 表单仍有命中。

## task-03 · 统一 RBAC 角色与部门树形页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/home/views/rbac/role/index.php
  - modules/home/views/rbac/department/index.php
  - modules/home/views/rbac/_tree.php
  - modules/home/views/rbac/_status.php
- 关键约束:
  - 不能改变角色树和部门树的递归数据结构、节点字段或状态提交方式。
  - 必须保证深层节点在窄屏下允许内容和操作按钮换行。
- 任务目的: 对应设计文档中角色管理、部门管理树形层级页面的卡片头、统计说明、状态标签和行内操作统一目标。
- 实现入口: modules/home/views/rbac/role/index.php:67; modules/home/views/rbac/department/index.php:22; modules/home/views/rbac/_tree.php:14; modules/home/views/rbac/_status.php:1
- 期望行为: 角色树和部门树保留原层级与递归渲染，但节点头、缩进、状态 badge、统计说明、空状态和操作按钮使用统一 RBAC 树形样式，窄屏下不横向失控。
- 范围边界:
  - 必须: 保留停用/恢复规则说明、原 POST 状态表单和所有节点链接生成逻辑。
  - 不能: 引入前端树插件、改造为 Ajax 树或复制 cms_v2 的 box/label/pull-right 写法。
  - 不做: 不新增角色、部门业务字段或调整层级计算逻辑。
- 验收标准:
  1. `php -l modules/home/views/rbac/role/index.php && php -l modules/home/views/rbac/department/index.php && php -l modules/home/views/rbac/_tree.php` -> 均输出 No syntax errors detected。
  2. `grep -n "rbac-tree" modules/home/views/rbac/role/index.php modules/home/views/rbac/department/index.php modules/home/views/rbac/_tree.php` -> 至少 2 个文件有命中。
  3. `grep -n "beginForm(.*'post'" modules/home/views/rbac/role/index.php modules/home/views/rbac/_tree.php` -> 状态变更 POST 表单仍有命中。

## task-04 · 统一 RBAC 授权页与表单页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/home/views/rbac/auth/index.php
  - modules/home/views/rbac/staff/form.php
  - modules/home/views/rbac/action/form.php
  - modules/home/views/rbac/role/form.php
  - modules/home/views/rbac/department/form.php
- 关键约束:
  - 不能改变 role_id、action_ids、部门/角色加载 URL、权限树加载 URL、保存 URL 或表单字段名。
  - 必须保留 ActiveForm、验证提示、提交方法和 auth.js 依赖的数据接口。
- 任务目的: 对应 PRD 中角色授权双栏结构和员工/权限/角色/部门新增编辑表单统一后台视觉的目标。
- 实现入口: modules/home/views/rbac/auth/index.php:13; modules/home/views/rbac/staff/form.php:24; modules/home/views/rbac/action/form.php:23; modules/home/views/rbac/role/form.php:19; modules/home/views/rbac/department/form.php:15
- 期望行为: 授权页左侧选择与员工影响范围、右侧权限树、保存按钮、提示区和已选数量使用统一授权页布局；五个表单页使用一致卡片、表单行、提示信息和底部按钮区。
- 范围边界:
  - 必须: 保留 web/js/rbac/auth.js 现有部门/角色加载、权限树加载、保存请求和已选数量更新机制。
  - 不能: 把授权保存改成普通 GET、删除 CSRF 数据、移除字段 HTML 编码或改动控制器行为。
  - 不做: 不重写 auth.js 的业务流程，不新增权限继承或批量授权能力。
- 验收标准:
  1. `php -l modules/home/views/rbac/auth/index.php && php -l modules/home/views/rbac/staff/form.php && php -l modules/home/views/rbac/action/form.php && php -l modules/home/views/rbac/role/form.php && php -l modules/home/views/rbac/department/form.php` -> 均输出 No syntax errors detected。
  2. `grep -n "rbac-auth" modules/home/views/rbac/auth/index.php` -> 至少输出 1 行。
  3. `grep -n "name=\"role_id\"\\|action_ids" modules/home/views/rbac/auth/index.php web/js/rbac/auth.js` -> 授权字段仍有命中。

## task-05 · 统一 ICP 工具入口与查询工具页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/default/index.php
  - modules/icp/views/tool/ip-query.php
  - modules/icp/views/tool/icp-query.php
- 关键约束:
  - 不能改名或删除 IP 查询的 data-role="ranges"、targets、result、submit 以及备案查询的 CSRF、查询 URL、loading、result-wrap 数据属性。
  - 必须继续使用当前 IcpAsset 资源链路，不引入 CDN 或 cms_v2 静态资源。
- 任务目的: 对应 ICP 工具集合、IP 查询和备案查询页面布局、按钮、告警、加载态、结果区统一目标。
- 实现入口: web/css/icp/admin.css:29; modules/icp/views/default/index.php:36; modules/icp/views/tool/ip-query.php:13; modules/icp/views/tool/icp-query.php:18
- 期望行为: ICP 工具集合呈现为后台业务入口卡片；IP 查询和备案查询保留原 DOM 数据角色与 Ajax 行为，输入区、按钮区、告警区、加载态和结果区在桌面与窄屏下布局稳定。
- 范围边界:
  - 必须: 保留已有工具 URL、不可用工具禁用展示、查询接口、CSRF、错误摘要和结果表格字段。
  - 不能: 新增未接入工具路由、改写 IP 前端筛选算法或改变备案查询请求格式。
  - 不做: 不修改 web/js/icp/tools/ip-query.js、web/js/icp/tools/icp-query.js 或任何服务端查询逻辑，除非仅为类名兼容且不变更业务。
- 验收标准:
  1. `php -l modules/icp/views/default/index.php && php -l modules/icp/views/tool/ip-query.php && php -l modules/icp/views/tool/icp-query.php` -> 均输出 No syntax errors detected。
  2. `grep -n "icp-tool-entry\\|icp-app-entry" web/css/icp/admin.css modules/icp/views/default/index.php` -> 工具入口样式或类名有命中。
  3. `grep -n "data-role=\"ranges\"\\|data-role=\"result-wrap\"\\|data-role=\"loading\"" modules/icp/views/tool/ip-query.php modules/icp/views/tool/icp-query.php` -> 原关键数据角色仍有命中。

## task-06 · 统一信安漏覆盖筛选列表页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能改变筛选字段名、导出 URL、批量处理 URL、CSRF 数据属性或批量处理仅作用于当前页勾选记录的行为。
  - 必须保留 LinkPager、当前筛选导出文案和表格横向滚动能力。
- 任务目的: 对应信安漏覆盖列表筛选卡片、列表卡片、导出当前筛选、批量操作、状态 badge、空状态和分页视觉统一目标。
- 实现入口: modules/icp/views/infosec-dns/index.php:88; web/css/icp/admin.css:209; web/js/icp/infosec-dns/index.js:1
- 期望行为: 漏覆盖页面保留现有筛选、分页、导出和批量状态能力，筛选项响应式排列，表格字段密度适中且长域名、端口、批次号、省市可换行，空状态和分页区结构稳定。
- 范围边界:
  - 必须: 保留 data-infosec-dns-page、data-batch-status-url、data-role="select-all"、batch-status、batch-submit、notice 等 JS 依赖入口。
  - 不能: 重写 InfosecDnsController、查询服务、导出服务、状态枚举或导出上限配置。
  - 不做: 不新增跨页批量处理、隐式导出全部数据或商户权限变更。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 No syntax errors detected。
  2. `grep -n "data-infosec-dns-page\\|data-role=\"batch-submit\"\\|data-role=\"export-submit\"" modules/icp/views/infosec-dns/index.php` -> 三类数据入口均有命中。
  3. `grep -n "infosec-dns-empty\\|infosec-dns-pager\\|infosec-dns-domain-cell" web/css/icp/admin.css modules/icp/views/infosec-dns/index.php` -> 空状态、分页或长文本约束有命中。

## task-07 · 统一后台首页与应用选择页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - web/css/module-admin.css
  - modules/home/views/default/index.php
  - modules/home/views/default/application.php
- 关键约束:
  - 不能改变 ICP、ISP 入口 URL、可访问应用过滤结果、进入应用链接或 beginPage/head/beginBody/endBody/endPage 调用。
  - 必须清理 application.php 中可迁移的独立内联样式，保留必要的独立渲染能力。
- 任务目的: 对应应用入口、后台首页统一为后台业务入口样式并清理历史占位说明的目标。
- 实现入口: modules/home/views/default/index.php:25; modules/home/views/default/application.php:19; web/css/module-admin.css:84
- 期望行为: 后台首页和应用选择页使用统一入口卡片、状态、按钮和空状态样式；应用名称、模块标识和描述长文本可换行，独立应用选择页仍能正确注册页面资源并展示授权应用。
- 范围边界:
  - 必须: 保留当前账号授权应用过滤后的渲染逻辑、homeUrl 跳转和无应用空状态。
  - 不能: 新增业务跳转、恢复基础路由占位说明或把应用选择页改成营销式 hero 页面。
  - 不做: 不修改应用注册、访问权限链路、控制器或 AppAsset/ModuleAdminAsset 依赖。
- 验收标准:
  1. `php -l modules/home/views/default/index.php && php -l modules/home/views/default/application.php` -> 均输出 No syntax errors detected。
  2. `grep -n "application-list\\|application-button" web/css/module-admin.css modules/home/views/default/application.php` -> 应用选择样式迁移或类名有命中。
  3. `grep -n "基础路由占位" modules/home/views/default/index.php modules/home/views/default/application.php` -> 无输出。

## task-08 · 统一后台辅助页与错误页
- 状态: pending
- 依赖: task-01
- 文件范围:
  - web/css/module-admin.css
  - modules/home/views/default/forbidden.php
  - modules/home/views/default/error.php
  - modules/home/views/user/profile.php
  - views/site/error.php
- 关键约束:
  - 不能改变访问控制判断、错误消息编码、异常信息展示边界、微信绑定/解绑 URL 或个人资料字段来源。
  - 必须保证站点通用 error 页只做最小范围样式约束，不强行依赖后台布局。
- 任务目的: 对应禁止访问页、错误页、个人资料页等后台辅助页面在标题、提示区、按钮和内容宽度上与后台主布局一致的目标。
- 实现入口: modules/home/views/default/forbidden.php:124; modules/home/views/default/error.php:11; modules/home/views/user/profile.php:36; views/site/error.php:11; web/css/module-admin.css:84
- 期望行为: 禁止访问、后台错误、站点错误和个人资料页具备一致的提示区、内容宽度、状态标签、按钮和字段展示；错误与绑定状态文本保持可读并继续按 Yii HTML 编码输出。
- 范围边界:
  - 必须: 保留 forbidden.php 的独立页面生命周期调用、error.php 的错误消息输出、profile.php 的登录账号和微信绑定状态展示。
  - 不能: 弱化错误详情可读性、删除返回按钮、移除 flash 提示或更改认证/绑定相关链接。
  - 不做: 不重构登录页，不新增个人资料编辑能力，不调整 HTTP 状态或异常处理器。
- 验收标准:
  1. `php -l modules/home/views/default/forbidden.php && php -l modules/home/views/default/error.php && php -l modules/home/views/user/profile.php && php -l views/site/error.php` -> 均输出 No syntax errors detected。
  2. `grep -n "admin-assist\\|admin-error\\|admin-profile" web/css/module-admin.css modules/home/views/default/forbidden.php modules/home/views/default/error.php modules/home/views/user/profile.php views/site/error.php` -> 辅助页样式或类名有命中。
  3. `grep -n "Html::encode" modules/home/views/default/forbidden.php modules/home/views/default/error.php modules/home/views/user/profile.php views/site/error.php` -> 每个页面仍有编码输出命中。
