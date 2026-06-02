## 将后台菜单配置迁移到公共服务

- 来源: Gitea #50
- 描述: 当前 `config/admin-menu.php` 承载了 RBAC 分组、ICP/ISP 模块菜单、后台上下文和菜单项配置，配置文件内容越来越重，本版本需要把这些菜单配置能力迁移到公共服务层，例如 `AppMenuService`，让菜单来源和读取入口集中维护。
- issue整理:
  - 做什么: 新增公共菜单服务承载后台菜单配置和读取能力，并让现有菜单解析、模块后台上下文、应用入口等调用方通过公共服务获取菜单/应用配置。
  - 边界: 不改变现有菜单结构、文案、路由、activeRoutes、RBAC 分组注入和权限过滤结果；不引入数据库菜单表；不重做 RBAC action 授权逻辑。
  - 最终决策: 以 `common/services/menu/AppMenuService.php` 集中维护当前 `admin-menu.php` 的菜单业务定义，删除 `config/admin-menu.php`，并替代散落的直接 require 配置文件和直接读应用配置的代码。
- 代码事实:
  - `common/services/rbac/ModuleMenuResolver.php` 当前通过 `Yii::getAlias('@app/config/admin-menu.php')` 直接 require 菜单配置，并负责模块菜单加载、分组展开、RBAC 路由注入、activeRoutes 展开和权限过滤。
  - `common/services/rbac/ModuleAdminContextResolver.php` 依赖 `ModuleMenuResolver::config()`、`ModuleMenuResolver::resolve()` 生成模块后台布局上下文、品牌、默认路由和菜单项。
  - `views/layouts/module-admin/_sidebar.php` 使用 `ModuleMenuResolver::filter()` 对模块菜单做权限过滤和高亮。
  - `common/services/auth/ApplicationAccessService.php`、`common/components/StaffBaseController.php`、`modules/home/controllers/rbac/StaffController.php` 和日志视图等位置直接读取 `Yii::$app->params['applications']` 获取应用配置。
  - 多个静态检查当前直接 `require config/admin-menu.php` 验证 ICP 工具、日志和信安漏覆盖菜单，需要同步改为通过 `AppMenuService` 读取。
