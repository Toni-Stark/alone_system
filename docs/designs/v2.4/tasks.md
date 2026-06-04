# Tasks - v2.4

## task-01 · 后端筛选选项与参数白名单
- 状态: done
- 依赖: 无
- 文件范围:
  - common/services/infosec/InfosecDnsQueryService.php
  - common/services/infosec/InfosecDnsStatus.php
  - modules/icp/controllers/InfosecDnsController.php
- 关键约束:
  - 不能引入 `cms_v2`、`cms_db`、旧城市服务或旧公共 helper 作为运行时依赖。
  - 必须继续通过 `merchantContext()` 限制商户范围，非超级管理员请求中的 `merchant_id` 只能被忽略。
  - 必须保留 `/icp/infosec-dns/index`、`export`、`batch-status`、`audit-helper` 的现有路由和语义。
- 任务目的: 支撑 PRD 中数据来源/运营商/省市/批次/状态下拉筛选，并保证筛选参数安全。
- 实现入口: common/services/infosec/InfosecDnsQueryService.php:13 `buildBackendQuery()`；common/services/infosec/InfosecDnsQueryService.php:193 `applyStatusFilters()`；modules/icp/controllers/InfosecDnsController.php:41 `actionIndex()`
- 期望行为: `InfosecDnsQueryService` 在当前商户和后台默认/请求日期窗口内返回运营商、省份、城市、省市映射、批次号等筛选选项，并且 `status`、`filter_status`、`is_export` 只有落在 `InfosecDnsStatus` 对应 options/map 内才参与查询；控制器把这些选项和商户展示项传给 index 视图。
- 范围边界:
  - 必须: 选项聚合查询带 `merchant_id` 和日期窗口条件，城市选项在选定省份时收敛，返回量和排序保持可控。
  - 不能: 不能把非法状态值、非标量关键字、越权商户 ID 拼入查询条件。
  - 不做: 不新增数据库表、迁移、接口路由或跨分页批量操作能力。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsQueryService.php && php -l modules/icp/controllers/InfosecDnsController.php` → 均输出 `No syntax errors detected`
  2. `grep -n "filterOptions\\|buildBackendFilterOptions\\|provinceCity" common/services/infosec/InfosecDnsQueryService.php modules/icp/controllers/InfosecDnsController.php` → 能命中筛选选项构造和控制器传参
  3. `grep -n "statusOptions\\|filterStatusOptions\\|exportStatusOptions" common/services/infosec/InfosecDnsQueryService.php common/services/infosec/InfosecDnsStatus.php` → 能命中状态白名单来源

## task-02 · 筛选区改为漏覆盖发现下拉工作台
- 状态: done
- 依赖: task-01
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
- 关键约束:
  - 不能使用自由文本框作为运营商、省份、城市、批次号、导出状态、业务状态、处理状态的主筛选控件。
  - 必须保持筛选字段名为 `merchant_id`、`isp`、`province_name`、`city_name`、`status`、`filter_status`、`batch_no`、`is_export`、`date_begin`、`date_end`、`keyword`、`page_size`。
  - 必须继续显示当前筛选总数、重置入口和导出当前筛选按钮。
- 任务目的: 对应 PRD 中漏覆盖发现筛选能力补齐和页面标题统一为“漏覆盖发现”的目标。
- 实现入口: modules/icp/views/infosec-dns/index.php:18 `$this->title`；modules/icp/views/infosec-dns/index.php:102 筛选表单
- 期望行为: 页面标题、面包屑和筛选卡片使用“漏覆盖发现”口径；筛选区读取 task-01 传入的选项渲染数据来源/商户、运营商、省份、城市、批次号和状态下拉；非超级管理员商户筛选保持只读/固定值，缺商户名称时展示商户 ID。
- 范围边界:
  - 必须: 省市联动所需的省市映射以安全编码后的数据属性或 JSON 注入给页面脚本。
  - 不能: 不能修改导出表单提交方式导致导出筛选参数与列表筛选参数不一致。
  - 不做: 不接入当前项目外的商户名称模型；当前项目无可复用名称来源时只展示商户 ID。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` → 输出 `No syntax errors detected`
  2. `grep -n "漏覆盖发现\\|data-province-city\\|Html::dropDownList('batch_no'\\|Html::dropDownList('isp'" modules/icp/views/infosec-dns/index.php` → 能命中标题、省市联动数据和下拉控件
  3. `grep -n "formaction=.*infosec-dns/export\\|data-role=\"export-submit\"" modules/icp/views/infosec-dns/index.php` → 能命中导出当前筛选入口

