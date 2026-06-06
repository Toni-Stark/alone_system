# v2.8 PRD

## 功能概述

本版本迁移 `cms_v2` 中信安漏覆盖违规截图上传相关能力，在当前项目补齐违规研判图片的上传令牌获取、截图保存和外部数据提交链路。实现后，后台或外部调用方可以通过 `/home/icp/upload/token` 获取七牛云上传令牌，将图片上传到七牛后把返回的对象地址或 key 作为 `upload_img` 提交；系统在 `/icp/infosec/dns/screenshot` 中按 `InfosecDns` 记录保存截图，也在 `/api/infosec/received` 与 `/api/icp/infosec/received` 接收数据时支持同步写入截图字段，并维护 `infosec_dns.audit_image_url` 与 `image_status`。

## 用户故事

1. 作为信安漏覆盖研判人员，我希望在完成违规截图上传后，可以把图片地址保存到指定漏覆盖记录，以便后续处理、同步和审计时能看到研判截图。
2. 作为外部信安数据提交方，我希望在提交漏覆盖数据时一并提交已上传的截图信息，以便不需要先入库再调用单独截图接口补录图片。
3. 作为前端或插件调用方，我希望可以按兼容旧系统的方式获取七牛上传令牌，以便继续复用现有上传流程和 bucket 约定。
4. 作为项目维护人员，我希望七牛密钥、bucket、商户等可变配置不进入 `config/params.php`，以便不同环境可以通过本地配置独立维护。

## 功能详细说明

### 1. 七牛云上传令牌接口

#### 前端行为

- 新增 `/home/icp/upload/token` 接口，用于前端、插件或外部上传流程获取七牛云上传令牌。
- 调用方传入兼容旧系统的 bucket 参数后，接口返回可直接用于七牛上传 SDK 的 `uptoken`。
- 本版本只提供令牌接口，不新增上传页面，不在接口中接收二进制图片文件。

#### 业务规则

- 接口返回结构应兼容 `cms_v2` 既有上传流程，至少包含 `uptoken` 字段；如当前项目已有统一 JSON 响应规范，应在不破坏 `uptoken` 读取的前提下使用统一成功或失败结构。
- `bucket=violation` 时按旧系统规则切换到违规截图专用商户配置，并将实际上传 bucket 改用 default bucket。
- `bucket=not-record` 时使用旧系统约定的专用商户配置。
- 其他 bucket 值沿用默认七牛配置规则；未配置或非法 bucket 必须返回明确失败，不得生成不可用 token。
- 七牛配置包括 access key、secret key、默认 bucket、专用商户、token 过期时间和可选 domain 等运行参数，必须来自 `params-local.php` 或当前项目既有本地配置体系。
- `config/params.php` 只保留稳定全局配置，不新增真实密钥、生产 bucket、生产 domain 或按环境变化的七牛参数。

#### 边界条件

- 接口不得泄露 secret key、access key、内部商户密钥或完整配置数组。
- 缺少七牛配置、bucket 无法解析、令牌生成失败时，响应必须可被调用方识别为失败。
- 七牛上传令牌获取接口作为公共路由提供，不要求后台登录或 RBAC 权限；但接口不得泄露密钥，并必须在配置缺失或 bucket 非法时返回明确失败。

### 2. 违规截图保存接口

#### 前端行为

- 新增 `POST /icp/infosec/dns/screenshot`，通过现有兼容路由映射到当前项目信安漏覆盖控制器。
- 请求参数接收 `id` 与 `upload_img`：`id` 为当前项目 `infosec_dns.id`，`upload_img` 为七牛上传完成后得到的图片地址或对象标识。
- 接口只负责保存截图结果，不需要实现 `GET /icp/infosec/dns/screenshot` 上传弹窗或页面渲染。

#### 业务规则

