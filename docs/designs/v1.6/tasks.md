# Tasks - v1.6

## cms_v2 参考基线

本版本执行时必须先对照 `cms_v2` 的微信开放平台扫码登录实现，再落到当前项目的登录体系中。参考不是照搬路由和旧式写法，而是复用其业务链路和关键边界：

- 登录页扫码入口参考 `cms_v2/modules/home/views/user/login_7.php` 和 `cms_v2/web/static/home/js/user/login.js`：使用微信官方 `WxLogin`、`scope=snsapi_login`、开放平台 AppID 和回调地址生成真实二维码。
- 微信登录/绑定回调参考 `cms_v2/modules/home/controllers/OauthController.php`：用 `code` 换取微信身份，通过 `StaffOauthBind` 查绑定，不自动创建员工，绑定回调写入员工微信关系。
- 微信开放平台 HTTP 调用参考 `cms_v2/common/services/wechat/WeixinService.php`：调用 `https://api.weixin.qq.com/sns/oauth2/access_token`，从配置读取 `app_id/app_secret`，不把密钥输出到前端。
- 绑定模型和登录类型参考 `cms_v2/common/models/rbac/StaffOauthBind.php`、`cms_v2/common/services/CommonConstant.php`：第三方绑定独立建模，微信开放平台扫码登录类型对应 `LOGIN_TYPE_WECHAT_OPEN`。
- 个人中心绑定/解绑参考 `cms_v2/modules/home/controllers/ProfileController.php`、`cms_v2/modules/home/views/profile/index.php`、`cms_v2/modules/home/views/profile/bind_open_wechat.php`、`cms_v2/web/static/home/js/profile/bind_open_wechat.js`。
- 公共隐藏配置和开放路由参考 `cms_v2/modules/home/views/common/footer.php`、`cms_v2/modules/home/controllers/common/BaseController.php`，但当前项目要改成服务端配置接口 + 当前 `auth.publicRoutes` 体系。
- 员工列表绑定状态参考 `cms_v2/modules/home/controllers/rbac/StaffController.php` 和 `cms_v2/modules/icp/controllers/violation/StaffController.php` 的批量绑定状态查询思路。

执行差异：

- 当前项目不直接沿用 cms_v2 的 `/home/oauth/open-login`、`/home/oauth/open-bind` 路由，改为当前设计中的 `/home/user/wechat-open-*` 路由。
- 当前项目不把 AppID 作为隐藏 input 常驻页面，改为点击扫码时请求配置接口生成短期 `state`。
- 当前项目必须复用现有 `StaffAuthService`、应用选择和 `icp_staff_auth/icp_current_app` 逻辑，不照搬 cms_v2 的登录态写法。
- 当前项目新增硬约束：员工已绑定微信开放平台扫码登录后，账号密码登录必须禁用。

## task-01 · 建立微信开放平台配置、路由和绑定数据模型
- 状态: done
- 依赖: 无
- 文件范围:
  - config/params.php
  - config/web.php
  - migrations/m260527_000500_create_staff_oauth_bind.php (新建)
  - common/models/auth/StaffOauthBind.php (新建)
- 关键约束:
  - 不能把 `appSecret` 写死在代码、HTML、JS、接口响应或普通日志中。
  - 必须把登录扫码配置接口和登录回调加入 `auth.publicRoutes`，绑定相关接口不能加入 publicRoutes。
  - 不能修改 `staff` 表结构或把 `openid/unionid` 加到 `common/models/rbac/Staff.php`。
- 任务目的: 对应 PRD/design 中“统一配置开关与微信开放平台配置”和“员工微信绑定关系数据模型”目标。
- cms_v2 参考:
  - `cms_v2/common/models/rbac/StaffOauthBind.php`
  - `cms_v2/common/services/CommonConstant.php`
  - `cms_v2/modules/home/controllers/common/BaseController.php`
- 实现入口: config/params.php:39; config/web.php:67; 新建
- 期望行为: 系统存在可由环境变量驱动的 `auth.wechatOpenLogin` 配置、完整 URL rule、员工第三方绑定表迁移和 `StaffOauthBind` ActiveRecord，绑定记录支持有效/无效状态、微信开放平台类型、员工维度查询和微信身份维度查询。
- 范围边界:
  - 必须: 新增 `enabled`、`appId`、`appSecret`、`loginRedirectUri`、`bindRedirectUri`、`stateTtl`、`httpTimeout` 配置，新增 `staff_oauth_bind` 表及 `idx_staff_oauth_bind_staff`、`idx_staff_oauth_bind_identity`、`idx_staff_oauth_bind_updated` 索引。
  - 不能: 不能新增管理员代解绑路由，不能改变现有登录、验证码、应用选择 URL 的语义。
  - 不做: 不接入企业微信、公众号 OAuth 或自动创建员工账号。
