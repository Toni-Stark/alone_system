# Tasks - v2.3

## task-01 · 新增公共菜单服务并迁移菜单定义
- 状态: pending
- 依赖: 无
- 文件范围:
  - common/services/menu/AppMenuService.php (新建)
  - config/admin-menu.php
- 关键约束:
  - 不能改变 `config/admin-menu.php` 当前菜单数组中的 label、route、activeRoutes、placeholder、icon、brand、defaultRoute、layout、assetClass、footerText、footerRight 字段语义。
  - 必须在 `AppMenuService` 中提供 `config()`、`groups()`、`group($name)`、`modules()`、`module($moduleName)`、`moduleItems($moduleName)`、`applications()`、`application($appId)` 静态读取方法。
  - 不能在 `AppMenuService` 中实现员工授权、可见菜单过滤或 RBAC action 授权。
- 任务目的: 对应 PRD/design 中“新增 `AppMenuService` 作为后台菜单、RBAC 分组、模块上下文和应用配置统一读取入口”的目标。
- 实现入口: config/admin-menu.php:5 菜单定义迁移源；common/services/menu/AppMenuService.php 新建
- 期望行为: `AppMenuService` 能返回完整菜单配置、指定分组、指定模块配置、指定模块 items，并将 `Yii::$app->params['applications']` 标准化为按 app_id 排序的应用数组。
- 范围边界:
  - 必须: 模块名按现有规则 trim 首尾斜杠和空白；空模块名、未知模块、未知分组、无效 app_id、非数组应用配置返回空数组或 null。
  - 不能: 不能引入数据库菜单表、容器服务注册、外部请求或第二套应用授权判断。
  - 不做: 不修改 `ModuleMenuResolver` 的 activeRoutes 展开、route 注入、权限过滤和 URL 生成逻辑。
- 验收标准:
  1. `php -l common/services/menu/AppMenuService.php` → 输出 `No syntax errors detected`
  2. `grep -n "class AppMenuService\\|function config\\|function applications\\|IcpAsset::class" common/services/menu/AppMenuService.php` → 能命中类、读取方法和 ICP asset 配置
  3. `grep -n "信安漏覆盖\\|工具集合\\|访问日志\\|错误日志\\|ISP 管理后台" common/services/menu/AppMenuService.php` → 能命中迁移后的关键菜单文案

## task-02 · 将模块菜单解析器切换到 AppMenuService
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/rbac/ModuleMenuResolver.php
  - common/services/rbac/ModuleAdminContextResolver.php
- 关键约束:
  - 不能继续通过 `Yii::getAlias('@app/config/admin-menu.php')` 或 `require config/admin-menu.php` 读取后台菜单。
  - 必须保留 RBAC 分组展开顺序为“分组内 items 在前，模块额外 items 在后”。
  - 不能改变 `home/rbac/*` activeRoutes 展开为 `home/{module}/rbac/*` 和 RBAC route 注入 `module_name` 的行为。
- 任务目的: 对应 PRD/design 中“`ModuleMenuResolver` 和 `ModuleAdminContextResolver` 只改变配置来源，不重写解析与上下文组合职责”的目标。
- 实现入口: common/services/rbac/ModuleMenuResolver.php:50 `config()`；common/services/rbac/ModuleMenuResolver.php:80 `load()`；common/services/rbac/ModuleMenuResolver.php:144 `group()`；common/services/rbac/ModuleAdminContextResolver.php:28 `resolve()`
- 期望行为: 模块菜单、分组配置和模块后台上下文均通过 `AppMenuService` 获取，ICP/ISP 的菜单解析、高亮、父级展开、URL、brand、layout、bodyClass 和空菜单模块返回 null 语义保持不变。
- 范围边界:
  - 必须: `ModuleMenuResolver::config()` 委托 `AppMenuService::module()`，`load()` 委托 `AppMenuService::moduleItems()`，分组读取委托 `AppMenuService::group()`。
  - 不能: 不能复制一份菜单数组到 resolver，也不能放宽普通员工权限过滤或超级管理员当前模块菜单可见性。
  - 不做: 不改 `views/layouts/module-admin/_sidebar.php` 的渲染结构和 `MenuHelper` 调用方式。
- 验收标准:
  1. `php -l common/services/rbac/ModuleMenuResolver.php && php -l common/services/rbac/ModuleAdminContextResolver.php` → 均输出 `No syntax errors detected`
  2. `grep -n "AppMenuService" common/services/rbac/ModuleMenuResolver.php common/services/rbac/ModuleAdminContextResolver.php` → 至少在 resolver 中命中新服务引用
  3. `! grep -n "admin-menu.php\\|adminMenuConfig\\|require \\$path" common/services/rbac/ModuleMenuResolver.php` → 无旧配置文件读取残留

