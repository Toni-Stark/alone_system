# Tasks - v2.8

## task-01 · 七牛上传令牌服务与 SDK 依赖
- 状态: pending
- 依赖: 无
- 文件范围:
  - composer.json
  - composer.lock
  - common/services/upload/QiniuUploadTokenService.php (新建)
  - tests/upload/QiniuUploadTokenServiceSmoke.php (新建)
- 关键约束:
  - 不能在业务代码中输出或记录 access key、secret key、完整七牛配置数组或生成后的 uptoken。
  - 必须优先使用 `qiniu/php-sdk` 的 `Qiniu\Auth::uploadToken()` 生成上传令牌；若当前执行环境无法更新依赖，服务接口仍必须保持一致并封装等价 token 生成器，便于后续替换为 SDK。
  - 不能把 bucket 兼容规则写到控制器里。
- 任务目的: 对应 PRD/design 中“通过独立服务按兼容 bucket 规则生成七牛云 uptoken，并保证敏感配置不外泄”的目标。
- 实现入口: composer.json:8 `require`；新建 common/services/upload/QiniuUploadTokenService.php；AppLogService::filterSensitive 参考 common/services/applog/AppLogService.php:157
- 期望行为: `QiniuUploadTokenService` 从 `Yii::$app->params['qiniuUpload']` 读取配置，支持 `violation`、`not-record`、空/default 和 allowedBuckets 显式 bucket 解析，成功返回 `uptoken`、实际 bucket、expires_in、domain，失败返回稳定错误码且日志脱敏。
- 范围边界:
  - 必须: `bucket=violation` 使用 `merchants.violation` 的 ak/sk 且实际上传 bucket 使用 `default.bucket`；`bucket=not-record` 使用专用配置且 bucket 优先取专用配置自身 bucket。
  - 不能: 不能把 secretKey、accessKey、完整 merchants 配置、原始异常堆栈或 uptoken 写入错误日志或失败响应。
  - 不做: 不实现二进制文件上传、不访问七牛校验图片是否存在、不修改 `config/params.php` 写入运行密钥。
- 验收标准:
  1. `php -l common/services/upload/QiniuUploadTokenService.php && php -l tests/upload/QiniuUploadTokenServiceSmoke.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "qiniu/php-sdk\\|Qiniu\\\\Auth\\|uploadToken" composer.json common/services/upload/QiniuUploadTokenService.php tests/upload/QiniuUploadTokenServiceSmoke.php` → 能命中 SDK 依赖和 token 生成入口
  3. `php tests/upload/QiniuUploadTokenServiceSmoke.php` → 输出 Qiniu upload token smoke 通过信息，且覆盖 `violation`、`not-record`、默认 bucket、allowedBuckets、配置缺失、非法 bucket、secret 缺失、生成失败和敏感字段不泄露

## task-02 · 公共上传令牌接口、路由与本地配置示例
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/home/controllers/icp/UploadController.php (新建)
  - config/web-router.php
  - config/params-local.php
  - environments/dev/config/params-local.php
  - environments/test/config/params-local.php
- 关键约束:
  - 不能继承 ICP 后台 `BaseController`，不能要求员工登录、应用访问权限或 RBAC。
  - 必须让 `/home/icp/upload/token` 同时进入 `publicRoutes` 和 `jsonPublicRoutes`，并配置 `GET,POST home/icp/upload/token` URL rule。
  - 不能在 `config/params.php` 新增真实七牛 ak/sk、生产 bucket、生产 domain 或专用商户配置。
- 任务目的: 对应 PRD/design 中“兼容旧系统提供公共 `/home/icp/upload/token` 获取 uptoken，并只从本地配置体系读取七牛配置”的目标。
- 实现入口: 新建 modules/home/controllers/icp/UploadController.php；config/web-router.php:3 `$pagePublicRoutes`、config/web-router.php:30 `$jsonPublicRoutes`、config/web-router.php:35 `$homeRules`；config/params-local.php:3 本地参数数组
- 期望行为: `UploadController::actionToken()` 只接收 GET/POST 参数并调用 `QiniuUploadTokenService`，成功响应顶层和 `data.uptoken` 都保留 `uptoken`，失败响应包含 `success=false`、稳定错误码、空 `uptoken` 和空 `data`。
- 范围边界:
  - 必须: 本地配置示例包含 `qiniuUpload.default`、`qiniuUpload.merchants.violation`、`qiniuUpload.merchants.not-record`、`qiniuUpload.allowedBuckets`、`qiniuUpload.tokenTtl` 的空值结构。
  - 不能: 不能新增 `icp/qiniu-upload/token` 后台路由，不能把 `/home/icp/upload/token` 纳入 ICP RBAC。
  - 不做: 不新增上传页面、不接收 `$_FILES` 或二进制图片、不改外部 infosec 接收接口。
