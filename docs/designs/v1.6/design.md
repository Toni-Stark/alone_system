# v1.6 设计文档：微信开放平台扫码登录与员工绑定

## 1. 整体方案概述

本版本采用“配置开关 + 微信开放平台 OAuth 服务 + 员工第三方绑定表 + 复用现有 staffAuth 签发链路”的方案：登录页和个人中心只在服务端判定配置完整且开启时暴露扫码入口，前端点击后通过服务端生成的短期 `state` 调用微信 `WxLogin` 渲染真实二维码；微信回调统一由后端校验 `state`、用 `code` 换取 `openid/unionid`，再通过 `staff_oauth_bind` 查找唯一有效员工绑定。登录成功不新增登录态体系，而是让 `StaffAuthService` 复用现有应用授权、`icp_staff_auth`、`icp_current_app` 和应用选择页逻辑；绑定和解绑放在登录后的个人中心，绑定记录逻辑删除以保留审计。账号密码登录只在员工身份已确认、密码已验证后检查有效微信开放平台绑定，避免账号枚举，同时实现已绑定员工禁用密码登录。

## 2. 涉及模块与改动范围

- 修改 `config/params.php`
  - 在 `auth` 下新增 `wechatOpenLogin` 配置块，包含 `enabled`、`appId`、`appSecret`、`loginRedirectUri`、`bindRedirectUri`、`stateTtl`、`httpTimeout`。
  - 使用环境变量读取敏感值，例如 `ICP_PLATFORM_WECHAT_OPEN_APP_ID`、`ICP_PLATFORM_WECHAT_OPEN_APP_SECRET`、`ICP_PLATFORM_WECHAT_OPEN_LOGIN_REDIRECT_URI`、`ICP_PLATFORM_WECHAT_OPEN_BIND_REDIRECT_URI`。
  - 在 `auth.publicRoutes` 增加登录扫码配置接口和登录回调路由；绑定页、绑定配置、绑定回调和解绑接口不加入 publicRoutes。

- 修改 `config/web.php`
  - 增加 URL rule：`home/user/wechat-open-config`、`home/user/wechat-open-callback`、`home/user/wechat-open-bind-config`、`home/user/wechat-open-bind-callback`、`home/user/wechat-open-unbind`、`home/user/profile`。
  - 保持 `staffAuth`、`globalLoginGuard` 和现有登录/应用选择路由不分叉。

- 新建 `migrations/m260527_000500_create_staff_oauth_bind.php`
  - 新建员工第三方登录绑定表 `staff_oauth_bind`。
  - 增加面向员工绑定状态查询、微信身份登录查询和审计排查的组合索引。

- 新建 `common/models/auth/StaffOauthBind.php`
  - 定义 `TYPE_WECHAT_OPEN = 'wechat_open'`、`STATUS_ACTIVE = 1`、`STATUS_INACTIVE = 0`。
  - 提供 active scope、员工维度绑定查询、微信身份维度绑定查询和脱敏展示字段。
  - 不把 `openid/unionid` 放入 `Staff` 模型，避免改变员工主表语义。

- 新建 `common/services/auth/WechatOpenLoginConfig.php`
  - 负责读取、标准化并校验 `Yii::$app->params['auth']['wechatOpenLogin']`。
  - 对前端只输出 `enabled`、`appId`、`redirectUri`、`state`、`stateTtl` 等必要字段。
  - 统一判断配置关闭、缺 appId、缺 appSecret、缺 redirectUri，并记录不含密钥的 warning 日志。

- 新建 `common/services/auth/WechatOpenStateService.php`
  - 使用 `Yii::$app->cache` 保存一次性 `state`，key 按 `wechat_open:<scene>:<state>` 组织，TTL 默认 300 秒。
  - 登录 scene 保存 `redirect` 等回跳信息；绑定 scene 保存当前 `staff_id`、`merchant_id`。
  - 校验成功后立即删除 state，缺失、过期、scene 不匹配或员工不匹配均失败。

