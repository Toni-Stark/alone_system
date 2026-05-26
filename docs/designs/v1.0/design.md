# v1.0 设计文档：登录与基础用户信息体系

## 1. 整体方案概述

本版本采用“Yii2 全局登录拦截 + 控制器入口 + 服务端验证码缓存 + Staff 账号密码校验 + HMAC Cookie 登录态 + 统一 StaffAuth 组件 + RBAC 服务校验”的方案：登录页复用 `docs/buddy/login-v2.html` 的结构与样式，前端只负责表单提交、加载态、错误展示和验证码刷新；后端通过 `UserController` 提供验证码、登录、退出和应用选择入口，通过 `StaffAuthService` 完成验证码校验、密码兼容验证、登录态签发和当前员工解析，通过 `GlobalLoginGuard` 默认要求所有请求先登录，通过 `StaffBaseController` 统一保护后台页面和动作权限。应用跳转和权限判断复用现有 `staff`、`staff_role`、`role_action`、`action` 数据，不把权限、验证码答案或员工资料下放到前端，从而让 ICP 后台、公共 RBAC 页面和后续模块都能使用同一套登录身份。

## 2. 涉及模块与改动范围

- 新建 `common/services/auth/StaffAuthService.php`
  - 封装登录认证主流程：参数校验、验证码校验、员工查询、密码验证、可访问应用计算、Cookie token 生成、Cookie token 校验、退出清理。
  - 提供 `getCurrentStaff()`、`getCurrentIdentity()`、`requireLogin()`、`login()`、`logout()`、`issueAuthCookie()`、`clearAuthCookie()` 等方法，内部做请求级缓存，避免同一请求重复查询员工与权限。

- 新建 `common/components/StaffAuthComponent.php`
  - 作为 Yii application component 挂到 `Yii::$app->staffAuth`。
  - 代理 `StaffAuthService`，向控制器和视图暴露 `identity`、`staff`、`appId`、`apps`、`roles`、`permissions` 等只读信息。
  - 不承担业务校验细节，避免组件和 service 各自实现一套 token 逻辑。

- 新建 `common/components/GlobalLoginGuard.php`
  - 作为 Yii bootstrap component 注册，在 `beforeRequest` 阶段执行全局登录限制。
  - 默认只放行 `home/user/login`、`home/user/captcha`、`home/user/logout`、`home/default/error` 等明确公开入口；`home/default/forbidden` 也必须先登录后才能访问。
  - 未登录页面请求跳转 `/home/user/login?redirect=<当前路径>`；Ajax、JSON 和 `/api/*` 请求返回 `UNAUTHENTICATED` JSON。

- 新建 `common/components/StaffBaseController.php`
  - 统一后台登录态和权限校验基类。
  - `beforeAction()` 按 allow list 跳过登录页、验证码、错误页等公开入口；其余页面先校验登录态，再校验当前应用访问权，再校验 RBAC action 权限。
  - 页面请求未登录跳转 `/home/user/login`，Ajax/API 未登录返回 JSON 错误；无权限页面跳转 `/home/default/forbidden`，Ajax/API 返回未授权错误。

- 新建 `common/services/auth/CaptchaService.php`
  - 生成图形验证码图片、写入服务端缓存、签发验证码凭据 Cookie。
  - 校验时只使用服务端缓存中的验证码摘要和过期时间，校验后立即删除缓存和凭据 Cookie。
  - 复用或迁移 `cms_v2/common/services/captcha/ValidateCode.php` 的 GD 生成思路，输出 PNG；字体放在项目内固定路径，缺失时使用 GD 内置字体降级。

- 新建 `common/services/auth/StaffPasswordService.php`
  - 统一员工密码验证。
  - 优先使用当前项目 `Yii::$app->security->validatePassword()` 兼容现有 `Staff::setPassword()` 生成的 Yii hash。
  - 对 `cms_v2` 迁移数据兼容 `md5($password . md5($login_salt))`；本版本只负责判断两类 hash 是否匹配，不做旧 hash 升级、不刷新 `login_salt`、不因登录成功写回员工密码字段。

- 新建 `common/services/auth/ApplicationAccessService.php`
  - 负责把员工可访问应用转换为统一 app 列表。
  - 数据来源为启用员工自身 `staff.app_id` 与启用 `staff_role.app_id` 的并集，再与 `config/params.php` 中的应用注册表、`ModuleAdminContextResolver` 可解析模块做交集。
  - 输出 app_id、module、label、homeUrl、brand 等字段；应用选择页和登录成功跳转只使用该服务结果。

