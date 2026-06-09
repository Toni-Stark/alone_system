# Tasks - v3.0

## task-01 · 筛选表单轻量化
- 状态: pending
- 依赖: 无
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
  - assets/IcpAsset.php
- 关键约束:
  - 不能修改筛选表单的字段名、提交地址、提交方式、CSRF 输出和省市联动 `data-role`。
  - 必须继续通过 `assets/IcpAsset.php` 加载 `web/css/icp/admin.css`，不新增前端框架或独立页面样式文件。
- 任务目的: 对应 PRD 的“筛选表单轻量化”，让 `/icp/infosec/dns/index` 顶部筛选区 label、控件、间距和按钮层级更轻、更一致。
- 实现入口: modules/icp/views/infosec-dns/index.php:239, web/css/icp/admin.css:347, assets/IcpAsset.php:10
- 期望行为: 筛选区保留开始日期、结束日期、关键字、运营商、省份、城市、数据来源/商户、批次号、业务状态、处理状态、导出状态、每页条数和三个操作按钮；label 不再加粗，控件高度、行距、间距和换行表现统一，按钮区不会挤压筛选控件。
- 范围边界:
  - 必须: 只使用 `infosec-dns-*` 页面级选择器调整筛选卡片、筛选网格、label、控件和按钮区视觉。
  - 不能: 不能改动 `InfosecDnsController::actionIndex()`、`InfosecDnsQueryService`、导出服务或任何筛选参数语义。
  - 不做: 不新增筛选项、不删除筛选项、不改变商户权限下的只读/可选展示逻辑。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php && php -l assets/IcpAsset.php` -> 均输出 `No syntax errors detected`
  2. `rg -n "font-weight: (400|500)|font-weight: normal" web/css/icp/admin.css` -> 能命中 `.infosec-dns-filter-grid label` 附近的轻量字重规则
  3. `rg -n "date_begin|date_end|keyword|province-filter|city-filter|export-submit" modules/icp/views/infosec-dns/index.php` -> 能命中原筛选字段和导出 hook

## task-02 · 表格信息层级与长文本可读性优化
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能修改表格列使用的数据字段、批量选择 checkbox、批量打开、批量处理状态或插件研判事件 hook。
  - 必须保留 `.table-responsive.infosec-dns-table-wrap` 横向滚动容器，窄屏下不得让表格撑破卡片。
- 任务目的: 对应 PRD 的“数据表格信息层级优化”，提升 ID、运营商/商户/批次、IP/端口/地域、域名、时间和操作入口的扫描效率。
- 实现入口: modules/icp/views/infosec-dns/index.php:385, modules/icp/views/infosec-dns/index.php:440, web/css/icp/admin.css:392, web/css/icp/admin.css:425
- 期望行为: 表头清晰但不过重，正文主信息和辅助信息通过字号、颜色、间距和行距形成层级；多行单元格垂直对齐一致，长域名、长批次号、长商户名和端口列表可换行或断词但不撑破布局；“插件研判”按钮仍在操作列中清晰可见。
- 范围边界:
  - 必须: 为表格正文主/辅文本、域名列表、端口/地域信息和操作列补齐稳定的页面级类名或样式规则。
  - 不能: 不能改动 `data-role="row-check"`、`data-role="batch-open"`、`data-role="batch-submit"`、`data-role="plugin-verify"` 或 `data-plugin-verify-url`。
  - 不做: 不新增后端查询、排序、分页逻辑，不改变域名链接安全过滤逻辑。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "infosec-dns-(meta-cell|domain-list|domain-item|port-cell|action-cell)" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` -> 能命中表格层级相关类名
  3. `rg -n "data-role=\"row-check\"|data-role=\"batch-open\"|data-role=\"batch-submit\"|data-role=\"plugin-verify\"" modules/icp/views/infosec-dns/index.php` -> 能命中既有交互 hook

## task-03 · 状态列结构化展示
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能修改 `is_export`、`status`、`filter_status` 的枚举值、文案来源、状态判断或后端更新流程。
  - 必须保持状态展示顺序为导出状态、业务状态、处理状态。
