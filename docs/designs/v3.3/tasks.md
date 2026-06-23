# Tasks - v3.3

## task-01 · 收敛 Company 单应用基础配置
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - common/services/AppService.php
  - common/services/rbac/RbacDefaults.php
- 关键约束:
  - 不能改变 app_id=1 或 RBAC 表结构。
  - 必须保留 auth Cookie、captcha Cookie、application Cookie 的现有名称。
- 任务目的: 对应 PRD 的 Company 单应用配置目标，把默认应用语义从 ICP/ISP 收敛为 Company。
- 实现入口: config/params.php:4; common/services/AppService.php:9; common/services/rbac/RbacDefaults.php:11
- 期望行为: 系统默认应用清单只暴露 app_id=1 的 Company，Company 的 module、label、brand、homeUrl 均为 Company 语义，RBAC 默认应用范围仍是 app_id=1。
- 范围边界:
  - 必须: `systemName`、`visibleApps`、`applications`、`AppService::applications()` 默认值统一为 Company。
  - 不能: 不能改认证 Cookie 名称或新增数据库迁移。
  - 不做: 不处理 URL 规则和模块 Controller 删除。
- 验收标准:
  1. `php -r '$apps=(require "config/params.php")["applications"]; exit(count($apps)===1 && ($apps[1]["module"]??"")==="company" ? 0 : 1);'` → 退出码 0
  2. `grep -n "DEFAULT_APP_ID = 1" common/services/rbac/RbacDefaults.php` → 命中 1 行
  3. `php -r 'require "vendor/autoload.php"; require "vendor/yiisoft/yii2/Yii.php"; $apps=app\common\services\AppService::applications(); exit(array_keys($apps)===[1] && $apps[1]["homeUrl"]==="/company" ? 0 : 1);'` → 退出码 0

## task-02 · 注册 Company 模块并移除旧运行路由
- 状态: pending
- 依赖: task-01
- 文件范围:
  - config/web.php
  - config/web-router.php
  - tests/auth/GlobalLoginGuardStaticCheck.php
  - tests/auth/LoginStaticCheck.php
  - tests/auth/WechatOpenLoginStaticCheck.php
- 关键约束:
  - 不能保留 ICP、ISP、API、上传 token、信安插件或信安 API 的 URL 规则。
  - 必须保留登录、验证码、微信登录、个人资料、退出、错误页、无权限页和 `home/<module_name>/rbac/...` 规则。
- 任务目的: 对应 PRD 的非 RBAC 运行入口删除目标，保证旧 URL 不再命中旧 Controller。
- 实现入口: config/web.php:69; config/web-router.php:39; config/web-router.php:92
- 期望行为: Web 应用只注册 `home` 和 `company` 模块；路由只保留认证、Company 默认页和 Company 上下文 RBAC，旧 ICP/ISP/API/public JSON 路由从配置与静态测试预期中消失。
- 范围边界:
  - 必须: 新增 `/company`、`/company/default/index` 到 `company/default/index` 的规则。
  - 不能: 不能把旧 API 改成重定向到 Company。
  - 不做: 不删除旧模块文件，删除由后续 task 处理。
- 验收标准:
  1. `php -r '$c=require "config/web.php"; exit(isset($c["modules"]["company"]) && !isset($c["modules"]["icp"],$c["modules"]["isp"],$c["modules"]["api"]) ? 0 : 1);'` → 退出码 0
  2. `php -r '$r=require "config/web-router.php"; $rules=$r["components"]["urlManager"]["rules"]; exit(isset($rules["company"]) && !preg_grep("/^(icp|isp|api|home\\/icp)/", array_keys($rules)) ? 0 : 1);'` → 退出码 0
  3. `php tests/auth/GlobalLoginGuardStaticCheck.php && php tests/auth/LoginStaticCheck.php && php tests/auth/WechatOpenLoginStaticCheck.php` → 全部通过

## task-03 · 新建 Company 默认入口模块
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/company/Module.php (新建)
  - modules/company/controllers/DefaultController.php (新建)
  - modules/company/views/default/index.php (新建)
  - common/components/StaffBaseController.php
  - common/services/rbac/ModuleAdminContextResolver.php
- 关键约束:
  - 不能绕过 `StaffBaseController::beforeAction()` 的登录态和应用授权校验。
  - 必须保证 Company 默认页不展示 ICP/ISP/信安/工具/日志业务数据。
- 任务目的: 对应 PRD 的 Company 默认入口页目标，为单应用登录落点提供可渲染页面。
- 实现入口: 新建; StaffBaseController::beforeAction (common/components/StaffBaseController.php:20); ModuleAdminContextResolver::resolve (common/services/rbac/ModuleAdminContextResolver.php:18)
- 期望行为: `/company` 和 `/company/default/index` 在登录且授权 Company 后渲染轻量占位页，页面使用 module-admin 布局和 Company 上下文，未授权用户不能直接访问。
- 范围边界:
  - 必须: `DefaultController` 继承 `StaffBaseController`，如豁免 action 权限只能覆盖 Company 默认页。
  - 不能: 不能复制 ICP Controller、View 或业务数据查询逻辑。
  - 不做: 不新增仪表盘、统计图或业务快捷入口。
