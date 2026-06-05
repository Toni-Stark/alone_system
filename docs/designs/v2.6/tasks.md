# Tasks - v2.6

## task-01 · 插件签名配置与专用签名服务
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - common/services/infosec/InfosecDnsApiAuthService.php
  - common/services/infosec/InfosecDnsPluginSignatureService.php (新建)
- 关键约束:
  - 不能修改 `InfosecDnsApiAuthService::baseString()` 现有 METHOD/path/timestamp/nonce/body-sha256 语义，避免影响 `/api/infosec/*` 已有鉴权。
  - 必须新增 `infosecDnsPlugin` 配置组，并默认继承 `infosecApi.signatureWindow` 与 `infosecApi.nonceTtl`。
  - 不能在配置文件提交真实 app key、secret、生产商户 ID 或完整签名串。
- 任务目的: 对应 PRD/design 中“插件打开地址、待研判拉取和结果提交都必须具备 HMAC-SHA256、timestamp、nonce、防重放和可配置客户端”的目标。
- 实现入口: config/params.php:119 `infosecApi`；common/services/infosec/InfosecDnsApiAuthService.php:16 `authenticate()`；common/services/infosec/InfosecDnsApiAuthService.php:75 `baseString()`
- 期望行为: `InfosecDnsPluginSignatureService` 能签发后台打开页 URL 参数，并校验插件接口请求；签名绑定 HTTP method、path、任务 ID、`data_type`、`msg`、商户 ID、timestamp、nonce 和请求体 SHA-256；鉴权参数支持 query/body/header，失败返回 `AUTH_FAILED`、`SIGN_EXPIRED` 或 `REPLAY_REJECTED`，日志经 `AppLogService::filterSensitive()` 脱敏。
- 范围边界:
  - 必须: nonce 使用 `Yii::$app->cache->add()` 并提供 CLI/static smoke 下的本地 fallback；`data_type` 默认值来自配置且为 40。
  - 不能: 不能信任请求体里的 `merchant_id`、`jxjm_source` 作为签名商户上下文。
  - 不做: 不把插件接口放入 `modules/api`，不实现旧系统 `t` token 登录态恢复。
- 验收标准:
  1. `php -l config/params.php && php -l common/services/infosec/InfosecDnsPluginSignatureService.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "infosecDnsPlugin\\|signatureWindow\\|nonceTtl\\|defaultDataType" config/params.php` -> 能命中插件配置项
  3. `grep -n "hash_hmac\\|hash_equals\\|cache->add\\|filterSensitive\\|body.*sha256" common/services/infosec/InfosecDnsPluginSignatureService.php` -> 能命中签名、常量时间比较、防重放、脱敏和 body 摘要逻辑

## task-02 · 插件待研判任务拉取服务
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/models/infosec/InfosecDns.php
  - common/services/infosec/InfosecDnsStatus.php
  - common/services/infosec/InfosecDnsPluginTaskService.php (新建)
- 关键约束:
  - 不能查询或依赖旧 `cms_v2`、旧 `cms_db`、旧 ICP 控制器或旧 helper。
  - 必须以签名上下文商户 ID 和数据库 `InfosecDns.merchant_id` 限定记录归属。
  - 不能因为 `domain_list` 脏数据、空域名或格式异常抛出 HTML/未捕获异常。