## task-03 · 聚合表格与安全网址渲染
- 状态: done
- 依赖: task-02
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
- 关键约束:
  - 不能把 `domain_list` 原文直接作为未转义 HTML 输出，不能为 `javascript:`、`data:` 等危险协议生成链接。
  - 必须保留 `data-role="row-check"`，并为批量打开提供每行第一条有效 URL。
  - 必须保留空数据提示、分页、当前页数量和当前筛选总数。
- 任务目的: 对应 PRD 中 13 列明细表收敛为 6 类聚合列、域名逐条链接和批量打开数据来源的目标。
- 实现入口: modules/icp/views/infosec-dns/index.php:239 表格；modules/icp/views/infosec-dns/index.php:276 行渲染循环；modules/icp/views/infosec-dns/index.php:71 `renderBadge`
- 期望行为: 表格仅渲染序号、运营商/数据来源/批次、IP/端口/地域、网址、导出状态/业务状态/处理状态、发现时间 6 类信息；域名按 `|`、逗号、换行、空白等分隔符拆分、去空、去重后逐条用 `Html::a()` 输出，文本 HTML 转义，链接 `target="_blank"` 且 `rel="noopener noreferrer"`；发现时间优先展示 `check_date`，缺失时回退到现有可用时间字段。
- 范围边界:
  - 必须: 未知状态使用 `InfosecDnsStatus` 映射兜底或原始值展示，页面不得因未知状态报错。
  - 不能: 不能移除当前页全选、行选择、批量状态和导出所需 DOM hook。
  - 不做: 不修改导出 CSV 字段、不改变批量状态接口契约、不跨分页读取 URL。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` → 输出 `No syntax errors detected`
  2. `grep -n "Html::a\\|noopener noreferrer\\|target.*_blank\\|data-first-url\\|batch-open" modules/icp/views/infosec-dns/index.php` → 能命中安全链接、首个 URL 数据和批量打开入口
  3. `grep -n "运营商/数据来源/批次\\|IP/端口/地域\\|导出状态/业务状态/处理状态" modules/icp/views/infosec-dns/index.php` → 能命中 6 类聚合列文案

## task-04 · 前端批量打开与省市联动
- 状态: done
- 依赖: task-03
- 文件范围:
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能使用 `innerHTML`、`outerHTML`、`insertAdjacentHTML` 或旧公共 JS helper。
  - 必须保留当前页全选、逐行选择、批量处理状态、导出确认和 CSRF JSON 提交逻辑。
  - 批量打开只能读取当前页已选行的第一条有效 URL，不能请求服务端接口。
- 任务目的: 对应 PRD 中批量打开当前页已选记录首个网址，以及省份变更后城市选项联动的目标。
- 实现入口: web/js/icp/infosec-dns/index.js:13 DOM hook 初始化；web/js/icp/infosec-dns/index.js:28 `selectedIds()`；web/js/icp/infosec-dns/index.js:36 `setNotice()`
- 期望行为: 点击 `data-role="batch-open"` 时，未选择记录提示用户；已选记录逐行读取 `data-first-url` 或行内首个 URL，调用 `window.open(url, '_blank', 'noopener')`；无 URL 的行跳过，完成后在 notice 区域提示打开数量、跳过数量和可能的弹窗拦截；省份下拉变化时基于页面注入的省市映射重建城市下拉选项。
- 范围边界:
  - 必须: 对浏览器拦截返回 `null` 的情况给出允许弹窗提示，且不影响其他有效 URL 尝试打开。
  - 不能: 不能把批量打开做成服务端状态变更，不能自动勾选跨分页数据。
  - 不做: 不引入构建工具、不新增第三方前端库、不改现有 fetch 批量状态协议。
- 验收标准:
  1. `grep -n "batch-open\\|window.open\\|data-first-url\\|provinceCity" web/js/icp/infosec-dns/index.js` → 能命中批量打开和省市联动逻辑
  2. `grep -n "fetch(.*\\|method: 'POST'\\|X-CSRF-Token" web/js/icp/infosec-dns/index.js` → 能命中现有批量状态 POST 与 CSRF 逻辑
  3. `! grep -En "innerHTML|outerHTML|insertAdjacentHTML" web/js/icp/infosec-dns/index.js` → 无不安全 HTML 渲染 API 命中

## task-05 · 聚合工作台样式适配
- 状态: done
- 依赖: task-03, task-04
- 文件范围:
  - web/css/icp/admin.css
- 关键约束:
  - 不能覆盖全局 Bootstrap/AdminLTE 类，新增和调整样式必须限定在 `.infosec-dns-page` 或 `.infosec-dns-*` 作用域内。
  - 必须保留 `.table-responsive` 横向滚动能力。
  - 必须为域名、端口、批次、聚合状态等长文本设置宽度、换行或滚动约束。
- 任务目的: 对应 PRD 中 6 列聚合表格在后台布局和窄屏下不撑破页面的目标。
- 实现入口: web/css/icp/admin.css:341 `.infosec-dns-filter-form`；web/css/icp/admin.css:398 `.infosec-dns-table`；web/css/icp/admin.css:427 长文本单元格样式
- 期望行为: 聚合单元格、域名链接列表、状态堆叠、端口标签、批量操作区和筛选区在桌面与窄屏下保持可读；长域名、长批次、端口列表可换行或受限展示，表格仍可横向滚动。
- 范围边界:
  - 必须: 样式类名与 task-03/task-04 的 DOM hook 协同，不能导致按钮文字或表格内容重叠。
  - 不能: 不能引入一页内大面积单色主题或影响 ICP 其他页面。
  - 不做: 不重写后台布局框架、不新增图片资源、不改全局导航和菜单样式。
- 验收标准:
  1. `grep -n "infosec-dns-domain-list\\|infosec-dns-status-stack\\|infosec-dns-meta-cell\\|overflow-wrap" web/css/icp/admin.css` → 能命中聚合表格和长文本样式
  2. `grep -n "table-responsive\\|infosec-dns-table-wrap" modules/icp/views/infosec-dns/index.php web/css/icp/admin.css` → 能命中横向滚动容器
  3. `! grep -En "^\\.(table|btn|card|badge|form-control)\\b" web/css/icp/admin.css` → 无新增全局 Bootstrap/AdminLTE 覆盖选择器

## task-06 · 更新漏覆盖静态检查
- 状态: done
- 依赖: task-01, task-02, task-03, task-04, task-05
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能降低已有对 `infosec_dns` 表、查询服务、导出服务、批量状态接口、RBAC 菜单和配置的检查覆盖。
  - 必须继续禁止 `cms_v2`、`cms_db`、旧公共 JS helper 和不安全前端渲染 API。
  - 必须检查页面标题、6 类聚合列、安全链接属性、批量打开按钮、筛选下拉和省市联动 hook。
- 任务目的: 对应 design 中更新静态检查以防止列表改版遗漏核心页面、安全和依赖边界的目标。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:544 `$viewRules`；tests/infosec/InfosecDnsStaticCheck.php:559 `$frontendForbidden`；tests/infosec/InfosecDnsStaticCheck.php:572 前端 JS 断言
- 期望行为: 静态检查能验证漏覆盖发现页面的 6 类聚合列、`Html::a()` 安全链接、`target="_blank"` 与 `rel="noopener noreferrer"`、`data-role="batch-open"`、`window.open`、下拉筛选、省市联动、状态白名单和禁止旧系统运行时依赖；现有导出、批量状态、RBAC 和配置断言仍保留。
- 范围边界:
  - 必须: 检查脚本自身可独立执行并以明确失败信息指出缺失项。
  - 不能: 不能用过宽正则让 `cms_v2`、`cms_db` 或旧 helper 漏检。
  - 不做: 不为视图内局部 helper 强制新增 `InfosecDnsPayloadSmoke.php`；只有实现阶段把域名拆分抽到服务层时才另行补 smoke。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsStaticCheck.php` → 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出
  3. `grep -n "漏覆盖发现\\|batch-open\\|noopener noreferrer\\|运营商/数据来源/批次\\|cms_v2" tests/infosec/InfosecDnsStaticCheck.php` → 能命中新旧断言关键字

