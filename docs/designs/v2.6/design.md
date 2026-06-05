# v2.6 设计文档

## 1. 整体方案概述

本版本在现有 Yii2 项目的信安漏覆盖链路上增加一条专用的 Chrome 插件研判闭环：后台 `InfosecDnsController` 继续负责员工登录、应用访问和 RBAC 保护，在列表记录上生成绑定任务、商户、`data_type=40`、`msg`、时间戳和 nonce 的短期签名研判地址；插件打开页面只作为可识别的轻量 iframe，不迁移旧系统完整页面；插件 background 再通过 `modules/api` 下的公开 JSON 接口拉取任务与提交结果。签名、有效期、nonce 防重放、商户密钥配置复用并小幅扩展现有 `InfosecDnsApiAuthService` 的 HMAC-SHA256 语义，任务查询和状态更新落在新的插件服务层，最终状态流转复用 `InfosecDnsAuditHelperService` 和 `InfosecDnsStatus`，避免后台批量处理、旧 audit-helper 和插件链路出现两套规则。

## 2. 涉及模块与改动范围

- 修改 `modules/icp/controllers/InfosecDnsController.php`
  - 增加 `actionVerifyIframe()`：后台研判打开页，GET，仅登录员工可访问。
  - 增加 `actionPluginUrl()` 或同等 URL 生成 action：POST/GET JSON，按记录 ID 生成短期插件研判 URL，供单条按钮和后续批量打开复用。
  - `verbs()` 补充 `verify-iframe`、`plugin-url` 请求方法约束。
  - 生成 URL 前使用当前 `merchantContext()`、记录归属和 `InfosecDnsStatus` 校验，不信任请求参数里的商户 ID。

- 新建 `modules/icp/views/infosec-dns/verify-iframe.php`
  - 输出轻量页面，保留地址栏参数供插件识别。
  - 页面内只暴露任务 ID、`data_type=40`、`msg` 和必要状态文案，不输出签名密钥、员工信息或后台内部字段。
  - 所有异常走当前后台错误或稳定 JSON 生成接口，不实现旧 iframe 的完整 postMessage 能力。

- 修改 `modules/icp/views/infosec-dns/index.php`
  - 在每条可研判记录上增加插件研判按钮或链接占位。
  - 仅对 `status=STATUS_NORMAL` 且 `filter_status` 属于可研判集合的记录展示入口；不可研判记录不生成有效 URL。
  - 将按钮所需的记录 ID、生成 URL endpoint 和打开方式交给前端 JS。

- 修改 `web/js/icp/infosec-dns/index.js`
  - 增加单条“打开插件研判”交互：请求 URL 生成接口，成功后 `window.open(url)`。
  - 对 `PARAM_INVALID`、`AUTH_FAILED`、`STATUS_NOT_MUTABLE`、`NOT_FOUND`、`SERVER_ERROR` 展示当前页面已有 notice 样式，不跳转到 HTML 错误页。
  - 保留现有批量状态、导出、筛选交互。

- 新建 `common/services/infosec/InfosecDnsPluginSignatureService.php`
  - 负责后台研判 URL 签发、插件接口签名校验、nonce 防重放和签名参数归一化。
  - 签名绑定 HTTP method、path、任务 ID、`data_type`、`msg`、商户 ID、timestamp、nonce 和请求体摘要。
  - 默认复用 `params['infosecApi']['signatureWindow']` 与 `nonceTtl`，可增加 `params['infosecDnsPlugin']` 覆盖 `signatureWindow`、`nonceTtl`、`appKey` 或 `secret` 解析策略。
  - 签名失败日志使用 `AppLogService::filterSensitive()`，不记录完整签名串和密钥。

- 新建 `common/services/infosec/InfosecDnsPluginTaskService.php`
  - 负责按签名上下文拉取单条 `InfosecDns` 任务。
  - 校验 `data_type=40`、记录存在、商户归属、业务状态正常、处理状态可研判、`msg` 中 IP 与数据库 IP 一致。
  - 解析 `domain_list` 第一项为 `domain` 和 `home_url`，格式异常时返回空域名和说明，不中断响应。
  - 可在成功拉取后把 `filter_status` 从 `FILTER_PENDING` 推进为 `FILTER_ROBOT_PENDING`；若已是 `FILTER_ROBOT_PENDING` 则保持幂等。