- 任务目的: 对应 PRD/design 中“插件根据 `id`、`data_type=40`、`msg` 拉取单条 `InfosecDns` 待研判数据”的目标。
- 实现入口: common/models/infosec/InfosecDns.php:41 `InfosecDns` ActiveRecord；common/services/infosec/InfosecDnsStatus.php:17 `FILTER_PENDING`；common/services/infosec/InfosecDnsStatus.php:29 `STATUS_DELETED`
- 期望行为: 服务接收签名鉴权上下文和请求参数，校验正整数 ID、`data_type=40`、`msg=FIND_IP_<ip>` 且 IP 与数据库 `InfosecDns.ip` 一致；成功返回 `task_id/id`、`merchant_id`、`domain`、`home_url`、`ip`、`msg`、`filter_status`、`status`、`jxjm_id`、`jxjm_source`、`domain_missing`、`domain_parse_message`；首次成功拉取可将 `FILTER_PENDING` 幂等推进为 `FILTER_ROBOT_PENDING`。
- 范围边界:
  - 必须: `STATUS_DELETED`、`STATUS_DISCARDED`、`FILTER_HANDLED` 返回 `STATUS_NOT_MUTABLE`。
  - 不能: 不能读取请求体里的 `merchant_id` 或 `jxjm_source` 做权限判断。
  - 不做: 不提交研判结果，不追加备注，不生成后台打开页 URL。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsPluginTaskService.php` -> 输出 `No syntax errors detected`
  2. `grep -n "FIND_IP_\\|FILTER_ROBOT_PENDING\\|domain_missing\\|jxjm_id\\|STATUS_NOT_MUTABLE" common/services/infosec/InfosecDnsPluginTaskService.php` -> 能命中 msg 校验、状态推进和响应字段
  3. `grep -n "merchant_id.*auth\\|andWhere.*merchant_id\\|data_type" common/services/infosec/InfosecDnsPluginTaskService.php` -> 能命中商户限定和 `data_type` 校验

## task-03 · 复用扩展 audit-helper 状态决策
- 状态: pending
- 依赖: task-02
- 文件范围:
  - common/services/infosec/InfosecDnsAuditHelperService.php
  - common/services/infosec/InfosecDnsStatus.php
- 关键约束:
  - 不能破坏 `handle()` 现有 `task_id/id`、`ip/real_ip`、`remark/note` 兼容输入。
  - 必须保留匹配 IP 标记 `FILTER_HANDLED + STATUS_NORMAL`、IP 不一致标记 `FILTER_FAILED + STATUS_DISCARDED` 的旧语义。
  - 不能让已删除、已处理等不可变更状态被插件覆盖。
- 任务目的: 对应 PRD/design 中“插件结果状态流转复用并扩展现有 `InfosecDnsAuditHelperService`，避免两套规则”的目标。
- 实现入口: common/services/infosec/InfosecDnsAuditHelperService.php:113 `auditHelperDecision()`；common/services/infosec/InfosecDnsAuditHelperService.php:225 `canChangeStatus()`；common/services/infosec/InfosecDnsAuditHelperService.php:238 `appendNote()`
- 期望行为: audit-helper 暴露插件结果服务可复用的公开方法，用于可变更校验、IP 匹配/不一致决策、网络错误无真实 IP 决策、备注摘要追加和长度截断；插件备注支持 `source=plugin`、`page_url`、`network_error`、`screenshot_url`、`summary`，并全部通过 `AppLogService::filterSensitive()` 与 `truncate()` 控制。
- 范围边界:
  - 必须: 网络错误无真实 IP 时可决策为 `FILTER_FAILED`，业务 `status` 默认保持 `STATUS_NORMAL`，除非状态服务集中定义另有常量。
  - 不能: 不能把 `appendNote()` 的脱敏和总长限制绕开为直接字符串拼接。
  - 不做: 不直接读取插件请求签名，不查询插件任务，不处理控制器响应。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsAuditHelperService.php && php -l common/services/infosec/InfosecDnsStatus.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "plugin\\|network_error\\|screenshot_url\\|summary\\|filterSensitive" common/services/infosec/InfosecDnsAuditHelperService.php` -> 能命中插件摘要字段和脱敏
  3. `grep -n "FILTER_FAILED\\|STATUS_NORMAL\\|STATUS_DISCARDED\\|STATUS_NOT_MUTABLE" common/services/infosec/InfosecDnsAuditHelperService.php common/services/infosec/InfosecDnsStatus.php` -> 能命中状态决策常量

## task-04 · 插件研判结果提交服务
- 状态: pending
- 依赖: task-03
- 文件范围:
  - common/models/infosec/InfosecDns.php
  - common/services/infosec/InfosecDnsAuditHelperService.php
  - common/services/infosec/InfosecDnsPluginResultService.php (新建)