- 验收标准:
  1. `php -l config/params.php && php -l config/web.php && php -l common/models/auth/StaffOauthBind.php && php -l migrations/m260527_000500_create_staff_oauth_bind.php` → 全部输出 `No syntax errors detected`
  2. `grep -RIn "wechatOpenLogin\\|wechat-open-config\\|wechat-open-callback\\|wechat-open-bind-config\\|wechat-open-bind-callback\\|wechat-open-unbind\\|home/user/profile" config/` → 命中配置块、publicRoutes 和 URL rule
  3. `grep -RIn "staff_oauth_bind\\|TYPE_WECHAT_OPEN\\|idx_staff_oauth_bind_identity" migrations/m260527_000500_create_staff_oauth_bind.php common/models/auth/StaffOauthBind.php` → 命中表名、类型常量和身份索引

## task-02 · 新增微信开放平台配置、state、HTTP 客户端和绑定服务
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/auth/WechatOpenLoginConfig.php (新建)
  - common/services/auth/WechatOpenStateService.php (新建)
  - common/services/auth/WechatOpenClient.php (新建)
  - common/services/auth/StaffOauthBindService.php (新建)
- 关键约束:
  - 不能在异常、日志、返回数组或错误消息中输出 `appSecret`、`access_token`、`refresh_token`、完整 `openid` 或完整 `unionid`。
  - 必须在 state 校验成功后立即删除缓存 key。
  - 不能依赖数据库部分唯一索引来保证有效绑定唯一性。
- 任务目的: 对应 PRD/design 中“微信回调换取身份并匹配可登录员工”“绑定和解绑微信扫码登录”和“state 防重放”目标。
- cms_v2 参考:
  - `cms_v2/common/services/wechat/WeixinService.php`
  - `cms_v2/modules/home/controllers/OauthController.php`
  - `cms_v2/common/models/rbac/StaffOauthBind.php`
- 实现入口: 新建
- 期望行为: 服务层能统一判断配置可用性、生成并一次性消费登录/绑定 state、短超时调用微信开放平台换取 `openid/unionid`，并在事务中完成绑定状态查询、唯一绑定查找、幂等绑定、换绑拒绝、他人已绑定拒绝和逻辑解绑。
- 范围边界:
  - 必须: `StaffOauthBindService` 提供当前员工绑定状态、批量员工绑定状态、`hasActiveWechatOpenBind()`、按微信身份查唯一员工、`bindWechatOpen()` 和 `unbindWechatOpen()` 能力。
  - 不能: 不能让业务代码绕过服务层直接写入有效绑定，不能把同一微信身份多条有效绑定自动归并为某个员工。
  - 不做: 不实现微信 JS SDK、扫码页面渲染或控制器跳转。
- 验收标准:
  1. `php -l common/services/auth/WechatOpenLoginConfig.php && php -l common/services/auth/WechatOpenStateService.php && php -l common/services/auth/WechatOpenClient.php && php -l common/services/auth/StaffOauthBindService.php` → 全部输出 `No syntax errors detected`
  2. `grep -RIn "wechat_open:<scene>:<state>\\|Yii::\\$app->cache\\|delete(" common/services/auth/WechatOpenStateService.php` → 命中 state key 组织、缓存读写和消费后删除逻辑
  3. `grep -RIn "beginTransaction\\|WECHAT_OPEN_BOUND_BY_OTHER_STAFF\\|WECHAT_OPEN_BOUND_OTHER_IDENTITY\\|hasActiveWechatOpenBind\\|findWechatOpenStaff" common/services/auth/StaffOauthBindService.php` → 命中事务和绑定冲突处理入口

## task-03 · 抽取可复用员工登录签发链路并禁用已绑定员工密码登录
- 状态: pending
- 依赖: task-02
- 文件范围:
  - common/services/auth/StaffAuthService.php
  - common/components/StaffAuthComponent.php
  - tests/auth/AuthServiceSmoke.php
