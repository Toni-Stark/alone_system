# v2.6 设计文档

## 1. 整体方案概述

本版本在现有 Yii2 项目的信安漏覆盖链路上增加一条专用的 Chrome 插件研判闭环：后台 `InfosecDnsController` 继续负责员工登录、应用访问和 RBAC 保护，在列表记录上生成绑定任务、商户、`data_type=40`、`msg`、时间戳和 nonce 的短期签名研判地址；插件打开页面只作为可识别的轻量 iframe，不迁移旧系统完整页面；插件 background 再通过 `modules/icp` 内部 JSON 接口拉取任务与提交结果。签名、有效期、nonce 防重放沿用现有 HMAC-SHA256 思路，但实现收敛到 `InfosecDnsController` 的私有方法，任务查询和状态更新也在 ICP 插件接口内完成，避免为一次内部联动额外增加服务类。

## 2. 涉及模块与改动范围

- 修改 `modules/icp/controllers/InfosecDnsController.php`
  - 增加 `actionVerifyIframe()`：后台研判打开页，GET，仅登录员工可访问。
  - 增加 `actionPluginTask()` 和 `actionPluginResult()`，作为 ICP 模块内部插件 JSON 接口，不放入 `modules/api`。
  - `verbs()` 补充 `verify-iframe`、`plugin-task`、`plugin-result` 请求方法约束。
  - 列表渲染前使用当前 `merchantContext()`、记录归属和 `InfosecDnsStatus` 校验，直接为可研判记录生成短期签名 `verify-iframe` URL。

- 新建 `modules/icp/views/infosec-dns/verify-iframe.php`
  - 输出轻量页面，保留地址栏参数供插件识别。
  - 页面内只暴露任务 ID、`data_type=40`、`msg` 和必要状态文案，不输出签名密钥、员工信息或后台内部字段。
  - 所有异常走当前后台错误或稳定 JSON 生成接口，不实现旧 iframe 的完整 postMessage 能力。

- 修改 `modules/icp/views/infosec-dns/index.php`
  - 在每条可研判记录上增加插件研判按钮或链接占位。
  - 仅对 `status=STATUS_NORMAL` 且 `filter_status` 属于可研判集合的记录展示入口；不可研判记录不生成有效 URL。
  - 直接使用服务端生成的 `verify-iframe` 签名 URL，不再单独请求 `plugin-url`。

- 修改 `web/js/icp/infosec-dns/index.js`
  - 增加单条“打开插件研判”交互：读取行内 `verify-iframe` 签名 URL 并 `window.open(url)`。
  - 不再实现 `plugin-url` AJAX 请求，也不维护对应错误分支。
  - 保留现有批量状态、导出、筛选交互。

- 在 `InfosecDnsController` 中新增插件私有辅助方法
  - 负责后台研判 URL 签发、插件接口任务票据校验、nonce 防重放、鉴权参数归一化、单条任务拉取和结果提交。
  - 列表页签发的 `sign` 作为短期任务票据使用，绑定任务 ID、`data_type`、`msg`、商户 ID、记录 IP、timestamp、nonce、过期时间和插件场景 scope。
  - Chrome 插件不持有 secret；`plugin-task` 和 `plugin-result` 都必须携带原始 `id`、`data_type`、`msg`、`timestamp`、`nonce`、`app_key`、`sign`，由服务端重新计算并校验。
  - `plugin-result` 额外要求提交 `submit_nonce` 或等价请求 ID，服务端使用 cache 防止同一次结果提交被重复重放。
  - 默认复用 `params['infosecApi']['signatureWindow']` 与 `nonceTtl`，可增加 `params['infosecDnsPlugin']` 覆盖 `signatureWindow`、`nonceTtl`、`submitNonceTtl` 和插件密钥。
  - 签名失败日志使用 `AppLogService::filterSensitive()`，不记录完整签名串和密钥。
  - 校验 `data_type=40`、记录存在、商户归属、业务状态正常、处理状态可研判、`msg` 中 IP 与数据库 IP 一致。
  - 解析 `domain_list` 第一项为 `domain` 和 `home_url`，格式异常时返回空域名和说明，不中断响应。
  - 可在成功拉取后把 `filter_status` 从 `FILTER_PENDING` 推进为 `FILTER_ROBOT_PENDING`；若已是 `FILTER_ROBOT_PENDING` 则保持幂等。
  - 负责插件结果提交参数归一化、长度限制、网络错误场景处理和响应组装。
  - 有真实 IP 时直接在插件提交逻辑中判断：IP 匹配标记已处理，IP 不一致标记处理失败并废弃。
  - 对网络错误且无真实 IP 的提交要求 `network_error` 或 `error_type` 非空，按处理失败语义写 `filter_status=FILTER_FAILED`，`status` 默认保持 `STATUS_NORMAL` 或按扩展决策废弃，最终以 `InfosecDnsStatus` 集中定义为准。
  - 重复提交相同最终结果时返回 `OK` 和当前状态，不重复追加同一摘要；状态不可变更返回 `STATUS_NOT_MUTABLE`。

