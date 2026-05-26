# Tasks - v1.0

## task-01 · 注册认证配置与登录路由
- 状态: done
- 依赖: 无
- 文件范围:
  - config/web.php
  - config/params.php
  - common/components/GlobalLoginGuard.php (新建)
- 关键约束:
  - 不能删除现有首页、RBAC、ICP、Beian、API URL rule。
  - 必须让认证 Cookie、验证码 Cookie、token 盐和过期时间优先从环境变量或本地覆盖配置读取。
  - 必须全站默认要求登录访问，只有登录、验证码、退出和错误页等明确公开入口允许匿名访问。
- 任务目的: 为 PRD 中登录接口、验证码接口、退出和应用选择入口提供统一 Yii 配置。
- 实现入口: config/web.php:27, config/params.php:3
- 期望行为: Web 配置注册 `staffAuth` 组件、`globalLoginGuard` bootstrap 组件、登录相关 URL rule 和非敏感 auth 参数；生产环境不会依赖仓库内硬编码 token 盐，未登录访问非公开入口会被统一拦截。
- 范围边界:
  - 必须: 增加 `home/user/login`、`home/user/captcha`、`home/user/logout`、`home/default/application`、`home/default/switch-application`、`home/default/forbidden` 路由。
  - 必须: 增加 `auth.publicRoutes`，并确保 `home/default/forbidden` 不匿名放行。
  - 不能: 不能把线上 token 盐、Cookie validation key 或数据库密码写入仓库。
  - 不做: 不实现具体登录业务、验证码生成或权限判断。
- 验收标准:
  1. `php -l config/web.php && php -l config/params.php && php -l common/components/GlobalLoginGuard.php` -> 三个文件均输出 `No syntax errors detected`
  2. `grep -n "staffAuth\\|globalLoginGuard\\|home/user/login\\|home/user/captcha\\|home/default/application" config/web.php` -> 均能命中
  3. `grep -RInE "(authTokenSalt|tokenSalt).*['\\\"][A-Za-z0-9+/=]{24,}['\\\"]" config/web.php config/params.php` -> 无输出

## task-02 · 建立员工身份、密码兼容和应用访问服务
- 状态: done
- 依赖: task-01
- 文件范围:
  - common/services/auth/StaffIdentity.php (新建)
  - common/services/auth/StaffPasswordService.php (新建)
  - common/services/auth/ApplicationAccessService.php (新建)
  - common/models/rbac/Staff.php
  - config/params.php
- 关键约束:
  - 不能在登录成功时升级旧 hash、刷新 `login_salt` 或写回 `login_pwd`。
  - 必须兼容当前 Yii password hash 和 `cms_v2` 的 `md5($password . md5($login_salt))`。
- 任务目的: 满足 PRD 中员工账号密码校验、当前员工基础信息和登录后应用列表计算目标。
- 实现入口: common/models/rbac/Staff.php:135, cms_v2/common/services/StaffService.php:181
- 期望行为: `StaffIdentity` 只暴露安全 DTO 字段；密码服务可验证两类 hash；应用访问服务按启用员工 `staff.app_id` 与启用 `staff_role.app_id` 并集过滤配置中的应用。
- 范围边界:
  - 必须: 应用列表输出 `app_id`、`module`、`label`、`homeUrl`、`brand`，并与 `ModuleAdminContextResolver` 可解析模块取交集。
  - 不能: 不能把权限、验证码答案或完整 ActiveRecord 下放到前端。
  - 不做: 不新增数据库表或密码迁移命令。
- 验收标准:
  1. `php -l common/services/auth/StaffIdentity.php && php -l common/services/auth/StaffPasswordService.php && php -l common/services/auth/ApplicationAccessService.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "validateLegacyHash\\|md5(.*md5" common/services/auth/StaffPasswordService.php` -> 能命中旧 hash 兼容逻辑
  3. `grep -n "available_apps\\|displayName" common/services/auth/StaffIdentity.php` -> 均能命中

## task-03 · 实现服务端一次性图形验证码
- 状态: done
- 依赖: task-01
- 文件范围:
  - common/services/auth/CaptchaService.php (新建)
  - config/params.php
- 关键约束:
  - 不能把验证码答案写入前端、明文 Cookie 或响应 JSON。
  - 必须校验后立即删除服务端缓存和验证码凭据 Cookie。