- 新建 `common/services/infosec/InfosecDnsPluginResultService.php`
  - 负责插件结果提交参数归一化、长度限制、网络错误场景处理和响应组装。
  - 对有真实 IP 的提交调用扩展后的 `InfosecDnsAuditHelperService` 状态决策；IP 匹配标记已处理，IP 不一致标记处理失败并废弃。
  - 对网络错误且无真实 IP 的提交要求 `network_error` 或 `error_type` 非空，按处理失败语义写 `filter_status=FILTER_FAILED`，`status` 默认保持 `STATUS_NORMAL` 或按扩展决策废弃，最终以 `InfosecDnsStatus` 集中定义为准。
  - 重复提交相同最终结果时返回 `OK` 和当前状态，不重复追加同一摘要；状态不可变更返回 `STATUS_NOT_MUTABLE`。

- 修改 `common/services/infosec/InfosecDnsAuditHelperService.php`
  - 抽出或新增公开方法供插件结果服务复用状态决策、备注追加和可变更校验。
  - 支持 `source=plugin`、`page_url`、`network_error`、`screenshot_url`、`summary` 等受限长度摘要写入 `note`。
  - 保持旧 `handle()` 兼容 `task_id/id`、`ip/real_ip`、`remark/note`，不破坏现有后台 `audit-helper`。

- 修改 `common/services/infosec/InfosecDnsStatus.php`
  - 如需要，补充插件结果常量或文案方法，例如 `PLUGIN_RESULT_OK`、`PLUGIN_RESULT_IP_MISMATCH`、`PLUGIN_RESULT_NETWORK_ERROR`。
  - 不改变已有状态值，避免影响 v2.0 已有数据和筛选。

- 修改 `modules/api/controllers/InfosecController.php`
  - 增加 `actionPluginTask()` 和 `actionPluginResult()`。
  - 两个 action 均关闭 CSRF、强制 JSON 响应、捕获异常并返回稳定错误结构。
  - `plugin-task` 只允许 GET/POST，`plugin-result` 只允许 POST。

- 修改 `config/web.php`
  - 增加后台路由：`icp/infosec-dns/verify-iframe`、`icp/infosec-dns/plugin-url`。
  - 增加插件 API 路由：`GET,POST api/infosec/plugin-task`、`POST api/infosec/plugin-result`。
  - 增加兼容路由：`GET,POST api/icp/infosec/plugin-task`、`POST api/icp/infosec/plugin-result`。
  - 将插件 API 路由加入 `params['auth']['publicRoutes']`，避免未登录插件请求被全局登录守卫重定向成 HTML 登录页。

- 修改 `config/params.php`
  - 增加 `infosecDnsPlugin` 配置组：`signatureWindow`、`nonceTtl`、`defaultDataType=40`、`openUrlBase` 或签名客户端配置。
  - 默认值可继承 `infosecApi` 的签名窗口和 nonce TTL，避免多套安全配置漂移。

- 修改 `migrations/m260529_000800_seed_infosec_dns_rbac_actions.php` 或新建后续 RBAC seed migration
  - 补充 `icp/infosec-dns/verify-iframe` 和 `icp/infosec-dns/plugin-url` 权限。
  - 建议使用新的迁移文件追加 action，避免修改已在线执行过的历史迁移；若项目尚未发布该迁移，可直接扩展当前 seed。

- 新建或修改 `tests/infosec/InfosecDnsPayloadSmoke.php`
  - 增加插件签名、nonce 重放、`data_type=40`、`msg` IP 匹配、任务拉取响应字段、结果提交状态流转和幂等 smoke 覆盖。

- 修改 `tests/infosec/InfosecDnsStaticCheck.php`
  - 增加插件路由、publicRoutes、控制器 action、敏感日志过滤、状态服务复用和旧系统依赖禁用的静态检查。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

### 后台生成插件研判 URL

- 路径：`GET|POST /icp/infosec-dns/plugin-url`
- 鉴权：员工登录、应用访问和 RBAC 权限；非超级管理员只能生成本人商户记录 URL，超级管理员必须显式选择可访问商户或从记录归属确定商户。
- 请求：

```json
{
  "id": 3658859
}
```