- 任务目的: 对应 PRD 的“状态列结构化展示”，让导出状态、业务状态和处理状态在一列内有稳定结构、标签名前缀和颜色语义。
- 实现入口: modules/icp/views/infosec-dns/index.php:101, modules/icp/views/infosec-dns/index.php:456, web/css/icp/admin.css:540
- 期望行为: 状态列由普通 badge 堆叠升级为结构化状态组，每组包含类别前缀和状态值；三类状态尺寸、圆角、间距和文字权重统一，处理失败更醒目但不破坏后台列表风格，长状态文本可合理换行或收缩。
- 范围边界:
  - 必须: 在视图层基于现有 `$statusMaps` 和 `$renderBadge` 或等价局部渲染函数输出结构化状态 DOM。
  - 不能: 不能改动 `common/services/infosec/InfosecDnsStatus.php` 的常量、状态 map 或任何业务服务。
  - 不做: 不新增业务状态、不新增导出后标记逻辑、不调整批量处理和插件回传状态流程。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "导出状态|业务状态|处理状态|infosec-dns-status" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` -> 能命中三类状态标签或结构化状态类名
  3. `rg -n "FILTER_FAILED|badge-danger|处理失败" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` -> 能命中处理失败的醒目语义规则

## task-04 · 分页区域精致化
- 状态: pending
- 依赖: task-03
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能修改分页参数、页码 URL、`page_size` 筛选字段或 `LinkPager` 的基础交互行为。
  - 必须保留“本页 N 条 / 共 M 条”统计文案。
- 任务目的: 对应 PRD 的“分页区域精致化”，降低列表底部分页区视觉重量并保证窄屏自然换行。
- 实现入口: modules/icp/views/infosec-dns/index.php:484, modules/icp/views/infosec-dns/index.php:488, web/css/icp/admin.css:568, web/css/icp/admin.css:574
- 期望行为: 分页统计文案字号更小、颜色弱化但可读；页码、上一页和下一页控件尺寸、内边距和间距更紧凑；多页码可换行，窄屏下统计文案和分页控件上下排列且不重叠。
- 范围边界:
  - 必须: 只调整 `.infosec-dns-page-summary`、`.infosec-dns-pager`、`.infosec-dns-pager .pagination` 和 `.page-link` 相关页面级样式。
  - 不能: 不能改动 `BackendRequestContextService::pageSize()`、`ActiveDataProvider` 分页配置或总数计算。
  - 不做: 不新增跳页输入框、不新增每页条数选项、不替换 Yii2 `LinkPager` 组件。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `rg -n "本页 .* 共|LinkPager::widget|pagination-sm|page_size" modules/icp/views/infosec-dns/index.php` -> 能命中既有分页文案、LinkPager 和每页条数字段
  3. `rg -n "infosec-dns-page-summary|infosec-dns-pager|page-link" web/css/icp/admin.css` -> 能命中分页精致化样式规则

## task-05 · 补充信安漏覆盖视觉结构静态检查
- 状态: pending
- 依赖: task-04
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
  - modules/icp/views/infosec-dns/index.php
  - web/css/icp/admin.css
- 关键约束:
  - 不能把视觉静态检查写成依赖数据库、浏览器或外部服务的集成测试。
  - 必须覆盖筛选表单轻量字重、表格长文本类名、结构化状态类名和分页紧凑样式的关键选择器。
- 任务目的: 为 v3.0 视觉优化补齐轻量机械验证，降低后续修改破坏页面结构和交互 hook 的风险。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:206, tests/infosec/InfosecDnsStaticCheck.php:467
- 期望行为: 静态检查脚本能验证 `index.php` 和 `admin.css` 中 v3.0 相关页面级类名、关键 `data-role`、状态顺序和分页选择器仍存在；检查失败时输出可定位的断言描述。
- 范围边界:
  - 必须: 使用现有 `tests/infosec/InfosecDnsStaticCheck.php` 的正则断言风格追加检查。
  - 不能: 不能放宽已有信安漏覆盖 API、插件、RBAC、分页和状态相关断言。
  - 不做: 不引入 PHPUnit 配置、不新增前端构建工具、不做截图对比测试。
- 验收标准:
  1. `php tests/infosec/InfosecDnsStaticCheck.php` -> 输出现有脚本的成功结果且无 fatal error
  2. `rg -n "infosec-dns-filter-grid|infosec-dns-status|infosec-dns-page-summary" tests/infosec/InfosecDnsStaticCheck.php` -> 能命中新增视觉结构断言
  3. `php -l tests/infosec/InfosecDnsStaticCheck.php && php -l modules/icp/views/infosec-dns/index.php` -> 均输出 `No syntax errors detected`