## task-07 · 关键字搜索补齐主键 ID 命中
- 状态: done
- 依赖: task-01
- 文件范围:
  - common/services/infosec/InfosecDnsQueryService.php
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能把非数字关键字强行转换为主键 ID 条件。
  - 不能改变 IP、域名、批次号和 `third_id` 关键字搜索的既有语义。
  - 不能改动与本 bug 无关的模块。
- 任务目的: 修复 bugfix-01 描述的问题
- 原始描述: 漏覆盖发现列表关键字搜索文案和设计均说明支持 ID，但当前 `InfosecDnsQueryService` 只匹配 `third_id`，没有匹配主键 `id`；需要让数字关键字同时命中 `id` 和 `third_id`。
- 实现入口: common/services/infosec/InfosecDnsQueryService.php:187 `applyTextFilters()`
- 期望行为: 漏覆盖发现列表输入纯数字关键字时，查询条件同时匹配主键 `id` 和 `third_id`；输入非数字关键字时仍只按 IP、域名和批次号等文本字段匹配，不产生无效主键 ID 条件。
- 范围边界:
  - 必须: 数字关键字在 `applyTextFilters()` 的 `or` 条件中同时包含 `id` 与 `third_id` 精确匹配。
  - 不能: 不能改动与本 bug 无关的模块，不能放宽商户隔离和日期窗口条件。
  - 不做: 不新增高级搜索语法、不改分页、排序、导出或批量状态接口契约。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsQueryService.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "id.*ctype_digit\\|ctype_digit.*id\\|third_id.*ctype_digit" common/services/infosec/InfosecDnsQueryService.php` → 能命中数字关键字匹配 `id` 和 `third_id` 的查询条件
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出

## task-08 · 批次号下拉支持无批次筛选
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - common/services/infosec/InfosecDnsQueryService.php
  - modules/icp/views/infosec-dns/index.php
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能引入 `cms_v2`、`cms_db` 或旧公共 helper 作为运行时依赖。
  - 不能把“全部批次号”和“无批次”都提交为空字符串导致语义不可区分。
  - 不能改动与本 bug 无关的模块。
- 任务目的: 修复 bugfix-02 描述的问题
- 原始描述: 当前批次号筛选选项过滤掉空字符串，无法按 cms_v2 口径选择“无批次”；需要保留空批次选项，并在提交时能筛选 `batch_no = ''`。
- 实现入口: common/services/infosec/InfosecDnsQueryService.php:265 `distinctScalarOptions()`；common/services/infosec/InfosecDnsQueryService.php:187 `applyTextFilters()`；modules/icp/views/infosec-dns/index.php:301 批次号下拉
- 期望行为: 批次号筛选下拉同时提供“全部批次号”和“无批次”两个不同选项；选择“无批次”提交后，后端按 `batch_no = ''` 查询；其它批次号仍按原值精确筛选。
- 范围边界:
  - 必须: 为批次号空值使用明确的提交哨兵值或等价安全方案，并在后端规范化为 `batch_no = ''` 查询。
  - 不能: 不能改动与本 bug 无关的模块，不能让其它下拉筛选继承“无批次”的特殊语义。
  - 不做: 不修改数据库结构、不变更导出字段、不接入旧系统服务。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsQueryService.php && php -l modules/icp/views/infosec-dns/index.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "无批次\\|batch_no.*''\\|''.*batch_no" common/services/infosec/InfosecDnsQueryService.php modules/icp/views/infosec-dns/index.php tests/infosec/InfosecDnsStaticCheck.php` → 能命中无批次选项和空批次查询逻辑
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出

