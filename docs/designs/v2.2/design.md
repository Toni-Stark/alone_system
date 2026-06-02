# v2.2 设计文档

## 1. 整体方案概述

在 ICP 后台现有 Yii2 模块内新增一个只读的系统日志展示能力：通过 `modules/icp/controllers/SystemController.php` 提供 `access-log` 和 `error-log` 两个 GET 页面动作，动作继承 `modules/icp/controllers/BaseController.php` 以复用员工登录、应用授权、RBAC action 权限和后台布局注入；查询逻辑下沉到轻量的 `common/services/applog/AppLogQueryService.php`，基于已有 `AppAccessLog`、`AppErrLogs` ActiveRecord 构造分页查询、筛选归一化和商户隔离；页面视图沿用 ICP `module-admin` / `IcpAsset` / AdminLTE 3 的 card、Bootstrap v4 表单表格和 `LinkPager`，通过表格响应式滚动与长文本摘要展示避免日志内容撑破布局。该方案不新增表、不修改日志写入服务、不引入导出或前端重依赖，只把已入库的脱敏日志按当前后台权限边界展示出来。

## 2. 涉及模块与改动范围

- 新建 `common/services/applog/AppLogQueryService.php`
  - 新增访问日志、错误日志两类查询构造方法，例如 `buildAccessLogQuery(array $filters, int $merchantId)`、`buildErrorLogQuery(array $filters, int $merchantId)`。
  - 提供筛选输入归一化：非负整数、日期、标量字符串、每页条数、时间范围。
  - 对 `merchant_id` 使用调用方传入的最终商户上下文强制约束；普通员工即使传入其他商户 ID，也只能查询自身商户。
  - 默认按 `id DESC` 排序；筛选时间范围映射到 `created_time`，未填写日期时不额外限制时间范围，非法日期忽略。
  - 访问日志内部查询继续按 `merchant_id` 强制隔离，页面筛选支持 `app_id`、`staff_name`、`target_url`、`ip`、`date_begin`、`date_end`；`staff_id` 仅保留为内部兼容查询条件，不在页面展示。
  - 错误日志内部查询继续按 `merchant_id` 强制隔离，页面筛选支持 `app_name`、`request_uri`、`content`、`ip`、`date_begin`、`date_end`。
  - 模糊查询仅用于明确填写的文本字段，并结合默认或用户选择的时间窗口控制扫描范围。

- 新建 `modules/icp/controllers/SystemController.php`
  - 继承 `app\modules\icp\controllers\BaseController`。
  - 新增 `actionAccessLog(): string`，读取 GET 参数，计算商户上下文，创建 `ActiveDataProvider`，渲染 `system/access-log`。
  - 新增 `actionErrorLog(): string`，使用相同分页、商户上下文和查询服务，渲染 `system/error-log`。
  - 保留 GET 页面动作即可，不新增 POST 写操作；如声明 `verbs()`，两个动作只允许 GET。
  - 复用 `InfosecDnsController` 已有思路实现 `pageSize()`、`positiveInteger()`、`trimScalar()`、`merchantContext()`；默认 20，最大 100。
  - `merchantContext()` 以 `staffIdentity()->isSuperAdmin()` 判断是否允许筛选商户；非超级管理员固定为当前登录员工 `merchant_id`。
  - 视图参数包含 `dataProvider`、`pagination`、`filters`、`merchantContext`、`pageSizeOptions`。

- 新建 `modules/icp/views/system/access-log.php`
  - 使用 `IcpAsset` 依赖下的 `module-admin` 样式结构。
  - 顶部筛选 card 使用 GET 表单，字段为开始日期、结束日期、应用、员工展示名、目标 URL、客户端 IP、每页条数。
  - 商户 ID 只作为后台查询隔离条件，不在页面筛选区或列表中展示。
  - 列表 card 使用 `table-responsive`、`table table-hover table-bordered mb-0` 和 `LinkPager`。
  - 展示 ID、应用名称、员工展示名、目标 URL、来源 URL、客户端 IP、IP 归属地描述、创建时间，并提供请求参数、User-Agent、备注的长文本摘要；应用名称通过 `Yii::$app->params['applications']` 将 `app_id` 映射为 ICP/ISP，不展示员工 ID。
  - 空值统一渲染 `-`；所有动态内容使用 `Html::encode()`。
  - 长文本用固定宽度单元格、`overflow-wrap:anywhere`、`<details><summary>` 或等价摘要展开方式展示，不在表格中直接铺满原文。
  - 无数据时在 tbody 中输出 colspan 空状态行。

- 新建 `modules/icp/views/system/error-log.php`
  - 与访问日志页保持相同页面骨架、筛选动作、分页和空状态。
  - 筛选字段为开始日期、结束日期、应用或模块名称、请求 URI、错误摘要、客户端 IP、每页条数。
  - 展示 ID、应用名称、请求 URI、来源 URL、错误摘要、客户端 IP、User-Agent、Cookie 摘要、创建时间；应用名称优先通过应用配置和请求 URI 归一为 ICP/ISP。
  - `content`、`ua`、`cookies` 使用安全摘要或展开区展示完整已入库内容；不新增 JSON 编辑或格式化组件。

- 修改 `config/admin-menu.php`
  - 在 ICP 模块“系统管理”分组下移除或替换当前“操作日志”“登录日志”占位项。
  - 新增“访问日志”菜单项，`route` 指向 `['/icp/system/access-log']`，`activeRoutes` 包含 `icp/system/access-log`。
  - 新增“错误日志”菜单项，`route` 指向 `['/icp/system/error-log']`，`activeRoutes` 包含 `icp/system/error-log`。
  - 不新增“登录日志”入口，也不把登录日志占位误连到任一日志列表。
  - 菜单可见性继续由 `ModuleMenuResolver::filter()` 根据 route 权限和超级管理员身份处理。