- 新建 `common/services/auth/StaffIdentity.php`
  - 当前登录员工的数据传输对象，不直接暴露 ActiveRecord。
  - 字段包含 `uid`、`login_name`、`nickname`、`mobile`、`email`、`avatar`、`merchant_id`、`current_app_id`、`available_apps`、`role_ids`、`permissions`。
  - 提供 `displayName()` 等视图安全读取方法。

- 修改 `config/web.php`
  - 注册 `staffAuth` 组件。
  - 注册 `globalLoginGuard` bootstrap 组件，确保未继承后台基类的普通 Controller 也不能匿名访问。
  - 增加认证 Cookie、验证码 Cookie、token 盐、默认过期时间、记住我过期时间等配置读取，优先从环境变量取值，开发环境才允许使用本地默认值。
  - 保留现有 URL rule，并新增清晰的登录相关规则：`home/user/login`、`home/user/captcha`、`home/user/logout`、`home/default/application`、`home/default/forbidden`。

- 修改 `config/params.php`
  - 扩展应用注册配置，例如以 `app_id => module` 维护 ICP、Beian 等后台应用映射。
  - 保留 `visibleApps` 作为展示过滤，但登录后的可访问列表以员工授权数据为准。
  - 增加 `auth.publicRoutes`，集中维护全局登录限制的公开入口 allow list。
  - 增加 `auth` 配置块的非敏感默认项；服务端盐不得硬编码在仓库中，应通过环境变量覆盖。

- 新建 `modules/home/controllers/UserController.php`
  - `actionLogin()`：GET 渲染登录页，POST 接收账号、密码、验证码、记住我并返回 JSON。
  - `actionCaptcha()`：输出验证码图片并刷新验证码凭据。
  - `actionLogout()`：清理认证 Cookie 后跳转登录页。
  - 登录页使用独立 layout，不继承后台保护基类，防止未登录循环跳转。

- 修改 `modules/home/controllers/DefaultController.php`
  - 继承 `StaffBaseController` 或在需要保护的 action 上调用 `staffAuth`。
  - 增加 `actionApplication()` 渲染应用选择页，只展示当前员工可访问应用。
  - 增加 `actionSwitchApplication($app)` 或等价 POST 入口，选择应用前再次校验员工是否拥有目标 app 权限。
  - 增加 `actionForbidden()` 渲染无权限页，错误页保持可匿名访问。

- 新建 `modules/home/views/user/login.php`
  - 从 `docs/buddy/login-v2.html` 提炼为 Yii 视图，保留卡片、品牌、账号、密码显隐、验证码、记住我、错误提示、微信扫码入口和响应式样式。
  - 移除原型中的固定账号、固定密码和前端随机验证码校验。
  - 表单通过 AJAX POST `/home/user/login`，成功后按后端返回 `redirect_url` 跳转。

- 新建 `web/js/auth/login.js`
  - 负责登录页交互：密码显隐、验证码图片刷新、提交 loading、防重复提交、错误展示、验证码失败后清空输入并刷新图片。
  - 不包含任何真实账号、密码或验证码答案。

- 新建 `web/css/auth/login.css`
  - 承接 `login-v2.html` 的视觉样式并适配 Yii asset 管理。
  - 保证桌面和移动端视口下卡片、验证码、按钮和扫码弹层不溢出。

- 新建 `assets/LoginAsset.php`
  - 注册 `web/css/auth/login.css` 和 `web/js/auth/login.js`。
  - 只在登录页加载，不污染后台 AdminLTE 资源。

- 新建 `modules/home/views/default/application.php`
  - 渲染应用选择页，复用现有 `_app-card.php` 视觉基础，但数据来自 `ApplicationAccessService`。
  - 可访问应用数量为 1 时通常不会进入该页；手动访问时仍可展示单个入口。

- 新建 `modules/home/views/default/forbidden.php`
  - 统一无权限页面，展示被拒绝的模块或路由信息，不暴露内部权限表细节。

- 修改 `views/layouts/module-admin/_navbar.php`
  - 当前用户展示改为读取 `Yii::$app->staffAuth->identity`，显示昵称、登录名或安全占位。
  - 未登录状态不再显示“未登录用户”作为有效身份；受保护页面未登录应在控制器层跳转。
  - 退出入口启用并指向 `/home/user/logout`，个人资料和账号设置仍可保持占位或后续扩展入口。