- 关键约束:
  - 不能新增 OAuth 专用 cookie、session 或绕过 `ApplicationAccessService::getAvailableApps()`。
  - 必须只在验证码、账号存在、员工启用和密码正确之后检查微信有效绑定。
  - 不能改变现有 `login()`、`logout()`、`getIdentity()`、`getApps()` 对外兼容行为。
- 任务目的: 对应 PRD/design 中“微信扫码登录复用现有登录态和应用选择逻辑”和“已绑定微信后禁用账号密码登录”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/controllers/OauthController.php`
  - `cms_v2/modules/home/controllers/DefaultController.php`
  - `cms_v2/modules/home/controllers/UserController.php`
  - 仅参考其微信身份绑定后进入员工登录态的业务顺序；当前项目必须落到 `StaffAuthService`，不能照搬 cms_v2 的 cookie/session 写法。
- 实现入口: common/services/auth/StaffAuthService.php:39; common/services/auth/StaffAuthService.php:71; common/components/StaffAuthComponent.php:25; tests/auth/AuthServiceSmoke.php:90
- 期望行为: `StaffAuthService` 暴露可复用的 `loginResolvedStaff(Staff $staff, bool $remember = false, ?int $appId = null): array` 或等价方法，账号密码登录复用该方法签发 cookie；已存在有效微信开放平台绑定的员工在密码正确后返回 `WECHAT_OPEN_PASSWORD_DISABLED` 且不签发 `icp_staff_auth` 或 `icp_current_app`。
- 范围边界:
  - 必须: `StaffAuthComponent` 提供包装方法供 `UserController` 微信登录回调调用，`AuthServiceSmoke` 覆盖禁用密码登录和未绑定员工原登录路径。
  - 不能: 不能在密码错误、账号不存在、员工禁用或验证码错误时泄露绑定状态。
  - 不做: 不实现微信回调、绑定回调或前端扫码按钮。
- 验收标准:
  1. `php -l common/services/auth/StaffAuthService.php && php -l common/components/StaffAuthComponent.php && php -l tests/auth/AuthServiceSmoke.php` → 全部输出 `No syntax errors detected`
  2. `grep -RIn "loginResolvedStaff\\|WECHAT_OPEN_PASSWORD_DISABLED\\|hasActiveWechatOpenBind" common/services/auth/StaffAuthService.php common/components/StaffAuthComponent.php tests/auth/AuthServiceSmoke.php` → 命中复用签发方法、错误码和绑定检查
  3. `php tests/auth/AuthServiceSmoke.php` → 输出 smoke 测试通过信息且退出码为 0

## task-04 · 实现登录页微信扫码配置接口和登录回调
- 状态: pending
- 依赖: task-03
- 文件范围:
  - modules/home/controllers/UserController.php
  - common/services/auth/WechatOpenLoginConfig.php
  - common/services/auth/WechatOpenStateService.php
  - common/services/auth/WechatOpenClient.php
  - common/services/auth/StaffOauthBindService.php
- 关键约束:
  - 不能在登录回调失败时签发或残留新的 `icp_staff_auth`、`icp_current_app`。
  - 必须校验 `code` 和一次性登录 `state` 后才能调用微信接口和查绑定。
  - 不能让前端传入任意 `app_id` 决定登录后的当前应用。
- 任务目的: 对应 PRD/design 中“登录页真实微信扫码入口”和“微信回调换取身份并匹配可登录员工”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/controllers/OauthController.php::actionOpenLogin`
  - `cms_v2/common/services/wechat/WeixinService.php::getAccessToken`
  - `cms_v2/common/models/rbac/StaffOauthBind.php`
  - 参考 `code -> openid/unionid -> StaffOauthBind -> Staff` 的链路；当前项目失败后回 `/home/user/login`，成功后复用当前应用选择逻辑。
- 实现入口: modules/home/controllers/UserController.php:14; modules/home/controllers/UserController.php:29
- 期望行为: `GET /home/user/wechat-open-config` 在配置有效时生成登录 scene state 并返回 `WxLogin` 所需字段，配置关闭或缺失时返回 `WECHAT_OPEN_UNAVAILABLE`；`GET /home/user/wechat-open-callback` 校验 `code/state`、换取微信身份、查找唯一有效启用员工并复用 `staffAuth` 登录签发，失败回登录页并展示安全错误提示。
- 范围边界:
  - 必须: 登录 GET 渲染时向视图传入微信扫码是否可用、配置接口地址和登录错误 flash；登录 POST 保持 JSON 响应结构。
  - 不能: 不能自动创建员工、自动绑定未绑定微信、输出微信接口原始敏感响应。
  - 不做: 不实现个人中心绑定、解绑或员工列表绑定状态。
