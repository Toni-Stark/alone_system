# v2.3 设计文档

## 1. 整体方案概述

本版本采用“配置数据内聚到公共服务，既有解析与授权职责保持不变”的迁移方案：新增 `common/services/menu/AppMenuService.php` 作为后台菜单、RBAC 分组、模块后台上下文和应用配置的唯一业务数据读取入口，将当前 `config/admin-menu.php` 的菜单数组迁入服务内部，并让旧兼容入口、菜单解析器、应用访问服务、员工授权和日志页面统一委托该服务。`ModuleMenuResolver` 继续负责菜单分组展开、RBAC route 注入、activeRoutes 展开、URL 生成、当前菜单识别和权限过滤；`ModuleAdminContextResolver` 继续负责模块后台上下文组合；`ApplicationAccessService` 继续负责员工授权应用、启用状态和模块注册状态的交集过滤。这样可以减少读取来源分叉，同时避免重写授权、路由和侧边栏渲染逻辑带来的行为漂移。

## 2. 涉及模块与改动范围

- 新建 `common/services/menu/AppMenuService.php`
  - 集中维护后台菜单定义，提供 `config()`、`groups()`、`group($name)`、`modules()`、`module($moduleName)`、`moduleItems($moduleName)`、`applications()`、`application($appId)` 等静态读取方法。
  - 内部保留单请求静态缓存，缓存完整菜单定义、模块配置和标准化后的应用配置。
  - 模块名统一按现有规则 trim 首尾斜杠和空白；空模块名、未知模块、未知分组、无效应用配置返回空数组或 `null` 等安全默认值。

- 修改 `config/admin-menu.php`
  - 不再维护完整菜单业务数组。
  - 仅作为历史兼容入口保留，直接返回 `AppMenuService::config()`，避免老代码 require 后拿到不同数据。

- 修改 `common/services/rbac/ModuleMenuResolver.php`
  - 删除直接通过 Yii alias require `config/admin-menu.php` 的读取逻辑。
  - `config($moduleName)` 改为委托 `AppMenuService::module($moduleName)`。
  - `load($moduleName)` 改为委托 `AppMenuService::moduleItems($moduleName)`。
  - RBAC 分组读取改为委托 `AppMenuService::group($groupName)`。
  - 保留 `resolveItems()`、`resolveGroup()`、`injectRouteModuleName()`、`expandActiveRoutes()`、`resolveState()`、`filter()` 等现有解析和授权过滤行为。

- 修改 `common/services/rbac/ModuleAdminContextResolver.php`
  - 配置来源改为 `AppMenuService` 或已迁移后的 `ModuleMenuResolver::config()`。
  - 保留 layout、brand、breadcrumbs、bodyClass、assetClass、footerText、footerRight、defaultRoute fallback 和空菜单返回 `null` 的语义。
  - 不复制菜单读取或应用读取逻辑。

- 修改 `common/services/auth/ApplicationAccessService.php`
  - `getConfiguredApplications()` 改为委托 `AppMenuService::applications()`。
  - 保留停用员工返回空、授权 app_id 取交集、`Yii::$app->hasModule()` 校验、当前应用 fallback、label/brand/description/homeUrl 解析规则。

- 修改 `common/components/StaffBaseController.php`
  - `requiredAppId()` 改为通过 `AppMenuService::applications()` 按当前 module 反查 app_id。
  - 保留 `staffAuth->canAccessApp()`、员工授权 app_id、超级管理员 action 权限绕过和 RBAC action 授权逻辑。

- 修改 `modules/home/controllers/rbac/StaffController.php`
  - 员工创建/编辑表单的 `applicationOptions()` 改为读取 `AppMenuService::applications()`。
  - 保留无有效应用配置时回退 `RbacDefaults::DEFAULT_APP_ID` 的旧表现。

- 修改 `modules/icp/views/system/access-log.php`
  - 应用筛选和应用名称映射改为读取 `AppMenuService::applications()`，不再直接读 `Yii::$app->params['applications']`。
  - 保留空 label fallback、`app_id` 下拉筛选和日志表格展示行为。

- 修改 `modules/icp/views/system/error-log.php`
  - 应用 label、module label 和 URI 推断映射改为读取 `AppMenuService::applications()`。
  - 保留 ICP/infosec、ISP 的兼容识别规则和未知应用 fallback。