- 验收标准:
  1. `test -f modules/company/Module.php && test -f modules/company/controllers/DefaultController.php && test -f modules/company/views/default/index.php` → 退出码 0
  2. `grep -n "extends StaffBaseController" modules/company/controllers/DefaultController.php` → 命中 1 行
  3. `php -l modules/company/Module.php && php -l modules/company/controllers/DefaultController.php && php -l modules/company/views/default/index.php` → 无语法错误

## task-04 · 将后台菜单收敛为 Company RBAC
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - common/services/menu/AppMenuService.php
  - common/services/rbac/ModuleMenuResolver.php
  - common/services/rbac/ModuleAdminContextResolver.php
- 关键约束:
  - 不能继续引用 `app\assets\IcpAsset`。
  - 必须只保留部门管理、员工管理、岗位管理、权限管理、岗位授权五个 RBAC 菜单项。
- 任务目的: 对应 PRD 的 RBAC 管理能力保留在 Company 上下文目标，同时删除非 RBAC 菜单入口。
- 实现入口: AppMenuService::config (common/services/menu/AppMenuService.php:13); ModuleMenuResolver::resolveGroup (common/services/rbac/ModuleMenuResolver.php:118); ModuleAdminContextResolver::resolve (common/services/rbac/ModuleAdminContextResolver.php:18)
- 期望行为: `AppMenuService::modules()` 只包含 `company`，Company 使用 `ModuleAdminAsset` 和 module-admin 布局，菜单只挂载 RBAC group 并通过 `ModuleMenuResolver` 注入 `module_name=company`。
- 范围边界:
  - 必须: Company brand、shortLabel、url、footer、bodyClass、defaultRoute 全部为 Company 语义。
  - 不能: 不能保留仪表盘、工具集合、信安漏覆盖、日志、企微管理或占位业务菜单。
  - 不做: 不改变 RBAC group 内五项管理菜单的权限路由表达。
- 验收标准:
  1. `grep -n "IcpAsset" common/services/menu/AppMenuService.php` → 无匹配
  2. `php -r 'require "vendor/autoload.php"; require "vendor/yiisoft/yii2/Yii.php"; new yii\web\Application(["id"=>"t","basePath"=>__DIR__,"components"=>["request"=>["cookieValidationKey"=>"k"]],"modules"=>["company"=>["class"=>"app\\\\modules\\\\company\\\\Module"]]]); $m=app\common\services\menu\AppMenuService::modules(); exit(array_keys($m)===["company"] ? 0 : 1);'` → 退出码 0
  3. `php tests/menu/AppMenuServiceSmoke.php && php tests/rbac/ModuleMenuResolverSmoke.php` → 全部通过

## task-05 · 更新单应用布局与展示文案
- 状态: pending
- 依赖: task-03, task-04
- 文件范围:
  - views/layouts/module-admin/_navbar.php
  - views/layouts/module-admin/_sidebar.php
  - views/layouts/module-admin/_footer.php
  - modules/home/views/default/application.php
  - modules/home/views/user/login.php
- 关键约束:
  - 不能在单应用时展示“切换应用”入口或引导回多应用选择体验。
  - 必须让空 RBAC 菜单权限下的侧边栏稳定渲染，不展示旧业务入口。
- 任务目的: 对应 PRD 的前端行为要求，保证 Company 上下文品牌、导航和兜底页面不残留 ICP/ISP 示例。
- 实现入口: views/layouts/module-admin/_navbar.php:144; views/layouts/module-admin/_sidebar.php:47; views/layouts/module-admin/_footer.php:13; modules/home/views/default/application.php:27; modules/home/views/user/login.php:16
- 期望行为: Company 布局展示 Company 品牌和当前模块名称，单应用账号不显示应用切换，多应用兜底页去除 ICP/ISP 示例文案，登录页标题读取系统名或 Company 语义。
- 范围边界:
  - 必须: 保持用户菜单、个人资料、退出入口可用。
  - 不能: 不能在视图里新增 ICP/ISP 特判。
  - 不做: 不重写登录表单、验证码或微信扫码交互。
- 验收标准:
  1. `grep -RniE "ICP|ISP|工信|接入商" views/layouts/module-admin modules/home/views/default/application.php modules/home/views/user/login.php` → 无非历史示例匹配
  2. `grep -n "showApplicationSwitch.*> 1" views/layouts/module-admin/_navbar.php` → 命中 1 行
  3. `php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php && php -l views/layouts/module-admin/_footer.php && php -l modules/home/views/default/application.php && php -l modules/home/views/user/login.php` → 无语法错误

## task-06 · 更新登录与应用授权 smoke 测试
- 状态: pending
- 依赖: task-01, task-02, task-03
- 文件范围:
  - common/services/auth/ApplicationAccessService.php
  - common/services/auth/StaffAuthService.php
  - modules/home/controllers/DefaultController.php
  - tests/auth/ApplicationAccessSmoke.php
  - tests/auth/AuthServiceSmoke.php
