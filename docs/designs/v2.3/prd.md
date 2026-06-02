# v2.3 PRD

## 功能概述

本版本将后台菜单从配置文件迁移到业务菜单服务层，新增 `common/services/menu/AppMenuService.php` 作为统一的菜单与应用配置读取入口，集中承载当前 `config/admin-menu.php` 中的 RBAC 分组、ICP/ISP 模块菜单、模块后台上下文、品牌、默认路由和菜单项定义。菜单属于后台业务导航逻辑，不再维护在 `config/admin-menu.php` 这类配置文件中；迁移后删除 `config/admin-menu.php`，现有菜单解析、模块后台上下文、侧边栏过滤、应用选择、员工应用授权、日志页面应用名称映射等调用方都应通过 `AppMenuService` 读取数据。本版本不改变现有菜单结构、文案、路由、activeRoutes、RBAC 分组注入、权限过滤结果，不引入数据库菜单表，不重做 RBAC action 授权逻辑。

## 用户故事

1. 作为后台框架维护人员，我希望后台菜单和模块上下文配置由公共服务集中读取，以便新增或调整模块菜单时不需要在多个解析入口之间同步规则。
2. 作为业务模块开发人员，我希望 ICP/ISP 后台仍按现有菜单结构、品牌、默认路由和高亮规则展示，以便菜单配置迁移不影响用户进入和操作后台。
3. 作为权限与运维维护人员，我希望 RBAC 分组注入、权限过滤和应用授权入口保持现有结果，以便配置读取方式变化不会扩大或收窄用户可见菜单和应用范围。
4. 作为测试维护人员，我希望静态检查和 smoke 测试能通过新的公共服务入口验证菜单配置，以便后续不再依赖直接 require 配置文件。

## 功能详细说明

### 公共菜单服务

#### 前端行为

- 本功能本身不新增前端页面、不调整后台视觉样式、不改变 ICP/ISP 侧边栏展示层级。
- ICP/ISP 后台菜单、系统管理分组、工具集合、信安漏覆盖、访问日志、错误日志等现有入口展示结果必须与迁移前一致。
- 菜单高亮、父级展开、placeholder 菜单、activeRoutes 匹配和 URL 生成行为必须保持现有表现。

#### 业务规则

- 新增 `common/services/menu/AppMenuService.php` 作为后台菜单和应用配置的集中读取入口，服务职责至少覆盖：
  - 在服务内集中维护完整后台菜单定义。
  - 按模块读取模块配置和菜单项。
  - 读取 RBAC 分组配置。
  - 读取模块后台上下文字段，包括 label、navbarLabel、defaultRoute、layout、brand、breadcrumbs、bodyClass、assetClass、footerText、footerRight 等现有字段。
  - 读取应用配置列表，并对无效 app_id、非数组配置和排序规则保持与现有应用读取逻辑兼容。
- `AppMenuService` 不做复杂编排，不引入容器注册；允许使用简单静态方法，例如 `config()`、`groups()`、`group($name)`、`modules()`、`module($moduleName)`、`moduleItems($moduleName)`、`applications()`、`application($appId)`。
- 菜单数组应从 `config/admin-menu.php` 迁入 `AppMenuService` 内部的私有方法或常量；迁移完成后直接删除 `config/admin-menu.php`，不保留兼容委托文件。
- 公共服务应提供稳定的数组返回值；模块名为空、模块配置不存在、分组不存在或应用配置无效时，应返回空数组或等价安全默认值，不抛出无意义错误。
- 公共服务应保留必要缓存，避免同一请求中重复构造或重复遍历大型数组。

#### 边界条件

- 模块名需要按当前规则去除首尾斜杠和空白；空模块名返回空配置。
- 菜单项中 `group => rbac` 的展开结果、额外 items 合并顺序、RBAC route 的 `module_name` 注入、`home/{module}/rbac/*` 与 `home/rbac/*` activeRoutes 展开规则必须不变。
- 未配置 items 的模块不得生成异常菜单；现有 `ModuleAdminContextResolver` 对空配置或空菜单返回 null 的语义应保持。
- 公共服务不得把所有应用配置直接当作菜单来源，也不得绕过当前员工身份中的授权应用集合。

### 调用方迁移

#### 前端行为

- `views/layouts/module-admin/_sidebar.php` 仍接收当前模块菜单并使用现有权限过滤和高亮结果渲染侧边栏。
- 应用选择页、员工应用授权选项、访问日志和错误日志中的应用名称展示结果与迁移前一致。
- 后台 navbar、模块后台品牌、面包屑、footer、bodyClass 和资源包选择不因读取入口变化而改变。

#### 业务规则