- 成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "插件研判地址已生成。",
  "data": {
    "id": 3658859,
    "data_type": 40,
    "merchant_id": 10001,
    "msg": "FIND_IP_183.196.1.169",
    "url": "/icp/infosec-dns/verify-iframe?id=3658859&data_type=40&msg=FIND_IP_183.196.1.169&timestamp=1780624800&nonce=...&app_key=...&sign=..."
  }
}
```

- 失败响应示例：

```json
{
  "success": false,
  "code": "STATUS_NOT_MUTABLE",
  "message": "当前任务状态不允许插件研判。",
  "data": {
    "id": 3658859,
    "filter_status": 1,
    "status": 1
  }
}
```

### 插件研判打开页

- 路径：`GET /icp/infosec-dns/verify-iframe`
- 鉴权：后台打开时需要员工登录、应用访问和 RBAC；页面生成时校验 URL 签名是否结构完整，但真正数据读取仍以插件 API 签名校验为准。
- 查询参数：`id`、`data_type=40`、`msg`、`timestamp`、`nonce`、`app_key`、`sign`。
- 响应：HTML。页面不承载业务写入，只提供插件可识别 DOM 或 `window.__INFOSEC_DNS_VERIFY__` 最小字段：

```json
{
  "id": 3658859,
  "data_type": 40,
  "msg": "FIND_IP_183.196.1.169",
  "plugin_task_api": "/api/infosec/plugin-task",
  "plugin_result_api": "/api/infosec/plugin-result"
}
```

### 插件待研判数据拉取

- 路径：`GET|POST /api/infosec/plugin-task`
- 兼容路径：`GET|POST /api/icp/infosec/plugin-task`
- 鉴权：HMAC-SHA256 签名；支持参数或请求头传 `app_key`、`timestamp`、`nonce`、`sign`。签名绑定 method、path、timestamp、nonce、任务核心参数和 body SHA-256；timestamp 超窗返回 `SIGN_EXPIRED`，nonce 重放返回 `REPLAY_REJECTED`。
- 请求示例：

```json
{
  "id": 3658859,
  "data_type": 40,
  "msg": "FIND_IP_183.196.1.169",
  "timestamp": "1780624800",
  "nonce": "plugin-3658859-abc",
  "app_key": "infosec-plugin",
  "sign": "..."
}
```

- 成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "获取待研判数据成功。",
  "data": {
    "task_id": 3658859,
    "id": 3658859,
    "data_type": 40,
    "merchant_id": 10001,
    "domain": "example.com",
    "home_url": "http://example.com",
    "ip": "183.196.1.169",
    "msg": "FIND_IP_183.196.1.169",
    "filter_status": -10,
    "status": 1,
    "jxjm_id": 3658859,
    "jxjm_source": 10001,
    "domain_missing": false,
    "domain_parse_message": ""
  }
}
```

- 业务校验：
  - `id` 必须为正整数。
  - `data_type` 必须等于 `40`。
  - `msg` 必须是 `FIND_IP_<ip>` 格式，且 IP 与数据库 `InfosecDns.ip` 一致；不一致返回 `PARAM_INVALID`。
  - 记录查询必须限定签名上下文商户 ID 和 `InfosecDns`，不读取请求体里的 `merchant_id` 或 `jxjm_source`。
  - `status=STATUS_DELETED`、`status=STATUS_DISCARDED` 或 `filter_status=FILTER_HANDLED` 返回 `STATUS_NOT_MUTABLE`。

### 插件研判结果提交

- 路径：`POST /api/infosec/plugin-result`
- 兼容路径：`POST /api/icp/infosec/plugin-result`
- 鉴权：同插件待研判数据拉取接口。签名必须覆盖请求体摘要，不能只签 URL 参数。
- 请求示例：

```json
{
  "task_id": 3658859,
  "data_type": 40,
  "real_ip": "183.196.1.169",
  "result": "ip_matched",
  "remark": "首页可访问，IP 匹配",
  "page_url": "http://example.com/",
  "network_error": "",
  "screenshot_url": "",
  "timestamp": "1780624860",
  "nonce": "plugin-result-3658859-abc",
  "app_key": "infosec-plugin",
  "sign": "..."
}
```

- 网络错误请求示例：

```json
{
  "id": 3658859,
  "data_type": 40,
  "result": "network_error",
  "error_type": "DNS_RESOLVE_FAILED",
  "network_error": "net::ERR_NAME_NOT_RESOLVED",
  "remark": "域名无法解析",
  "timestamp": "1780624860",
  "nonce": "plugin-result-3658859-def",
  "app_key": "infosec-plugin",
  "sign": "..."
}
```