- 关键约束:
  - 不能重做账号密码、验证码、Cookie token、微信登录或员工身份解析。
  - 必须保留 `actionApplication()` 单应用自动跳转与无可用应用 403 行为。
- 任务目的: 对应 PRD 的员工登录后直达 Company 目标，验证单应用下不再进入应用选择态。
- 实现入口: ApplicationAccessService::getAvailableApps (common/services/auth/ApplicationAccessService.php:13); StaffAuthService::loginResolvedStaff (common/services/auth/StaffAuthService.php:76); DefaultController::actionApplication (modules/home/controllers/DefaultController.php:33)
- 期望行为: 授权 app_id=1 的员工登录后得到 Company `available_apps`、Company application Cookie 和 `/company` redirect_url；未授权 app_id=1 的员工仍得到空可用应用并走 403。
- 范围边界:
  - 必须: 测试覆盖 `NEED_APP_SELECT` 只在测试注入多个应用时出现。
  - 不能: 不能为旧 ICP/ISP 授权员工做兼容跳转。
  - 不做: 不改 RBAC 权限数据模型。
- 验收标准:
  1. `php tests/auth/ApplicationAccessSmoke.php` → 输出 `ApplicationAccessSmoke passed` 或同等通过信息
  2. `php tests/auth/AuthServiceSmoke.php` → 输出 `AuthServiceSmoke passed` 或同等通过信息
  3. `grep -RniE "'module' => 'icp'|'homeUrl' => '/icp'|NEED_APP_SELECT.*默认" tests/auth/ApplicationAccessSmoke.php tests/auth/AuthServiceSmoke.php` → 无匹配

## task-07 · 更新 Company 上下文 RBAC 测试
- 状态: pending
- 依赖: task-02, task-04
- 文件范围:
  - tests/auth/RbacPermissionSmoke.php
  - tests/auth/SuperAdminPermissionSmoke.php
  - tests/rbac/RouteContextHelperSmoke.php
  - tests/rbac/ModuleAdminContextResolverSmoke.php
  - tests/rbac/ModuleAdminLayoutSmoke.php
- 关键约束:
  - 不能改变 `home/rbac/...` 的权限归一化结果。
  - 必须把上下文路径从 `home/icp/rbac/...`、`home/isp/rbac/...` 改为 `home/company/rbac/...`。
- 任务目的: 对应 PRD 的 RBAC 管理能力保留在 Company 上下文目标，验证历史 RBAC 权限点不因模块名变化失效。
- 实现入口: RouteContextHelper::normalizePermissionRoute (common/helpers/rbac/RouteContextHelper.php:108); StaffBaseController::normalizeRbacPermissionRoute (common/components/StaffBaseController.php:142)
- 期望行为: Company 上下文 RBAC URL 归一为 legacy internal `home/rbac/...` 权限标识，超级管理员仍只在当前 app_id=1 范围内绕过 action 权限。
- 范围边界:
  - 必须: 保留 legacy internal RBAC path 404 或不支持上下文的断言。
  - 不能: 不能把 ICP/ISP 作为有效模块上下文保留在测试里。
  - 不做: 不新增 RBAC 控制器或表单功能。
- 验收标准:
  1. `php tests/auth/RbacPermissionSmoke.php && php tests/auth/SuperAdminPermissionSmoke.php` → 全部通过
  2. `php tests/rbac/RouteContextHelperSmoke.php && php tests/rbac/ModuleAdminContextResolverSmoke.php && php tests/rbac/ModuleAdminLayoutSmoke.php` → 全部通过
  3. `grep -RniE "home/(icp|isp)/rbac|module' => '(icp|isp)'|/icp|/isp" tests/auth/RbacPermissionSmoke.php tests/auth/SuperAdminPermissionSmoke.php tests/rbac/RouteContextHelperSmoke.php tests/rbac/ModuleAdminContextResolverSmoke.php tests/rbac/ModuleAdminLayoutSmoke.php` → 无匹配

## task-08 · 更新菜单解析 smoke 测试
- 状态: pending
- 依赖: task-04
- 文件范围:
  - tests/menu/AppMenuServiceSmoke.php
  - tests/rbac/ModuleMenuResolverSmoke.php
  - common/services/menu/AppMenuService.php
  - common/services/rbac/ModuleMenuResolver.php
- 关键约束:
  - 不能继续断言 ICP/ISP、工具集合、备案查询、IP 查询或日志菜单存在。
  - 必须断言 Company 只含 RBAC 管理菜单、RBAC active state 和权限过滤。
- 任务目的: 对应 PRD 的侧边栏只展示 RBAC 管理菜单目标。
- 实现入口: tests/menu/AppMenuServiceSmoke.php:124; tests/rbac/ModuleMenuResolverSmoke.php:61; ModuleMenuResolver::filter (common/services/rbac/ModuleMenuResolver.php:41)
- 期望行为: 菜单测试验证默认模块只有 `company`，Company RBAC group 展开后五项管理菜单 URL 指向 `/home/company/rbac/...`，普通员工无权限时菜单可为空且不出现旧业务菜单。
- 范围边界:
  - 必须: 保留 AppService::setApplicationsForTest() 多应用覆盖测试能力。
  - 不能: 不能为了测试保留默认 ICP/ISP 模块配置。
  - 不做: 不测试已删除旧业务页面的具体 HTML。