- 新建 `common/services/auth/WechatOpenClient.php`
  - 封装微信开放平台 `code` 换取身份的 HTTP 调用、超时、JSON 解析和错误归一化。
  - 只返回业务需要的 `openid`、`unionid` 和必要错误码；不向日志、异常消息或响应输出 `access_token`、`refresh_token`、`appSecret`。

- 新建 `common/services/auth/StaffOauthBindService.php`
  - 负责查询当前员工绑定状态、登录时按 `openid + unionid + type` 查找唯一有效员工、绑定和解绑。
  - 绑定使用事务：当前员工已有同一微信身份有效绑定时幂等成功；当前员工已有其他微信身份时拒绝；同一微信身份已被其他有效员工绑定时拒绝；解绑只把当前员工有效绑定置为无效。
  - 由于当前迁移需保持兼容，不依赖数据库部分唯一索引保证“有效绑定唯一”，服务层在事务中按约束检查并写入。

- 修改 `common/services/auth/StaffAuthService.php`
  - 将账号密码登录末尾的“获取可访问应用、签发 cookie、构造 identity、返回 redirect”抽为可复用方法，例如 `loginResolvedStaff(Staff $staff, bool $remember = false, ?int $appId = null): array`。
  - 账号密码登录在验证码、账号存在、员工启用和密码正确之后，调用 `StaffOauthBindService::hasActiveWechatOpenBind($staff)`；存在绑定时返回 `WECHAT_OPEN_PASSWORD_DISABLED`，不签发任何 cookie。
  - 新增微信登录入口复用同一签发方法，不校验验证码、不接收前端 app_id、不新增独立 cookie。

- 修改 `common/components/StaffAuthComponent.php`
  - 暴露服务层新增的 `loginResolvedStaff()` 或 `loginStaff()` 包装方法，供 `UserController` 的微信登录回调调用。
  - 不改变现有 `login()`、`logout()`、`getIdentity()`、`getApps()` 对外行为。

- 修改 `modules/home/controllers/UserController.php`
  - `actionLogin()` GET 渲染时传入微信扫码是否可用、扫码配置接口地址和登录错误提示；POST 账号密码登录保持 JSON 响应。
  - 新增 `actionWechatOpenConfig()`：公开 GET，配置有效时生成登录 state 并返回 `WxLogin` 所需参数；配置关闭或缺失时返回 `WECHAT_OPEN_UNAVAILABLE`。
  - 新增 `actionWechatOpenCallback()`：公开 GET，校验 `code/state`，换取微信身份，查找唯一有效绑定员工，调用 `staffAuth` 复用登录态签发，最后跳转单应用首页或应用选择页；失败时设置 flash 并回登录页。
  - 新增 `actionProfile()`：登录后个人中心页面，展示微信扫码登录绑定状态和绑定/解绑入口。
  - 新增 `actionWechatOpenBindConfig()`：登录后 GET，配置有效时生成绑定 state 并返回绑定二维码参数。
  - 新增 `actionWechatOpenBindCallback()`：登录后 GET，校验绑定 state 和当前员工，换取微信身份并写入绑定关系，成功或失败后回个人中心。
  - 新增 `actionWechatOpenUnbind()`：登录后 POST + CSRF，只解绑当前员工自己的微信开放平台有效绑定。

- 修改 `modules/home/views/user/login.php`
  - 删除假二维码网格作为真实登录入口的职责，扫码弹窗容器改为 `WxLogin` 挂载点。
  - 仅当服务端判断微信扫码登录可用时渲染“微信扫码登录”按钮和扫码弹窗；不可用时不加载微信脚本、不生成二维码容器。
  - 增加服务端 flash 错误展示入口，但不输出 `appSecret`、`openid`、`unionid` 或微信接口原始响应。

