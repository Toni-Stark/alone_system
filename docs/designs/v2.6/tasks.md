# Tasks - v2.6

## task-01 · ICP 控制器插件闭环接口
- 状态: done
- 依赖: 无
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - common/models/infosec/InfosecDns.php
  - common/services/infosec/InfosecDnsStatus.php
  - config/params.php
- 关键约束:
  - 不新增 `InfosecDnsPluginSignatureService`、`InfosecDnsPluginTaskService`、`InfosecDnsPluginResultService`。
  - 不依赖、不扩展 `InfosecDnsAuditHelperService`。
  - 插件拉取和提交接口只放 ICP 模块，不新增 `/api/...` 或 `/api/icp/...` 路由。
- 任务目的: 在 `InfosecDnsController` 内完成插件 token URL 生成、任务拉取、结果提交、token 校验和简单状态更新，避免把一次内部联动拆成多层服务。
- 实现入口:
  - modules/icp/controllers/InfosecDnsController.php
  - common/services/infosec/InfosecDnsStatus.php
  - config/params.php
- 期望行为:
  - 新增 `actionPluginTask()`、`actionPluginResult()`，并提供控制器私有方法生成 `verify-iframe` token URL。
  - 控制器私有方法完成随机短期 token 生成、cache 上下文保存、token 过期校验、结果提交 `submit_nonce` 防重放、统一 JSON 响应。
  - Chrome 插件不持有 secret；`plugin-task` 和 `plugin-result` 必须携带列表页签发的 `id/data_type/msg/token` 参数。
  - 列表服务端渲染时按记录 ID 从数据库读取商户、IP、域名和状态，直接生成 `/icp/infosec-dns/verify-iframe` token URL。
  - `plugin-task` 按 `id + data_type=40 + msg=FIND_IP_<ip>` 返回待研判数据，校验商户归属、状态可研判、`msg` IP 与数据库 IP 一致。
  - `plugin-result` 接收 `task_id/id`、`real_ip/ip`、`result`、`remark/note`、`page_url`、`network_error/error_type`、`summary`、`submit_nonce`，验 token 和防重放通过后直接更新 `InfosecDns` 状态和备注。
  - IP 匹配：`FILTER_HANDLED + STATUS_NORMAL`；IP 不一致：`FILTER_FAILED + STATUS_DISCARDED`；网络错误无真实 IP：`FILTER_FAILED + STATUS_NORMAL`。
- 范围边界:
  - 必须: 不信任请求体里的 `merchant_id`、`jxjm_source`。
  - 必须: 没有有效 token 的 `plugin-task` 和 `plugin-result` 一律返回 `AUTH_FAILED`、`SIGN_EXPIRED` 或 `REPLAY_REJECTED`。
  - 必须: `note` 追加内容要截断、脱敏，不能写入 sign、secret、Cookie。
  - 不能: 不能把已删除、已废弃、已处理等不可变更任务再次覆盖。
  - 不做: 不迁移旧 ICP 全部核查类型，不恢复旧 `t` token 登录态。
- 验收标准:
  1. `php -l modules/icp/controllers/InfosecDnsController.php && php -l config/params.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "actionPluginTask\\|actionPluginResult\\|verify-iframe\\|issuePluginToken\\|pluginTokenCacheKey\\|cache->add\\|submit_nonce" modules/icp/controllers/InfosecDnsController.php` -> 能命中插件接口、token URL 和防重放逻辑
  3. `grep -n "FIND_IP_\\|data_type\\|jxjm_id\\|jxjm_source\\|AUTH_FAILED\\|SIGN_EXPIRED\\|REPLAY_REJECTED\\|FILTER_HANDLED\\|FILTER_FAILED\\|STATUS_DISCARDED" modules/icp/controllers/InfosecDnsController.php` -> 能命中鉴权、拉取字段和提交状态逻辑

## task-02 · 插件研判轻量 iframe 页面
- 状态: done
- 依赖: task-01
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - modules/icp/views/infosec-dns/verify-iframe.php (新建)
- 关键约束:
  - 页面只给 Chrome 插件识别，不迁移旧系统完整 iframe 和 postMessage 能力。
  - 不能输出员工身份、Cookie、后台内部字段或完整请求体。
- 任务目的: 后台打开研判地址后，页面向插件暴露最小识别字段和 ICP 内部插件接口地址。
- 期望行为:
  - 新增 `actionVerifyIframe()`。
  - 页面输出 `window.__INFOSEC_DNS_VERIFY__` 或等价 DOM，字段包含 `id`、`data_type=40`、`msg`、`plugin_task_api=/icp/infosec-dns/plugin-task`、`plugin_result_api=/icp/infosec-dns/plugin-result`。
  - 参数缺失或结构异常时页面给出简短错误，不执行业务写入。