- 验收标准:
  1. `php tests/menu/AppMenuServiceSmoke.php` → 输出 `AppMenuService smoke passed.`
  2. `php tests/rbac/ModuleMenuResolverSmoke.php` → 输出 `ModuleMenuResolver smoke passed.`
  3. `grep -RniE "备案查询|IP 查询|信安漏覆盖|访问日志|错误日志|modules\\['icp'\\]|modules\\['isp'\\]" tests/menu/AppMenuServiceSmoke.php tests/rbac/ModuleMenuResolverSmoke.php` → 无匹配

## task-09 · 删除 ICP 模块 Controller 与 MenuHelper
- 状态: pending
- 依赖: task-02, task-04
- 文件范围:
  - modules/icp/Module.php
  - modules/icp/controllers/BaseController.php
  - modules/icp/controllers/DefaultController.php
  - modules/icp/controllers/ToolController.php
  - modules/icp/components/MenuHelper.php
- 关键约束:
  - 不能留下可运行的 ICP Module 或 ICP Controller 类。
  - 必须先保证 `config/web.php` 不再注册 `icp` 模块。
- 任务目的: 对应 PRD 的删除 ICP 非 RBAC 运行代码目标。
- 实现入口: modules/icp/Module.php:7; modules/icp/controllers/DefaultController.php:5; modules/icp/controllers/ToolController.php:5; modules/icp/components/MenuHelper.php:8
- 期望行为: ICP 模块壳、默认页、工具查询 Controller 和 ICP 专属菜单 helper 被删除，代码库不再能通过模块注册加载 ICP 后台页面。
- 范围边界:
  - 必须: 删除文件后同步清理命名空间引用。
  - 不能: 不能把 ICP Controller 改名迁移到 Company。
  - 不做: 不删除信安 Controller、API Controller 或视图文件。
- 验收标准:
  1. `test ! -e modules/icp/Module.php && test ! -e modules/icp/controllers/BaseController.php && test ! -e modules/icp/controllers/DefaultController.php && test ! -e modules/icp/controllers/ToolController.php && test ! -e modules/icp/components/MenuHelper.php` → 退出码 0
  2. `rg -n "app\\\\modules\\\\icp|modules/icp|MenuHelper|IcpBeianQueryService" config common modules tests --glob '!docs/**'` → 无匹配

## task-10 · 删除 ICP 信安、上传和 API Controller
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php
  - modules/home/controllers/icp/UploadController.php
  - modules/api/Module.php
  - modules/api/controllers/DefaultController.php
  - modules/api/controllers/InfosecController.php
- 关键约束:
  - 不能保留信安 API、插件回调或上传 token 的可运行 Controller。
  - 必须让旧 API/上传 URL 走登录守卫或 Yii 404/统一错误页。
- 任务目的: 对应 PRD 的公开 API、插件回调、上传 token 删除目标。
- 实现入口: modules/icp/controllers/InfosecDnsController.php:19; modules/home/controllers/icp/UploadController.php:11; modules/api/controllers/InfosecController.php:14; modules/api/Module.php:7
- 期望行为: 信安漏覆盖后台 Controller、home/icp 上传 token Controller 和 api 模块 Controller 全部删除，不再有 route 能命中这些实现。
- 范围边界:
  - 必须: 删除后清理 `QiniuUploadTokenService`、`InfosecDns*Service`、`ChromePlugService` 的直接 Controller 引用。
  - 不能: 不能用空 Controller 或兼容 Controller 占位。
  - 不做: 不删除相关 Service/Model 文件。
- 验收标准:
  1. `test ! -e modules/icp/controllers/InfosecDnsController.php && test ! -e modules/home/controllers/icp/UploadController.php && test ! -e modules/api/Module.php && test ! -e modules/api/controllers/DefaultController.php && test ! -e modules/api/controllers/InfosecController.php` → 退出码 0
  2. `rg -n "InfosecDnsController|UploadController|app\\\\modules\\\\api|api/infosec|home/icp/upload/token|plugin-task|plugin-result" config modules common tests --glob '!docs/**'` → 无匹配

## task-11 · 删除 ICP 业务页面视图
- 状态: pending
- 依赖: task-09, task-10
- 文件范围:
  - modules/icp/views/default/index.php
  - modules/icp/views/tool/icp-query.php
  - modules/icp/views/tool/ip-query.php
  - modules/icp/views/infosec-dns/index.php
  - modules/icp/views/infosec-dns/verify-iframe.php
- 关键约束:
  - 不能保留旧业务页面作为不可达但可复用的模板。
  - 必须删除 ICP 仪表盘、备案查询、IP 查询、信安漏覆盖视图。
- 任务目的: 对应 PRD 的非 RBAC 后台页面删除目标。
- 实现入口: modules/icp/views/default/index.php:1; modules/icp/views/tool/icp-query.php:1; modules/icp/views/tool/ip-query.php:1; modules/icp/views/infosec-dns/index.php:4
- 期望行为: 旧 ICP 业务页面视图文件不存在，后续扫描不再出现对应页面模板和信安模型渲染引用。
- 范围边界:
  - 必须: 删除视图后清理任何 render 调用或资源注册引用。
  - 不能: 不能把这些视图移动到 Company。
  - 不做: 不删除布局 partial 和日志视图。