- 关键约束:
  - 不能允许匿名或仅凭请求体商户字段修改漏覆盖记录。
  - 必须优先使用 `task_id`，无 `task_id` 时兼容 `id`，且 `data_type` 必须等于 40。
  - 不能重复追加同一最终结果摘要，也不能覆盖不可变更任务的历史结果。
- 任务目的: 对应 PRD/design 中“插件提交真实 IP、页面信息、网络错误或备注后，平台自动更新处理状态、业务状态和备注”的目标。
- 实现入口: common/services/infosec/InfosecDnsAuditHelperService.php:14 `handle()`；common/services/infosec/InfosecDnsAuditHelperService.php:113 `auditHelperDecision()`；common/models/infosec/InfosecDns.php:48 `rules()`
- 期望行为: 服务归一化 `task_id/id`、`real_ip/ip`、`result`、`remark/note`、`page_url`、`network_error`、`error_type`、`screenshot_url`、`summary`；真实 IP 存在时必须通过 `FILTER_VALIDATE_IP`，IP 匹配标记已处理，IP 不一致标记失败并废弃；无真实 IP 时必须提供网络错误或错误类型，并按网络错误状态决策保存；重复提交相同最终状态返回 `OK` 和当前状态，不同最终结果或不可变更返回 `STATUS_NOT_MUTABLE`。
- 范围边界:
  - 必须: 单项文本长度按 500/1000 字符限制，总 note 写入不超过模型字段限制。
  - 不能: 不能把插件提交的 `merchant_id`、`jxjm_source` 用作查询条件来源。
  - 不做: 不生成 URL，不解析 `domain_list`，不负责 HMAC 校验本身。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsPluginResultService.php` -> 输出 `No syntax errors detected`
  2. `grep -n "task_id\\|real_ip\\|network_error\\|error_type\\|STATUS_NOT_MUTABLE\\|FILTER_VALIDATE_IP" common/services/infosec/InfosecDnsPluginResultService.php` -> 能命中字段归一化、网络错误、不可变更和 IP 校验
  3. `grep -n "AppLogService::truncate\\|filterSensitive\\|idempotent\\|duplicate" common/services/infosec/InfosecDnsPluginResultService.php common/services/infosec/InfosecDnsAuditHelperService.php` -> 能命中长度限制、脱敏和幂等处理

## task-05 · ICP 控制器插件接口与 JSON 守卫
- 状态: pending
- 依赖: task-01, task-02, task-04
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - common/components/GlobalLoginGuard.php
  - config/params.php
  - common/services/infosec/InfosecDnsPluginSignatureService.php
  - common/services/infosec/InfosecDnsPluginTaskService.php
- 关键约束:
  - 不能新增 `/api/...`、`/api/icp/...` 或旧系统兼容插件路由。
  - 必须让 `plugin-task` 和 `plugin-result` 在无员工 Cookie 且签名失败时返回稳定 JSON，而不是 HTML 登录页。
  - 不能让 `plugin-url` 使用请求参数里的商户 ID 生成签名，必须从当前登录员工上下文和数据库记录归属确定。
- 任务目的: 对应 PRD/design 中“ICP 模块内提供 URL 生成、插件数据拉取和插件结果提交 JSON 接口”的目标。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:33 `verbs()`；modules/icp/controllers/InfosecDnsController.php:121 `actionAuditHelper()`；common/components/GlobalLoginGuard.php:35 `guard()`；config/params.php:162 `auth.publicRoutes`
- 期望行为: 控制器新增 `actionPluginUrl()`、`actionPluginTask()`、`actionPluginResult()`；`plugin-url` 需员工登录、应用访问和 RBAC，按记录 ID 校验商户归属、`STATUS_NORMAL` 和可研判状态后返回短期签名 `verify-iframe` URL；`plugin-task` 和 `plugin-result` 先做插件签名鉴权，再分别委托 task/result 服务并统一返回 `{success, code, message, data}`；全局登录守卫或公开路由配置对这两个签名 JSON 接口放行到控制器处理。
- 范围边界:
  - 必须: `verbs()` 约束 `plugin-url` 为 GET/POST、`plugin-task` 为 GET/POST、`plugin-result` 为 POST。
  - 不能: 不能把 `verify-iframe`、`plugin-url` 放入无需员工登录的公开路由。
  - 不做: 不渲染 iframe 业务页面内容，不改列表按钮和前端 JS。
- 验收标准:
  1. `php -l modules/icp/controllers/InfosecDnsController.php && php -l common/components/GlobalLoginGuard.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "actionPluginUrl\\|actionPluginTask\\|actionPluginResult\\|plugin-result.*POST\\|plugin-task" modules/icp/controllers/InfosecDnsController.php` -> 能命中控制器动作和 verb 配置
  3. `grep -n "icp/infosec-dns/plugin-task\\|icp/infosec-dns/plugin-result\\|Response::FORMAT_JSON" common/components/GlobalLoginGuard.php config/params.php modules/icp/controllers/InfosecDnsController.php` -> 能命中 JSON 放行或 JSON 响应处理

## task-06 · 插件研判轻量 iframe 页面
- 状态: pending
- 依赖: task-05
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - modules/icp/views/infosec-dns/verify-iframe.php (新建)
- 关键约束:
  - 不能输出签名密钥、员工身份、Cookie、后台内部字段或完整请求体。
  - 必须保持页面为轻量可识别 iframe，不迁移旧系统完整核查页面和旧 postMessage 能力。
  - 不能在 view 中写入未转义的用户输入或内联敏感调试信息。
- 任务目的: 对应 PRD/design 中“后台打开页只提供 Chrome 插件可识别的最小字段和接口地址”的目标。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:42 `actionIndex()` 渲染模式参考；modules/icp/views/infosec-dns/index.php:21 页面标题和视图编码习惯
- 期望行为: `actionVerifyIframe()` 接收 `id`、`data_type=40`、`msg`、`timestamp`、`nonce`、`app_key`、`sign`，页面生成时校验参数结构完整并渲染最小 DOM 或 `window.__INFOSEC_DNS_VERIFY__`，只包含 `id`、`data_type`、`msg`、`plugin_task_api=/icp/infosec-dns/plugin-task`、`plugin_result_api=/icp/infosec-dns/plugin-result` 和必要状态文案。
- 范围边界:
  - 必须: 后台打开 `verify-iframe` 仍需要员工登录、应用访问和 RBAC。
  - 不能: 不能在 iframe 页面执行业务写入或直接变更 `InfosecDns` 状态。
  - 不做: 不实现批量打开，不实现插件 background 代码，不实现旧系统全量核查 UI。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/verify-iframe.php && php -l modules/icp/controllers/InfosecDnsController.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "__INFOSEC_DNS_VERIFY__\\|plugin_task_api\\|plugin_result_api\\|data_type" modules/icp/views/infosec-dns/verify-iframe.php` -> 能命中插件识别字段
  3. `! grep -n "secret\\|Cookie\\|staff\\|employee\\|postMessage" modules/icp/views/infosec-dns/verify-iframe.php` -> 不命中敏感输出和旧 postMessage 能力