- 验收标准:
  1. `php -l modules/home/controllers/UserController.php` → 输出 `No syntax errors detected`
  2. `grep -RIn "actionWechatOpenConfig\\|actionWechatOpenCallback\\|WECHAT_OPEN_BIND_NOT_FOUND\\|loginResolvedStaff\\|setFlash" modules/home/controllers/UserController.php` → 命中配置接口、登录回调、未绑定错误、复用签发和 flash 处理
  3. `grep -RIn "access_token\\|refresh_token\\|appSecret" modules/home/controllers/UserController.php` → 不能出现向响应或 flash 拼接敏感字段的代码

## task-05 · 登录页前端改用真实 WxLogin 二维码
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/views/user/login.php
  - web/js/auth/login.js
  - web/css/auth/login.css
- 关键约束:
  - 不能保留本地随机二维码网格作为实际扫码登录入口。
  - 必须仅在服务端判定微信扫码登录可用时渲染按钮和二维码挂载容器。
  - 不能加载或暴露 `appSecret`、完整 `openid`、完整 `unionid`。
- 任务目的: 对应 PRD/design 中“登录页真实微信扫码入口”和“配置关闭时不展示入口、不加载微信脚本”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/views/user/login_7.php`
  - `cms_v2/web/static/home/js/user/login.js`
  - `cms_v2/modules/home/views/common/footer.php`
  - 参考 `WxLogin` 参数、脚本加载和扫码切换交互；当前项目不能继续使用隐藏 input 常驻配置，必须通过 `wechat-open-config` 获取短期 state。
- 实现入口: modules/home/views/user/login.php:120; modules/home/views/user/login.php:134; web/js/auth/login.js:174; web/css/auth/login.css:396
- 期望行为: 登录页点击“微信扫码登录”时请求 `wechat-open-config` 获取新的 state，按需加载微信开放平台脚本并调用 `new WxLogin({ id, appid, scope: 'snsapi_login', redirect_uri, state })`；关闭弹窗清空挂载点和本次状态，再次打开重新请求 state；账号密码表单、验证码刷新、错误提示和 fetch 登录逻辑保持可用。
- 范围边界:
  - 必须: 移除 `buildQR()`、`qrGrid` 随机像素和定时假刷新逻辑，保留可恢复错误提示和移动端不重叠样式。
  - 不能: 不能把微信配置硬编码到 JS，不能在配置不可用时生成二维码容器。
  - 不做: 不改后端登录签发、绑定服务或员工列表。
- 验收标准:
  1. `grep -RIn "WxLogin\\|wechat-open-config\\|snsapi_login" modules/home/views/user/login.php web/js/auth/login.js` → 命中真实扫码配置和 `WxLogin` 调用
  2. `grep -RIn "buildQR\\|qr-px\\|randomCell\\|qrGrid" modules/home/views/user/login.php web/js/auth/login.js web/css/auth/login.css || true` → 不应再命中假二维码核心生成逻辑
  3. `php -l modules/home/views/user/login.php` → 输出 `No syntax errors detected`

## task-06 · 实现个人中心微信绑定、解绑和导航入口
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/UserController.php
  - modules/home/views/user/profile.php (新建)
  - web/js/auth/wechat-bind.js (新建)
  - views/layouts/module-admin/_navbar.php
- 关键约束:
  - 不能把绑定页、绑定配置、绑定回调或解绑接口加入 publicRoutes。
  - 必须要求绑定回调当前登录员工与 state 中员工一致，解绑必须 POST + CSRF 且只解绑当前员工。
  - 不能展示完整 `openid`、`unionid` 或微信接口原始响应。
- 任务目的: 对应 PRD/design 中“个人中心绑定和解绑微信扫码登录”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/controllers/ProfileController.php`
  - `cms_v2/modules/home/controllers/OauthController.php::actionOpenBind`
  - `cms_v2/modules/home/views/profile/index.php`
  - `cms_v2/modules/home/views/profile/bind_open_wechat.php`
  - `cms_v2/web/static/home/js/profile/bind_open_wechat.js`
  - 参考个人中心入口、绑定弹窗和解绑流程；当前项目绑定配置、绑定回调、解绑接口必须保持登录态保护，不能加入 publicRoutes。