- 验收标准:
  1. `test ! -e modules/icp/views/default/index.php && test ! -e modules/icp/views/tool/icp-query.php && test ! -e modules/icp/views/tool/ip-query.php && test ! -e modules/icp/views/infosec-dns/index.php && test ! -e modules/icp/views/infosec-dns/verify-iframe.php` → 退出码 0
  2. `rg -n "icp-query|ip-query|infosec-dns|verify-iframe|InfosecDns" modules/icp modules/company views common --glob '!docs/**'` → 无匹配

## task-12 · 删除 ICP 专属布局 partial
- 状态: pending
- 依赖: task-05, task-09
- 文件范围:
  - modules/icp/views/layouts/_breadcrumbs.php
  - modules/icp/views/layouts/_navbar.php
  - modules/icp/views/layouts/_footer.php
  - modules/icp/views/layouts/_sidebar.php
- 关键约束:
  - 不能保留 ICP 专属布局作为 Company 布局 fallback。
  - 必须使用 `views/layouts/module-admin/*` 作为唯一后台布局 partial 来源。
- 任务目的: 对应 PRD 的品牌和布局收敛目标，移除 ICP 专属 UI 外壳。
- 实现入口: modules/icp/views/layouts/_navbar.php:1; modules/icp/views/layouts/_sidebar.php:1; views/layouts/module-admin.php:58
- 期望行为: ICP 专属布局 partial 文件不存在，Company 和 RBAC 页面只通过通用 module-admin 布局渲染。
- 范围边界:
  - 必须: 删除后确认没有 `modules/icp/views/layouts` 引用。
  - 不能: 不能复制 ICP partial 到 Company。
  - 不做: 不改变通用 module-admin 布局结构。
- 验收标准:
  1. `test ! -e modules/icp/views/layouts/_breadcrumbs.php && test ! -e modules/icp/views/layouts/_navbar.php && test ! -e modules/icp/views/layouts/_footer.php && test ! -e modules/icp/views/layouts/_sidebar.php` → 退出码 0
  2. `rg -n "modules/icp/views/layouts|icp/views/layouts|render\\('layouts/_" modules views common --glob '!docs/**'` → 无匹配

## task-13 · 删除日志 UI 与 ISP/API 占位视图
- 状态: pending
- 依赖: task-02, task-04
- 文件范围:
  - modules/icp/views/system/access-log.php
  - modules/icp/views/system/error-log.php
  - modules/isp/Module.php
  - modules/isp/controllers/DefaultController.php
  - modules/isp/views/default/index.php
- 关键约束:
  - 不能删除 `AppLogService`、`AppAccessLog`、`AppErrLogs` 写入链路。
  - 必须删除访问日志和错误日志的后台查询 UI 入口。
- 任务目的: 对应 PRD 的删除 ISP 和日志 UI、保留日志写入链路目标。
- 实现入口: modules/icp/views/system/access-log.php:3; modules/icp/views/system/error-log.php:3; modules/isp/Module.php:7; modules/isp/controllers/DefaultController.php:7
- 期望行为: 日志管理页面和 ISP 模块文件不存在，Company 侧边栏不提供日志查询或 ISP 入口，但访问日志/错误日志写入模型仍可被基础设施调用。
- 范围边界:
  - 必须: 保留 `common/services/applog/AppLogService.php` 和 `common/models/applog/*`。
  - 不能: 不能把日志 UI 挂到 Company 隐藏菜单。
  - 不做: 不 DROP 日志表或迁移。
- 验收标准:
  1. `test ! -e modules/icp/views/system/access-log.php && test ! -e modules/icp/views/system/error-log.php && test ! -e modules/isp/Module.php && test ! -e modules/isp/controllers/DefaultController.php && test ! -e modules/isp/views/default/index.php` → 退出码 0
  2. `test -f common/services/applog/AppLogService.php && test -f common/models/applog/AppAccessLog.php && test -f common/models/applog/AppErrLogs.php` → 退出码 0
  3. `rg -n "access-log|error-log|app\\\\modules\\\\isp|/isp|ISP 管理后台" config common modules views tests --glob '!docs/**'` → 无匹配

## task-14 · 删除 ICP 专属前端资源
- 状态: pending
- 依赖: task-04, task-11
- 文件范围:
  - assets/IcpAsset.php
  - web/css/icp/admin.css
  - web/js/icp/infosec-dns/index.js
  - web/js/icp/tools/icp-query.js
  - web/js/icp/tools/ip-query.js
- 关键约束:
  - 不能继续从任何菜单、视图或布局注册 `IcpAsset`。
  - 必须保留通用 `ModuleAdminAsset` 和认证/RBAC JS/CSS。