- 以当前项目 `InfosecDns` 记录为保存目标，不跨库访问 `cms_v2`，不依赖旧系统运行时。
- `id` 必须能定位到存在的 `infosec_dns` 记录；记录不存在时返回参数或资源不存在错误，不创建新记录。
- `upload_img` 非空时，直接写入 `infosec_dns.audit_image_url`，不做七牛 object key 到访问 URL 的转换，并将 `image_status` 更新为截图成功状态 `1`。
- 保存时同步更新 `updated_time`。
- 参数为空、图片地址过长或模型校验失败时，按当前项目 JSON 错误结构返回失败；不得静默成功。
- 如当前后台上下文存在商户隔离，接口保存目标应遵守当前员工可访问商户范围，不能让用户通过任意 `id` 修改其他商户记录。

#### 边界条件

- `upload_img` 按已上传结果保存，不负责下载、校验图片内容或重新上传文件。
- 不改变 `filter_status`、`status`、`is_export`、`note` 等非截图字段。
- 不覆盖当前项目插件任务、插件结果、列表筛选和导出接口的既有行为。
- `audit_image_url` 长度继续遵守当前模型上限 1000 字符。

### 3. infosec 数据提交接口支持截图

#### 前端行为

- 外部系统继续通过 `POST /api/infosec/received` 或兼容入口 `POST /api/icp/infosec/received` 提交信安漏覆盖数据。
- 调用方可以在单条对象或批量对象中携带截图字段，随业务数据一起入库。
- 提交接口不返回上传页面，不生成七牛上传令牌；上传令牌仍由 `/home/icp/upload/token` 获取。

#### 业务规则

- 在现有字段别名 `audit_image_url`、`auditImageUrl`、`image_url`、`imageUrl`、`screenshot_url`、`screenshotUrl` 基础上，新增支持 `upload_img` 与必要的大小写或驼峰兼容别名。
- 当请求数据包含 `upload_img` 时，优先将该值直接归一化为 `audit_image_url` 保存，不做 URL 转换。
- 当最终归一化数据包含非空 `audit_image_url` 时，保存 `InfosecDns` 记录时同步设置 `image_status=1`。
- 当请求未携带截图字段时，维持当前默认截图状态，不改变既有接收行为。
- 单条接收、批量接收、`data` 包装 JSON、HMAC 鉴权、商户凭证、重复数据判断、批量上限和响应结构继续沿用现有 `/api/infosec/received` 实现。
- 当前接收链路对同一商户 `third_id` 已存在记录返回 `DUPLICATE`，本版本不借提交接口修改重复记录的截图；已入库记录需要补图时使用 `/icp/infosec/dns/screenshot`。

#### 边界条件

- 提交接口不负责把七牛 object key 拼接为访问 URL，也不根据 bucket 反查域名。
- 只有有效新增记录才保存截图状态；参数校验失败或模型保存失败时，不应产生部分截图状态变更。
- 批量提交中部分记录携带截图、部分记录不携带截图时，各记录按自身字段独立处理。
- `audit_image_url` 仍需遵守字符串长度上限和敏感日志过滤规则。

## 非功能需求

- 兼容性：接口路径、HTTP method、字段别名、状态值和响应结构应优先兼容 `cms_v2` 约定，同时符合当前 Yii 模块、路由和 JSON 输出规范。
- 安全性：七牛密钥和专用商户配置不得提交到仓库稳定配置；接口日志不得记录 secret、token 或完整敏感配置。
- 权限与隔离：七牛 token 获取接口为公共路由，但只能返回上传令牌和非敏感信息；后台截图保存接口应遵守当前后台登录态、RBAC 和商户隔离边界；外部接收接口继续使用现有 HMAC 鉴权和可信商户上下文。
- 可观测性：令牌生成失败、截图保存失败、接收链路保存失败应保留当前项目可排查的错误日志，并过滤敏感字段。
- 性能：上传令牌生成和截图字段保存应为轻量同步操作，不引入额外远程图片探测、下载或重试；批量接收继续遵守现有 `receiveBatchLimit`。
- 可测试性：需要覆盖七牛 token bucket 规则、截图保存成功与失败、`upload_img` 字段别名、接收接口携带截图时的 `audit_image_url` 与 `image_status` 联动，以及未携带截图时的兼容行为。
