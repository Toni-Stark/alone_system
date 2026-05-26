# Tasks - v1.3

## task-01 · 增加 staff.app_ids 数据结构与模型标准化
- 状态: done
- 依赖: 无
- 文件范围:
  - migrations/m260522_000300_create_rbac_tables.php
  - migrations/m260526_000400_add_staff_app_ids.php (新建)
  - common/models/rbac/Staff.php
- 关键约束:
  - 必须删除 `staff.app_id`，员工应用授权只能由 `staff.app_ids` 表达。
  - 删除旧字段后，`uk_staff_mobile_scope` 必须调整为 `(merchant_id, mobile)`。
  - 必须把 `app_ids` 保存为升序、去重后的正整数英文逗号列表。
  - 不能新增 `app_ids` 普通索引，也不能在业务查询里用 `LIKE '%1%'` 判断授权。
- 任务目的: 对应 design 中“员工多应用授权来源改为 staff 表自身表达”和数据迁移目标。
- 实现入口: migrations/m260522_000300_create_rbac_tables.php:127 createStaffTable(), migrations/m260522_000300_create_rbac_tables.php:205 insertSeedData(), common/models/rbac/Staff.php:54 rules()
- 期望行为: 新库和升级库都具备 `staff.app_ids` 字段；升级库用历史 `app_id` 回填后删除 `staff.app_id`；`Staff` 模型提供 `getAuthorizedAppIds()`、`setAuthorizedAppIds()`、`hasAuthorizedApp()` 并在保存时标准化新数据。
- 范围边界:
  - 必须: 初始迁移和新增迁移都写入 `app_ids`；新增迁移负责回填、删旧字段和替换手机号唯一索引。
  - 不能: 修改 `staff_role`、`role`、`action` 的表结构或应用上下文字段。
  - 不做: 不做反向按 `app_ids` 查询员工集合。
- 验收标准:
  1. `grep -n "app_ids" migrations/m260522_000300_create_rbac_tables.php migrations/m260526_000400_add_staff_app_ids.php common/models/rbac/Staff.php` → 至少命中表字段、种子写入、模型规则和模型方法。
  2. `php -l migrations/m260522_000300_create_rbac_tables.php && php -l migrations/m260526_000400_add_staff_app_ids.php && php -l common/models/rbac/Staff.php` → 均输出 `No syntax errors detected`。
  3. `grep -RIn "app_ids.*LIKE\\|LIKE.*app_ids" common modules migrations` → 无输出。

## task-02 · 收敛应用授权计算到 Staff.app_ids
- 状态: done
- 依赖: task-01
- 文件范围:
  - common/services/auth/ApplicationAccessService.php
  - common/services/auth/StaffAuthService.php
  - common/services/auth/StaffIdentity.php
- 关键约束:
  - 不能再从 `StaffRole` 或 `staff_role.app_id` 推导可访问应用列表。
  - 不能给 `type=99` 超级管理员额外增加未授权应用。
  - 必须保留认证 Cookie 和当前应用 Cookie 机制，用于登录态和进入应用后的上下文识别。
- 任务目的: 对应 PRD/design 中“应用选择页展示范围以 staff 表授权为准”和“超级管理员仍受应用授权范围约束”的目标。
- 实现入口: common/services/auth/ApplicationAccessService.php:85 getAuthorizedAppIds(), common/services/auth/StaffAuthService.php:39 login(), common/services/auth/StaffIdentity.php:77 hasApp()
- 期望行为: `ApplicationAccessService::getAuthorizedAppIds()` 只读取 `Staff::getAuthorizedAppIds()` 并过滤停用员工；`getAvailableApps()` 继续与 `params['applications']` 和 `ModuleAdminContextResolver` 取交集；身份中的 `available_apps` 和 `current_app_id` 都来自服务端重算结果。
- 范围边界:
  - 必须: 多应用登录无显式合法 `appId` 时返回应用选择页，单应用或显式合法 `appId` 直达对应 `homeUrl`。
  - 不能: 在身份对象中新增任何可由前端提交的授权字段。
  - 不做: 不改变角色权限查询仍按当前应用 `staff_role`、`role`、`action` 读取的语义。
- 验收标准:
  1. `! grep -n "StaffRole" common/services/auth/ApplicationAccessService.php` → 无输出且退出码为 0。
  2. `grep -n "getAuthorizedAppIds" common/services/auth/ApplicationAccessService.php common/models/rbac/Staff.php` → 两个文件均能命中。
  3. `php -l common/services/auth/ApplicationAccessService.php && php -l common/services/auth/StaffAuthService.php && php -l common/services/auth/StaffIdentity.php` → 均输出 `No syntax errors detected`。