- 修改 `views/layouts/module-admin/_sidebar.php`
  - 渲染菜单前通过当前员工权限过滤菜单项；无权限菜单不展示。
  - active 判断继续优先使用 `request->pathInfo`，权限过滤使用规范化后的 RBAC action url，不用浏览器 URL 直接匹配。

- 修改 `views/layouts/module-admin.php`
  - 确保 layout 渲染前可读取当前 `moduleAdmin` 和 `staffAuth` 上下文。
  - 不在 layout 内重复解析 Cookie 或查询员工，所有身份数据只从 `staffAuth` 获取。

- 修改 `modules/icp/controllers/DefaultController.php`
  - 继承新建的模块后台基类或 `StaffBaseController`。
  - 进入 ICP 首页前要求员工拥有 ICP app 权限。

- 新建 `modules/icp/controllers/BaseController.php`
  - ICP 模块后台控制器基类，设置 ICP layout/context 后调用公共 `StaffBaseController`。
  - 后续 ICP 业务控制器都继承该基类，避免每个控制器重复处理认证。

- 修改 `modules/home/controllers/rbac/BaseController.php`
  - 从公共认证基类继承或在 `beforeAction()` 中先完成模块上下文解析，再调用父级认证权限检查。
  - 公共 RBAC 页面仍通过 `/home/{module}/rbac/*` 访问，但权限校验使用当前模块对应 app_id。

- 修改 `common/services/rbac/RbacService.php`
  - 将当前硬编码的 `RbacDefaults::DEFAULT_APP_ID` 查询改为可传入 `$appId`、`$merchantId`，默认值保持向后兼容。
  - 增加 `getRoleIdsByStaffId($staffId, $appId, $merchantId)`、`getActionsByRoleIds($roleIds, $appId, $merchantId)`、`canAccess($identity, $route, $appId)` 等方法。
  - 规范化权限 url：`home/icp/rbac/staff/index` 映射回内部权限资源 `home/rbac/staff/index`，模块原生路由保持 `icp/default/index`。

- 修改 `common/models/rbac/Staff.php`
  - 保留现有 `validatePassword()`，但将兼容旧 hash 的判断下沉到 `StaffPasswordService`。
  - 登录校验不修改员工密码字段；旧 hash 只做兼容判断，不做自动升级。

- 新建或修改测试/检查脚本
  - 增加登录页静态检查：禁止 `login.js` 或登录视图出现固定账号、固定密码、前端验证码答案。
  - 增加全局登录限制静态检查：确认 `GlobalLoginGuard` 已注册到 bootstrap、公开入口集中配置且 forbidden 不匿名放行。
  - 增加 PHP 语法检查覆盖新建 service、component、controller、asset。
  - 增加认证 service 单元或 smoke 测试，覆盖 token 生成失效、验证码一次性、密码 hash 兼容、应用数量分支。

- 不删除现有文件
  - `docs/buddy/login-v2.html` 作为视觉参考保留。
  - 现有 RBAC 数据表、菜单配置和模块上下文解析继续复用。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

### GET `/home/user/login`

- 说明：渲染登录页。
- 鉴权：无需登录；如果已有有效登录态且可访问应用数量为 1，可直接跳转该应用首页；数量大于 1 跳转应用选择页。
- 请求参数：
  - `redirect` string，可选，登录后允许回跳的站内路径。
- 响应：HTML。

### GET `/home/user/captcha`

- 说明：生成并输出图形验证码。
- 鉴权：无需登录。
- 响应格式：`image/png`。
- Cookie：
  - 写入 `icp_captcha_id`，HttpOnly，SameSite=Lax，短有效期，值为随机凭据 ID，不包含验证码答案。
- 失败：
  - 图片生成异常时返回 HTTP 500，并记录 warning 日志；前端展示“验证码加载失败，请刷新”。

### POST `/home/user/login`

- 说明：账号密码登录。
- 鉴权：无需登录。
- 请求格式：`application/json` 或普通表单。

请求示例：

```json
{
  "login_name": "admin",
  "password": "admin123",
  "captcha": "A7K2",
  "remember": true,
  "redirect": "/icp"
}
```