- 任务目的: 对应 PRD 的删除非 RBAC 页面 JS/CSS 和 ICP 专属 Asset 目标。
- 实现入口: assets/IcpAsset.php:7; common/services/menu/AppMenuService.php:5; modules/icp/views/system/access-log.php:18
- 期望行为: ICP AssetBundle、ICP CSS、ICP 工具和信安页面 JS 均不存在，Company 后台只加载通用 module-admin 资源与 RBAC/认证资源。
- 范围边界:
  - 必须: 删除后全局扫描 `IcpAsset` 和 `web/js/icp` 引用。
  - 不能: 不能把 ICP CSS 类名迁入 Company 默认页。
  - 不做: 不删除 `assets/ModuleAdminAsset.php`、`web/css/module-admin.css`、`web/js/rbac/*`。
- 验收标准:
  1. `test ! -e assets/IcpAsset.php && test ! -e web/css/icp/admin.css && test ! -e web/js/icp/infosec-dns/index.js && test ! -e web/js/icp/tools/icp-query.js && test ! -e web/js/icp/tools/ip-query.js` → 退出码 0
  2. `rg -n "IcpAsset|css/icp|js/icp|icp-access-log|icp-query|ip-query" assets common modules views web tests --glob '!docs/**'` → 无匹配

## task-15 · 删除 ICP 查询、上传、插件和日志查询服务
- 状态: pending
- 依赖: task-10, task-13, task-14
- 文件范围:
  - common/services/icp/IcpBeianQueryService.php
  - common/services/icp/WccOpenApiClient.php
  - common/services/upload/QiniuUploadTokenService.php
  - common/services/plugin/ChromePlugService.php
  - common/services/applog/AppLogQueryService.php
- 关键约束:
  - 不能删除 `common/services/applog/AppLogService.php`。
  - 必须先删除调用这些服务的 Controller 和视图。
- 任务目的: 对应 PRD 的删除备案查询、开放 API 客户端、上传 token、插件回调和日志 UI 查询服务目标。
- 实现入口: modules/icp/controllers/ToolController.php:5; modules/home/controllers/icp/UploadController.php:5; common/services/plugin/ChromePlugService.php:10; common/services/applog/AppLogQueryService.php:9
- 期望行为: 旧 ICP 查询、上传 token、Chrome 插件任务/结果和日志 UI 查询服务不存在，基础日志写入服务继续存在。
- 范围边界:
  - 必须: 删除后清理所有 `use`、`new`、class_exists 和测试引用。
  - 不能: 不能用空服务类占位以满足旧测试。
  - 不做: 不删除信安模型和信安服务。
- 验收标准:
  1. `test ! -e common/services/icp/IcpBeianQueryService.php && test ! -e common/services/icp/WccOpenApiClient.php && test ! -e common/services/upload/QiniuUploadTokenService.php && test ! -e common/services/plugin/ChromePlugService.php && test ! -e common/services/applog/AppLogQueryService.php` → 退出码 0
  2. `test -f common/services/applog/AppLogService.php` → 退出码 0
  3. `rg -n "IcpBeianQueryService|WccOpenApiClient|QiniuUploadTokenService|ChromePlugService|AppLogQueryService" common modules tests commands --glob '!docs/**'` → 无匹配

## task-16 · 删除信安接收与查询核心服务
- 状态: pending
- 依赖: task-10, task-15
- 文件范围:
  - common/services/infosec/InfosecDnsApiAuthService.php
  - common/services/infosec/InfosecDnsPayloadService.php
  - common/services/infosec/InfosecDnsReceiveService.php
  - common/services/infosec/InfosecDnsQueryService.php
  - common/services/infosec/InfosecDnsAuditHelperService.php
- 关键约束:
  - 不能保留任何信安数据接收、查询、审核 helper 的运行服务。
  - 必须确保旧 API Controller 已删除，避免引用断裂。
- 任务目的: 对应 PRD 的删除信安漏覆盖运行服务目标。
- 实现入口: common/services/infosec/InfosecDnsApiAuthService.php:11; common/services/infosec/InfosecDnsPayloadService.php:8; common/services/infosec/InfosecDnsReceiveService.php:10; common/services/infosec/InfosecDnsQueryService.php:9
- 期望行为: 信安鉴权、payload 归一、接收、查询和审核 helper 服务不存在，Company/RBAC 运行路径不再依赖这些类。
- 范围边界:
  - 必须: 删除后全局扫描类名和命名空间。
  - 不能: 不能把信安服务改名为 Company 服务。
  - 不做: 不删除数据库迁移或历史表。
- 验收标准:
  1. `test ! -e common/services/infosec/InfosecDnsApiAuthService.php && test ! -e common/services/infosec/InfosecDnsPayloadService.php && test ! -e common/services/infosec/InfosecDnsReceiveService.php && test ! -e common/services/infosec/InfosecDnsQueryService.php && test ! -e common/services/infosec/InfosecDnsAuditHelperService.php` → 退出码 0
  2. `rg -n "InfosecDns(ApiAuth|Payload|Receive|Query|AuditHelper)Service" common modules tests commands --glob '!docs/**'` → 无匹配

