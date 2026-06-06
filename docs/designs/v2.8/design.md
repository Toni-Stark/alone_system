# v2.8 设计文档

## 1. 整体方案概述

本版本在当前 Yii2 项目的现有信安漏覆盖链路上补齐“先取七牛上传令牌、客户端直传七牛、再把上传结果写回 `InfosecDns`”的闭环：七牛 token 由 ICP 受保护控制器通过兼容路由 `/home/icp/upload/token` 提供，配置只从 `params-local.php` 合并后的 `Yii::$app->params` 读取；截图保存复用 `InfosecDnsController` 与现有后台登录、RBAC、商户上下文能力，只更新 `audit_image_url`、`image_status`、`updated_time` 三个截图字段；外部数据接收继续走 `InfosecDnsPayloadService` 和 `InfosecDnsReceiveService`，仅扩展字段别名和新建记录时的截图状态联动，不改变 HMAC 鉴权、重复判断、批量结构和对外响应格式。

## 2. 涉及模块与改动范围

- 修改 `composer.json` / `composer.lock`
  - 增加 `qiniu/php-sdk` 依赖，使用官方 `Qiniu\Auth::uploadToken()` 生成上传令牌，避免在业务代码中手写七牛签名算法。
  - 如果执行环境暂时无法更新依赖，后续实现可在 `QiniuUploadTokenService` 内保留等价签名封装，但对外服务接口不变。

- 新建 `common/services/upload/QiniuUploadTokenService.php`
  - 负责读取并校验 `Yii::$app->params['qiniuUpload']` 配置。
  - 负责解析兼容 bucket：`violation`、`not-record`、默认 bucket 和显式 bucket。
  - 负责根据解析结果选择 access key、secret key、实际上传 bucket、token 过期时间和可选 domain。
  - 负责生成 `uptoken` 并返回统一结果数组，不向调用方暴露 secret key、access key、完整配置或内部商户密钥。
  - 记录失败日志时使用 `AppLogService::filterSensitive()`，日志只保留 bucket、resolved_bucket、场景和错误码。

- 新建 `modules/icp/controllers/QiniuUploadController.php`
  - 增加 `actionToken()`，作为七牛上传令牌 JSON 接口的实际处理控制器。
  - 控制器继承 `modules/icp/controllers/BaseController`，继续走员工登录、应用访问和 RBAC 校验。
  - 只接收 GET/POST 参数，不接收二进制图片文件，不渲染上传页面。
  - 使用当前项目统一 JSON 结构返回，同时在 `data` 和顶层都保留 `uptoken`，兼容旧调用方直接读取 `uptoken`。

- 修改 `config/web-router.php`
  - 增加兼容路由：`GET,POST home/icp/upload/token` => `icp/qiniu-upload/token`。
  - 增加实际路由：`GET,POST icp/qiniu-upload/token` => `icp/qiniu-upload/token`。
  - 不把 `/home/icp/upload/token` 加入 `publicRoutes` 或 `jsonPublicRoutes`；未登录访问仍由全局登录守卫拦截，登录后由 ICP 控制器做 RBAC。
  - 保持现有 `icp/infosec/dns/<action>` 兼容规则，`/icp/infosec/dns/screenshot` 直接映射到 `icp/infosec-dns/screenshot`。

- 修改 `modules/icp/controllers/InfosecDnsController.php`
  - `verbs()` 增加 `screenshot` => `POST`。
  - 增加 `actionScreenshot()`，接收 `id` 和 `upload_img`，定位当前项目 `InfosecDns` 记录并保存截图字段。
  - 查询目标记录时复用 `BackendRequestContextService::merchantContext()`，非可选商户账号只能修改自身商户记录；可选商户账号只能修改其可访问商户范围内记录，不能通过任意 `id` 跨商户更新。
  - 成功时只写 `audit_image_url`、`image_status=InfosecDnsStatus::IMAGE_SUCCESS`、`updated_time`，不改 `filter_status`、`status`、`is_export`、`note` 等字段。
  - 参数错误、记录不存在、商户越权、模型校验失败和保存异常均返回稳定 JSON 错误结构。