- 修改 `web/js/auth/login.js`
  - 去掉本地随机二维码生成逻辑。
  - 点击微信扫码登录时请求 `wechat-open-config` 获取新的 `state`，按需加载微信开放平台脚本并调用 `new WxLogin({ id, appid, scope: 'snsapi_login', redirect_uri, state })`。
  - 关闭弹窗时清空挂载点和本次扫码状态；再次打开重新请求 state。
  - 保持账号密码表单、验证码刷新、错误提示和现有 fetch 登录逻辑不变。

- 修改 `web/css/auth/login.css`
  - 调整扫码弹窗为真实 `WxLogin` iframe/二维码容器服务，移动端保证关闭按钮、错误提示和二维码区域不重叠。
  - 删除或降级只服务于假二维码动画的样式。

- 新建 `modules/home/views/user/profile.php`
  - 使用后台登录态展示当前员工基础信息和微信扫码登录绑定状态。
  - 未绑定时提供“绑定微信扫码登录”按钮并挂载绑定二维码；已绑定时提供带确认的“解绑微信扫码登录”POST 表单或按钮。
  - 只展示“已绑定/未绑定”和必要脱敏信息，不展示完整 `openid/unionid`。

- 新建 `web/js/auth/wechat-bind.js`
  - 个人中心绑定二维码加载、关闭、错误提示和解绑确认逻辑。
  - 请求绑定配置接口时携带同源凭证，解绑使用 POST + CSRF。

- 修改 `views/layouts/module-admin/_navbar.php`
  - 将当前禁用的“个人资料”入口改为可访问 `/home/user/profile`。
  - 保持“切换应用”和“退出”现有行为不变。

- 修改 `modules/home/views/rbac/staff/index.php`
  - 员工列表增加微信扫码登录绑定状态列，使用服务端查询结果或预聚合 map 展示“已绑定/未绑定”。
  - 不展示完整 `openid/unionid`，不在本版本加入管理员代解绑操作。

- 修改 `modules/home/controllers/rbac/StaffController.php`
  - 员工列表查询后批量读取员工微信开放平台有效绑定状态并传给视图。
  - 不改变员工新增、编辑、角色绑定、状态启停流程。

- 新建或修改测试
  - 修改 `tests/auth/LoginStaticCheck.php`：禁止登录页和 JS 再出现假二维码核心生成逻辑；要求使用 `WxLogin`、扫码配置接口和不输出 `appSecret`。
  - 新建 `tests/auth/WechatOpenLoginStaticCheck.php`：静态检查 publicRoutes、URL rule、敏感字段输出、回调路由和解绑 POST/CSRF 边界。
  - 新建 `tests/auth/StaffOauthBindServiceSmoke.php`：覆盖未绑定、唯一绑定、重复绑定、员工禁用、绑定幂等、换绑拒绝、他人已绑定拒绝、解绑后密码登录恢复等服务层场景。
  - 修改 `scripts/check-auth.sh`：纳入新增微信登录静态检查和服务层 smoke。

## 3. 数据设计

新增表 `staff_oauth_bind`，用于保存员工与微信开放平台扫码登录身份的绑定关系。DDL 设计如下：