成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "登录成功",
  "data": {
    "redirect_url": "/icp",
    "staff": {
      "uid": 1,
      "login_name": "admin",
      "nickname": "admin"
    },
    "apps": [
      {
        "app_id": 1,
        "module": "icp",
        "label": "ICP",
        "home_url": "/icp"
      }
    ]
  }
}
```

多应用成功响应示例：

```json
{
  "success": true,
  "code": "NEED_APP_SELECT",
  "message": "请选择要进入的应用",
  "data": {
    "redirect_url": "/home/default/application",
    "apps": [
      {
        "app_id": 1,
        "module": "icp",
        "label": "ICP",
        "home_url": "/icp"
      },
      {
        "app_id": 2,
        "module": "beian",
        "label": "备案",
        "home_url": "/beian"
      }
    ]
  }
}
```

失败响应示例：

```json
{
  "success": false,
  "code": "CAPTCHA_INVALID",
  "message": "验证码错误或已过期，请重新输入",
  "data": {
    "refresh_captcha": true
  }
}
```

错误码：

- `PARAM_LOGIN_NAME_REQUIRED`：账号为空。
- `PARAM_PASSWORD_REQUIRED`：密码为空。
- `PARAM_CAPTCHA_REQUIRED`：验证码为空。
- `CAPTCHA_INVALID`：验证码错误、过期、重复使用或凭据缺失。
- `REQUEST_INVALID`：非法请求来源或 CSRF 校验失败。
- `STAFF_NOT_FOUND`：账号不存在或不可登录。
- `STAFF_DISABLED`：账号已禁用。
- `PASSWORD_INVALID`：密码错误。
- `APP_FORBIDDEN`：无可用应用权限。
- `SERVER_ERROR`：服务端异常。

### POST `/home/default/switch-application`

- 说明：应用选择页提交目标应用。
- 鉴权：必须已登录。
- 请求示例：

```json
{
  "app_id": 1
}
```

成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "应用切换成功",
  "data": {
    "redirect_url": "/icp"
  }
}
```

失败响应示例：

```json
{
  "success": false,
  "code": "APP_FORBIDDEN",
  "message": "无权访问该应用",
  "data": {}
}
```

### GET `/home/default/application`

- 说明：应用选择页。
- 鉴权：必须已登录；无可用应用时显示禁止访问提示。
- 响应：HTML。

### POST `/home/user/logout` 或 GET `/home/user/logout`

- 说明：退出登录。
- 鉴权：已登录和未登录均可访问。
- 行为：清理认证 Cookie、当前应用 Cookie、验证码 Cookie，然后跳转 `/home/user/login`。
- 备注：页面退出入口优先使用 POST；GET 兼容浏览器直接访问。

### 后台受保护页面

- 说明：`/icp/*`、`/beian/*`、`/home/{module}/rbac/*` 等后台页面统一由 `StaffBaseController` 校验。
- 鉴权：必须已登录，且拥有当前 app 权限。
- 页面未登录：302 到 `/home/user/login?redirect=<当前路径>`。
- Ajax 未登录响应：

```json
{
  "success": false,
  "code": "UNAUTHENTICATED",
  "message": "登录已失效，请重新登录",
  "data": {
    "login_url": "/home/user/login"
  }
}
```

- Ajax 无权限响应：

```json
{
  "success": false,
  "code": "PERMISSION_DENIED",
  "message": "无权访问此功能",
  "data": {}
}
```

## 5. 关键技术决策

- 使用服务端缓存保存验证码，而不是继续使用前端随机验证码或把答案放入 Cookie
  - 前端随机验证码只能改善交互，不能提供安全校验。
  - Cookie 只保存随机 `captcha_id`，验证码答案摘要和过期时间保存在服务端缓存中；登录校验后立即删除，天然支持一次性验证码。

- 使用 HMAC Cookie token，而不是 Yii session 作为唯一登录态
  - PRD 要求参考 `cms_v2` 的 Cookie+Token 模式，并在员工状态、密码、登录盐变化后让旧 token 自动失效。
  - token 使用服务端盐、员工 uid、login_name、login_pwd、login_salt、status、merchant_id 计算 HMAC；Cookie 只保存 `uid:token`，不保存明文密码、权限列表或完整员工资料。
  - HMAC 比直接 md5 拼接更适合新项目；兼容的是失效因子和校验思想，不照搬硬编码盐和 md5。

- 密码验证兼容两套 hash，登录过程不做 hash 升级
  - 当前项目 `Staff::setPassword()` 已使用 `Yii::$app->security->generatePasswordHash()`，种子账号也是该格式。
  - `cms_v2` 旧数据可能是 `md5($password . md5($login_salt))`；登录时只做兼容验证，验证成功后不写回、不升级、不刷新盐。