- 验收标准:
  1. `php -l modules/home/controllers/icp/UploadController.php && php -l config/web-router.php && php -l config/params-local.php && php -l environments/dev/config/params-local.php && php -l environments/test/config/params-local.php` → 五个文件均输出 `No syntax errors detected`
  2. `php -r '$r=require "config/web-router.php"; $g=$r["components"]["globalLoginGuard"]; $rules=$r["components"]["urlManager"]["rules"]; exit(in_array("home/icp/upload/token",$g["publicRoutes"],true)&&in_array("home/icp/upload/token",$g["jsonPublicRoutes"],true)&&(($rules["GET,POST home/icp/upload/token"]??null)==="home/icp/upload/token")?0:1);'` → 退出码为 0
  3. `grep -rn "accessKey.*=>.*[A-Za-z0-9]\\{16,\\}\\|secretKey.*=>.*[A-Za-z0-9]\\{16,\\}\\|qiniuUpload" config/params.php config/params-local.php environments/dev/config/params-local.php environments/test/config/params-local.php` → `config/params.php` 不命中 `qiniuUpload`，本地配置文件命中空配置结构且无长密钥字面量

## task-03 · 后台违规截图保存接口与 RBAC action
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php (新建)
- 关键约束:
  - 不能只用 `InfosecDns::findOne($id)` 后直接保存，必须按当前员工商户上下文校验记录归属。
  - 必须只更新 `audit_image_url`、`image_status`、`updated_time` 三个截图字段。
  - 不能修改 `filter_status`、`status`、`is_export`、`note`、插件任务或插件结果提交流程。
- 任务目的: 对应 PRD/design 中“新增 `POST /icp/infosec/dns/screenshot` 保存已上传截图并遵守后台登录、RBAC 与商户隔离”的目标。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:47 `verbs()`；modules/icp/controllers/InfosecDnsController.php:387 `requestContextService()`；modules/icp/controllers/InfosecDnsController.php:458 `jsonResult()`；新建 migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php
- 期望行为: `actionScreenshot()` 接收 `id` 和 `upload_img`，校验正整数 id、非空标量图片字符串和 1000 字符上限；记录存在且属于当前员工可访问商户范围时保存截图成功状态，否则返回 `PARAM_INVALID`、`NOT_FOUND`、`PERMISSION_DENIED` 或 `SERVER_ERROR` 的稳定 JSON。
- 范围边界:
  - 必须: `verbs()` 增加 `screenshot => ['POST']`；可选商户账号只能修改 `merchant_options` 中可访问商户的记录，非可选商户账号只能修改自身商户记录。
  - 不能: 不能把 `merchant_id=0` 当作可写商户，不能要求旧调用方额外传 merchant_id 才能补图。
  - 不做: 不实现 `GET /icp/infosec/dns/screenshot` 上传弹窗，不拼接七牛 domain，不下载或探测图片。
- 验收标准:
  1. `php -l modules/icp/controllers/InfosecDnsController.php && php -l migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "actionScreenshot\\|screenshot.*POST\\|audit_image_url\\|IMAGE_SUCCESS\\|save(false, \\['audit_image_url', 'image_status', 'updated_time'\\]" modules/icp/controllers/InfosecDnsController.php` → 能命中截图 action、POST 限制、成功状态和定向保存字段
  3. `grep -n "icp/infosec-dns/screenshot\\|漏覆盖截图保存" migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php` → 能命中新 RBAC action URL 与标题

## task-04 · infosec 接收链路支持 upload_img 截图字段
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/infosec/InfosecDnsPayloadService.php
  - common/services/infosec/InfosecDnsReceiveService.php
  - common/services/infosec/InfosecDnsStatus.php
- 关键约束:
  - 不能信任外部提交的 `image_status` 字段，`allowedSaveFields()` 仍不得默认放行 `image_status`。
  - 必须保持重复记录返回 `DUPLICATE` 且不更新已有记录截图。
  - 不能改变 HMAC 鉴权、批量结构、重复判断、接收响应格式或现有状态值。
