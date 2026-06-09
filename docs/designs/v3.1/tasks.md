# Tasks - v3.1

## task-01 · 筛选区网格与操作区收敛
- 状态: pending
- 依赖: 无
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能修改 `date_begin`、`date_end`、`keyword`、`isp`、`province_name`、`city_name`、`merchant_id`、`batch_no`、`status`、`filter_status`、`is_export`、`page_size` 任一筛选参数名。
  - 必须保留省市联动 `data-role="province-filter"` / `data-role="city-filter"`、导出按钮 `data-role="export-submit"`、重置 URL 和导出 POST 行为。
  - 不能新增前端框架、构建流程或全局 CSS 依赖。
- 任务目的: 对应 PRD 的“筛选区与搜索栏精致化”，让漏覆盖发现页顶部筛选字段对齐稳定、间距统一、按钮区不挤压筛选项。
- 实现入口: modules/icp/views/infosec-dns/index.php:242; modules/icp/views/infosec-dns/index.php:250; web/css/icp/admin.css:342; web/css/icp/admin.css:348; web/css/icp/admin.css:366
- 期望行为: 筛选卡片继续展示开始日期、结束日期、关键字、运营商、省份、城市、数据来源/商户、批次号、业务状态、处理状态、导出状态、每页条数和“筛选/重置/导出当前筛选”三个操作；label、控件和按钮在 PC 下按稳定网格对齐，在窄屏下自然折行且互不重叠，整体字重更克制。
- 范围边界:
  - 必须: 仅通过当前视图结构的轻量类名补充和 `infosec-dns-*` 页面级样式调整筛选区布局、label 字重、控件高度、行距和按钮区分隔。
  - 不能: 不能改动 `modules/icp/controllers/InfosecDnsController.php`、`common/services/infosec/InfosecDnsQueryService.php`、导出服务、商户权限判断或默认筛选值。
  - 不做: 不新增筛选字段、不删除现有筛选字段、不改变分页大小选项。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "date_begin|date_end|keyword|province-filter|city-filter|export-submit|page_size" modules/icp/views/infosec-dns/index.php` -> 能命中全部既有筛选字段和交互 hook
  3. `rg -n "infosec-dns-filter-grid|infosec-dns-filter-actions|font-weight: (400|500|normal)|grid-template-columns" web/css/icp/admin.css` -> 能命中筛选网格、按钮区和轻量字重样式

## task-02 · 列表头部与批量操作区稳定化
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能修改 `data-role="batch-open"`、`data-role="batch-status"`、`data-role="batch-submit"`、`data-role="select-all"`、`data-role="row-check"` 的名称和绑定语义。
  - 必须保留批量打开、批量处理状态控件和当前页全选入口，不能把批量操作隐藏到不可见菜单中。
  - 不能改变 `web/js/icp/infosec-dns/index.js` 中批量打开、批量状态提交和提示信息的业务流程。
- 任务目的: 对应 PRD 的“插件研判、批量选择、当前页全选、批量打开和批量处理状态控件必须保持可识别且位置稳定”。
- 实现入口: modules/icp/views/infosec-dns/index.php:368; modules/icp/views/infosec-dns/index.php:371; web/css/icp/admin.css:373; web/css/icp/admin.css:377; web/js/icp/infosec-dns/index.js:13
- 期望行为: 列表卡片标题、批量打开按钮、批量处理状态下拉和应用按钮在常规 PC 宽度下水平关系清楚，在窄屏下按整组折行；全选 checkbox 和行 checkbox 位置保持稳定，批量控件不会遮挡标题或表格。
- 范围边界:
  - 必须: 调整列表 header、批量操作容器、input-group 宽度和移动端换行规则，保持 Bootstrap/AdminLTE 既有控件风格。
  - 不能: 不能改动批量状态接口 URL、CSRF payload、AJAX 提交字段、选择 ID 的读取方式或提示文案业务语义。
  - 不做: 不新增批量操作类型、不新增确认弹窗、不重写 `index.js` 为新架构。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "data-role=\"batch-open\"|data-role=\"batch-status\"|data-role=\"batch-submit\"|data-role=\"select-all\"|data-role=\"row-check\"" modules/icp/views/infosec-dns/index.php web/js/icp/infosec-dns/index.js` -> 能命中全部批量和选择 hook
  3. `rg -n "infosec-dns-list-header|infosec-dns-batch-actions|infosec-dns-batch-control|@media" web/css/icp/admin.css` -> 能命中列表头部、批量控件和响应式规则

## task-03 · 表格列宽与多行信息层级优化
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能修改表格读取的数据字段、列含义、空数据文案、域名安全链接策略和 `rel="noopener noreferrer"`。
  - 必须保留 `.table-responsive.infosec-dns-table-wrap` 横向滚动容器，不能让宽表在窄屏撑破页面。
  - 不能依赖大面积加粗表达层级，不能让长域名、长商户名称、长批次号或端口列表撑破单元格。