- 修改 `web/css/icp/admin.css`
  - 增加少量日志列表专用类，例如 `.icp-log-filter-grid`、`.icp-log-long-cell`、`.icp-log-empty`、`.icp-log-page-summary`。
  - 样式只处理筛选网格、长文本换行、表格最小宽度和空状态，不覆盖全局 AdminLTE 行为。
  - 优先复用 `web/css/module-admin.css` 已有 `.admin-long-text-cell`、`.table-responsive` 等基础规则，避免堆叠大量内联样式。

- 修改或新增静态检查/验收测试
  - 可在 `tests/applog/` 下新增一个静态检查脚本，确认 `SystemController` 继承 `BaseController`、两个 action 存在、菜单 route 存在、视图中使用 `Html::encode()`、分页 `page_size` 上限为 100。
  - 如当前测试体系已有适合入口，也可以扩展现有 applog 静态检查，保持无数据库依赖。

- 不修改 `common/models/applog/AppAccessLog.php`
  - 继续复用现有表映射、字段规则和 `attributeLabels()`。

- 不修改 `common/models/applog/AppErrLogs.php`
  - 继续复用现有表映射、字段规则和 `attributeLabels()`。

- 不修改 `common/services/applog/AppLogService.php`
  - 不改变访问日志、错误日志写入时机、忽略规则、脱敏规则、截断规则和静默降级逻辑。

- 不修改迁移文件
  - 当前版本只读已存在的 `app_access_log` 与 `app_err_logs`，不新增表结构变更。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 `SystemController` 承载两个页面，而不是新增独立模块或复用旧 `cms_v2` 页面。当前 ICP 后台已经通过模块控制器继承链提供布局、员工态、应用访问控制和 RBAC 校验；把日志页放在 `/icp/system/access-log`、`/icp/system/error-log` 能和“系统管理”菜单语义对齐，也不会引入新模块配置。

- 使用查询服务承载筛选和商户隔离，而不是把所有查询条件写在视图或控制器里。访问日志和错误日志字段不同，但日期、分页、商户边界、标量清洗和排序规则一致；轻量服务能减少重复，同时不抽象成难理解的通用列表框架。

- 普通员工商户范围由服务调用前的 `merchantContext()` 固定，而不是信任请求里的 `merchant_id`。页面不展示商户 ID，也不提供商户筛选控件；内部仍按当前身份商户上下文过滤，避免通过 URL 参数越权。

- 默认按 `id DESC` 排序，必要时同时兼容 `created_time` 过滤。两张日志表已有 `created_time` 相关索引，`id DESC` 对最新记录展示稳定；时间筛选使用 `created_time BETWEEN :begin AND :end`，可以配合现有商户/应用/员工/创建时间索引。

- 关键字筛选只在用户明确输入时启用。`target_url`、`request_uri`、`content` 这类字段较长，模糊查询成本高；实现时依靠分页和商户边界控制默认列表规模，用户填写时间范围时再按用户范围收窄。

- 页面只展示已入库的脱敏和截断结果，不反查原始请求或 Cookie。`AppLogService` 已负责敏感字段过滤和长度限制；列表页必须保持只读展示，不新增导出、编辑、删除、重写、重新脱敏等能力。

- 长文本展示使用 HTML 编码后的摘要与展开，不引入新的前端插件。Bootstrap/HTML 原生 `<details>` 或受控 CSS 截断足够满足排障查看，避免给后台资源体系增加额外依赖。

- 菜单入口必须是真实 route，不再使用 placeholder。`ModuleMenuResolver` 会根据 route 推导权限过滤；如果目标员工没有对应 RBAC action，菜单不会暴露，直接访问也会被 `StaffBaseController` 拦截。

## 6. 风险与注意事项

- RBAC action 数据需要包含新增路由。代码只负责路由和菜单配置，实际非超级管理员能否访问取决于权限管理中是否为 `/icp/system/access-log`、`/icp/system/error-log` 配置并授权对应 action。

- `AppLogService::shouldIgnore()` 当前包含 `#(^|/)log(/|$)#i`，新增页面路由中含 `access-log`、`error-log`，访问日志页本身会按现有规则被忽略。实现时不要为了记录日志页访问而修改忽略规则。

- 错误日志 `merchant_id` 在非后台或异常场景可能为 `0`。若普通员工商户 ID 大于 0，则查询自身商户时不会看到 `merchant_id=0` 的全局错误；这是商户隔离优先的结果。页面不展示商户 ID，具体实现需避免普通员工看到其他商户或全局日志。

- 日期参数非法时不要抛异常。查询服务应忽略非法日期；开始日期大于结束日期时可交换顺序，保证页面稳定可用。

- `content`、`query_params`、`ua`、`cookies` 可能包含 JSON 字符串、URL、长单词或转义字符。视图必须 `Html::encode()` 后再展示，并使用 `overflow-wrap:anywhere` / `word-break` 类样式，避免 XSS 和布局撑破。

- 分页必须始终开启。`page_size` 只允许白名单值或归一化后截断到 100，不能把用户输入直接传给查询 limit。

- 模糊查询长文本字段可能导致慢查询。任务拆分和实现时应优先让日期/商户条件先收窄范围；如果后续发现线上日志量大，再考虑新增索引或异步检索，本版本不做 DB 变更。

- 菜单文案需要避免“登录日志”。当前项目没有登录日志表，也不实现登录日志页面；保留占位或误指向会造成验收误解。

- 视图不要输出数据库异常堆栈。查询异常按 Yii 当前后台错误处理链路处理，页面层不捕获并拼接底层 SQL 或堆栈到 HTML。