- 范围边界:
  - 必须: `verify-iframe` 仍属于后台打开页，需要员工登录、应用访问和 RBAC。
  - 不能: 不能在 view 中使用未转义输入。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/verify-iframe.php && php -l modules/icp/controllers/InfosecDnsController.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "__INFOSEC_DNS_VERIFY__\\|plugin_task_api\\|plugin_result_api\\|data_type" modules/icp/views/infosec-dns/verify-iframe.php` -> 能命中插件识别字段
  3. `! grep -n "secret\\|Cookie\\|staff\\|employee\\|postMessage" modules/icp/views/infosec-dns/verify-iframe.php` -> 不命中敏感输出和旧 postMessage 能力

## task-03 · 列表插件研判入口与前端打开交互
- 状态: done
- 依赖: task-01
- 文件范围:
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不移除当前页全选、批量状态、导出确认、省市联动和现有批量打开网址能力。
  - 只在 `status=STATUS_NORMAL` 且 `filter_status` 属于可研判集合的记录上展示插件研判入口。
  - 不使用 `innerHTML`、`outerHTML`、`insertAdjacentHTML` 或未转义 HTML 拼接。
- 任务目的: 在信安漏覆盖列表提供单条插件研判入口，点击后直接打开服务端渲染好的 `verify-iframe` token URL。
- 期望行为:
  - 每条可研判记录展示“插件研判”按钮或链接，并携带服务端生成的 `verify-iframe` token URL。
  - JS 点击后直接 `window.open(url, '_blank', 'noopener')`。
  - 不再请求 `plugin-url`，也不再维护 `plugin-url` AJAX 错误分支。
- 范围边界:
  - 不能: 不可研判记录不能生成有效插件 URL。
  - 不做: 不实现批量插件研判打开。
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` -> 输出 `No syntax errors detected`
  2. `grep -n "verify-iframe\\|data-role=.*plugin\\|data-plugin-verify-url" modules/icp/views/infosec-dns/index.php web/js/icp/infosec-dns/index.js` -> 能命中插件入口 hook
  3. `grep -n "window.open" web/js/icp/infosec-dns/index.js` -> 能命中打开逻辑

## task-04 · ICP 插件路由、JSON 守卫与 RBAC
- 状态: done
- 依赖: task-01, task-02
- 文件范围:
  - config/web.php
  - common/components/GlobalLoginGuard.php
  - migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php (新建)
- 关键约束:
  - 不新增 `/api/...`、`/api/icp/...` 或旧系统兼容插件路由。
  - `plugin-task`、`plugin-result` 走 token 鉴权，不配置员工 RBAC action。
  - `verify-iframe` 是后台入口，需要追加 RBAC action。
- 任务目的: 让 ICP 插件三个路径可路由，并保证插件拉取/提交在 token 鉴权失败时返回 JSON，而不是被登录守卫重定向成 HTML。
- 期望行为:
  - URL manager 增加 `icp/infosec-dns/verify-iframe`、`plugin-task`、`plugin-result`。
  - 登录守卫对 `plugin-task`、`plugin-result` 做 JSON 例外处理，允许进入控制器做任务票据鉴权或直接返回 JSON 错误。
  - 新 migration 幂等插入 `icp/infosec-dns/verify-iframe` 权限。
- 范围边界:
  - 不能: 不能改变已有 `index`、`export`、`batch-status`、`audit-helper` 权限 URL 和权重语义。
  - 不能: 不能给 token 接口配置员工 RBAC。
- 验收标准:
  1. `php -l config/web.php && php -l common/components/GlobalLoginGuard.php && php -l migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "verify-iframe\\|plugin-task\\|plugin-result" config/web.php common/components/GlobalLoginGuard.php migrations/m260605_000100_seed_infosec_dns_plugin_rbac_actions.php` -> 能命中插件路由、守卫和后台权限
  3. `! grep -rn "api/icp/.*plugin\\|api/.*/plugin" config modules migrations` -> 无插件 API 路由残留

## task-05 · 插件闭环 smoke 与静态检查收口
- 状态: done
- 依赖: task-01, task-02, task-03, task-04
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - modules/icp/controllers/InfosecDnsController.php
  - modules/icp/views/infosec-dns/index.php
  - web/js/icp/infosec-dns/index.js
- 关键约束:
  - 不要求真实数据库、真实浏览器插件、真实外网或生产密钥才能通过 smoke。
  - 不放宽既有静态检查中对旧前端 helper、unsafe HTML、敏感日志过滤和 API 路由的限制。
  - 必须检查没有新增 `InfosecDnsPluginSignatureService` / `InfosecDnsPluginTaskService` / `InfosecDnsPluginResultService`。
- 任务目的: 用轻量 smoke 和静态规则覆盖插件闭环，确保简化实现没有跑偏。
- 期望行为:
  - smoke 覆盖短期 token、token 过期、`submit_nonce` 重放、`data_type=40`、`msg` IP 匹配、结果状态规则、备注脱敏截断。
  - 静态检查确认 `InfosecDnsController` 存在 `verify-iframe`、`plugin-task`、`plugin-result` 和 verb 约束，确认没有 `/api/...` 插件路由，确认没有 `plugin-url` 接口，确认 iframe view 和列表 JS hook 存在，确认没有 `cms_v2`、`cms_db`、旧 token 恢复逻辑。
- 范围边界:
  - 不能: 不能新增 Codeception/PHPUnit 依赖。
  - 不做: 不执行数据库迁移，不连接 Chrome 插件。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsPayloadSmoke.php && php -l tests/infosec/InfosecDnsStaticCheck.php` -> 均输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsPayloadSmoke.php && php tests/infosec/InfosecDnsStaticCheck.php` -> 均以 0 退出
  3. `grep -n "verify-iframe\\|plugin-task\\|plugin-result\\|plugin-url\\|api/.*/plugin\\|InfosecDnsPluginSignatureService\\|cms_v2" tests/infosec/InfosecDnsStaticCheck.php` -> 能命中插件新增正反向规则