## task-17 · 删除信安状态、导出、同步、模型和命令
- 状态: pending
- 依赖: task-16
- 文件范围:
  - common/services/infosec/InfosecDnsStatus.php
  - common/services/infosec/InfosecDnsExportService.php
  - common/services/infosec/InfosecDnsResultSyncService.php
  - common/models/infosec/InfosecDns.php
  - commands/InfosecDnsFixtureController.php
- 关键约束:
  - 不能保留信安 ActiveRecord、导出、结果同步或 fixture 命令。
  - 必须保留历史迁移文件，不在本 task DROP 表。
- 任务目的: 对应 PRD 的删除信安模型、导出/同步服务和 fixture 命令目标。
- 实现入口: common/models/infosec/InfosecDns.php:41; common/services/infosec/InfosecDnsStatus.php:5; common/services/infosec/InfosecDnsExportService.php:10; commands/InfosecDnsFixtureController.php:14
- 期望行为: 信安模型和剩余运行服务/命令不存在，`yii infosec-dns-fixture` 类入口不再可用。
- 范围边界:
  - 必须: 删除后清理 command 和 test 引用。
  - 不能: 不能删除 migrations 下已执行迁移。
  - 不做: 不删除 Company/RBAC 或日志模型。
- 验收标准:
  1. `test ! -e common/services/infosec/InfosecDnsStatus.php && test ! -e common/services/infosec/InfosecDnsExportService.php && test ! -e common/services/infosec/InfosecDnsResultSyncService.php && test ! -e common/models/infosec/InfosecDns.php && test ! -e commands/InfosecDnsFixtureController.php` → 退出码 0
  2. `rg -n "InfosecDns|infosec-dns-fixture" common modules commands tests config --glob '!docs/**'` → 无匹配

## task-18 · 删除信安 fixture 和 ISP 业务模型
- 状态: pending
- 依赖: task-17
- 文件范围:
  - common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php
  - common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php
  - common/services/infosec/fixture/InfosecDnsFixtureReportService.php
  - common/models/isp/IspMerchant.php
- 关键约束:
  - 不能保留信安 fixture 数据集、HTTP 客户端、报告服务或 ISP 业务模型。
  - 必须确认没有剩余 API 鉴权或 fixture 命令引用。
- 任务目的: 对应 PRD 的删除信安 fixture 服务和 ISP 业务模型目标。
- 实现入口: common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php:8; common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php:9; common/services/infosec/fixture/InfosecDnsFixtureReportService.php:5; common/models/isp/IspMerchant.php:23
- 期望行为: fixture 服务和 ISP merchant 模型不存在，Company/RBAC 不依赖 ISP 业务命名空间。
- 范围边界:
  - 必须: 删除后扫描 `common\models\isp` 和 `InfosecDnsFixture`。
  - 不能: 不能删除 migrations 下 ISP/信安历史迁移。
  - 不做: 不新建 Company 业务模型。
- 验收标准:
  1. `test ! -e common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php && test ! -e common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php && test ! -e common/services/infosec/fixture/InfosecDnsFixtureReportService.php && test ! -e common/models/isp/IspMerchant.php` → 退出码 0
  2. `rg -n "InfosecDnsFixture|common\\\\models\\\\isp|IspMerchant" common modules tests commands --glob '!docs/**'` → 无匹配

## task-19 · 处理 BackendRequestContextService 去留
- 状态: pending
- 依赖: task-13, task-16
- 文件范围:
  - common/services/backend/BackendRequestContextService.php
  - tests/backend/BackendRequestContextSmoke.php
- 关键约束:
  - 不能删除仍被登录、RBAC、公共错误处理或 Company 默认页引用的基础代码。
  - 必须删除仅服务 ICP/API/信安 UI 的上下文查询能力和对应测试。
- 任务目的: 对应设计中 BackendRequestContextService “如仅被 ICP/API/信安链路使用则删除”的决策点。
- 实现入口: common/services/backend/BackendRequestContextService.php:3; modules/icp/controllers/SystemController.php:6; modules/icp/controllers/InfosecDnsController.php:6; tests/backend/BackendRequestContextSmoke.php:5
- 期望行为: 若全局扫描确认该服务只被已删除旧业务引用，则删除服务和 smoke test；若仍有保留链路引用，则收窄为基础职责并更新测试说明。
- 范围边界:
  - 必须: 先用 `rg -n "BackendRequestContextService"` 确认剩余引用。
  - 不能: 不能因为删除方便而破坏 Company/RBAC 或错误处理依赖。
  - 不做: 不新增新的 backend context 抽象。
- 验收标准:
  1. `rg -n "BackendRequestContextService" common modules tests commands --glob '!docs/**'` → 若删除则无匹配；若保留则只命中 Company/RBAC/公共基础链路和对应测试
  2. `php -l common/services/backend/BackendRequestContextService.php 2>/dev/null || test ! -e common/services/backend/BackendRequestContextService.php` → 退出码 0

## task-20 · 删除非 RBAC 业务 smoke/static 测试
- 状态: pending
- 依赖: task-15, task-17, task-18, task-19
- 文件范围:
  - tests/icp/IcpBeianQueryServiceSmoke.php
  - tests/icp/IcpQueryStaticCheck.php
  - tests/icp/IpQueryStaticCheck.php
  - tests/upload/QiniuUploadTokenServiceSmoke.php
  - tests/plugin/ChromePlugServiceSmoke.php