## task-03 · 收窄 staff_role.app_id 为角色绑定上下文
- 状态: done
- 依赖: task-01, task-02
- 文件范围:
  - common/models/rbac/StaffRole.php
  - common/services/rbac/RbacService.php
  - common/components/StaffBaseController.php
- 关键约束:
  - 不能因为员工有多个 `app_ids` 就跨应用读取、绑定或恢复所有角色。
  - 不能让超级管理员绕过应用访问校验；超级管理员只能绕过已授权应用内的动作权限。
  - 必须在当前应用不可解析或未授权时直接拒绝，不能继续执行角色权限查询。
- 任务目的: 对应 PRD/design 中“`staff_role.app_id` 只作为角色上下文”和“应用授权先于动作权限”的目标。
- 实现入口: common/models/rbac/StaffRole.php:55 validateStaff(), common/services/rbac/RbacService.php:198 getRoleIdsByStaffId(), common/services/rbac/RbacService.php:232 bindStaffRole(), common/services/rbac/RbacService.php:362 staffExists(), common/components/StaffBaseController.php:17 beforeAction()
- 期望行为: 角色绑定校验要求员工存在、启用且 `Staff::hasAuthorizedApp($appId)` 为真；角色和动作仍按当前 `appId` 查询；后台动作进入前先解析模块应用并校验员工授权，再处理超级管理员动作权限短路。
- 范围边界:
  - 必须: `getRoleIdsByStaffId()`、`bindStaffRole()`、`staffRoleMap()` 继续按传入 `appId` 过滤 `staff_role`。
  - 不能: 使用 `Staff::findActive($merchantId, $appId)` 作为员工可绑定角色的唯一条件。
  - 不做: 不新增角色、权限、菜单的数据结构。
- 验收标准:
  1. `grep -n "hasAuthorizedApp" common/models/rbac/StaffRole.php common/services/rbac/RbacService.php common/components/StaffBaseController.php` → 至少在员工/应用授权校验路径命中。
  2. `grep -n "sr.app_id.*=>.*\\$appId\\|sr.app_id" common/services/rbac/RbacService.php` → 能命中角色绑定仍按当前应用过滤。
  3. `php -l common/models/rbac/StaffRole.php && php -l common/services/rbac/RbacService.php && php -l common/components/StaffBaseController.php` → 均输出 `No syntax errors detected`。

## task-04 · 应用选择页改为服务端过滤直链
- 状态: done
- 依赖: task-02, task-03
- 文件范围:
  - modules/home/controllers/DefaultController.php
  - modules/home/views/default/application.php
  - modules/home/views/default/forbidden.php
  - config/web.php
- 关键约束:
  - 不能继续暴露 `/home/default/switch-application` 真实切换接口、URL 规则或前端 POST 流程。
  - 不能在应用选择页混入后台 sidebar、footer、面包屑或全局后台布局。
  - 必须让无可用应用场景以独立流程页输出清晰空状态或无权限提示。
- 任务目的: 对应 PRD/design 中“移除应用切换接口流程，应用选择页直接跳转 `homeUrl`”的目标。
- 实现入口: modules/home/controllers/DefaultController.php:30 actionApplication(), modules/home/controllers/DefaultController.php:60 actionSwitchApplication(), modules/home/views/default/application.php:11 switchUrl, config/web.php:73 switch-application rule
- 期望行为: `/home/default/application` 基于当前登录员工重新计算可访问应用；0 个应用返回 403 独立页，1 个应用 302 到 `homeUrl`，多个应用渲染 `<a href="homeUrl">` 直链列表；旧切换接口不再执行应用切换和当前应用 Cookie 发放。
- 范围边界:
  - 必须: 多应用列表只使用服务端传入的 `homeUrl`，并移除内联 fetch、CSRF 提交配置和切换失败提示。
  - 不能: 复用 `views/site/_app-card.php` 或重新引入 `data-app-switch`。
  - 不做: 不新增开放 API；历史切换请求最多返回 404 或短期 410，不保留成功切换逻辑。