## task-03 · 将应用授权服务改用 AppMenuService 应用配置
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/auth/ApplicationAccessService.php
  - tests/auth/ApplicationAccessSmoke.php
- 关键约束:
  - 不能改变停用员工返回空、员工授权 app_id 取交集、`Yii::$app->hasModule()` 校验和当前应用 fallback 顺序。
  - 必须继续过滤未授权 app_id、未注册 module、无效 module 和无效 app_id。
  - 不能恢复 `StaffRole` 作为应用授权来源。
- 任务目的: 对应 PRD/design 中“应用可访问性仍由授权服务完成，应用定义读取入口改为 `AppMenuService`”的目标。
- 实现入口: common/services/auth/ApplicationAccessService.php:104 `getConfiguredApplications()`；tests/auth/ApplicationAccessSmoke.php:135 service smoke
- 期望行为: `ApplicationAccessService` 从 `AppMenuService::applications()` 获取标准化应用定义，再按员工状态、授权 app_id 和已注册模块过滤，输出的 label、brand、description、homeUrl 解析规则保持原结果。
- 范围边界:
  - 必须: 保留 `getAvailableApps()`、`canAccessApp()`、`getApp()`、`createIdentity()` 的外部行为和返回结构。
  - 不能: 不能让 `AppMenuService::applications()` 输出直接绕过员工授权出现在 `available_apps`。
  - 不做: 不修改 `StaffAuthService` 登录流程、`StaffIdentity` 字段结构或数据库模型。
- 验收标准:
  1. `php -l common/services/auth/ApplicationAccessService.php && php -l tests/auth/ApplicationAccessSmoke.php` → 均输出 `No syntax errors detected`
  2. `php tests/auth/ApplicationAccessSmoke.php` → 以 0 退出并输出 smoke 通过信息
  3. `! grep -n "Yii::\\$app->params\\[['\\\"]applications['\\\"]\\]" common/services/auth/ApplicationAccessService.php` → 无直接读取应用配置残留

## task-04 · 迁移后台准入和员工授权表单的应用配置来源
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - common/components/StaffBaseController.php
  - modules/home/controllers/rbac/StaffController.php
  - tests/auth/LoginStaticCheck.php
- 关键约束:
  - 不能改变 `beforeAction()` 的校验顺序：登录态、required app、应用访问、action RBAC、视图上下文、parent beforeAction、访问日志。
  - 必须保留员工创建/编辑表单无有效应用配置时回退 `RbacDefaults::DEFAULT_APP_ID` 的旧表现。
  - 不能让超级管理员绕过 required app 解析或跨应用访问未授权模块。
- 任务目的: 对应 PRD/design 中“`StaffBaseController` 和员工授权应用选项通过公共应用配置读取入口反查 app_id”的目标。
- 实现入口: common/components/StaffBaseController.php:68 `requiredAppId()`；modules/home/controllers/rbac/StaffController.php:265 `applicationOptions()`；tests/auth/LoginStaticCheck.php:22 static target
- 期望行为: 后台请求的 module 到 app_id 映射、员工授权应用选项和授权 ID 归一化均基于 `AppMenuService::applications()`，同时保持表单 label fallback、默认授权 app fallback 和 RBAC action 授权语义。
- 范围边界:
  - 必须: `requiredAppId()` 继续只返回当前 module 对应的正整数 app_id，否则返回 0。
  - 不能: 不能在 controller 中重新实现一份 params 应用标准化逻辑或读取已删除的 `config/admin-menu.php`。
  - 不做: 不调整员工表单 HTML、角色查询、部门查询或 RBAC 保存逻辑。