- 任务目的: 对应 PRD/design 中“外部数据提交接口兼容 `upload_img` 并在新建记录时联动截图成功状态”的目标。
- 实现入口: common/services/infosec/InfosecDnsPayloadService.php:12 `FIELD_ALIASES`；common/services/infosec/InfosecDnsPayloadService.php:121 alias 遍历；common/services/infosec/InfosecDnsReceiveService.php:86 `saveItem()`；common/services/infosec/InfosecDnsReceiveService.php:158 `allowedSaveFields()`；common/services/infosec/InfosecDnsStatus.php:25-27 图片状态常量
- 期望行为: `upload_img`、`uploadImg`、`upload_image`、`uploadImage` 优先归一化为 `audit_image_url`；新建 `InfosecDns` 且归一化数据包含非空 `audit_image_url` 时设置 `image_status=InfosecDnsStatus::IMAGE_SUCCESS`，未携带或空截图字段时保持模型默认 `IMAGE_PENDING`。
- 范围边界:
  - 必须: `upload_img` 在 `audit_image_url` 别名列表中排在旧图片别名前面，同一 payload 同时出现多个截图别名时优先使用 `upload_img`。
  - 不能: 不能将外部 `image_status` 加入默认字段别名或保存白名单，不能通过接收接口补写已存在记录截图。
  - 不做: 不做 object key 到 URL 转换，不按 bucket 反查 domain，不新增截图状态值。
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsPayloadService.php && php -l common/services/infosec/InfosecDnsReceiveService.php && php -l common/services/infosec/InfosecDnsStatus.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -n "'audit_image_url'.*upload_img\\|uploadImg\\|upload_image\\|uploadImage" common/services/infosec/InfosecDnsPayloadService.php` → 能命中新增截图字段别名且位于 `audit_image_url` alias 配置中
  3. `grep -n "IMAGE_SUCCESS\\|image_status\\|audit_image_url" common/services/infosec/InfosecDnsReceiveService.php` → 能命中新建记录非空截图时的 `image_status` 联动逻辑，且 `allowedSaveFields()` 未默认包含 `image_status`

## task-05 · 截图字段与接收幂等 smoke 覆盖
- 状态: pending
- 依赖: task-04
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php
- 关键约束:
  - 不能让 smoke 测试依赖真实七牛服务、真实图片 URL 可访问性或外部网络。
  - 必须覆盖 `upload_img` 优先级、新建记录截图状态联动、无截图保持默认状态和重复 `third_id` 不更新已有截图。
  - 不能删除既有 payload、鉴权、fixture、插件和 audit-helper smoke 覆盖。
- 任务目的: 对应 PRD/design 中“可机械验证外部接收截图字段别名和 `image_status` 联动不破坏既有幂等语义”的目标。
- 实现入口: tests/infosec/InfosecDnsPayloadSmoke.php:137 payload service setup；tests/infosec/InfosecDnsPayloadSmoke.php:256 receive reflection；tests/infosec/InfosecDnsPayloadSmoke.php:298 duplicateResult reflection
- 期望行为: smoke 测试能证明 `upload_img`、`uploadImg`、`upload_image`、`uploadImage` 都归一化为 `audit_image_url`，`upload_img` 与旧截图别名同时存在时优先；接收保存逻辑只在新建且非空截图时设置 `IMAGE_SUCCESS`，重复结果仍为 `DUPLICATE` 且不产生截图更新路径。
- 范围边界:
  - 必须: 测试使用现有纯 PHP smoke 风格，通过反射、假对象或可控数据避免依赖真实数据库写入。
  - 不能: 不能把 `secret`、`token`、`sign` 等敏感字段加入断言输出，不能放宽现有字段白名单断言。
  - 不做: 不新增 PHPUnit 依赖，不改生产代码只为连接测试数据库，不测试七牛 token 生成。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 `InfosecDnsPayload smoke passed.` 且新增截图字段断言全部通过
  3. `grep -n "upload_img\\|uploadImg\\|upload_image\\|uploadImage\\|IMAGE_SUCCESS\\|DUPLICATE" tests/infosec/InfosecDnsPayloadSmoke.php` → 能命中新增别名、成功截图状态和重复语义断言

## task-06 · 静态检查覆盖路由、权限、配置与敏感日志
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php
- 关键约束:
  - 不能让静态检查继续只覆盖旧的 infosec 路由和插件入口，必须把本版本新增上传 token 与 screenshot 入口纳入 targets。
  - 必须检查 `config/params.php` 不出现七牛真实运行配置或长密钥字面量。
  - 不能把 `/home/icp/upload/token` 误判为需要 ICP RBAC 的后台 action。
- 任务目的: 对应 PRD/design 中“用静态检查防止公共路由、截图 POST、别名优先级、状态联动和敏感信息边界回归”的目标。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:220 `$targets`；tests/infosec/InfosecDnsStaticCheck.php:364 payload rules；tests/infosec/InfosecDnsStaticCheck.php:427 receive rules；tests/infosec/InfosecDnsStaticCheck.php:551 backend rules；tests/infosec/InfosecDnsStaticCheck.php:638 web-router checks；tests/infosec/InfosecDnsStaticCheck.php:700 params rules
- 期望行为: 静态检查验证 Qiniu 服务、公共 UploadController、`/home/icp/upload/token` URL rule、public/jsonPublicRoutes、`screenshot` POST、RBAC migration、`upload_img` 别名优先、非空截图才联动 `image_status`、重复记录不更新截图、`config/params.php` 无七牛真实配置、日志使用 `AppLogService::filterSensitive()`。
- 范围边界:
  - 必须: 将 `common/services/upload/QiniuUploadTokenService.php`、`modules/home/controllers/icp/UploadController.php`、新增 screenshot RBAC migration 和相关本地配置文件纳入读取或存在性检查。
  - 不能: 不能要求 `GlobalLoginGuard` 依赖模块控制器类，不能要求公共 token 路由继承后台 BaseController。
  - 不做: 不在静态检查中发起 HTTP 请求，不连接数据库，不调用真实七牛 SDK 生成 token。
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsStaticCheck.php` → 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出 `Infosec DNS static checks passed.` 并以 0 退出
  3. `grep -n "QiniuUploadTokenService\\|home/icp/upload/token\\|actionScreenshot\\|upload_img\\|qiniuUpload\\|filterSensitive" tests/infosec/InfosecDnsStaticCheck.php` → 能命中本版本新增静态检查规则