- 实现入口: modules/home/controllers/UserController.php:10; views/layouts/module-admin/_navbar.php:173; 新建
- 期望行为: 已登录员工可从模块后台导航进入 `/home/user/profile`，查看当前员工基础信息和微信扫码登录绑定状态；未绑定时可打开绑定二维码，已绑定时可确认解绑；绑定/解绑成功或失败后返回个人中心并显示明确提示，当前登录会话不因绑定失败被破坏。
- 范围边界:
  - 必须: 新增 `actionProfile()`、`actionWechatOpenBindConfig()`、`actionWechatOpenBindCallback()`、`actionWechatOpenUnbind()`，绑定二维码使用 `WxLogin` 和绑定 scene state。
  - 不能: 不能新增管理员代解绑，不能让未登录用户创建绑定记录。
  - 不做: 不改员工新增、编辑、角色绑定、状态启停流程。
- 验收标准:
  1. `php -l modules/home/controllers/UserController.php && php -l modules/home/views/user/profile.php && php -l views/layouts/module-admin/_navbar.php` → 全部输出 `No syntax errors detected`
  2. `grep -RIn "actionProfile\\|actionWechatOpenBindConfig\\|actionWechatOpenBindCallback\\|actionWechatOpenUnbind\\|wechat-bind.js" modules/home/controllers/UserController.php modules/home/views/user/profile.php web/js/auth/wechat-bind.js` → 命中个人中心和绑定/解绑入口
  3. `grep -RIn "home/user/profile" views/layouts/module-admin/_navbar.php config/web.php` → 命中可访问个人资料入口和 URL rule

## task-07 · 员工列表批量展示微信绑定状态
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/home/controllers/rbac/StaffController.php
  - modules/home/views/rbac/staff/index.php
  - common/services/auth/StaffOauthBindService.php
- 关键约束:
  - 不能在员工列表中展示完整 `openid`、`unionid` 或绑定记录明文身份。
  - 必须批量查询当前页员工绑定状态，不能产生 N+1 查询。
  - 不能增加管理员代解绑、代绑定或绑定编辑操作。
- 任务目的: 对应 PRD/design 中“员工列表展示微信扫码登录绑定状态”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/controllers/rbac/StaffController.php`
  - `cms_v2/modules/icp/controllers/violation/StaffController.php`
  - 参考批量读取 `StaffOauthBind` 后构造绑定状态 map 的方式；当前项目只展示“已绑定/未绑定”，不展示 openid/unionid，不增加管理员代解绑。
- 实现入口: modules/home/controllers/rbac/StaffController.php:28; modules/home/views/rbac/staff/index.php:52; common/services/auth/StaffOauthBindService.php (新建于 task-02)
- 期望行为: 员工管理列表新增“微信绑定”状态列，控制器在查询员工列表后按当前页 staff_id 批量读取 `wechat_open` 有效绑定并传给视图，页面只展示“已绑定/未绑定”。
- 范围边界:
  - 必须: 保持筛选、角色展示、状态启停和编辑按钮既有行为不变。
  - 不能: 不能直接在视图里查询数据库，不能输出 OAuth 身份原值。
  - 不做: 不新增管理员解绑按钮或审计页面。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/StaffController.php && php -l modules/home/views/rbac/staff/index.php` → 全部输出 `No syntax errors detected`
  2. `grep -RIn "wechat.*Bind\\|微信绑定\\|boundMap\\|getWechatOpenBindMap" modules/home/controllers/rbac/StaffController.php modules/home/views/rbac/staff/index.php common/services/auth/StaffOauthBindService.php` → 命中批量状态查询和列表展示
  3. `grep -RIn "openid\\|unionid" modules/home/views/rbac/staff/index.php || true` → 不应命中完整身份字段输出

## task-08 · 补充微信扫码登录静态安全检查
- 状态: pending
- 依赖: task-05, task-06, task-07
- 文件范围:
  - tests/auth/LoginStaticCheck.php
  - tests/auth/WechatOpenLoginStaticCheck.php (新建)
  - scripts/check-auth.sh
- 关键约束:
  - 不能让假二维码核心生成逻辑、敏感字段输出或绑定接口 publicRoutes 通过检查。
  - 必须把新增静态检查纳入 `scripts/check-auth.sh`。
  - 不能删除已有登录、应用选择、RBAC 相关静态断言。