- 修改 `common/services/infosec/InfosecDnsPayloadService.php`
  - 在 `audit_image_url` 字段别名中把 `upload_img`、`uploadImg`、`upload_image`、`uploadImage` 放在现有图片别名前面。
  - 当同一条数据同时出现 `upload_img` 和其它截图别名时，优先使用 `upload_img` 归一化为 `audit_image_url`。
  - 继续复用现有 `audit_image_url` 1000 字符长度校验和敏感日志过滤。

- 修改 `common/services/infosec/InfosecDnsReceiveService.php`
  - `allowedSaveFields()` 保持接收 `audit_image_url`，不直接信任外部 `image_status` 字段。
  - `saveItem()` 在新建 `InfosecDns` 且归一化数据包含非空 `audit_image_url` 时，额外设置 `image_status=InfosecDnsStatus::IMAGE_SUCCESS`。
  - 未携带截图字段时保持模型默认 `IMAGE_PENDING`；重复记录返回 `DUPLICATE`，不借接收接口更新已存在记录截图。

- 修改 `common/services/infosec/InfosecDnsStatus.php`
  - 不改变已有状态值。
  - 如实现中需要提高可读性，可增加 `imageSuccessValue()` 这类无状态值变化的辅助方法；不新增新的截图状态。

- 修改或新建 RBAC seed migration
  - 建议新建后续迁移追加 `icp/qiniu-upload/token` 和 `icp/infosec-dns/screenshot` 两个 action。
  - 若当前环境尚未执行历史 `m260529_000800_seed_infosec_dns_rbac_actions.php`，也可扩展历史 seed；线上更推荐新增迁移，避免已执行迁移被修改后产生环境差异。

- 修改 `config/params-local.php` 示例或环境模板
  - 只在本地配置示例中补充 `qiniuUpload` 空配置结构，不在 `config/params.php` 写真实 access key、secret key、生产 bucket、生产 domain 或专用商户配置。
  - `config/params.php` 仍只保留稳定全局配置。

- 新建或修改 `tests/infosec/InfosecDnsPayloadSmoke.php`
  - 覆盖 `upload_img`、`uploadImg` 等别名归一化为 `audit_image_url`。
  - 覆盖携带截图的新建记录会设置 `image_status=1`，未携带截图保持默认状态。
  - 覆盖重复 `third_id` 不更新已有记录截图。

- 修改 `tests/infosec/InfosecDnsStaticCheck.php`
  - 增加静态检查：路由存在、`screenshot` 为 POST、`upload_img` 别名优先、`image_status` 只在非空截图时联动、`config/params.php` 不出现七牛真实配置、日志过滤敏感字段。

- 新建 `tests/upload/QiniuUploadTokenServiceSmoke.php`
  - 使用假配置和可替换 token 生成器覆盖 bucket 解析规则：`violation` 改用 default bucket 且选择违规专用商户配置，`not-record` 选择专用商户配置，其它 bucket 按默认配置或显式允许列表解析。
  - 覆盖配置缺失、非法 bucket、secret 缺失、生成失败时的错误码和不泄露敏感字段。

## 3. 数据设计

不涉及，跳过。

现有 `infosec_dns.audit_image_url`、`image_status`、`updated_time` 已能承载本版本截图保存和外部接收截图状态联动；`audit_image_url` 当前模型上限为 1000 字符，`image_status` 已定义 `IMAGE_PENDING=-2`、`IMAGE_FAILED=0`、`IMAGE_SUCCESS=1`，不需要新增字段、索引或迁移。

## 4. 接口设计

### 七牛上传令牌接口

- 路径：`GET|POST /home/icp/upload/token`
- 实际路由：`icp/qiniu-upload/token`
- 鉴权：需要后台员工登录、ICP 应用访问权限和 `icp/qiniu-upload/token` RBAC 权限；不加入公共路由。
- 请求参数：

```json
{
  "bucket": "violation"
}
```

- 配置结构建议放在 `config/params-local.php`：

```php
'qiniuUpload' => [
    'default' => [
        'accessKey' => '',
        'secretKey' => '',
        'bucket' => '',
        'domain' => '',
    ],
    'merchants' => [
        'violation' => [
            'accessKey' => '',
            'secretKey' => '',
        ],
        'not-record' => [
            'accessKey' => '',
            'secretKey' => '',
            'bucket' => '',
            'domain' => '',
        ],
    ],
    'allowedBuckets' => [
        'default' => '',
    ],
    'tokenTtl' => 3600,
]
```