```sql
CREATE TABLE `staff_oauth_bind` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '员工所属商户，当前版本默认0',
  `staff_id` int unsigned NOT NULL DEFAULT 0 COMMENT '员工ID，对应staff.uid',
  `openid` varchar(128) NOT NULL DEFAULT '' COMMENT '微信开放平台openid',
  `unionid` varchar(128) NOT NULL DEFAULT '' COMMENT '微信开放平台unionid',
  `type` varchar(32) NOT NULL DEFAULT '' COMMENT '绑定类型，wechat_open表示微信开放平台扫码登录',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_staff_oauth_bind_staff` (`merchant_id`, `staff_id`, `type`, `status`),
  KEY `idx_staff_oauth_bind_identity` (`type`, `openid`, `unionid`, `status`),
  KEY `idx_staff_oauth_bind_updated` (`updated_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='员工第三方登录绑定表';
```

字段说明：

- `merchant_id`：沿用现有员工默认商户语义，查询时必须和员工 `merchant_id` 一致。
- `staff_id`：关联 `staff.uid`，不使用外键约束，保持当前迁移风格和部署兼容性。
- `openid` / `unionid`：保存微信开放平台返回身份，长度按开放平台返回值预留，不在普通页面和普通日志完整输出。
- `type`：本版本固定使用 `wechat_open`，为后续其他 OAuth 类型留扩展位。
- `status`：解绑时从 `1` 改为 `0`，不物理删除。

索引策略：

- `idx_staff_oauth_bind_staff` 支撑个人中心状态展示、员工列表批量状态查询、密码登录禁用检查。
- `idx_staff_oauth_bind_identity` 支撑微信登录回调和绑定冲突检查。
- 不使用普通唯一索引直接覆盖“有效绑定唯一”，因为 MySQL 当前表结构无法表达只约束 `status=1` 的部分唯一索引，强行唯一会限制历史无效记录保留。唯一性由 `StaffOauthBindService` 在事务中检查：同一员工同一类型最多一条有效绑定，同一 `openid + unionid + type` 最多一个有效员工；查询发现多条有效绑定时登录拒绝并记录 warning。

迁移方案：

- `safeUp()` 创建 `staff_oauth_bind` 和索引，不回填历史数据，不改 `staff` 表。
- `safeDown()` 删除 `staff_oauth_bind`。
- 部署顺序为先执行迁移，再开启 `auth.wechatOpenLogin.enabled`；配置关闭时表存在但流程不可用。

## 4. 接口设计

### GET `/home/user/wechat-open-config`

鉴权要求：公开接口，加入 `auth.publicRoutes`；仅返回登录扫码所需参数。

请求示例：

```http
GET /home/user/wechat-open-config?redirect=%2Fhome%2Fdefault%2Fapplication
Accept: application/json
```

成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "OK",
  "data": {
    "enabled": true,
    "appId": "wx1234567890abcdef",
    "scope": "snsapi_login",
    "redirectUri": "https://example.com/home/user/wechat-open-callback",
    "state": "base64url-random-state",
    "stateTtl": 300
  }
}
```

失败响应：

```json
{
  "success": false,
  "code": "WECHAT_OPEN_UNAVAILABLE",
  "message": "微信扫码登录暂不可用。",
  "data": {}
}
```

### GET `/home/user/wechat-open-callback`

鉴权要求：公开回调，加入 `auth.publicRoutes`；必须校验 `code` 和一次性 `state`。

请求示例：

```http
GET /home/user/wechat-open-callback?code=WX_CODE&state=base64url-random-state
```

成功响应：302 跳转。若员工只有一个可访问应用，跳转该应用 `homeUrl`；若多个应用，跳转 `/home/default/application`。

失败响应：302 跳转 `/home/user/login`，通过 flash 或 query-safe 错误码展示“微信扫码登录失败，请联系管理员”一类提示。失败场景包括：

- `WECHAT_OPEN_DISABLED`
- `WECHAT_OPEN_CONFIG_INVALID`
- `WECHAT_OPEN_STATE_INVALID`
- `WECHAT_OPEN_CODE_REQUIRED`
- `WECHAT_OPEN_API_FAILED`
- `WECHAT_OPEN_IDENTITY_INVALID`
- `WECHAT_OPEN_BIND_NOT_FOUND`
- `WECHAT_OPEN_BIND_DUPLICATED`
- `STAFF_DISABLED`
- `APP_FORBIDDEN`

### GET `/home/user/profile`

鉴权要求：必须已登录；未登录由 `GlobalLoginGuard` 跳转登录。

响应：HTML 页面，展示当前员工信息、微信扫码登录绑定状态、绑定或解绑入口。

### GET `/home/user/wechat-open-bind-config`

鉴权要求：必须已登录。

成功响应：

```json
{
  "success": true,
  "code": "OK",
  "message": "OK",
  "data": {
    "enabled": true,
    "appId": "wx1234567890abcdef",
    "scope": "snsapi_login",
    "redirectUri": "https://example.com/home/user/wechat-open-bind-callback",
    "state": "base64url-random-state",
    "stateTtl": 300
  }
}
```

失败响应：

```json
{
  "success": false,
  "code": "WECHAT_OPEN_UNAVAILABLE",
  "message": "微信扫码登录暂不可用。",
  "data": {}
}
```

### GET `/home/user/wechat-open-bind-callback`

鉴权要求：必须已登录；`state` 中保存的员工必须与当前登录员工一致。

请求示例：

```http
GET /home/user/wechat-open-bind-callback?code=WX_CODE&state=base64url-random-state
```

成功响应：302 跳转 `/home/user/profile`，提示绑定成功或已绑定。

失败响应：302 跳转 `/home/user/profile`，展示明确错误。错误码包括：

- `WECHAT_OPEN_DISABLED`
- `WECHAT_OPEN_STATE_INVALID`
- `WECHAT_OPEN_API_FAILED`
- `WECHAT_OPEN_IDENTITY_INVALID`
- `WECHAT_OPEN_ALREADY_BOUND_SELF`
- `WECHAT_OPEN_BOUND_OTHER_IDENTITY`
- `WECHAT_OPEN_BOUND_BY_OTHER_STAFF`

### POST `/home/user/wechat-open-unbind`

鉴权要求：必须已登录；必须通过 CSRF；只允许解绑当前员工自己的 `wechat_open` 有效绑定。

请求示例：

```http
POST /home/user/wechat-open-unbind
Content-Type: application/x-www-form-urlencoded