- 应用访问权从员工授权数据计算，而不是从前端选择结果或静态入口计算
  - 前端应用选择页只展示后端返回的列表。
  - 提交目标 app 时再次调用 `ApplicationAccessService` 校验，避免手工构造 URL 越权进入模块。
  - 当前库中 `staff_role.app_id` 已能表达员工在不同 app 下的角色绑定，因此本版本不新增应用授权表。

- RBAC 权限校验必须按当前 app_id 和 merchant_id 过滤
  - 现有 `RbacService` 多处使用 `RbacDefaults::DEFAULT_APP_ID`，登录接入后需要改为传入当前 app。
  - 公共 RBAC 页面的浏览器路径是 `/home/{module}/rbac/*`，权限资源仍可以是内部 `home/rbac/*`；校验前必须规范化，避免同一资源在不同模块下重复配置。

- 控制器层负责登录态拦截，视图层只展示已解析身份
  - `_navbar.php` 不再尝试把“未登录用户”当作正常身份兜底。
  - 所有控制器通过 `StaffBaseController` 或显式 `staffAuth` 调用获得当前员工，避免每个控制器重复解析 Cookie。

- 登录页使用独立 asset，不混用 AdminLTE 后台资源
  - `login-v2.html` 是面向登录入口的独立视觉，后台布局是 AdminLTE；拆成 `LoginAsset` 可避免样式互相覆盖。
  - 微信扫码入口保留为占位弹层，不进入认证链路，防止静态二维码绕过账号密码登录。

- Cookie 安全属性统一在 service 中设置
  - 认证 Cookie 设置 HttpOnly、SameSite=Lax、path `/`，生产环境 HTTPS 下启用 Secure。
  - 记住我只调整过期时间，不改变 token 算法和服务端校验强度。

## 6. 风险与注意事项

- 当前 `staff.login_salt` 在新项目里可能为空，旧 `cms_v2` 数据则依赖该字段。token 不能只用 `login_salt` 定位员工，应使用 `uid` 作为定位标识，并把 `login_salt` 作为失效因子之一。

- `config/params.php` 中的 app_id 与 module 映射必须与历史数据一致。若 Beian 等应用没有稳定 app_id，本版本需要先在配置中声明并在种子或后台授权数据中保持一致。

- `RbacService` 改造为多 app 后，所有员工、角色、权限查询都要显式带 app_id；遗漏一处默认值会导致 ICP 用户看到其他应用角色或权限。

- 登录失败日志不能记录明文密码、完整 token、验证码答案；只记录账号、失败类型、IP、UA 摘要和必要上下文。

- 验证码缓存使用 Yii cache 时，要确认文件缓存目录可写；如果后续切换 Redis/Memcached，不应改变接口和前端逻辑。

- 旧 hash 兼容只能用于登录判断，不能在登录流程中自动升级或写回员工密码字段；后续如需迁移密码，应另起独立迁移方案。

- 后台入口可能存在未继承 `StaffBaseController` 的控制器。实现时应扫描 `modules/*/controllers`，确保业务后台控制器全部接入保护，公开入口明确列入 allow list。

- `GET /home/user/logout` 便于兼容导航链接，但实现时仍建议退出按钮用 POST 表单；GET 仅执行清 Cookie 和跳转，不接受敏感参数。

- 登录成功后的 `redirect` 必须做站内路径校验，只允许相对路径或本域 URL，禁止开放跳转。

- 应用选择页不能只根据 `visibleApps` 展示静态卡片；必须以 `ApplicationAccessService` 的授权结果为准，无权限应用不渲染。

- 当前菜单中大量 placeholder 路由没有真实控制器。权限过滤时要保留 placeholder 的展示规则，但真实 URL 或可点击项必须经过权限判断。

- 现有 `views/layouts/module-admin/_navbar.php` 曾尝试读取 `Yii::$app->user`，而项目未配置标准 Yii user identity。实现后应统一改读 `Yii::$app->staffAuth`，避免两个身份来源并存。

- 如果登录页直接从 `docs/buddy/login-v2.html` 拆样式，要删除原型里的 `window._captchaCode`、固定成功动画和静态前端校验，保留的 JS 只做输入非空提示和接口错误展示。

- 认证 Cookie 的服务端盐必须在生产环境通过环境变量配置。开发默认值只能用于本地，不能作为线上默认密钥。