- 任务目的: 满足 PRD 中后端生成图形验证码、短有效期和一次性校验目标。
- 实现入口: cms_v2/common/services/captcha/ValidateCode.php:7
- 期望行为: 验证码服务生成 PNG 图片内容，缓存验证码摘要和过期时间，Cookie 只保存随机 `captcha_id`，字体缺失时可用 GD 内置字体降级。
- 范围边界:
  - 必须: 支持生成、写凭据 Cookie、校验、失败清理、成功清理和过期清理。
  - 不能: 不能复用 `cms_v2` 的“验证码答案 md5 存 Cookie”方案。
  - 不做: 不实现登录页 JS 的刷新交互。
- 验收标准:
  1. `php -l common/services/auth/CaptchaService.php` -> 输出 `No syntax errors detected`
  2. `grep -n "Response::FORMAT_RAW\\|image/png\\|captcha_id" common/services/auth/CaptchaService.php` -> 均能命中
  3. `grep -n "remove\\|delete" common/services/auth/CaptchaService.php` -> 能命中验证码一次性清理逻辑

## task-04 · 封装 StaffAuth 登录态服务和应用组件
- 状态: done
- 依赖: task-02, task-03
- 文件范围:
  - common/services/auth/StaffAuthService.php (新建)
  - common/components/StaffAuthComponent.php (新建)
  - common/models/rbac/Staff.php
  - config/web.php
  - config/params.php
- 关键约束:
  - 不能在 Cookie 中保存明文密码、完整员工资料、权限列表或验证码答案。
  - 必须在 token 校验失败、员工不存在或员工禁用时清理登录态。
- 任务目的: 满足 PRD 中 HMAC Cookie 登录态、当前员工解析和统一 `Yii::$app->staffAuth` 能力。
- 实现入口: cms_v2/common/components/StaffBaseController.php:139, cms_v2/common/components/StaffBaseController.php:216
- 期望行为: `StaffAuthService` 负责参数校验、验证码校验、员工查询、密码验证、应用权限计算、HMAC token 签发和校验；组件只代理服务并暴露只读身份信息。
- 范围边界:
  - 必须: token 使用服务端盐、uid、login_name、login_pwd、login_salt、status、merchant_id 等失效因子计算 HMAC。
  - 不能: 不能照搬 `cms_v2` 的硬编码 md5 token 盐。
  - 不做: 不实现页面控制器和登录视图。
- 验收标准:
  1. `php -l common/services/auth/StaffAuthService.php && php -l common/components/StaffAuthComponent.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "hash_hmac\\|issueAuthCookie\\|clearAuthCookie\\|getCurrentIdentity" common/services/auth/StaffAuthService.php` -> 均能命中
  3. `grep -n "class StaffAuthComponent\\|getIdentity\\|getStaff\\|getApps" common/components/StaffAuthComponent.php` -> 均能命中

## task-05 · 接入后台控制器登录态与应用权限保护
- 状态: done
- 依赖: task-04
- 文件范围:
  - common/components/StaffBaseController.php (新建)
  - modules/icp/controllers/BaseController.php (新建)
  - modules/icp/controllers/DefaultController.php
  - modules/beian/controllers/DefaultController.php
  - modules/home/controllers/rbac/BaseController.php
- 关键约束:
  - 不能让登录页、验证码、退出、错误页进入未登录循环跳转。
  - 必须区分页请求和 Ajax/API 请求的未登录、无权限响应格式。
- 任务目的: 满足 PRD 中 `/icp/*`、`/beian/*`、`/home/{module}/rbac/*` 后台页面统一鉴权目标。
- 实现入口: modules/icp/controllers/DefaultController.php:7, modules/home/controllers/rbac/BaseController.php:31
- 期望行为: 后台控制器先校验登录态，再校验当前应用访问权，最后校验 RBAC action 权限；ICP 和 Beian 默认首页都继承或调用统一保护逻辑。
- 范围边界:
  - 必须: 页面未登录 302 到 `/home/user/login?redirect=<当前路径>`，Ajax 未登录返回 `UNAUTHENTICATED` JSON。
  - 不能: 不能在每个业务控制器重复解析 Cookie 或重复查询员工身份。
  - 不做: 不重写 RBAC 管理页面的业务 CRUD。
- 验收标准:
  1. `php -l common/components/StaffBaseController.php && php -l modules/icp/controllers/BaseController.php && php -l modules/home/controllers/rbac/BaseController.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "extends BaseController\\|extends StaffBaseController" modules/icp/controllers/DefaultController.php modules/beian/controllers/DefaultController.php modules/home/controllers/rbac/BaseController.php` -> 能命中接入关系
  3. `grep -n "UNAUTHENTICATED\\|PERMISSION_DENIED\\|/home/user/login" common/components/StaffBaseController.php` -> 均能命中