- 任务目的: 对应 PRD 的“表格排版与信息层级优化”，提升运营商/数据来源/批次、IP/端口/地域、网址、时间和操作入口的扫描效率。
- 实现入口: modules/icp/views/infosec-dns/index.php:396; modules/icp/views/infosec-dns/index.php:451; modules/icp/views/infosec-dns/index.php:456; modules/icp/views/infosec-dns/index.php:464; web/css/icp/admin.css:395; web/css/icp/admin.css:401; web/css/icp/admin.css:459; web/css/icp/admin.css:486
- 期望行为: 表格表头、主信息、辅助信息、域名列表、端口列表、地域、发现时间和操作列有明确但克制的视觉层级；长文本可换行或断词，域名多条展示和安全点击保持可用，插件研判按钮仍位于操作列且尺寸稳定。
- 范围边界:
  - 必须: 调整表格 `table-layout`、列宽、单元格内边距、主/辅文本类、域名列表、端口列表和操作列页面级样式。
  - 不能: 不能改动 `$splitDomainList`、`$safeUrl`、`$renderDomainLinks` 的安全语义，不能修改 `InfosecDns::canPluginJudge()` 或插件研判 URL 生成逻辑。
  - 不做: 不新增排序、筛选、懒加载、虚拟滚动或后端分页逻辑。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "infosec-dns-(table-wrap|table|cell-main|cell-sub|meta-cell|domain-list|domain-item|port-cell|action-cell)" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` -> 能命中表格层级和长文本相关类名
  3. `rg -n "rel' => 'noopener noreferrer'|data-role' => 'domain-url'|data-role' => 'plugin-verify'" modules/icp/views/infosec-dns/index.php` -> 能命中域名安全链接和插件研判 hook

## task-04 · 状态列紧凑组合展示
- 状态: pending
- 依赖: task-03
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
  - common/services/infosec/InfosecDnsStatus.php
- 关键约束:
  - 不能修改 `is_export`、`status`、`filter_status` 的枚举值、文案来源、状态判断、导出标记逻辑、批量处理逻辑或插件回传状态逻辑。
  - 必须保持展示顺序为导出状态、业务状态、处理状态。
  - 不能继续把导出状态、业务状态、处理状态逐条 label 化纵向排列为主要展示方式。
- 任务目的: 对应 PRD 的“状态列简洁化展示”，降低三类状态重复前缀和纵向堆叠带来的视觉噪音。
- 实现入口: modules/icp/views/infosec-dns/index.php:82; modules/icp/views/infosec-dns/index.php:104; modules/icp/views/infosec-dns/index.php:114; modules/icp/views/infosec-dns/index.php:467; web/css/icp/admin.css:541; common/services/infosec/InfosecDnsStatus.php:5
- 期望行为: 状态列以紧凑组合形式表达“导出/业务/处理”三类状态，可使用短前缀、分隔符、分组容器或横向换行组合；已导出/未导出、正常/废弃/人工删除、待处理/机器人待判定/已处理/处理失败颜色语义清楚，处理失败足够醒目但不过度放大；状态组件圆角不超过 12px。
- 范围边界:
  - 必须: 在视图局部渲染 helper 中复用 `$statusMaps` 和 `InfosecDnsStatus` 现有 map，配套 `infosec-dns-*` 状态类样式。
  - 不能: 不能修改 `common/services/infosec/InfosecDnsStatus.php` 的常量、map 返回值或状态选项，只允许将其列入校验边界。
  - 不做: 不新增业务状态、不改后端状态流转、不改变导出后标记、批量处理状态或插件结果写入。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php && php -l common/services/infosec/InfosecDnsStatus.php` -> 均输出 `No syntax errors detected`
  2. `rg -n "导出|业务|处理|infosec-dns-status-(group|pill|value|prefix|compact)|renderStatus" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` -> 能命中紧凑状态结构和三类状态顺序
  3. `rg -n "FILTER_FAILED|badge-danger|status.*failed|处理失败|border-radius: (1[0-2]|[0-9])px" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css common/services/infosec/InfosecDnsStatus.php` -> 能命中失败状态醒目语义和不超过 12px 的圆角规则

## task-05 · 补充漏覆盖页面视觉结构静态检查
- 状态: pending
- 依赖: task-04
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能把静态检查写成依赖数据库、浏览器、截图服务或外部网络的集成测试。
  - 必须保留已有信安漏覆盖 API、插件、RBAC、导出、批量状态和路由断言，不能为通过新检查而放宽旧检查。
  - 不能把测试目标扩大到全站 AdminLTE 样式或其他 ICP 页面。
- 任务目的: 为 v3.1 漏覆盖发现页样式收敛补齐机械化验收，防止后续改动破坏筛选区、表格、状态列和交互 hook。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:200; tests/infosec/InfosecDnsStaticCheck.php:220; web/js/icp/infosec-dns/index.js:13
- 期望行为: `InfosecDnsStaticCheck.php` 能验证 v3.1 关键页面级类名、筛选参数、批量/插件 `data-role`、状态紧凑结构、长文本换行样式和响应式规则仍存在；脚本失败时输出可定位的缺失项描述。
- 范围边界:
  - 必须: 使用现有 `$assertMatches`、`$assertNotMatches`、`$assertContainsInOrder` 等正则断言风格追加检查。
  - 不能: 不能引入 PHPUnit 配置、Node 构建、浏览器自动化或快照图片。
  - 不做: 不校验真实数据库数据、不模拟点击批量打开或插件研判窗口、不新增端到端测试。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsStaticCheck.php && php -l modules/icp/views/infosec-dns/index.php` -> 均输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsStaticCheck.php` -> 输出 `Infosec DNS static checks passed.` 或脚本当前成功文案并以 0 退出
  3. `rg -n "infosec-dns-filter-grid|infosec-dns-batch-actions|infosec-dns-status|data-role=\\\\\"plugin-verify\\\\\"|overflow-wrap" tests/infosec/InfosecDnsStaticCheck.php` -> 能命中新增 v3.1 视觉结构断言