- bucket 解析规则：
  - `bucket=violation`：选择 `merchants.violation` 的 ak/sk，实际上传 bucket 使用 `default.bucket`。
  - `bucket=not-record`：选择 `merchants.not-record` 的 ak/sk，实际上传 bucket 优先使用 `merchants.not-record.bucket`，为空时回退 `default.bucket`。
  - `bucket` 为空或 `default`：使用 `default` ak/sk 和 `default.bucket`。
  - 其它 bucket：必须存在于 `allowedBuckets`，解析到明确 bucket 名后才生成 token；不存在则返回失败。

- 成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "上传令牌生成成功。",
  "uptoken": "qiniu-upload-token",
  "data": {
    "uptoken": "qiniu-upload-token",
    "bucket": "default-bucket",
    "expires_in": 3600,
    "domain": "https://cdn.example.com"
  }
}
```

- 失败响应示例：

```json
{
  "success": false,
  "code": "QINIU_CONFIG_INVALID",
  "message": "七牛上传配置不可用。",
  "uptoken": "",
  "data": {}
}
```

- 错误码：
  - `PARAM_INVALID`：bucket 参数格式非法。
  - `BUCKET_NOT_ALLOWED`：bucket 未配置或不在允许列表。
  - `QINIU_CONFIG_INVALID`：ak/sk/default bucket/tokenTtl 等必要配置缺失。
  - `QINIU_TOKEN_FAILED`：SDK 生成 token 失败。
  - `SERVER_ERROR`：未预期异常。

### 违规截图保存接口

- 路径：`POST /icp/infosec/dns/screenshot`
- 实际路由：`icp/infosec-dns/screenshot`
- 鉴权：沿用 ICP 后台员工登录、应用访问和 RBAC；保存时再次校验商户可访问范围。
- 请求参数：

```json
{
  "id": 3658859,
  "upload_img": "https://cdn.example.com/violation/3658859.png"
}
```

- 成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "截图保存成功。",
  "data": {
    "id": 3658859,
    "audit_image_url": "https://cdn.example.com/violation/3658859.png",
    "image_status": 1
  }
}
```

- 失败响应：

```json
{
  "success": false,
  "code": "PARAM_INVALID",
  "message": "upload_img 不能为空。",
  "data": {}
}
```

- 业务校验：
  - `id` 必须是正整数。
  - `upload_img` 必须是非空标量字符串，trim 后长度不能超过 1000。
  - 记录必须存在且属于当前员工可访问商户范围。
  - 保存失败时返回模型首个错误；异常时记录脱敏日志并返回 `SERVER_ERROR`。

- 错误码：
  - `PARAM_INVALID`：id、upload_img 缺失、格式非法或长度超限。
  - `NOT_FOUND`：记录不存在，或不在当前员工可访问商户范围内。
  - `PERMISSION_DENIED`：当前账号没有可用商户上下文或无权访问该记录。
  - `SERVER_ERROR`：数据库保存失败或未预期异常。

### infosec 数据接收截图字段

- 路径：`POST /api/infosec/received`
- 兼容路径：`POST /api/icp/infosec/received`
- 鉴权：维持现有 HMAC、商户凭证和公共 API 路由策略。
- 单条请求示例：

```json
{
  "third_id": 10001,
  "ip": "203.0.113.10",
  "domain_list": "example.com",
  "upload_img": "qiniu/object/key.png"
}
```

- 批量请求示例：

```json
{
  "data": [
    {
      "third_id": 10001,
      "ip": "203.0.113.10",
      "upload_img": "qiniu/object/key-1.png"
    },
    {
      "third_id": 10002,
      "domain_list": "example.org"
    }
  ]
}
```

- 归一化规则：
  - `upload_img`、`uploadImg`、`upload_image`、`uploadImage` 优先归一化到 `audit_image_url`。
  - 继续兼容 `audit_image_url`、`auditImageUrl`、`image_url`、`imageUrl`、`screenshot_url`、`screenshotUrl`。
  - 最终 `audit_image_url` 非空时，新建记录设置 `image_status=1`。
  - 未携带截图字段时不写 `image_status`，保持模型默认值。
  - 同一商户 `third_id` 已存在时仍返回 `DUPLICATE`，不修改已有记录截图。