## task-09 · 修正超级管理员全部商户筛选语义
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - modules/icp/views/infosec-dns/index.php
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能在未设计商户授权边界的情况下实现跨商户全量查询。
  - 不能让超级管理员空 `merchant_id` 表现为“全部商户”但实际回退当前商户或无数据。
  - 不能改动与本 bug 无关的模块。
- 任务目的: 修复 bugfix-03 描述的问题
- 原始描述: 当前超级管理员商户下拉显示“全部商户”，但后端没有实现全商户查询，空 `merchant_id` 会回退当前商户或无数据；需要移除误导性“全部商户”或明确实现安全的全商户语义。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:158 `merchantContext()`；modules/icp/controllers/InfosecDnsController.php:212 `merchantOptions()`；modules/icp/views/infosec-dns/index.php:43 `$currentMerchantId`；modules/icp/views/infosec-dns/index.php:286 商户下拉
- 期望行为: 超级管理员商户筛选不再展示误导性的“全部商户”空选项；未传或传空 `merchant_id` 时页面选中一个明确商户值，查询结果与下拉展示语义一致。
- 范围边界:
  - 必须: 保持非超级管理员只能查询自身商户；超级管理员可选商户时也必须落到明确的正整数商户 ID。
  - 不能: 不能改动与本 bug 无关的模块，不能绕过 `merchantContext()` 的商户范围控制。
  - 不做: 不实现跨商户全量查询、不新增商户目录接口、不接入项目外商户名称模型。