## task-06 · 改造 RBAC 多应用权限查询与路由规范化
- 状态: done
- 依赖: task-02, task-05
- 文件范围:
  - common/services/rbac/RbacService.php
  - common/helpers/rbac/RouteContextHelper.php
  - common/models/rbac/StaffRole.php
  - common/models/rbac/Role.php
  - common/models/rbac/Action.php
- 关键约束:
  - 不能继续在登录后的权限查询中固定使用 `RbacDefaults::DEFAULT_APP_ID`。
  - 必须兼容现有未传 app_id 的 RBAC 管理功能默认行为。
- 任务目的: 满足 PRD 中菜单和路由权限基于当前员工、当前应用、角色权限校验目标。
- 实现入口: common/services/rbac/RbacService.php:16, common/services/rbac/RbacService.php:143, common/helpers/rbac/RouteContextHelper.php:68
- 期望行为: RBAC 服务支持按 `$staffId`、`$appId`、`$merchantId` 获取角色和权限，并能把 `/home/{module}/rbac/*` 映射为内部权限资源 `/home/rbac/*`。
- 范围边界:
  - 必须: 增加 `getRoleIdsByStaffId($staffId, $appId, $merchantId)`、`getActionsByRoleIds($roleIds, $appId, $merchantId)`、`canAccess($identity, $route, $appId)`。
  - 不能: 不能让 ICP 员工读取其他应用角色或权限。
  - 不做: 不改动 RBAC 数据表结构和迁移文件。
- 验收标准:
  1. `php -l common/services/rbac/RbacService.php && php -l common/helpers/rbac/RouteContextHelper.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function canAccess\\|function getRoleIdsByStaffId\\|normalizePermissionRoute" common/services/rbac/RbacService.php` -> 均能命中
  3. `grep -n "DEFAULT_APP_ID" common/services/rbac/RbacService.php` -> 仅保留向后兼容默认参数或默认值引用

## task-07 · 实现登录页控制器、视图与前端交互
- 状态: done
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/UserController.php (新建)
  - modules/home/views/user/login.php (新建)
  - assets/LoginAsset.php (新建)
  - web/js/auth/login.js (新建)
  - web/css/auth/login.css (新建)
- 关键约束:
  - 不能保留 `docs/buddy/login-v2.html` 中的固定账号、固定密码、`window._captchaCode` 或前端验证码答案校验。
  - 必须保留原型的账号、密码显隐、验证码刷新、记住我、错误提示和微信扫码占位入口。
- 任务目的: 满足 PRD 中登录页视觉和 AJAX 登录交互目标。
- 实现入口: docs/buddy/login-v2.html:572, docs/buddy/login-v2.html:685, docs/buddy/login-v2.html:721
- 期望行为: GET `/home/user/login` 渲染独立登录页，GET `/home/user/captcha` 输出后端验证码，POST `/home/user/login` 返回统一 JSON 并按后端 `redirect_url` 跳转，退出入口清理 Cookie 后回登录页。
- 范围边界:
  - 必须: 登录失败时按错误码展示提示，验证码相关失败后清空验证码输入并刷新图片。
  - 不能: 不能加载后台 AdminLTE 资源污染登录页样式。
  - 不做: 不接入真实微信扫码认证链路。
- 验收标准:
  1. `php -l modules/home/controllers/UserController.php && php -l modules/home/views/user/login.php && php -l assets/LoginAsset.php` -> 均输出 `No syntax errors detected`
  2. `grep -RInE "window\\._captchaCode|admin123|user !== 'admin'|captchaVal !==" modules/home/views/user/login.php web/js/auth/login.js` -> 无输出
  3. `grep -n "fetch\\|/home/user/login\\|/home/user/captcha\\|refreshCaptcha" web/js/auth/login.js` -> 均能命中

## task-08 · 实现应用选择、切换和无权限页面
- 状态: done
- 依赖: task-04, task-05
- 文件范围:
  - modules/home/controllers/DefaultController.php
  - modules/home/views/default/application.php (新建)
  - modules/home/views/default/forbidden.php (新建)
  - views/site/_app-card.php
  - common/services/auth/ApplicationAccessService.php
- 关键约束:
  - 不能只根据 `visibleApps` 或前端提交结果展示、切换应用。
  - 必须在应用切换提交时再次校验当前员工是否拥有目标 app 权限。
- 任务目的: 满足 PRD 中单应用直达、多应用选择、无应用禁止访问和无权限页面目标。
- 实现入口: modules/home/controllers/DefaultController.php:10, views/site/_app-card.php:10
- 期望行为: `/home/default/application` 只展示当前员工可访问应用；可访问应用为 1 时可直达应用首页；`/home/default/switch-application` 返回 JSON redirect；无权限页不暴露内部权限表细节。
- 范围边界:
  - 必须: 应用卡片数据来自 `ApplicationAccessService`，并包含 label、homeUrl、brand。
  - 不能: 不能渲染无权限应用卡片，也不能信任浏览器传入的 app_id。
  - 不做: 不新增应用授权表或修改菜单配置结构。