- 验收标准:
  1. `! grep -RIn "switch-application\\|data-app-switch\\|fetch(config.switchUrl" modules/home/views/default/application.php modules/home/controllers/DefaultController.php config/web.php` → 无输出且退出码为 0。
  2. `grep -n "href=.*homeUrl\\|homeUrl" modules/home/views/default/application.php modules/home/controllers/DefaultController.php` → 能命中直链渲染或跳转来源。
  3. `php -l modules/home/controllers/DefaultController.php && php -l modules/home/views/default/application.php && php -l modules/home/views/default/forbidden.php && php -l config/web.php` → 均输出 `No syntax errors detected`。

## task-05 · 员工管理表单支持授权应用多选
- 状态: done
- 依赖: task-01, task-03
- 文件范围:
  - modules/home/controllers/rbac/StaffController.php
  - modules/home/views/rbac/staff/form.php
  - web/js/rbac/staff.js
  - config/params.php
- 关键约束:
  - 不能把角色绑定结果写入 `staff.app_ids`，也不能用授权应用多选驱动角色列表自动扩张。
  - 不能改变部门、直属上级、角色列表仍按当前 RBAC 管理应用上下文过滤的行为。
  - 必须从 `params['applications']` 中可解析的应用生成授权应用选项。
- 任务目的: 对应 design 中“新增/编辑员工时可选择多个已注册应用，保存到 `staff.app_ids`”的目标。
- 实现入口: modules/home/controllers/rbac/StaffController.php:72 actionCreate(), modules/home/controllers/rbac/StaffController.php:127 renderForm(), modules/home/controllers/rbac/StaffController.php:166 loadStaffForm(), modules/home/views/rbac/staff/form.php:51 field-staff-role_id, web/js/rbac/staff.js:4 refreshRoleVisibility(), config/params.php:22 applications
- 期望行为: 员工新增/编辑表单展示“授权应用”多选；提交后经 `Staff::setAuthorizedAppIds()` 保存标准化 `app_ids`；“当前应用角色”区域只绑定当前 RBAC 应用上下文的角色，文案清楚区分应用授权和角色授权。
- 范围边界:
  - 必须: 新建员工默认至少带当前 RBAC 默认应用或合法应用选项，避免旧兼容上下文为空。
  - 不能: 修改 `role_id[]` 的语义或让一个提交跨应用绑定角色。
  - 不做: 不实现按应用分别选择角色的复杂 UI。
- 验收标准:
  1. `grep -n "authorizedApp\\|app_ids\\|授权应用" modules/home/controllers/rbac/StaffController.php modules/home/views/rbac/staff/form.php` → 能命中控制器处理和表单文案。
  2. `grep -n "staff-dept-id\\|data-role-dept-id" web/js/rbac/staff.js modules/home/views/rbac/staff/form.php` → 仍能命中部门过滤角色的原有钩子。
  3. `php -l modules/home/controllers/rbac/StaffController.php && php -l modules/home/views/rbac/staff/form.php && php -l config/params.php` → 均输出 `No syntax errors detected`。

## task-06 · 删除旧 /site/index 入口和入口卡片
- 状态: done
- 依赖: task-04
- 文件范围:
  - controllers/SiteController.php
  - views/site/index.php
  - views/site/_app-card.php
- 关键约束:
  - 不能继续设置 `$this->layout = 'main'` 或渲染旧 `views/site/index.php`。
  - 不能让旧入口卡片 partial 被应用选择页或后台入口继续复用。
  - 必须保证历史 `/site/index` 请求不会恢复旧页面内容。
- 任务目的: 对应 PRD/design 中“移除旧入口 `/site/index`”的目标。
- 实现入口: controllers/SiteController.php:14 actionIndex(), views/site/index.php:119 old shell, views/site/_app-card.php:20 switch card branch
- 期望行为: `SiteController::actionIndex()` 删除或显式跳转到新有效入口；旧 `views/site/index.php` 和 `views/site/_app-card.php` 被删除；项目内不再引用旧首页和旧卡片。
- 范围边界:
  - 必须: 保留错误页可用，避免影响 `views/site/error.php`。
  - 不能: 新增另一个旧式入口页面替代 `/site/index`。
  - 不做: 不新增业务首页能力。
- 验收标准:
  1. `test ! -f views/site/index.php && test ! -f views/site/_app-card.php` → 退出码为 0。
  2. `! grep -RIn "_app-card\\|layout = 'main'\\|views/site/index.php" controllers/SiteController.php views modules common config` → 无旧入口命中且退出码为 0。
  3. `php -l controllers/SiteController.php` → 输出 `No syntax errors detected`。