- `ModuleMenuResolver` 应从直接读取 `@app/config/admin-menu.php` 改为调用 `AppMenuService` 获取完整菜单定义、模块配置和分组配置。
- `ModuleAdminContextResolver` 继续负责组合模块后台上下文，但其配置来源应来自公共服务或经由已迁移的 `ModuleMenuResolver`，不得复制菜单配置读取逻辑。
- `ApplicationAccessService` 获取可访问应用时应通过公共服务读取应用配置，再与员工授权 app_id、启用状态和 `Yii::$app->hasModule()` 取交集，保持现有过滤结果。
- `StaffBaseController`、`modules/home/controllers/rbac/StaffController.php` 和日志视图等直接读取 `Yii::$app->params['applications']` 的位置应迁移到公共服务或公共应用配置读取入口。
- 迁移不能改变超级管理员菜单可见性、普通员工权限过滤、当前应用解析、应用切换禁止规则和 RBAC action 授权语义。

#### 边界条件

- 不保留 `config/admin-menu.php` 旧入口；历史代码和测试中直接 require 该文件的位置必须同步迁移到 `AppMenuService`，不允许形成第二套读取逻辑。
- 公共服务读取的应用配置必须兼容当前 `params['applications']` 数据形态，包括配置 key 是 app_id 或配置内包含 app_id 的两种情况。
- 不具备授权应用、停用员工、未注册模块、无效 app_id 等场景应保持现有不可见或不可访问结果。

### 静态检查与测试适配

#### 前端行为

- 本项不新增前端行为。

#### 业务规则

- 现有直接 `require config/admin-menu.php` 的静态检查应改为通过 `AppMenuService` 读取菜单；不再保留旧文件兼容检查。
- ICP 工具集合、备案查询、IP 查询、访问日志、错误日志、信安漏覆盖菜单和 RBAC 分组覆盖检查必须继续存在。
- `tests/rbac/ModuleMenuResolverSmoke.php` 等菜单解析测试应继续覆盖 activeRoutes 展开、当前菜单识别、父级展开和权限过滤结果。
- 检查脚本中关于“后台菜单集中维护”的断言应从“必须维护在 config/admin-menu.php”调整为“必须维护在 `common/services/menu/AppMenuService.php` 并通过该服务读取”，避免与本次迁移目标冲突。

#### 边界条件

- 静态检查应能发现业务代码绕过 `AppMenuService` 直接读取 `config/admin-menu.php`、引用已删除文件或重复维护菜单数组的情况。
- 测试不得放宽菜单文案、路由、activeRoutes 和权限过滤断言，以防迁移过程中出现行为漂移。

## 非功能需求

### 兼容性

- 必须兼容当前 Yii 应用结构、别名解析、服务命名空间和数组配置方式。
- 不引入数据库菜单表，不要求业务菜单迁移到远端配置中心；应用配置读取入口迁移到 `AppMenuService` 后，应保持当前 `params['applications']` 兼容或等价输出，不破坏既有应用授权数据。
- 不改变 ICP/ISP 模块名、默认路由、后台布局、资源包、品牌文案和菜单层级。

### 安全性

- 菜单可见性必须继续由当前身份权限、超级管理员判断和 RBAC route 权限过滤决定。
- 应用可访问性必须继续基于启用员工、授权 app_id、可注册模块和当前服务端身份计算结果，不允许通过公共服务展示未授权应用。
- `AppMenuService` 只提供菜单和应用定义读取入口，不新增授权绕过接口。

### 性能

- 公共服务应在单请求内缓存菜单定义和应用配置解析结果，避免多调用方重复构造或重复遍历大型数组。
- 菜单解析、分组展开、activeRoutes 展开和权限过滤仍应保持数组级处理，不引入额外外部请求或数据库查询。

### 可维护性

- `AppMenuService` 接口应命名清晰，区分完整菜单定义、模块配置、模块菜单项、分组配置和应用配置，避免调用方自行拼装底层结构。
- `ModuleMenuResolver` 保留菜单解析、activeRoutes 展开、URL 生成和权限过滤职责；公共服务负责配置来源和读取入口，避免职责混杂。
- 不保留旧入口兼容；所有菜单读取路径统一迁移到 `AppMenuService`，避免长期维护双写菜单或双解析逻辑。

### 可观测性与验收

- 验收至少覆盖：ICP 后台菜单展示、ISP 后台菜单展示、RBAC 分组展开、当前菜单高亮、普通员工权限过滤、超级管理员菜单可见性、应用选择页可访问应用列表、员工授权应用选项、日志页面应用名称映射和静态检查。
- 验收应对比迁移前后的关键菜单数组和应用列表结果，确认文案、路由、activeRoutes、默认路由、品牌和可见性没有变化。
- 模块名、分组名、应用 ID 非法或不存在时，应能通过单元测试或 smoke 测试确认返回安全默认值。