- 成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "插件研判结果已提交。",
  "data": {
    "task_id": 3658859,
    "id": 3658859,
    "merchant_id": 10001,
    "ip": "183.196.1.169",
    "real_ip": "183.196.1.169",
    "filter_status": 1,
    "status": 1,
    "result": "handled",
    "summary": "IP 匹配，已处理"
  }
}
```

- 参数和长度限制：
  - `task_id` 与 `id` 二选一，二者同时存在时优先 `task_id`。
  - `real_ip` 或 `ip` 存在时必须通过 `FILTER_VALIDATE_IP`；无真实 IP 时必须提供 `network_error` 或 `error_type`。
  - `remark`/`note` 最长 500 字符，`page_url`、`network_error`、`screenshot_url`、`summary` 单项最长 1000 字符，总写入 `note` 前沿用 `AppLogService::truncate()` 控制在模型字段长度内。
  - 请求体里的 `merchant_id`、`jxjm_source` 仅作为兼容字段忽略，不参与权限判断。

### 统一错误码

- `OK`：处理成功。
- `PARAM_INVALID`：必填缺失、格式错误、`data_type` 非 40、`msg` 与数据库 IP 不匹配。
- `AUTH_FAILED`：`app_key` 缺失、客户端禁用、签名不匹配或商户密钥配置无效。
- `SIGN_EXPIRED`：timestamp 格式非法或超出允许窗口。
- `REPLAY_REJECTED`：nonce 格式非法或有效期内重复。
- `NOT_FOUND`：任务不存在或不属于签名商户。
- `STATUS_NOT_MUTABLE`：业务状态删除/废弃或处理状态不允许研判/提交。
- `SERVER_ERROR`：数据库保存失败或未预期异常。

## 5. 关键技术决策

- 选择在当前 `modules/api/controllers/InfosecController.php` 增加插件 API，而不是在后台 `InfosecDnsController` 暴露匿名写接口。插件可能从 background 发起请求，不应依赖员工 Cookie；公开 API 路由配合 HMAC 签名可以稳定返回 JSON，并避免全局登录守卫返回 HTML。

- 选择独立 `InfosecDnsPluginSignatureService` 包装插件任务签名，而不是直接把旧系统 `t` token 恢复成登录态。旧 token 模型无法天然绑定当前项目商户、请求路径、请求体摘要和 nonce；本版必须以任务签名和数据库归属确定可信上下文。

- 选择复用并扩展 `InfosecDnsAuditHelperService` 的状态决策，而不是在插件结果服务里重写状态流转。现有服务已经定义 IP 匹配、IP 不一致、状态不可变更和备注追加语义；插件链路只补充网络错误、页面摘要和幂等判断。

- 选择不新增 DB 字段保存插件检测详情。当前 `infosec_dns.note`、`filter_status`、`status`、`reachable_status`、`audit_image_url`、`image_status` 已能承载本版闭环；结构化插件历史、截图明细和多次访问轨迹属于后续审计增强，不在本版扩大表结构。

- `data_type=40` 是硬边界。所有 URL、拉取、提交服务都必须强制校验该值，不把旧 ICP 全量核查类型、旧 `cms_v2` 控制器、旧 `cms_db` 或旧 helper 引入当前项目。

- 商户上下文只允许来自登录员工上下文、签名客户端配置、签名绑定值和数据库记录归属。请求体里的 `merchant_id`、`jxjm_source`、前端提交的记录归属均不可信，只能作为兼容字段忽略或回显。

- `msg` 中 IP 不作为可信任务 IP。服务端必须以 `InfosecDns.ip` 为准；`msg` 与数据库不一致时拒绝拉取或生成 URL，避免插件被构造参数引导到跨任务研判。

## 6. 风险与注意事项

- 插件 API 必须加入 `publicRoutes`，否则未登录请求会被 `GlobalLoginGuard` 重定向到登录页，插件无法按 JSON 错误码处理。

- URL 签名的 path 绑定会让当前路径和兼容路径签名不可混用；实现时需要明确插件使用的 canonical path，或在验签服务中限定可接受的等价路径映射。

- nonce 防重放依赖 `cache`。当前默认是 `FileCache`，多实例部署时需要切换共享缓存，否则同一 nonce 在不同实例间可能无法互斥。

- `domain_list` 历史数据可能是换行、逗号、JSON 或带协议 URL 的混合格式。解析服务应只取第一个可用域名/URL，并在无法解析时返回空域名说明，不因单条脏数据抛异常。

- 网络错误无真实 IP 的状态语义需要在实现时固定并写入测试。建议初版标记 `FILTER_FAILED` 并保留 `STATUS_NORMAL`，除非产品明确要求网络错误直接废弃。

- `note` 字段长度有限，插件提交的页面摘要、错误栈、截图地址必须截断和脱敏；日志同样不能记录 sign、secret、Cookie、完整请求体或未脱敏长文本。

- 后台生成 URL 时如果超级管理员查看“全部来源”，必须从记录读取真实 `merchant_id` 并绑定签名，不能使用 `merchant_id=0` 作为插件访问商户。

- 已处理任务重复提交要保持幂等和可解释。若提交内容与当前最终状态一致，可返回当前状态；若试图覆盖不同最终结果，应返回 `STATUS_NOT_MUTABLE`，避免插件重试覆盖人工处理结果。

- 前端按钮只应作为便利入口，权限和状态校验必须在服务端再次执行。隐藏按钮不能作为安全边界。

- RBAC action 追加要注意历史迁移是否已执行；线上环境更适合新增迁移追加 `plugin-url`、`verify-iframe` 权限，避免修改已执行迁移造成不同环境 schema 历史不一致。