## 5. 关键技术决策

- 选择把 `/home/icp/upload/token` 映射到 ICP 模块受保护控制器，而不是在 `home` 模块新增一个只受全局登录保护的普通控制器。该接口服务 ICP 信安漏覆盖上传流程，需要复用 ICP 应用访问和 RBAC 边界；兼容路径只作为 URL 入口，实际权限语义归属 ICP 后台。

- 选择新增 `QiniuUploadTokenService` 独立处理七牛配置和 token 生成，而不是把配置解析写在控制器里。bucket 兼容规则、专用商户选择、敏感配置过滤和 token 生成失败处理属于可测试业务逻辑，放入服务后可以用 smoke 测试覆盖，不需要构造完整 Web 请求。

- 选择使用官方 `qiniu/php-sdk` 生成 `uptoken`，而不是在控制器中手写七牛 put policy 签名。官方 SDK 能降低签名细节、URL-safe base64 和后续七牛规则变化带来的维护风险；业务层只关心解析出的 ak/sk/bucket/ttl。

- 选择不在 `config/params.php` 写任何七牛运行参数。当前项目已经用 `params-local.php` 覆盖本地和环境差异配置，七牛 ak/sk、bucket、domain、专用商户都属于环境变量级别的敏感或可变配置，只能放在 local 配置或部署注入配置中。

- 选择截图保存接口只更新截图字段，而不是复用 `audit-helper` 或插件结果提交逻辑。`screenshot` 的输入已经是上传完成后的对象地址或 key，不承担研判状态、业务状态、备注或导出状态变更；收窄写字段可以避免补图操作意外覆盖处理结果。

- 选择在接收链路“新建记录时”根据 `audit_image_url` 设置 `image_status=1`，而不是允许外部直接提交 `image_status`。外部系统只表达是否提供了截图结果，内部状态值由平台统一维护，避免外部提交非法状态或把无图记录伪造成截图成功。

- 选择重复记录不通过接收接口补图。现有接收链路用同一商户 `third_id` 判重并返回 `DUPLICATE`，本版本保持该幂等语义；已入库记录补图必须走后台 `screenshot` 接口，避免接收接口变成隐式更新接口。

## 6. 风险与注意事项

- 七牛配置缺失或配置层级不一致会直接导致 token 接口失败。实现时必须把配置校验错误转为明确错误码，不能生成空 bucket 或不可用 token。

- `violation` 和 `not-record` 的旧系统 bucket 语义容易混淆。实现和测试必须固定：`violation` 使用违规专用 ak/sk 但上传 bucket 改为 default bucket；`not-record` 使用专用配置，bucket 优先用专用配置自身 bucket。

- `uptoken`、access key、secret key、内部商户配置都属于敏感信息。响应只能返回 `uptoken` 和非敏感 bucket/domain/ttl；日志不能记录 token、secret、完整配置数组或原始请求体中的敏感字段。

- `/home/icp/upload/token` 不应加入公共路由。若调用方期望未登录即可获取 token，需要单独产品和安全确认；本设计按后台登录态接口处理。

- `screenshot` 保存接口要避免 IDOR。即使前端只展示可见记录，服务端仍必须按当前员工商户范围过滤目标记录，不能只用 `InfosecDns::findOne($id)` 后直接保存。

- 超级管理员或可选商户账号在“全部来源”视图中补图时，要以可访问商户集合校验记录归属；不能把 `merchant_id=0` 当作可写商户，也不能要求所有补图请求都额外传商户导致旧调用方失效。

- `upload_img` 按上传结果原样保存，不做 object key 到 URL 的拼接，也不访问七牛校验图片是否存在。调用方提交 key 还是 URL 由旧流程和前端决定，平台只负责保存。

- `audit_image_url` 仍受 1000 字符上限约束。payload 归一化和 `screenshot` 保存都必须在模型保存前拦截超长值，避免数据库截断或模型校验失败信息不可控。

- 批量接收中每条记录独立处理截图字段。部分记录携带截图、部分不携带截图时，不能把上一条的 `image_status` 或 `audit_image_url` 泄漏到下一条。

- 新增 RBAC action 时要注意历史迁移是否已在线执行。生产环境更适合新增 seed migration 追加 action，避免修改已执行迁移导致不同环境的 action 数据不一致。