## task-07 · 强化全局 module-admin 后台布局骨架
- 状态: done
- 依赖: task-03
- 文件范围:
  - views/layouts/module-admin.php
  - views/layouts/module-admin/_navbar.php
  - views/layouts/module-admin/_sidebar.php
  - views/layouts/module-admin/_breadcrumbs.php
  - views/layouts/module-admin/_footer.php
- 关键约束:
  - 不能在全局布局中写死 ICP 文案、ICP 路由或 ICP 私有资源。
  - 不能把应用选择页纳入该后台布局。
  - 必须通过 `moduleAdmin` 上下文读取 brand、menu、breadcrumbs、assetClass 和 bodyClass。
- 任务目的: 对应 design 中“后台页面统一使用全局 `@app/views/layouts/module-admin` AdminLTE 布局体系”的目标。
- 实现入口: views/layouts/module-admin.php:31 bodyClasses, views/layouts/module-admin.php:54 partial render, views/layouts/module-admin/_navbar.php:77 navbar, views/layouts/module-admin/_sidebar.php:196 sidebar, views/layouts/module-admin/_footer.php:18 footer
- 期望行为: Home RBAC、ICP、Beian 等后台页面都由同一套 `module-admin` 布局和局部视图渲染；模块差异仅来自上下文配置注入，不依赖旧 `views/layouts/main.php` 或 ICP wrapper。
- 范围边界:
  - 必须: 保留 AdminLTE 结构、菜单 active、用户入口、面包屑和 footer 的通用能力。
  - 不能: 引用 `modules/icp/views/layouts/*` 或旧 `views/layouts/sidebar.php`、`footer.php`。
  - 不做: 不重写具体业务页面内容。
- 验收标准:
  1. `php -l views/layouts/module-admin.php && php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php && php -l views/layouts/module-admin/_breadcrumbs.php && php -l views/layouts/module-admin/_footer.php` → 均输出 `No syntax errors detected`。
  2. `! grep -RIn "ICP 管理后台\\|/icp/default/index\\|IcpAsset" views/layouts/module-admin.php views/layouts/module-admin` → 无全局布局写死 ICP 命中且退出码为 0。
  3. `grep -RIn "moduleAdmin\\|assetClass\\|bodyClass\\|moduleAdminMenu" views/layouts/module-admin.php views/layouts/module-admin` → 能命中上下文读取。

## task-08 · 移除 ICP 私有后台 layout wrapper 并配置化模块上下文
- 状态: done
- 依赖: task-07
- 文件范围:
  - common/services/rbac/ModuleAdminContextResolver.php
  - config/admin-menu.php
  - modules/icp/Module.php
  - modules/icp/views/layouts/admin.php
  - scripts/check-rbac.sh
- 关键约束:
  - 不能继续通过 `modules/icp/views/layouts/admin.php` 包装全局布局。
  - 不能让 `modules/icp/Module.php` 保留 `public $layout = 'admin'` 指向私有 wrapper。
  - 必须把 ICP 独有 brand、footer、assetClass、bodyClass 等差异放到可由 resolver 读取的模块上下文。
- 任务目的: 对应 design 中“模块差异通过 `ModuleAdminContextResolver`、`config/admin-menu.php` 注入，删除 ICP 私有布局入口”的目标。
- 实现入口: common/services/rbac/ModuleAdminContextResolver.php:49 context result, config/admin-menu.php:53 modules config, modules/icp/Module.php:10 layout, modules/icp/views/layouts/admin.php:20 wrapper context, scripts/check-rbac.sh:49 required_files
- 期望行为: ICP 模块不再声明私有 `admin` 布局；resolver 对 ICP、Beian、Home RBAC 都解析到全局 `@app/views/layouts/module-admin`；删除 ICP wrapper 后 `check-rbac.sh` 不再要求该文件存在。
- 范围边界:
  - 必须: 保留 ICP 原有品牌、菜单、资源和 bodyClass 的等价配置能力。
  - 不能: 复制一套新的 ICP 私有 navbar/sidebar/breadcrumbs/footer。
  - 不做: 不迁移不存在的 ICP 私有局部视图；仅确保无残留引用。
- 验收标准:
  1. `test ! -f modules/icp/views/layouts/admin.php` → 退出码为 0。
  2. `! grep -RIn "layout = 'admin'\\|views/layouts/admin\\|modules/icp/views/layouts/admin" modules common config views scripts` → 无输出且退出码为 0。
  3. `php tests/rbac/ModuleAdminContextResolverSmoke.php && bash scripts/check-rbac.sh` → 均退出码为 0。