- 修改 `common/services/infosec/InfosecDnsStatus.php`
  - 如需要，补充插件结果常量或文案方法，例如 `PLUGIN_RESULT_OK`、`PLUGIN_RESULT_IP_MISMATCH`、`PLUGIN_RESULT_NETWORK_ERROR`。
  - 不改变已有状态值，避免影响 v2.0 已有数据和筛选。

- 修改 `config/web.php`
  - 增加 ICP 模块路由：`icp/infosec-dns/verify-iframe`、`icp/infosec-dns/plugin-task`、`icp/infosec-dns/plugin-result`。
  - 不新增 `/api/...` 路由，也不保留 `/api/icp/...` 兼容路径，避免把内部插件联动接口暴露到对外 API 模块。
  - 插件拉取和提交接口仍需强制 JSON 响应、捕获异常并返回稳定错误结构；如全局登录守卫会把未登录请求重定向到 HTML，需要对这两个 ICP 内部签名接口做 JSON 例外处理，而不是放入 `api` 模块。

- 修改 `config/params.php`
  - 增加 `infosecDnsPlugin` 配置组：`signatureWindow`、`nonceTtl`、`submitNonceTtl`、`defaultDataType=40`、`openUrlBase` 或签名客户端配置。
  - 默认值可继承 `infosecApi` 的签名窗口和 nonce TTL，避免多套安全配置漂移。

- 修改 `migrations/m260529_000800_seed_infosec_dns_rbac_actions.php` 或新建后续 RBAC seed migration
  - 补充 `icp/infosec-dns/verify-iframe` 权限。
  - 建议使用新的迁移文件追加 action，避免修改已在线执行过的历史迁移；若项目尚未发布该迁移，可直接扩展当前 seed。

- 新建或修改 `tests/infosec/InfosecDnsPayloadSmoke.php`
  - 增加插件签名、nonce 重放、`data_type=40`、`msg` IP 匹配、任务拉取响应字段、结果提交状态流转和幂等 smoke 覆盖。

- 修改 `tests/infosec/InfosecDnsStaticCheck.php`
  - 增加 ICP 插件路由、控制器 action、敏感日志过滤、状态服务复用、禁止 `/api/...` 插件路由和旧系统依赖禁用的静态检查。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

### 列表直接生成插件研判 URL

- 信安漏覆盖列表服务端渲染时直接为可研判记录生成 `/icp/infosec-dns/verify-iframe` 签名 URL。
- 鉴权：列表本身已经经过员工登录、应用访问和 RBAC；生成链接时仍需按当前商户上下文校验记录归属、业务状态和处理状态。
- URL 示例：

```text
/icp/infosec-dns/verify-iframe?id=3658859&data_type=40&msg=FIND_IP_183.196.1.169&timestamp=1780624800&nonce=...&app_key=...&sign=...
```