## task-07 · 列表插件研判入口与前端打开交互
- 状态: pending
- 依赖: task-05
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能移除当前页全选、批量状态、导出确认、省市联动和现有批量打开网址能力。
  - 必须只在 `status=STATUS_NORMAL` 且 `filter_status` 属于可研判集合的记录上展示插件研判入口。
  - 不能使用 `innerHTML`、`outerHTML`、`insertAdjacentHTML` 或未转义 HTML 拼接。
- 任务目的: 对应 PRD/design 中“ICP 后台漏覆盖列表为可研判记录提供单条插件研判打开入口”的目标。
- 实现入口: modules/icp/views/infosec-dns/index.php:222 `data-infosec-dns-page` 根节点；modules/icp/views/infosec-dns/index.php:423 行渲染循环；web/js/icp/infosec-dns/index.js:13 DOM hook 初始化；web/js/icp/infosec-dns/index.js:46 `setNotice()`
- 期望行为: 页面根节点暴露 `data-plugin-url-endpoint` 和 CSRF；每条可研判记录渲染单条“插件研判”按钮或链接占位并携带记录 ID；点击后 JS 以 JSON/POST 请求 `/icp/infosec-dns/plugin-url`，成功 `window.open(url, '_blank', 'noopener')`，失败按 `PARAM_INVALID`、`AUTH_FAILED`、`STATUS_NOT_MUTABLE`、`NOT_FOUND`、`SERVER_ERROR` 在现有 notice 区展示，不跳转 HTML 错误页。
- 范围边界:
  - 必须: 不可研判记录不生成有效插件 URL，也不把商户归属作为可信前端字段提交。
  - 不能: 不能把旧的批量打开首个域名行为改成插件 URL 生成请求。
  - 不做: 不实现后续批量插件研判打开，不改导出 CSV，不改筛选查询服务。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `grep -n "data-plugin-url-endpoint\\|plugin-url\\|data-role=.*plugin" modules/icp/views/infosec-dns/index.php web/js/icp/infosec-dns/index.js` -> 能命中插件入口 hook
  3. `grep -n "window.open\\|STATUS_NOT_MUTABLE\\|AUTH_FAILED\\|PARAM_INVALID\\|setNotice" web/js/icp/infosec-dns/index.js` -> 能命中打开和错误展示逻辑