## task-09 · 删除旧全局后台壳模板并清理 AppAsset 依赖
- 状态: done
- 依赖: task-06, task-07, task-08
- 文件范围:
  - views/layouts/main.php
  - views/layouts/sidebar.php
  - views/layouts/footer.php
  - assets/AppAsset.php
- 关键约束:
  - 不能在删除旧模板后留下任何 `$this->layout = 'main'`、`render('sidebar')`、`render('footer')` 引用。
  - 不能误删仍被登录页、RBAC 表单或 `module-admin` 布局使用的资源依赖。
  - 必须让旧 sidebar/footer 与旧 `site/index` 绑定的资源路径彻底退出后台渲染链路。
- 任务目的: 对应 PRD/design 中“移除旧后台模板并统一后台布局体系”的目标。
- 实现入口: views/layouts/main.php:6 AppAsset register, views/layouts/main.php:34 sidebar render, views/layouts/footer.php:6 footer, assets/AppAsset.php:7 class AppAsset
- 期望行为: 旧 `views/layouts/main.php`、`views/layouts/sidebar.php`、`views/layouts/footer.php` 被删除；`AppAsset` 仅保留仍被项目实际页面需要的共享依赖，不承担旧后台壳样式脚本职责。
- 范围边界:
  - 必须: 删除前确认全项目无旧模板引用，删除后静态检查覆盖残留引用。
  - 不能: 删除 `AdminLteAsset`、`ModuleAdminAsset`、`LoginAsset` 等仍被现有页面使用的资源类。
  - 不做: 不调整 AdminLTE 第三方资源版本。
- 验收标准:
  1. `test ! -f views/layouts/main.php && test ! -f views/layouts/sidebar.php && test ! -f views/layouts/footer.php` → 退出码为 0。
  2. `! grep -RIn "views/layouts/main\\|layout = 'main'\\|render('sidebar')\\|render('footer')" controllers modules common views assets config tests scripts` → 无输出且退出码为 0。
  3. `php -l assets/AppAsset.php` → 输出 `No syntax errors detected`。

## task-10 · 覆盖应用授权与超级管理员边界 smoke
- 状态: done
- 依赖: task-02, task-03
- 文件范围:
  - tests/auth/ApplicationAccessSmoke.php
  - tests/auth/SuperAdminPermissionSmoke.php
- 关键约束:
  - 不能通过覆写测试服务的方式绕开 `Staff::getAuthorizedAppIds()` 主路径而遗漏真实授权来源。
  - 不能让 `type=99` 测试只覆盖动作权限绕过，必须同时覆盖未授权应用拒绝。
  - 必须覆盖存在 `staff_role.app_id` 但 `staff.app_ids` 未授权时应用列表不展示该应用。
- 任务目的: 对应 design 中“防止 `staff_role.app_id` 重新成为应用授权来源”和“超级管理员边界”的测试目标。
- 实现入口: tests/auth/ApplicationAccessSmoke.php:79 staff fixture, tests/auth/ApplicationAccessSmoke.php:93 service override, tests/auth/SuperAdminPermissionSmoke.php:121 beforeAction cases
- 期望行为: `ApplicationAccessSmoke` 使用带 `app_ids` 的员工模型验证多应用授权、模块可解析过滤、`staff_role` 不增权和超级管理员不增权；`SuperAdminPermissionSmoke` 验证未授权当前应用拒绝、授权应用内动作权限可绕过。
- 范围边界:
  - 必须: 覆盖普通员工和超级管理员两类身份。
  - 不能: 依赖真实数据库中的生产数据。
  - 不做: 不写浏览器级端到端测试。
- 验收标准:
  1. `grep -n "app_ids\\|StaffRole\\|TYPE_ADMIN\\|hasApp" tests/auth/ApplicationAccessSmoke.php tests/auth/SuperAdminPermissionSmoke.php` → 能命中新增覆盖点。
  2. `php tests/auth/ApplicationAccessSmoke.php && php tests/auth/SuperAdminPermissionSmoke.php` → 分别输出 smoke passed。
  3. `php -l tests/auth/ApplicationAccessSmoke.php && php -l tests/auth/SuperAdminPermissionSmoke.php` → 均输出 `No syntax errors detected`。