- 验收标准:
  1. `php -l modules/icp/controllers/InfosecDnsController.php && php -l modules/icp/views/infosec-dns/index.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `! grep -n "全部商户" modules/icp/views/infosec-dns/index.php` → 视图不再渲染误导性的全部商户选项
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出

## task-10 · 批量打开提示避免误判弹窗拦截
- 状态: pending
- 依赖: task-04
- 文件范围:
  - web/js/icp/infosec-dns/index.js
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能使用 `innerHTML`、`outerHTML`、`insertAdjacentHTML` 或旧公共 JS helper。
  - 不能再把 `window.open(url, '_blank', 'noopener')` 返回 `null` 直接计为弹窗拦截失败。
  - 不能改动与本 bug 无关的模块。
- 任务目的: 修复 bugfix-04 描述的问题
- 原始描述: 当前前端使用 `window.open()` 返回值是否为 `null` 判断弹窗拦截，但带 `noopener` 时部分浏览器即使打开成功也可能返回 `null`；需要调整为“已尝试打开”口径或更稳妥的提示，避免误报。
- 实现入口: web/js/icp/infosec-dns/index.js:152 `submitBatchOpen()`
- 期望行为: 批量打开当前页已选网址时，前端按“已尝试打开”数量提示，不因 `noopener` 导致的 `window.open()` 返回 `null` 误报拦截；只有异常或明确无法尝试打开的记录才进入跳过/失败口径。
- 范围边界:
  - 必须: 保留未选择记录提示、无有效 URL 跳过统计、逐行读取当前页首个 URL 和 `noopener` 打开方式。
  - 不能: 不能改动与本 bug 无关的模块，不能把批量打开改成服务端请求或跨分页行为。
  - 不做: 不新增第三方前端库、不改批量状态 POST 与 CSRF 逻辑、不移除省市联动逻辑。
- 验收标准:
  1. `grep -n "batch-open\\|window.open\\|已尝试\\|attempt" web/js/icp/infosec-dns/index.js tests/infosec/InfosecDnsStaticCheck.php` → 能命中批量打开和已尝试打开口径
  2. `! grep -En "innerHTML|outerHTML|insertAdjacentHTML" web/js/icp/infosec-dns/index.js` → 无不安全 HTML 渲染 API 命中
  3. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出