- 验收标准:
  1. `php -l common/components/StaffBaseController.php && php -l modules/home/controllers/rbac/StaffController.php && php -l tests/auth/LoginStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `grep -n "AppMenuService" common/components/StaffBaseController.php modules/home/controllers/rbac/StaffController.php` → 两个调用方均命中新服务引用
  3. `php tests/auth/LoginStaticCheck.php` → 以 0 退出并输出静态检查通过信息

## task-05 · 迁移日志页面应用名称映射并更新日志静态检查
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/icp/views/system/access-log.php
  - modules/icp/views/system/error-log.php
  - tests/applog/AppLogStaticCheck.php
- 关键约束:
  - 不能改变访问日志 app_id 下拉筛选字段、错误日志 app_name 文本筛选字段和日志表格展示字段。
  - 必须保留错误日志中 ICP/infosec、ISP 的历史 app_name 与 request_uri 兼容识别规则。
  - 不能继续断言或使用 `Yii::$app->params['applications']` 作为日志视图应用名称来源。
- 任务目的: 对应 PRD/design 中“访问日志和错误日志应用名称映射改为通过 `AppMenuService::applications()` 获取”的目标。
- 实现入口: modules/icp/views/system/access-log.php:29 应用 label 映射；modules/icp/views/system/error-log.php:29 应用/module 映射；tests/applog/AppLogStaticCheck.php:341 admin menu assertions；tests/applog/AppLogStaticCheck.php:365 view app config source assertion
- 期望行为: 日志视图从标准化应用定义构造应用 label、module label 和筛选选项，未知应用仍 fallback 到原始 ID、module 或 app_name；静态检查要求日志视图使用 `AppMenuService` 并禁止新增直接读取 params applications。
- 范围边界:
  - 必须: 访问日志的 `displayApplication` 和错误日志的 `displayApplication` helper 继续存在并使用迁移后的 label 映射。
  - 不能: 不能修改 `SystemController` 的查询参数、分页、merchant 过滤和 render 参数。
  - 不做: 不改日志表结构、日志写入服务或 CSS 布局。
- 验收标准:
  1. `php -l modules/icp/views/system/access-log.php && php -l modules/icp/views/system/error-log.php && php -l tests/applog/AppLogStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `php tests/applog/AppLogStaticCheck.php` → 以 0 退出并输出静态检查通过信息
  3. `! grep -n "Yii::\\$app->params\\[['\\\"]applications['\\\"]\\]" modules/icp/views/system/access-log.php modules/icp/views/system/error-log.php` → 两个日志视图无直接读取应用配置残留

## task-06 · 更新 ICP、IP、信安漏覆盖和 RBAC 静态检查的菜单来源
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - tests/icp/IcpQueryStaticCheck.php
  - tests/icp/IpQueryStaticCheck.php
  - tests/infosec/InfosecDnsStaticCheck.php
  - scripts/check-rbac.sh
- 关键约束:
  - 不能放宽 ICP 工具集合、备案查询、IP 查询、信安漏覆盖、访问日志、错误日志和 RBAC 分组的文案、route、activeRoutes、placeholder 断言。
  - 必须把“后台菜单集中维护”的检查目标从 `config/admin-menu.php` 改为 `common/services/menu/AppMenuService.php`。
  - 不能允许业务代码继续 require 或引用已删除的 `config/admin-menu.php`。
- 任务目的: 对应 PRD/design 中“静态检查通过 `AppMenuService` 验证菜单，并能发现旧配置入口回归”的目标。
- 实现入口: tests/icp/IcpQueryStaticCheck.php:84 targets；tests/icp/IcpQueryStaticCheck.php:96 menu require；tests/icp/IpQueryStaticCheck.php:76 targets；tests/icp/IpQueryStaticCheck.php:88 menu require；tests/infosec/InfosecDnsStaticCheck.php:166 target；tests/infosec/InfosecDnsStaticCheck.php:437 menu assertions；scripts/check-rbac.sh:7 required_files；scripts/check-rbac.sh:137 inline menu check
- 期望行为: 所有相关静态检查读取 `AppMenuService::moduleItems('icp')` 或等价公共服务 API 验证菜单内容，shell 检查不再要求 `config/admin-menu.php` 存在，并禁止旧入口、模块级 menu 文件和直接菜单重复维护。
- 范围边界:
  - 必须: 检查脚本仍执行原有 PHP lint、旧 RBAC 路径禁用、模块菜单内容和 smoke 脚本。
  - 不能: 不能通过删除断言、扩大正则到任意文本或跳过 menu 结构读取来让检查通过。
  - 不做: 不调整 ICP/IP/infosec 业务 controller、view、JS 或迁移脚本。
- 验收标准:
  1. `php -l tests/icp/IcpQueryStaticCheck.php && php -l tests/icp/IpQueryStaticCheck.php && php -l tests/infosec/InfosecDnsStaticCheck.php` → 均输出 `No syntax errors detected`
  2. `php tests/icp/IcpQueryStaticCheck.php && php tests/icp/IpQueryStaticCheck.php && php tests/infosec/InfosecDnsStaticCheck.php` → 三个静态检查均以 0 退出
  3. `bash scripts/check-rbac.sh` → 以 0 退出且不要求 `config/admin-menu.php`

## task-07 · 补充 AppMenuService 与菜单上下文 smoke 覆盖
- 状态: pending
- 依赖: task-01, task-02, task-03
- 文件范围:
  - tests/menu/AppMenuServiceSmoke.php (新建)
  - tests/rbac/ModuleMenuResolverSmoke.php
  - tests/rbac/ModuleAdminContextResolverSmoke.php
  - tests/auth/ApplicationAccessSmoke.php
- 关键约束:
  - 不能只做语法检查，必须覆盖空模块名、未知模块、未知分组、无效 app_id、非数组应用配置和应用排序。
  - 必须继续覆盖 ICP/ISP RBAC 分组展开、route 注入、activeRoutes 展开、当前菜单识别、父级展开和权限过滤。
  - 不能让测试依赖 `config/admin-menu.php` 文件存在。