## task-08 · ICP 插件路由与 RBAC action 追加
- 状态: pending
- 依赖: task-05, task-06
- 文件范围:
  - config/web.php
  - migrations/m260529_000800_seed_infosec_dns_rbac_actions.php
  - migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php (新建)
- 关键约束:
  - 不能新增或保留 `/api/icp/...` 插件兼容路径。
  - 必须优先使用新迁移追加 `verify-iframe` 和 `plugin-url` 权限，避免修改已在线执行过的历史迁移导致环境历史不一致。
  - 不能给 `plugin-task`、`plugin-result` 配置员工 RBAC action，因为它们走签名鉴权而非后台员工按钮权限。
- 任务目的: 对应 PRD/design 中“ICP 模块路由清晰承接插件打开、生成 URL、拉取和提交能力，并补充后台入口 RBAC 权限”的目标。
- 实现入口: config/web.php:82 `icp/infosec/dns/<action>` 兼容路由；config/web.php:83 `icp/infosec-dns/<action>` 当前路由；migrations/m260529_000800_seed_infosec_dns_rbac_actions.php:14 `ACTIONS`
- 期望行为: URL manager 中 ICP 插件四个路径解析到 `icp/infosec-dns/<action>`，且不存在 `/api/...` 插件路径；新 RBAC seed migration 幂等插入 `icp/infosec-dns/verify-iframe` 和 `icp/infosec-dns/plugin-url`，safeDown 精准删除新增 action。
- 范围边界:
  - 必须: 新 migration 要检查 URL 或 ID 已存在时不重复插入，ID 冲突但内容不一致时抛错。
  - 不能: 不能改变已有 `index`、`export`、`batch-status`、`audit-helper` 权限 URL 和权重语义。
  - 不做: 不新增数据库字段，不新增菜单项，不给签名接口做员工 RBAC。
- 验收标准:
  1. `php -l config/web.php && php -l migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "verify-iframe\\|plugin-url\\|plugin-task\\|plugin-result" config/web.php migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php` -> 能命中插件路由和后台权限
  3. `! grep -rn "api/icp/.*plugin\\|api/.*/plugin" config modules migrations` -> 无插件 API 路由残留

## task-09 · 插件闭环 smoke 覆盖
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php
  - common/services/infosec/InfosecDnsPluginSignatureService.php
  - common/services/infosec/InfosecDnsPluginTaskService.php
  - common/services/infosec/InfosecDnsPluginResultService.php
  - common/services/infosec/InfosecDnsAuditHelperService.php
- 关键约束:
  - 不能要求真实数据库、真实浏览器插件、真实外网或生产密钥才能通过 smoke。
  - 必须覆盖签名 base string、nonce 重放、`data_type=40`、`msg` IP 匹配、任务响应字段、结果状态决策和幂等。
  - 不能降低既有 payload/auth/idempotency/audit-helper smoke 的断言覆盖。