- 任务目的: 对应 PRD/design 中“测试要求覆盖 publicRoutes、URL rule、敏感字段输出、回调路由和解绑 POST/CSRF 边界”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/views/user/login_7.php`
  - `cms_v2/web/static/home/js/user/login.js`
  - `cms_v2/modules/home/controllers/OauthController.php`
  - `cms_v2/modules/home/controllers/ProfileController.php`
  - 静态检查要确保当前项目保留 cms_v2 的核心扫码链路，但修正为当前项目的配置接口、state、publicRoutes 和敏感信息约束。
- 实现入口: tests/auth/LoginStaticCheck.php:10; tests/auth/LoginStaticCheck.php:32; scripts/check-auth.sh:7; scripts/check-auth.sh:182
- 期望行为: 静态检查能验证登录页和 JS 使用 `WxLogin`、扫码配置接口且不再保留假二维码核心生成逻辑；新增微信开放平台检查能验证 publicRoutes、URL rule、控制器 action、POST/CSRF 解绑边界和敏感字段不进入前端/响应。
- 范围边界:
  - 必须: 检查 `wechat-open-config` 与 `wechat-open-callback` 是公开路由，绑定配置、绑定回调、解绑不是公开路由。
  - 不能: 不能用宽松字符串存在性替代关键安全边界断言。
  - 不做: 不写真实微信接口集成测试，不依赖外网调用。
- 验收标准:
  1. `php -l tests/auth/LoginStaticCheck.php && php -l tests/auth/WechatOpenLoginStaticCheck.php && bash -n scripts/check-auth.sh` → 全部通过
  2. `php tests/auth/LoginStaticCheck.php && php tests/auth/WechatOpenLoginStaticCheck.php` → 两个静态检查均输出通过信息且退出码为 0
  3. `grep -n "WechatOpenLoginStaticCheck.php" scripts/check-auth.sh` → 命中新增检查脚本调用

## task-09 · 补充绑定服务和密码禁用 smoke 测试
- 状态: pending
- 依赖: task-03, task-06
- 文件范围:
  - tests/auth/StaffOauthBindServiceSmoke.php (新建)
  - tests/auth/AuthServiceSmoke.php
  - scripts/check-auth.sh
- 关键约束:
  - 不能依赖真实微信开放平台网络请求或真实 AppSecret。
  - 必须覆盖绑定后密码登录拒绝、解绑后密码登录恢复和服务层绑定冲突。
  - 不能跳过员工禁用、重复绑定、幂等绑定这些安全分支。
- 任务目的: 对应 PRD/design 中“可测试性覆盖未绑定、唯一绑定、重复绑定、员工禁用、绑定幂等、换绑拒绝、他人已绑定拒绝、解绑后密码登录恢复”目标。
- cms_v2 参考:
  - `cms_v2/modules/home/controllers/OauthController.php`
  - `cms_v2/modules/home/controllers/ProfileController.php`
  - `cms_v2/common/models/rbac/StaffOauthBind.php`
  - smoke 测试要覆盖 cms_v2 已有的绑定/解绑/重复绑定核心场景，并额外覆盖当前版本新增的“绑定后禁用密码登录、解绑后恢复密码登录”。
- 实现入口: tests/auth/AuthServiceSmoke.php:90; scripts/check-auth.sh:182; 新建
- 期望行为: 新增 smoke 测试可在本地不访问外网的情况下构造员工和绑定数据，验证 `StaffOauthBindService` 查询、绑定、解绑和冲突返回码；现有认证 smoke 覆盖已绑定员工账号密码登录拒绝与解绑后恢复。
- 范围边界:
  - 必须: 测试使用本项目现有 Yii bootstrap/fixture 风格，执行后清理或隔离测试数据。
  - 不能: 不能把测试密钥、真实 openid 或真实 unionid 写入仓库。
  - 不做: 不测试微信开放平台真实 OAuth code 换 token 流程。
- 验收标准:
  1. `php -l tests/auth/StaffOauthBindServiceSmoke.php && php -l tests/auth/AuthServiceSmoke.php && bash -n scripts/check-auth.sh` → 全部通过
  2. `php tests/auth/StaffOauthBindServiceSmoke.php && php tests/auth/AuthServiceSmoke.php` → 两个 smoke 测试均通过且退出码为 0
  3. `grep -n "StaffOauthBindServiceSmoke.php" scripts/check-auth.sh` → 命中新增 smoke 测试调用