- 不可研判记录不输出有效 URL，也不需要前端再调用一个 `plugin-url` 接口。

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
  "plugin_task_api": "/icp/infosec-dns/plugin-task",
  "plugin_result_api": "/icp/infosec-dns/plugin-result"
}
```

### 插件接口鉴权设计

- `plugin-task` 和 `plugin-result` 不能依赖路由隐蔽、员工 Cookie 或请求体商户字段，也不能允许无票据请求访问。
- 列表页生成 `verify-iframe` URL 时，由服务端生成短期任务票据：
  - 票据字段：`id`、`merchant_id`、`data_type=40`、`msg`、记录 IP、`timestamp`、`nonce`、`app_key`、`scope=infosec_dns_plugin`。
  - `sign = HMAC-SHA256(secret, canonical_payload)`，secret 只在服务端配置中存在，不下发给 Chrome 插件。
  - 票据有效期默认复用 `signatureWindow`，过期返回 `SIGN_EXPIRED`。
- `verify-iframe` 页面只把原始票据参数交给插件，不输出 secret、员工信息或 Cookie。
- `plugin-task` 必须携带原始票据参数；服务端验签通过后，再按票据中的 `merchant_id` 和数据库记录归属查询任务。
- `plugin-result` 必须携带原始票据参数，并额外携带 `submit_nonce` 或等价请求 ID；服务端验签、验任务、验状态后，使用 cache 写入 `plugin-result:<task_id>:<submit_nonce>` 防重放。
- 请求体中的 `merchant_id`、`jxjm_source`、`ip` 只能作为兼容字段或研判结果字段处理，不能参与鉴权。
- 即使票据有效，也必须二次校验记录仍存在、仍属于票据商户、`data_type=40`、`msg` 与数据库 IP 一致、状态仍可研判或可提交。

### 插件待研判数据拉取

- 路径：`GET|POST /icp/infosec-dns/plugin-task`
- 鉴权：必须携带列表页签发的短期任务票据参数 `app_key`、`timestamp`、`nonce`、`sign`。服务端重新计算 HMAC-SHA256 并校验任务、商户、IP 和状态；timestamp 超窗返回 `SIGN_EXPIRED`。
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

- 路径：`POST /icp/infosec-dns/plugin-result`
- 鉴权：同插件待研判数据拉取接口。除此之外必须携带 `submit_nonce` 或等价请求 ID，用于结果提交防重放；同一 `submit_nonce` 在有效期内重复提交返回 `REPLAY_REJECTED` 或幂等结果。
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
  "submit_nonce": "plugin-submit-3658859-001",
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
  "submit_nonce": "plugin-submit-3658859-002",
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

- 选择在当前 `modules/icp/controllers/InfosecDnsController.php` 增加插件拉取和提交接口，而不是放到 `modules/api`。`api` 模块定位为对外接口，本需求是 ICP 内部插件联动能力，应归属 ICP 模块；插件接口通过 HMAC 签名和任务归属校验保证安全，并强制返回 JSON。

- 选择在 `InfosecDnsController` 内用私有方法处理插件任务票据，而不是新增 `InfosecDnsPluginSignatureService`。该票据只服务本次 ICP 插件联动，独立服务会增加查找和维护成本；私有方法仍保留 HMAC、timestamp、nonce 和结果提交防重放校验。

- 选择“服务端签发短期任务票据”，而不是让 Chrome 插件持有 secret 自行签名。插件侧持有 secret 不可靠；本版本只要求插件持有由后台列表页生成的短期票据，服务端用票据绑定的任务、商户和状态做最终授权。

- 选择不引入 `InfosecDnsAuditHelperService`。插件提交接口的状态规则较少，直接在 ICP 插件提交逻辑中按 `InfosecDnsStatus` 常量处理：IP 匹配为已处理，IP 不一致为失败并废弃，网络错误为失败并保留业务正常。

- 选择不新增 DB 字段保存插件检测详情。当前 `infosec_dns.note`、`filter_status`、`status`、`reachable_status`、`audit_image_url`、`image_status` 已能承载本版闭环；结构化插件历史、截图明细和多次访问轨迹属于后续审计增强，不在本版扩大表结构。

- `data_type=40` 是硬边界。所有 URL、拉取、提交服务都必须强制校验该值，不把旧 ICP 全量核查类型、旧 `cms_v2` 控制器、旧 `cms_db` 或旧 helper 引入当前项目。

- 商户上下文只允许来自登录员工上下文、签名客户端配置、签名绑定值和数据库记录归属。请求体里的 `merchant_id`、`jxjm_source`、前端提交的记录归属均不可信，只能作为兼容字段忽略或回显。

- `msg` 中 IP 不作为可信任务 IP。服务端必须以 `InfosecDns.ip` 为准；`msg` 与数据库不一致时拒绝拉取或拒绝渲染研判 URL，避免插件被构造参数引导到跨任务研判。

## 6. 风险与注意事项

- 插件拉取和提交接口位于 ICP 模块，不进入 `api` 模块。如果插件 background 请求没有员工 Cookie，需在全局登录守卫中对这两个 ICP 内部签名接口返回 JSON 鉴权错误或允许签名鉴权通过，不能重定向成 HTML 登录页。

- URL 票据绑定必须以信安漏覆盖任务为核心，不设计 `/api/...` 等价路径。`plugin-task` 和 `plugin-result` 共享同一任务票据，但 `plugin-result` 额外使用 `submit_nonce` 防止结果重复提交。

- nonce 防重放依赖 `cache`。当前默认是 `FileCache`，多实例部署时需要切换共享缓存，否则同一 nonce 在不同实例间可能无法互斥。

- `domain_list` 历史数据可能是换行、逗号、JSON 或带协议 URL 的混合格式。解析服务应只取第一个可用域名/URL，并在无法解析时返回空域名说明，不因单条脏数据抛异常。

- 网络错误无真实 IP 的状态语义需要在实现时固定并写入测试。建议初版标记 `FILTER_FAILED` 并保留 `STATUS_NORMAL`，除非产品明确要求网络错误直接废弃。

- `note` 字段长度有限，插件提交的页面摘要、错误栈、截图地址必须截断和脱敏；日志同样不能记录 sign、secret、Cookie、完整请求体或未脱敏长文本。

- 列表渲染签名 URL 时如果超级管理员查看“全部来源”，必须从记录读取真实 `merchant_id` 并绑定签名，不能使用 `merchant_id=0` 作为插件访问商户。

- 已处理任务重复提交要保持幂等和可解释。若提交内容与当前最终状态一致，可返回当前状态；若试图覆盖不同最终结果，应返回 `STATUS_NOT_MUTABLE`，避免插件重试覆盖人工处理结果。

- 前端按钮只应作为便利入口，权限和状态校验必须在服务端再次执行。隐藏按钮不能作为安全边界。

- RBAC action 追加要注意历史迁移是否已执行；线上环境更适合新增迁移追加 `verify-iframe` 权限，避免修改已执行迁移造成不同环境 schema 历史不一致。