- 验收标准:
  1. `php -l modules/home/controllers/DefaultController.php && php -l modules/home/views/default/application.php && php -l modules/home/views/default/forbidden.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "actionApplication\\|actionSwitchApplication\\|actionForbidden" modules/home/controllers/DefaultController.php` -> 均能命中
  3. `grep -n "ApplicationAccessService\\|available_apps" modules/home/controllers/DefaultController.php modules/home/views/default/application.php` -> 能命中授权应用来源

## task-09 · 后台布局读取当前员工并按权限过滤菜单
- 状态: done
- 依赖: task-05, task-06
- 文件范围:
  - views/layouts/module-admin.php
  - views/layouts/module-admin/_navbar.php
  - views/layouts/module-admin/_sidebar.php
  - common/services/rbac/ModuleMenuResolver.php
  - common/services/auth/StaffIdentity.php
- 关键约束:
  - 不能再把“未登录用户”当作受保护页面的有效身份兜底。
  - 必须保留 placeholder 菜单的展示规则，但真实可点击项要经过权限判断。
- 任务目的: 满足 PRD 中右上角当前员工信息、退出入口和后台菜单权限过滤目标。
- 实现入口: views/layouts/module-admin/_navbar.php:26, views/layouts/module-admin/_sidebar.php:98, common/services/rbac/ModuleMenuResolver.php:221
- 期望行为: 导航栏从 `Yii::$app->staffAuth->identity` 读取昵称或登录名；退出入口指向 `/home/user/logout`；侧边栏过滤当前员工无权访问的真实菜单项，active 判断继续使用规范化路径。
- 范围边界:
  - 必须: 菜单权限过滤使用 RBAC 规范化 action url，不直接用浏览器 URL 做权限资源。
  - 不能: 不能在 layout 中重复解析认证 Cookie 或重复查询员工。
  - 不做: 不补齐 placeholder 路由对应的业务控制器。
- 验收标准:
  1. `php -l views/layouts/module-admin.php && php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "staffAuth\\|displayName\\|/home/user/logout" views/layouts/module-admin/_navbar.php` -> 均能命中
  3. `grep -n "canAccess\\|filter\\|placeholder" views/layouts/module-admin/_sidebar.php common/services/rbac/ModuleMenuResolver.php` -> 能命中权限过滤和 placeholder 处理

## task-10 · 增加认证静态检查与 smoke 测试
- 状态: done
- 依赖: task-07, task-08, task-09
- 文件范围:
  - scripts/check-auth.sh (新建)
  - tests/auth/AuthServiceSmoke.php (新建)
  - tests/auth/LoginStaticCheck.php (新建)
  - tests/auth/GlobalLoginGuardStaticCheck.php (新建)
  - tests/auth/ApplicationAccessSmoke.php (新建)
  - tests/auth/RbacPermissionSmoke.php (新建)
- 关键约束:
  - 不能让测试依赖真实线上数据库、真实 Cookie 盐或外部网络。
  - 必须能机械检查登录页和 JS 中没有固定账号、固定密码或前端验证码答案。
  - 必须能机械检查全局登录限制已经注册，且公开入口 allow list 不包含 forbidden。
- 任务目的: 满足设计中认证 service、登录页静态检查、PHP 语法检查和权限分支 smoke 测试目标。
- 实现入口: tests/rbac/ModuleAdminContextResolverSmoke.php:1, scripts/check-rbac.sh:1
- 期望行为: 认证相关新文件可被脚本统一语法检查；静态检查能阻止原型假校验和匿名访问回归；smoke 测试覆盖 token 失效、验证码一次性、密码 hash 兼容、应用数量分支和 RBAC route 规范化。
- 范围边界:
  - 必须: 检查命令可在本地开发环境直接运行并输出明确失败原因。
  - 不能: 不能在测试中打印明文密码、完整 token 或验证码答案。
  - 不做: 不建设完整浏览器端 E2E 自动化。
- 验收标准:
  1. `bash scripts/check-auth.sh` -> 退出码为 0
  2. `php tests/auth/LoginStaticCheck.php && php tests/auth/GlobalLoginGuardStaticCheck.php` -> 退出码为 0，且固定账号/前端验证码答案、全局登录限制检查通过
  3. `php tests/auth/AuthServiceSmoke.php && php tests/auth/ApplicationAccessSmoke.php && php tests/auth/RbacPermissionSmoke.php` -> 三个 smoke 测试退出码均为 0