- 任务目的: 对应 PRD/design 中“新增或补充 `AppMenuService` 自身读取测试，并保持 resolver 与应用访问 smoke 覆盖迁移前行为”的目标。
- 实现入口: tests/rbac/ModuleMenuResolverSmoke.php:61 ICP/ISP RBAC state；tests/rbac/ModuleAdminContextResolverSmoke.php:40 module context assertions；tests/auth/ApplicationAccessSmoke.php:68 params applications fixture；tests/menu/AppMenuServiceSmoke.php 新建
- 期望行为: 新 smoke 能验证 `AppMenuService` 的菜单读取、模块名标准化、应用配置标准化和安全默认值；现有 resolver/context/application smoke 在旧配置文件删除后仍通过。
- 范围边界:
  - 必须: 测试 fixture 覆盖 key 为 app_id、配置内含 app_id、非数组配置、无效 app_id、未知 module 的应用配置形态。
  - 不能: 不能通过跳过 Yii bootstrap 或跳过 `Yii::$app->params['applications']` fixture 来规避应用标准化验证。
  - 不做: 不引入 PHPUnit 配置或重构现有 smoke 为测试框架。
- 验收标准:
  1. `php -l tests/menu/AppMenuServiceSmoke.php && php -l tests/rbac/ModuleMenuResolverSmoke.php && php -l tests/rbac/ModuleAdminContextResolverSmoke.php && php -l tests/auth/ApplicationAccessSmoke.php` → 均输出 `No syntax errors detected`
  2. `php tests/menu/AppMenuServiceSmoke.php && php tests/rbac/ModuleMenuResolverSmoke.php && php tests/rbac/ModuleAdminContextResolverSmoke.php && php tests/auth/ApplicationAccessSmoke.php` → 四个 smoke 均以 0 退出
  3. `! grep -R -n "config/admin-menu.php" tests/menu tests/rbac tests/auth/ApplicationAccessSmoke.php` → 新增和相关 smoke 无旧菜单文件依赖

## task-08 · 删除旧 admin-menu 入口并做全局回归验收
- 状态: pending
- 依赖: task-02, task-03, task-04, task-05, task-06, task-07
- 文件范围:
  - config/admin-menu.php
  - common/services/menu/AppMenuService.php
  - common/services/rbac/ModuleMenuResolver.php
  - tests/applog/AppLogStaticCheck.php
  - scripts/check-rbac.sh
- 关键约束:
  - 不能保留 `config/admin-menu.php` 兼容委托文件或空壳文件。
  - 必须确保业务代码、测试和脚本不再 require、is_file 检查或 grep 依赖 `config/admin-menu.php`。
  - 不能删除或放宽菜单内容、应用授权、日志名称映射和 RBAC 分组的行为检查。
- 任务目的: 对应 PRD/design 中“删除旧配置入口，所有后台菜单和应用配置读取路径统一到 `AppMenuService`”的目标。
- 实现入口: config/admin-menu.php:1 旧入口删除；common/services/rbac/ModuleMenuResolver.php:152 `adminMenuConfig()` 旧读取点移除验收；scripts/check-rbac.sh:127 旧 admin-menu grep 验收迁移
- 期望行为: 仓库内不存在 `config/admin-menu.php` 文件，除历史设计文档或任务文档外的运行时代码、测试和脚本均不引用旧入口；核心 smoke 与静态检查一次性通过。
- 范围边界:
  - 必须: 删除旧文件后运行菜单、上下文、应用访问、日志、ICP/IP/infosec 和 RBAC 检查。
  - 不能: 不能修改历史版本文档来清理旧关键词，也不能把旧文件移动到其他运行时路径继续 require。
  - 不做: 不创建数据库菜单表、不新增远端配置中心、不变更后台视觉样式。
- 验收标准:
  1. `test ! -e config/admin-menu.php` → 退出码为 0
  2. `! grep -R -n "config/admin-menu.php\\|Yii::\\$app->params\\[['\\\"]applications['\\\"]\\]" common modules tests scripts --exclude-dir=vendor` → 运行时代码、测试和脚本无旧菜单入口或直接应用配置读取残留
  3. `php tests/menu/AppMenuServiceSmoke.php && php tests/rbac/ModuleMenuResolverSmoke.php && php tests/rbac/ModuleAdminContextResolverSmoke.php && php tests/auth/ApplicationAccessSmoke.php && php tests/applog/AppLogStaticCheck.php && php tests/icp/IcpQueryStaticCheck.php && php tests/icp/IpQueryStaticCheck.php && php tests/infosec/InfosecDnsStaticCheck.php && bash scripts/check-rbac.sh` → 全部以 0 退出