_csrf=...
```

响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "微信扫码登录已解绑。",
  "data": {
    "bound": false
  }
}
```

失败响应示例：

```json
{
  "success": false,
  "code": "WECHAT_OPEN_UNAVAILABLE",
  "message": "微信扫码登录暂不可用。",
  "data": {}
}
```

### POST `/home/user/login`

现有接口保持路径、方法和主要响应结构不变。新增账号密码禁用错误：

```json
{
  "success": false,
  "code": "WECHAT_OPEN_PASSWORD_DISABLED",
  "message": "该账号已绑定微信扫码登录，请使用微信扫码登录。",
  "data": {
    "refresh_captcha": true
  }
}
```

该错误只在账号存在、员工启用、验证码正确且密码正确后返回；账号不存在、员工禁用、验证码错误、密码错误仍沿用现有错误，避免暴露绑定状态。

## 5. 关键技术决策

- 使用独立 `staff_oauth_bind` 表，不在 `staff` 表新增 `openid/unionid` 字段。
  - 选择原因：绑定是登录方式关系，不是员工主体属性；独立表可以保留解绑历史，支持后续更多 OAuth 类型，也避免改变员工密码、角色、应用授权等既有字段语义。
  - 边界：登录、绑定、解绑都必须通过 `StaffOauthBindService`；业务代码不能直接把微信身份写入 `Staff`。

- 微信登录成功后复用 `StaffAuthService`，不新增 OAuth 专用 session 或 cookie。
  - 选择原因：当前系统的应用选择、单应用直跳、RBAC 身份解析和 cookie 失效规则都集中在 `StaffAuthService` 和 `ApplicationAccessService`；复用可以保证权限语义一致。
  - 边界：微信回调只负责把微信身份解析成唯一启用员工，不能自行写 `icp_staff_auth` 或绕过应用授权计算。

- 扫码 state 由服务端生成并一次性消费，不由前端拼接或长期保存。
  - 选择原因：登录和绑定都是浏览器重定向流程，`state` 是防重放和区分 scene 的核心边界；服务端 cache 可记录 redirect、员工身份和有效期。
  - 边界：`state` 不应包含可被信任的明文员工身份；即使前端传回 redirect，也只能在生成 state 时服务端做同源路径校验后保存。