## task-11 · 更新认证静态检查和 check-auth 脚本
- 状态: done
- 依赖: task-04, task-06, task-09, task-10
- 文件范围:
  - scripts/check-auth.sh
  - tests/auth/LoginStaticCheck.php
  - tests/auth/GlobalLoginGuardStaticCheck.php
- 关键约束:
  - 不能继续要求 `DefaultController::actionSwitchApplication()` 调用 `staffAuth->switchApplication()`。
  - 不能允许 `/home/default/switch-application`、前端 fetch 提交、`ApplicationAccessService` 引用 `StaffRole` 或旧布局引用残留通过检查。
  - 必须把新增/调整后的应用授权、登录、应用选择和静态检查脚本纳入 `scripts/check-auth.sh`。
- 任务目的: 对应 design 中“增加静态检查防止旧授权来源和旧入口回归”的目标。
- 实现入口: scripts/check-auth.sh:48 application_view, scripts/check-auth.sh:69 actionSwitchApplication check, tests/auth/LoginStaticCheck.php:10 targets, tests/auth/GlobalLoginGuardStaticCheck.php:10 webConfig
- 期望行为: `check-auth.sh` 校验应用选择页不含切换接口/POST/fetch，不含旧卡片，不含旧布局引用；校验 `ApplicationAccessService` 不引用 `StaffRole`，并执行更新后的 smoke tests。
- 范围边界:
  - 必须: 保留既有登录静态检查、全局登录守卫检查和超级管理员安全检查。
  - 不能: 通过放宽脚本跳过原有认证 smoke。
  - 不做: 不把静态检查扩大到与本版本无关的业务模块实现细节。
- 验收标准:
  1. `grep -n "switch-application\\|StaffRole\\|views/layouts/main.php\\|modules/icp/views/layouts/admin.php" scripts/check-auth.sh tests/auth/LoginStaticCheck.php tests/auth/GlobalLoginGuardStaticCheck.php` → 能命中禁止项检查。
  2. `bash scripts/check-auth.sh` → 输出 `Auth static checks and smoke tests passed.`。
  3. `php -l tests/auth/LoginStaticCheck.php && php -l tests/auth/GlobalLoginGuardStaticCheck.php` → 均输出 `No syntax errors detected`。

## task-12 · 版本级回归验证与引用清理兜底
- 状态: done
- 依赖: task-01, task-02, task-03, task-04, task-05, task-06, task-07, task-08, task-09, task-10, task-11
- 文件范围:
  - scripts/check-auth.sh
  - scripts/check-rbac.sh
  - tests/auth/ApplicationAccessSmoke.php
  - tests/auth/SuperAdminPermissionSmoke.php
  - tests/rbac/ModuleAdminLayoutSmoke.php
- 关键约束:
  - 不能只做人工检查，必须提供可重复执行的脚本级验收。
  - 不能留下旧入口、旧模板、旧切换接口或 `staff_role.app_id` 应用授权计算残留。
  - 必须覆盖登录、应用列表、无应用 403、单应用跳转、多应用直链、RBAC 角色绑定和超级管理员边界的静态或 smoke 验证。
- 任务目的: 对应 PRD/design 中“兼容性、安全和可维护性回归验证”的目标。
- 实现入口: scripts/check-auth.sh:112 smoke execution, scripts/check-rbac.sh:7 required_files, tests/rbac/ModuleAdminLayoutSmoke.php:38 renderFile()
- 期望行为: 版本验收脚本在清理旧文件后仍可一次性通过；静态 grep 能阻止旧 switch 接口、旧 site 入口、旧布局和 `ApplicationAccessService` 的 `StaffRole` 依赖回归。
- 范围边界:
  - 必须: 运行认证和 RBAC 两类现有检查脚本，并补齐因删除文件导致的脚本必备文件列表。
  - 不能: 为了通过检查恢复旧文件或旧路由。
  - 不做: 不新增数据库迁移执行环境依赖的集成测试。
- 验收标准:
  1. `bash scripts/check-auth.sh && bash scripts/check-rbac.sh` → 均退出码为 0。
  2. `! grep -RIn "home/default/switch-application\\|views/layouts/main.php\\|views/site/index.php\\|modules/icp/views/layouts/admin.php" common modules controllers views config tests scripts` → 无输出且退出码为 0。
  3. `! grep -n "StaffRole" common/services/auth/ApplicationAccessService.php` → 无输出且退出码为 0。
