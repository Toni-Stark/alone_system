## bugfix-01 · 新增独立商户凭证表并改造信安 API 鉴权

- 关联 task: task-09
- 类型: Bug 修复
- 来源: 用户反馈
- 描述: 当前 `/api/infosec/received` 的商户鉴权凭证只来自 `params['infosecApi']['clients']` 环境配置，导致商户信息、app key、secret、状态和夹具授权没有独立业务表维护；这会让 API 设计不可维护，也无法由商户资料提供登录凭证。
- 期望: 新增独立商户信息/凭证表，至少包含 `merchant_id`、商户名称、`app_key`、`secret`、状态、是否允许夹具状态字段、备注和时间字段；`InfosecDnsApiAuthService` 优先从商户表读取启用凭证，解析出可信 `merchant_id`；fixture console 的发送端 client 可以保留环境变量作为本地发送配置，但服务端接收鉴权必须支持从商户表读取。
- 边界: 不引入旧系统商户表依赖；不把商户信息混入 staff/RBAC 表；不让请求体里的 `merchant_id` 成为可信来源；不提交真实生产 secret。
- 验收: 提供建表迁移、模型、鉴权服务改造、smoke/静态检查覆盖，并给出可执行的商户测试数据 SQL。