- 点击扫码时再请求配置和 state，而不是页面渲染后长期复用同一个 state。
  - 选择原因：用户可能多次打开和关闭弹窗，按点击生成 state 可以满足每次二维码交互独立、短期有效和关闭后清空状态。
  - 边界：登录页初始 HTML 只需要知道入口是否可展示和配置接口地址；`appSecret` 永远不进入 HTML、JS、JSON 响应或普通日志。

- 账号密码登录在密码验证通过后再检查绑定。
  - 选择原因：既能实现已绑定员工禁用密码登录，又不会在密码错误时泄露该账号是否存在微信绑定。
  - 边界：员工禁用仍优先返回“账号已禁用”；账号不存在和密码错误仍不暴露绑定状态。

- 重复绑定数据不自动选择员工。
  - 选择原因：同一微信身份多条有效绑定是数据异常，自动选择会造成越权风险。
  - 边界：登录查询到多条有效绑定必须失败并记录 warning；绑定时发现微信身份已被其他有效员工绑定必须拒绝。

- 配置关闭时阻断入口和流程，但不删除绑定记录。
  - 选择原因：运维开关应控制能力启停，不应改变审计数据。
  - 边界：配置关闭后登录扫码配置、登录回调、绑定配置、绑定回调和解绑接口均返回不可用；账号密码禁用规则仍按已有有效绑定执行。

## 6. 风险与注意事项

- 微信开放平台回调域名、AppID、AppSecret 和开放平台应用配置必须匹配；配置缺失或微信后台未放行域名时，用户只能看到“微信扫码登录暂不可用”，详细原因记录服务端 warning/error，且不得记录密钥明文。

- `WxLogin` 脚本加载失败、二维码 iframe 生成失败、用户取消扫码、`state` 过期和微信接口超时都要有可恢复提示；登录页账号密码表单、验证码刷新和 CSRF 逻辑不能被扫码入口影响。

- `Yii::$app->cache` 当前默认是 `FileCache`，足够支持短期 state，但不是强原子存储。实现校验 state 时要先读取、再删除、再继续业务；即便极端并发下重复消费，也必须在签发登录态前再次完成绑定唯一性和员工状态校验。

- 微信接口调用必须设置短超时，避免回调请求长时间阻塞 PHP worker；网络错误、非 2xx、JSON 解析失败、`errcode` 非成功、缺 `openid` 或缺 `unionid` 都按登录失败处理。

- 登录失败不得签发或残留 `icp_staff_auth`、`icp_current_app`。回调失败路径应主动清理可能的无效登录态，但不能影响其他正常已登录员工的绑定失败会话。

- 绑定回调依赖当前员工登录 cookie。`icp_staff_auth` 使用 `SameSite=Lax` 时顶层 GET 回调可携带 cookie；如果部署环境调整 SameSite 或跨域代理，需要验证绑定回调仍能识别当前员工。

- 解绑后员工可恢复账号密码登录；但如果配置关闭且员工仍有有效绑定，账号密码登录仍会被拒绝。该场景提示应引导联系管理员或运维恢复配置/解绑，不能绕过禁用规则。

- 员工列表批量展示绑定状态时不要产生 N+1 查询；按当前页 staff_id 批量查询有效 `wechat_open` 绑定后构造 map。

- 本版本不做管理员代解绑、不自动创建员工、不接入企业微信或公众号 OAuth，也不新增任意 `app_id` 切换能力。后续若增加管理员代解绑，必须单独设计权限点、审计日志和操作确认。

- 测试要覆盖配置关闭、配置缺失、扫码未绑定、重复绑定、员工禁用、无应用权限、绑定成功、解绑成功、绑定后密码登录拒绝、解绑后密码登录恢复，以及敏感信息不出现在 HTML/JS/JSON/日志断言中。
