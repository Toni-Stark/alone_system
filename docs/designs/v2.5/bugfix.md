## bugfix-01 · 新增独立商户凭证表并改造信安 API 鉴权

- 关联 task: task-09
- 类型: Bug 修复
- 来源: 用户反馈
- 描述: 当前 `/api/infosec/received` 的商户鉴权凭证只来自 `params['infosecApi']['clients']` 环境配置，导致商户信息、app key、secret、状态和夹具授权没有独立业务表维护；这会让 API 设计不可维护，也无法由商户资料提供登录凭证。
- 期望: 新增独立商户信息/凭证表，至少包含 `merchant_id`、商户名称、`app_key`、`secret`、状态、是否允许夹具状态字段、备注和时间字段；`InfosecDnsApiAuthService` 优先从商户表读取启用凭证，解析出可信 `merchant_id`；fixture console 的发送端 client 可以保留环境变量作为本地发送配置，但服务端接收鉴权必须支持从商户表读取。
- 边界: 不引入旧系统商户表依赖；不把商户信息混入 staff/RBAC 表；不让请求体里的 `merchant_id` 成为可信来源；不提交真实生产 secret。
- 验收: 提供建表迁移、模型、鉴权服务改造、smoke/静态检查覆盖，并给出可执行的商户测试数据 SQL。

## bugfix-02 · 商户凭证表命名改为 isp_merchant

- 类型: Bug 修复
- 来源: 用户反馈
- 描述: `infosec_api_merchant` 命名过窄，商户信息是独立 ISP 商户资料，不应该以信安 API 表命名。
- 期望: 将商户凭证表改为 `isp_merchant`，模型改为 `IspMerchant`，鉴权服务继续从该表读取 `app_key`、`secret`、`merchant_id`、状态和夹具授权。
- 边界: 不改变签名算法，不信任请求体 `merchant_id`，不移除环境配置 fallback，不新增后台商户管理页面。
- 验收: 迁移、模型、鉴权引用、静态检查和 README 测试 SQL 均使用 `isp_merchant` 命名。

## bugfix-03 · 漏覆盖列表商户信息从 isp_merchant 读取

- 类型: Bug 修复
- 来源: 用户反馈
- 描述: `infosec/dns/index` 的商户筛选和列表展示仍按 `merchant_id` 临时拼接 `商户 <id>`，没有使用新增的 `isp_merchant` 商户资料。
- 期望: ICP 漏覆盖列表的商户下拉和行内商户展示从启用的 `isp_merchant` 读取 `merchant_id` 与 `merchant_name`；超管只能选择表中存在且启用的商户，普通用户只展示自身商户。
- 边界: 不新增后台商户管理页面，不信任不存在或禁用的请求商户 ID，不影响签名接收链路。
- 验收: 控制器依赖 `IspMerchant` 构造商户选项，静态检查覆盖启用商户来源和请求商户校验。

## bugfix-04 · 数据来源支持全部来源

- 类型: Bug 修复
- 来源: 用户反馈
- 描述: 漏覆盖列表的数据来源筛选只能选择单个商户来源，超管缺少“全部来源”入口。
- 期望: 超管的数据来源下拉增加 `全部来源`，选择后后台列表、筛选选项、导出和批量状态处理按全部商户来源生效；普通用户仍固定自身商户来源。
- 边界: 仅后台漏覆盖列表支持全部来源；外部同步接口仍必须有明确商户上下文。
- 验收: `merchant_id=0` 在后台查询服务中表示不加商户条件，静态检查覆盖全部来源文案和同步接口商户上下文约束。