- 修改静态检查脚本
  - `tests/applog/AppLogStaticCheck.php`、`tests/infosec/InfosecDnsStaticCheck.php`、`tests/icp/IcpQueryStaticCheck.php`、`tests/icp/IpQueryStaticCheck.php` 中关于菜单来源的断言改为通过 `AppMenuService` 或检查 `config/admin-menu.php` 委托服务。
  - 关于日志视图应用名称来源的断言改为要求使用 `AppMenuService`，并禁止新增直接读 `Yii::$app->params['applications']`。
  - 保留菜单文案、route、activeRoutes、placeholder 等行为断言。

- 修改 smoke 测试
  - `tests/rbac/ModuleMenuResolverSmoke.php` 继续覆盖 ICP/ISP RBAC 分组展开、route 注入、activeRoutes 展开、当前菜单识别、父级展开和权限过滤。
  - `tests/rbac/ModuleAdminContextResolverSmoke.php` 继续覆盖模块后台上下文、默认 route、brand、layout、bodyClass 和空菜单模块返回 `null`。
  - 需要新增或补充 `AppMenuService` 自身读取测试，覆盖空模块名、未知模块、未知分组、无效 app_id、非数组应用配置和应用排序。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 选择服务层静态读取，不引入容器服务或数据库菜单表。当前项目的菜单和应用定义均为 PHP 数组，调用方也以静态解析器为主；使用静态服务可以最小化接入成本，并保持 Yii alias、资源类常量和数组配置的兼容性。
- 选择迁移数据来源，而不是重写 `ModuleMenuResolver`。菜单展开、高亮、URL 生成和权限过滤已经由 smoke 测试覆盖，本版本只改变读取入口，避免把授权行为和配置迁移混在一起。
- `config/admin-menu.php` 只做兼容委托，不继续承载业务数据。这样历史 require 仍可工作，但静态检查和新代码都应把 `AppMenuService` 视为唯一最终来源。
- `applications()` 负责把 `params['applications']` 的历史形态标准化为按 app_id 排序的数组，兼容 key 是 app_id 或配置内包含 `app_id` 两种写法；它只返回应用定义，不判断员工是否可见。
- 授权边界仍在 `ApplicationAccessService`、`StaffBaseController` 和 RBAC 服务中完成。`AppMenuService` 不提供“可访问应用”或“可见菜单”接口，避免公共配置读取服务被误用成授权绕过入口。
- RBAC 分组展开顺序保持为“分组内 items 在前，模块额外 items 在后”，`home/rbac/*` 到 `home/{module}/rbac/*` 的 activeRoutes 展开和 route `module_name` 注入规则保持不变。

## 6. 风险与注意事项

- 菜单数组迁移时必须逐项保持文案、route、activeRoutes、placeholder、icon、brand、defaultRoute、layout、assetClass、footerText 等字段不变；任何字段遗漏都会影响侧边栏、高亮、资源包或日志入口。
- `AppMenuService` 内部引用 `IcpAsset::class` 等类常量时需要保留正确 namespace import，避免从 config 文件迁入服务后命名空间解析变化。
- 应用配置目前仍来源于 `Yii::$app->params['applications']` 或等价兼容输出；迁移调用方时不能把菜单模块列表直接当作授权应用列表。
- `ApplicationAccessService` 的过滤顺序不能改变：停用员工、未授权 app_id、无效 module、未注册 module 都应继续被过滤。
- `StaffBaseController::requiredAppId()` 的 module 到 app_id 映射要沿用标准化应用配置，避免当前应用切换、禁止访问和 action 权限校验出现偏差。
- 日志视图使用应用定义做展示映射，但错误日志中的历史 app_name、request_uri 推断规则需要保留，否则旧日志会显示为原始 app_name。
- 静态检查更新时不能放宽菜单内容断言；只调整读取来源，仍要覆盖 ICP 工具集合、备案查询、IP 查询、信安漏覆盖、访问日志、错误日志和 RBAC 分组。
- 需要在实现后对比迁移前后的 `ModuleMenuResolver::load()`、`resolveState()`、`ModuleAdminContextResolver::resolve()` 和 `ApplicationAccessService::getAvailableApps()` 关键输出，确认数组结构和可见性没有变化。
