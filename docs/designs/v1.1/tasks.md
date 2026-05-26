# Tasks - v1.1

## task-01 · 贯通 staff_type 身份字段与超级管理员判断
- 状态: pending
- 依赖: 无
- 文件范围:
  - common/services/auth/StaffIdentity.php
  - common/services/auth/ApplicationAccessService.php
  - common/components/StaffAuthComponent.php
  - common/services/auth/StaffAuthService.php
  - common/models/rbac/Staff.php
- 关键约束:
  - 不能在调用方散落硬编码数字 99，必须复用 `Staff::TYPE_ADMIN`。
  - 必须保证 `available_apps` 仍只来自员工所属应用与启用角色应用的并集，不因 `staff_type` 扩张。
- 任务目的: 支撑 PRD 中 `staff.type = 99` 的身份识别，同时保留现有应用访问边界。
- 实现入口: common/services/auth/StaffIdentity.php:21、common/services/auth/ApplicationAccessService.php:64、common/components/StaffAuthComponent.php:40、common/services/auth/StaffAuthService.php:313
- 期望行为: 当前员工身份中包含标准化后的 `staff_type`，可通过统一方法判断是否超级管理员，且身份创建仍重新计算当前可访问应用。
- 范围边界:
  - 必须: 在 `StaffIdentity` 增加 `staff_type`、`getStaffType()`、`isSuperAdmin()`，并在 `toSafeArray()` 暴露服务端安全字段。
  - 不能: 不能让 `staff.type = 99` 自动获得所有 `params['applications']` 或未注册模块。
  - 不做: 不新增数据库字段、RBAC 表结构或重复的超级管理员常量。
- 验收标准:
  1. `grep -n "function isSuperAdmin" common/services/auth/StaffIdentity.php common/components/StaffAuthComponent.php` → 两个文件均有命中
  2. `grep -n "staff_type" common/services/auth/StaffIdentity.php common/services/auth/ApplicationAccessService.php` → 身份类与身份创建服务均有命中
  3. `php -l common/services/auth/StaffIdentity.php && php -l common/services/auth/ApplicationAccessService.php && php -l common/components/StaffAuthComponent.php && php -l common/services/auth/StaffAuthService.php` → 均输出 `No syntax errors detected`

## task-02 · 覆盖超级管理员不扩张应用范围
- 状态: pending
- 依赖: task-01
- 文件范围:
  - tests/auth/ApplicationAccessSmoke.php
  - common/services/auth/ApplicationAccessService.php
  - common/services/auth/StaffIdentity.php
  - common/models/rbac/Staff.php
- 关键约束:
  - 不能通过测试假数据把 `type=99` 解释为全平台应用授权。
  - 必须验证普通员工与超级管理员的可访问应用来源一致。
- 任务目的: 验证 PRD 中“超级管理员仍只能访问所属或被允许应用”的应用范围规则。
- 实现入口: tests/auth/ApplicationAccessSmoke.php:79、common/services/auth/ApplicationAccessService.php:13
- 期望行为: `type=99` 员工的身份可识别为超级管理员，但 `getAvailableApps()`、`canAccessApp()`、`createIdentity()` 仍只返回授权应用和可解析模块。
- 范围边界:
  - 必须: 在 smoke 中加入 `Staff::TYPE_ADMIN` 员工样本，断言 `staff_type` 写入身份且未授权 app 仍不可访问。
  - 不能: 不能修改应用配置过滤逻辑使缺失模块或未授权 app 出现在 `available_apps`。
  - 不做: 不覆盖 UI 应用入口展示细节，UI 菜单放行由后续任务处理。
- 验收标准:
  1. `grep -n "TYPE_ADMIN" tests/auth/ApplicationAccessSmoke.php` → 至少 1 条命中
  2. `grep -n "staff_type" tests/auth/ApplicationAccessSmoke.php` → 至少 1 条命中
  3. `php tests/auth/ApplicationAccessSmoke.php` → 输出 `ApplicationAccess smoke passed.`

## task-03 · 在 RbacService 增加应用内超级管理员动作授权短路
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/rbac/RbacService.php
  - common/services/auth/StaffIdentity.php
  - common/models/rbac/Staff.php
  - tests/auth/RbacPermissionSmoke.php
- 关键约束:
  - 不能把超级管理员短路放在基础参数校验或当前应用一致性校验之前。
  - 必须保持 `getRoleIdsByStaffId()`、`getActionsByRoleIds()`、`saveRoleActions()`、`bindStaffRole()` 的数据语义不变。
- 任务目的: 实现 PRD 中“授权应用内绕过普通 RBAC action，未授权应用仍拒绝”的服务层统一授权语义。
- 实现入口: common/services/rbac/RbacService.php:89、common/services/rbac/RbacService.php:444、tests/auth/RbacPermissionSmoke.php:49
- 期望行为: `canAccess($identity, $route, $appId)` 在 staff、merchant、route、app 参数有效且当前 app 匹配后，对 `staff_type=Staff::TYPE_ADMIN` 直接放行；普通员工继续按角色 action 匹配。
- 范围边界:
  - 必须: 增加兼容对象身份与数组身份的 `staff_type` 读取辅助逻辑。
  - 不能: 不能因为角色为空而提前拒绝当前 app 内的超级管理员。
  - 不做: 不给超级管理员写入全量 action URL，也不改角色授权配置写入流程。
- 验收标准:
  1. `grep -n "TYPE_ADMIN" common/services/rbac/RbacService.php tests/auth/RbacPermissionSmoke.php` → 两个文件均有命中
  2. `grep -n "staff_type" common/services/rbac/RbacService.php tests/auth/RbacPermissionSmoke.php` → 两个文件均有命中
  3. `php tests/auth/RbacPermissionSmoke.php` → 输出 `RbacPermission smoke passed.`