- 关键约束:
  - 不能保留只覆盖已删除 ICP/上传/插件业务的测试。
  - 必须确保删除测试后 `scripts/check-*` 不再引用这些文件。
- 任务目的: 对应 PRD 的删除非 RBAC smoke/static tests 目标。
- 实现入口: tests/icp/IcpBeianQueryServiceSmoke.php:3; tests/upload/QiniuUploadTokenServiceSmoke.php:3; tests/plugin/ChromePlugServiceSmoke.php:5
- 期望行为: ICP 查询、上传 token 和 Chrome 插件 smoke/static 测试不存在，测试入口不再尝试加载已删除服务。
- 范围边界:
  - 必须: 同步清理脚本或文档中的测试命令引用。
  - 不能: 不能把旧业务测试改成跳过来掩盖删除。
  - 不做: 不删除认证、RBAC、菜单、日志写入测试。
- 验收标准:
  1. `test ! -e tests/icp/IcpBeianQueryServiceSmoke.php && test ! -e tests/icp/IcpQueryStaticCheck.php && test ! -e tests/icp/IpQueryStaticCheck.php && test ! -e tests/upload/QiniuUploadTokenServiceSmoke.php && test ! -e tests/plugin/ChromePlugServiceSmoke.php` → 退出码 0
  2. `rg -n "IcpBeianQuery|IcpQueryStatic|IpQueryStatic|QiniuUploadToken|ChromePlugServiceSmoke" tests scripts README.md --glob '!docs/**'` → 无匹配

## task-21 · 删除信安和日志 UI 测试
- 状态: pending
- 依赖: task-13, task-16, task-17, task-18
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php
  - tests/infosec/InfosecDnsFixtureSmoke.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - tests/applog/AppLogStaticCheck.php
  - tests/applog/AppLogServiceSmoke.php
- 关键约束:
  - 不能删除 `AppLogServiceSmoke.php`，只能改成 Company/RBAC 写入场景。
  - 必须删除只覆盖信安和日志 UI 查询的测试。
- 任务目的: 对应 PRD 的删除信安测试、删除日志 UI 查询测试并保留日志写入链路验证目标。
- 实现入口: tests/infosec/InfosecDnsStaticCheck.php:203; tests/applog/AppLogStaticCheck.php:1; common/services/applog/AppLogService.php:59
- 期望行为: 信安测试和日志 UI static check 不存在，`AppLogServiceSmoke.php` 验证访问 Company/RBAC 和错误场景仍调用日志写入链路。
- 范围边界:
  - 必须: `AppLogServiceSmoke.php` 使用 Company/RBAC route 或公共错误 route。
  - 不能: 不能让日志写入测试依赖已删除的 ICP/system 页面。
  - 不做: 不修改日志表结构或 ActiveRecord 模型。
- 验收标准:
  1. `test ! -e tests/infosec/InfosecDnsPayloadSmoke.php && test ! -e tests/infosec/InfosecDnsFixtureSmoke.php && test ! -e tests/infosec/InfosecDnsStaticCheck.php && test ! -e tests/applog/AppLogStaticCheck.php` → 退出码 0
  2. `php tests/applog/AppLogServiceSmoke.php` → 通过
  3. `rg -n "InfosecDns|AppLogQueryService|icp/system" tests/applog tests/infosec scripts --glob '!docs/**'` → 无匹配

## task-22 · 更新 README 与最终残留扫描
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05, task-06, task-07, task-08, task-09, task-10, task-11, task-12, task-13, task-14, task-15, task-16, task-17, task-18, task-19, task-20, task-21
- 文件范围:
  - README.md
  - scripts/check-auth.sh
  - scripts/check-rbac.sh
- 关键约束:
  - 不能在运行说明里继续承诺 `/icp`、`/isp`、`/api` 或非 RBAC 功能入口。
  - 必须保留 Company 默认入口、登录认证、RBAC smoke test 的运行说明。
- 任务目的: 对应 PRD 的文档更新和品牌文案残留清理目标。
- 实现入口: README.md:75; scripts/check-auth.sh:1; scripts/check-rbac.sh:1
- 期望行为: README 说明当前系统是 Company 单应用后台，默认入口为 `/company`，保留认证/RBAC/日志写入测试命令；检查脚本只运行仍存在的认证、菜单、RBAC、日志写入测试。
- 范围边界:
  - 必须: 文档中删除 ICP/ISP/API 示例入口和旧业务运行说明。
  - 不能: 不能改动历史 `docs/designs/*` 里的旧版本记录。
  - 不做: 不新增部署脚本或数据库迁移说明。
- 验收标准:
  1. `grep -RniE "http://localhost:8080/(icp|isp)|/api/infosec|ICP placeholder|ISP placeholder" README.md scripts --glob '!docs/**'` → 无匹配
  2. `grep -n "/company" README.md` → 至少命中 1 行
  3. `bash scripts/check-auth.sh && bash scripts/check-rbac.sh` → 全部通过
