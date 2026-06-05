# v2.6 Bugfix

## 简化插件接口鉴权方式

- 问题: 当前 `plugin-task` / `plugin-result` 使用 HMAC、canonical base string、`sign`、`app_key`、timestamp、nonce 的组合校验，整体实现和插件接入都偏复杂。
- 目标: 更换为更简单的服务端短期 token 方式，同时保证不能任意提交。
- 新方案:
  - 列表页渲染 `verify-iframe` 链接时，服务端生成随机不可预测的 `token`。
  - 服务端将 `token` 对应的任务上下文写入 cache，内容包含 `task_id`、`merchant_id`、`data_type=40`、`msg`、记录 IP、过期时间、scope。
  - `verify-iframe` 只把 `token`、`id`、`data_type`、`msg`、`plugin_task_api`、`plugin_result_api` 暴露给插件。
  - `plugin-task` 必须携带 `token`；服务端从 cache 读取任务上下文并二次校验数据库记录、商户归属、`data_type=40`、`msg` 和数据库 IP、状态可研判。
  - `plugin-result` 必须携带 `token` 和 `submit_nonce`；服务端从 cache 读取任务上下文并二次校验数据库记录和状态，`submit_nonce` 用 cache 防止重复提交。
  - 请求体中的 `merchant_id`、`jxjm_source` 仍不能参与鉴权。
- 删除/避免:
  - 不再使用插件任务 HMAC 签名。
  - 不再保留 `signPluginTicket()`、`pluginTicketBaseString()` 这类复杂签名链路；参数归一化只保留为 token 参数解析。
  - 不要求插件传 `app_key`、`timestamp`、`nonce`、`sign` 完成接口鉴权。
- 验收:
  - `plugin-task` / `plugin-result` 无有效 token 返回 `AUTH_FAILED` 或 `SIGN_EXPIRED`。
  - 过期 token 返回 `SIGN_EXPIRED`。
  - 重放 `submit_nonce` 返回 `REPLAY_REJECTED` 或幂等结果。
  - 静态检查不再要求 `hash_hmac`、`hash_equals`、canonical base string 的插件票据逻辑。