## task-04 · 在 StaffBaseController 保持先应用后动作授权顺序
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - common/components/StaffBaseController.php
  - common/components/StaffAuthComponent.php
  - common/services/auth/StaffIdentity.php
  - tests/auth/SuperAdminPermissionSmoke.php (新建)
- 关键约束:
  - 不能在 `requiredAppId() <= 0` 或 `canAccessApp()` 失败时仅凭超级管理员身份放行。
  - 必须保持登录态校验、应用解析、应用访问校验、动作权限校验的现有顺序。
- 任务目的: 落实 PRD/design 中后台页面和控制器入口的“先应用范围、后超级管理员动作授权”规则。
- 实现入口: common/components/StaffBaseController.php:17、common/components/StaffBaseController.php:83
- 期望行为: 当前请求已明确归属可访问 app 时，`staff_type=99` 可通过动作权限；请求无 app、app 不可访问或普通员工缺少 action 时仍拒绝。
- 范围边界:
  - 必须: 在 `canAccessCurrentAction()` 中基于当前身份的超级管理员判断短路动作权限，且该方法只在 `beforeAction()` 应用校验之后生效。
  - 不能: 不能逐个业务控制器新增超级管理员判断或绕开 `StaffBaseController`。
  - 不做: 不修改登录页、应用选择页或公共匿名路由规则。
- 验收标准:
  1. `grep -n "isSuperAdmin" common/components/StaffBaseController.php common/components/StaffAuthComponent.php` → 两个文件均有命中
  2. `test -f tests/auth/SuperAdminPermissionSmoke.php` → 返回 0
  3. `php tests/auth/SuperAdminPermissionSmoke.php` → 输出 `SuperAdminPermission smoke passed.`

## task-05 · 让当前模块菜单支持超级管理员应用内可见
- 状态: pending
- 依赖: task-01, task-04
- 文件范围:
  - common/services/rbac/ModuleMenuResolver.php
  - views/layouts/module-admin/_sidebar.php
  - common/services/auth/StaffIdentity.php
  - tests/auth/SuperAdminPermissionSmoke.php
  - tests/rbac/ModuleMenuResolverSmoke.php
- 关键约束:
  - 不能因为超级管理员身份渲染其他应用或未注册模块的菜单树。
  - 必须只在当前模块传入的菜单项内放行动作入口。
- 任务目的: 满足 design 中“超级管理员在当前应用内可见管理菜单，但不扩张应用菜单来源”的前端展示约束。
- 实现入口: common/services/rbac/ModuleMenuResolver.php:41、common/services/rbac/ModuleMenuResolver.php:267、views/layouts/module-admin/_sidebar.php:46
- 期望行为: `ModuleMenuResolver::filter()` 对当前模块菜单树识别超级管理员身份后保留菜单项；普通员工仍按 `identity->permissions` 过滤。
- 范围边界:
  - 必须: 菜单过滤支持对象身份和数组身份中的超级管理员标识。
  - 不能: 不能在 `_sidebar.php` 中自行拼装其他模块菜单或绕过 `ModuleMenuResolver`。
  - 不做: 不重构 `config/admin-menu.php` 的菜单结构，不改旧 ICP 私有侧边栏布局。
- 验收标准:
  1. `grep -n "isSuperAdmin\\|staff_type" common/services/rbac/ModuleMenuResolver.php` → 至少 1 条命中
  2. `php tests/rbac/ModuleMenuResolverSmoke.php` → 输出 `ModuleMenuResolver smoke passed.`
  3. `php tests/auth/SuperAdminPermissionSmoke.php` → 输出 `SuperAdminPermission smoke passed.`

## task-06 · 接入认证检查脚本并增加静态防误用检查
- 状态: pending
- 依赖: task-02, task-03, task-04, task-05
- 文件范围:
  - scripts/check-auth.sh
  - tests/auth/SuperAdminPermissionSmoke.php
  - tests/auth/ApplicationAccessSmoke.php
  - tests/auth/RbacPermissionSmoke.php
  - common/components/StaffBaseController.php
- 关键约束:
  - 不能允许出现仅凭 `type=99` 或 `TYPE_ADMIN` 且缺少 app 校验上下文的全平台放行写法。
  - 必须把新增 smoke 纳入 `scripts/check-auth.sh` 的必备文件与执行列表。
- 任务目的: 为本版本权限顺序和误用风险提供可重复执行的轻量回归入口。
- 实现入口: scripts/check-auth.sh:7、scripts/check-auth.sh:47
- 期望行为: `scripts/check-auth.sh` 会校验新增文件存在、PHP 语法通过、认证 smoke 全部通过，并用静态 grep 兜底检查明显的超级管理员全平台放行误写。
- 范围边界:
  - 必须: 新增静态检查覆盖 `common`、`modules`、`views` 中直接使用超级管理员判断的风险写法。
  - 不能: 不能在脚本中执行需要真实数据库写入或远端服务的命令。
  - 不做: 不替代人工安全 review，也不把静态检查扩展成完整 PHP AST 分析器。
- 验收标准:
  1. `grep -n "SuperAdminPermissionSmoke.php" scripts/check-auth.sh` → 至少 2 条命中
  2. `grep -n "TYPE_ADMIN\\|staff_type\\|isSuperAdmin" scripts/check-auth.sh` → 至少 1 条命中
  3. `bash scripts/check-auth.sh` → 输出 `Auth static checks and smoke tests passed.`