- 任务目的: 对应 PRD/design 中“增加插件签名、任务拉取、结果提交状态流转和幂等 smoke 覆盖”的目标。
- 实现入口: tests/infosec/InfosecDnsPayloadSmoke.php:235 API auth base string smoke；tests/infosec/InfosecDnsPayloadSmoke.php:254 audit-helper decision smoke；tests/infosec/InfosecDnsPayloadSmoke.php:294 敏感日志过滤 smoke
- 期望行为: smoke 通过构造内存参数或可反射方法验证插件签名 canonical string 覆盖 method/path/task/data_type/msg/body 摘要，重复 nonce 被拒绝；任务服务对 `data_type` 非 40、`msg` 不匹配和不可变更状态返回稳定码；结果服务对 IP 匹配、IP 不一致、网络错误、重复提交和敏感摘要截断有可机械断言。
- 范围边界:
  - 必须: 测试中使用占位 app key/secret，不输出未脱敏 sign、secret、Cookie。
  - 不能: 不能把 smoke 改成只检查 grep 命中而不执行 PHP 断言。
  - 不做: 不新增 Codeception/ PHPUnit 依赖，不连接 Chrome 插件。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsPayloadSmoke.php` -> 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsPayloadSmoke.php` -> 输出 smoke passed 且以 0 退出
  3. `grep -n "InfosecDnsPluginSignatureService\\|InfosecDnsPluginTaskService\\|InfosecDnsPluginResultService\\|REPLAY_REJECTED\\|network_error" tests/infosec/InfosecDnsPayloadSmoke.php` -> 能命中插件闭环断言

## task-10 · 插件接口静态检查收口
- 状态: pending
- 依赖: task-05, task-07, task-08, task-09
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
  - config/web.php
  - modules/icp/controllers/InfosecDnsController.php
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不能放宽既有静态检查中对旧 AdminLTE、旧前端 helper、unsafe HTML、API 路由顺序和敏感日志过滤的限制。
  - 必须新增禁止 `/api/...` 插件路由、禁止旧系统依赖、要求 ICP 控制器 action 和服务复用的静态规则。
  - 不能只检查文件存在，关键行为必须有正反向 grep/regex 断言。
- 任务目的: 对应 PRD/design 中“增加 ICP 插件路由、控制器 action、敏感日志过滤、状态服务复用、禁止旧系统依赖的静态检查”的目标。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:531 backend controller rules；tests/infosec/InfosecDnsStaticCheck.php:561 web route rules；tests/infosec/InfosecDnsStaticCheck.php:736 view rules；tests/infosec/InfosecDnsStaticCheck.php:791 frontend unsafe HTML rules
- 期望行为: 静态检查确认 `InfosecDnsController` 存在 `verify-iframe`、`plugin-url`、`plugin-task`、`plugin-result` actions 和 verb 约束，确认插件签名/任务/结果服务被引用，确认 `config/web.php` 没有 `/api/...` 插件路由，确认 iframe view 和列表 JS hook 存在，确认日志使用 `AppLogService::filterSensitive()`，确认没有 `cms_v2`、`cms_db`、旧 helper 或旧 token 恢复逻辑。
- 范围边界:
  - 必须: 保持 `php tests/infosec/InfosecDnsStaticCheck.php` 对旧 v2.4/v2.5 能力仍全部通过。
  - 不能: 不能删除已有 `index/export/batch-status/audit-helper` 静态规则。
  - 不做: 不新增真实 HTTP 集成测试，不执行数据库迁移。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsStaticCheck.php` -> 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsStaticCheck.php` -> 输出静态检查通过信息且无 stderr
  3. `grep -n "verify-iframe\\|plugin-url\\|plugin-task\\|plugin-result\\|api/.*/plugin\\|cms_v2\\|filterSensitive" tests/infosec/InfosecDnsStaticCheck.php` -> 能命中插件新增正反向规则
