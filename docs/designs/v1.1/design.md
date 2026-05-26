# v1.1 设计文档：staff type=99 应用内超级管理员授权

## 1. 整体方案概述

本版本采用“应用访问范围仍由现有登录态与应用授权服务判定，动作级 RBAC 授权在统一入口增加超级管理员短路”的方案：`staff.type = 99` 不参与应用列表扩张，也不生成全量权限资源，而是在当前请求已经通过目标 `app_id` 访问校验后，由统一授权判断识别超级管理员并跳过普通角色动作权限匹配。这样可以复用现有 `staff.app_id`、`staff_role.app_id`、`ApplicationAccessService`、`StaffBaseController` 和 `RbacService` 的边界控制，避免把 type=99 误实现成跨应用或跨商户权限，同时保证普通员工继续走原有 RBAC 角色动作授权路径。

## 2. 涉及模块与改动范围

- 修改 `common/services/auth/StaffIdentity.php`
  - 增加 `staff_type` 字段，构造时从登录员工数据读取并标准化为整数。
  - 增加只读方法，例如 `getStaffType()`、`isSuperAdmin()`，判断值使用 `Staff::TYPE_ADMIN` 或等价常量，不在调用方散落硬编码 `99`。
  - `toSafeArray()` 可暴露 `staff_type` 给服务端视图层使用，但前端展示不能据此扩张应用列表或展示未授权应用入口。

- 修改 `common/services/auth/ApplicationAccessService.php`
  - `createIdentity()` 写入 `staff_type`，保持 `available_apps` 仍只来自当前启用员工的 `staff.app_id` 与启用 `staff_role.app_id` 并集，再与 `params['applications']` 和可解析模块做交集。
  - 不因 `staff.type = 99` 增加任何额外 `app_id`，不新增全平台应用枚举逻辑。
  - 可增加面向测试的受保护拆分方法，便于验证超级管理员的应用范围与普通员工一致。

- 修改 `common/components/StaffAuthComponent.php`
  - 增加 `getIsSuperAdmin()` 或 `isSuperAdmin()` 代理方法，统一从当前 `StaffIdentity` 或当前 `Staff` 判断员工类型。
  - 该方法只表达员工类型，不包含应用授权结论；调用处必须先拿到目标 `app_id` 并完成应用访问校验。

- 修改 `common/components/StaffBaseController.php`
  - 保持 `beforeAction()` 顺序为：登录态校验 → `requiredAppId()` 解析 → `staffAuth->canAccessApp($requiredAppId)` 应用访问校验 → 动作权限校验。
  - 在 `canAccessCurrentAction()` 内增加超级管理员分支：仅当 `requiredAppId()` 已有效且当前身份是 `type=99` 时返回 true，跳过 `identity->permissions` 列表匹配。
  - 对 `requiredAppId() <= 0`、目标应用不可访问、请求无法归属应用的情况继续拒绝，不允许仅凭员工类型放行。
  - 保留普通员工现有权限匹配逻辑，确保 `type != 99` 行为不变化。

- 修改 `common/services/rbac/RbacService.php`
  - 在 `canAccess($identity, string $route, int $appId)` 中按同样顺序处理：基础参数校验 → 当前应用与目标 `appId` 一致性校验 → 超级管理员短路 → 角色与 action 权限匹配。
  - 增加私有辅助方法读取身份中的 `staff_type`，同时兼容对象和数组身份，避免破坏现有 smoke test 的数组调用方式。
  - 不修改 `getRoleIdsByStaffId()`、`getActionsByRoleIds()`、`saveRoleActions()`、`bindStaffRole()` 的数据语义；超级管理员绕过的是运行时动作授权，不是角色授权配置。

- 修改 `common/services/auth/StaffAuthService.php`
  - `createIdentity()` 保持查询当前应用的角色和权限用于普通员工、菜单过滤和审计上下文。
  - 不为超级管理员人工查询或填充全量 action 权限；超级管理员能力由授权判断短路表达，避免权限列表被误用于跨应用展示。
  - 若后续菜单需要展示应用内全部管理入口，应通过服务端授权判断或专用菜单过滤方法处理，而不是把所有 action url 写入身份权限。

- 修改 `views/layouts/module-admin/_sidebar.php`
  - 检查菜单权限过滤是否只依赖 `identity->permissions`。如果是，需要对当前应用内超级管理员放行菜单项，但仍只渲染当前模块上下文的菜单树。
  - 不允许把其他应用或未注册模块菜单加入当前侧边栏。

- 修改 `modules/home/controllers/rbac/*Controller.php`、`modules/icp/controllers/*Controller.php`
  - 不逐个控制器新增超级管理员判断，继续依赖 `StaffBaseController` 与 `RbacService` 的统一授权入口。
  - 如存在绕过基类的手写权限判断，改为调用统一授权服务，并传入明确的目标 `app_id`。

- 修改 `tests/auth/RbacPermissionSmoke.php`
  - 扩展用例覆盖 `staff_type=99` 在当前 `app_id` 内访问未配置 action 时放行。
  - 覆盖 `staff_type=99` 访问不同 `app_id`、空 route、无当前应用时仍拒绝。
  - 保留普通员工缺少 action 时拒绝、已有 action 时放行的原断言。

- 新建 `tests/auth/SuperAdminPermissionSmoke.php`
  - 以轻量假身份或可替换 service 覆盖 `StaffBaseController`/`RbacService` 关键顺序：先应用访问，后超级管理员动作授权。
  - 覆盖 `available_apps` 不包含目标 app、应用 cookie 被撤销后重新解析身份、批量目标 app 需要逐个校验的辅助方法或服务约定。

- 修改 `scripts/check-auth.sh`
  - 纳入新增/修改测试脚本。
  - 增加静态检查，避免出现直接将 `type=99` 作为全平台放行条件的明显写法，例如未同时出现 `canAccessApp` 或 `$appId` 校验的超级管理员判断。

- 不删除现有文件
  - 现有 RBAC 表结构、角色授权页面、应用选择页和登录页继续保留。
  - `Staff::TYPE_ADMIN = 99` 已存在，优先复用，不新增重复常量。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用“授权判断短路”而不是“给超级管理员填充全量权限列表”
  - 全量填充会让菜单、接口和审计代码误以为该员工真的拥有所有 RBAC action，后续跨应用或缓存场景容易扩散权限。
  - 短路只在明确目标 `app_id` 的授权入口生效，能强制保留“先应用范围、后动作权限”的边界。

- 使用 `Staff::TYPE_ADMIN` 作为唯一语义来源，不在业务代码散落数字 `99`
  - `Staff` 模型已经定义 `TYPE_ADMIN = 99`，继续复用可减少 magic number。
  - 测试可以断言常量行为，后续如类型枚举调整也只需改模型或统一辅助方法。

- 应用范围继续由 `ApplicationAccessService` 决定
  - 当前系统已经将可访问应用收敛为 `staff.app_id` 与启用 `staff_role.app_id` 的并集，并与应用注册表交集过滤。
  - 超级管理员只改变动作授权，不改变应用访问来源；没有角色绑定或所属应用关系的应用不能被 type=99 访问。

- 控制器不分散实现超级管理员逻辑
  - `StaffBaseController` 是后台页面和动作权限的主入口，`RbacService::canAccess()` 是服务层/测试可复用入口。
  - 分散到每个控制器会造成同一操作在页面、AJAX、服务调用中的放行差异，且容易遗漏批量操作或新增模块。

- 请求必须能明确绑定目标 `app_id`
  - 模块后台页面通过 `authModuleName()` 与 `params['applications']` 解析应用。
  - RBAC 公共页面通过 `/home/{module}/rbac/*` 的模块上下文解析应用。
  - 如果无法解析应用、应用未注册、应用上下文不支持，必须拒绝，不进入超级管理员短路。

- 批量操作必须逐个目标应用校验
  - 若当前版本已有跨应用批量管理入口，应在进入业务写操作前将目标资源按 `app_id` 展开校验。
  - 不能因为当前请求 app 可访问，就默认批量 payload 中的所有资源都属于该 app。

## 6. 风险与注意事项

- `StaffBaseController` 当前从 `identity->permissions` 做菜单和动作放行，超级管理员分支必须放在应用访问校验之后；一旦提前判断 `type=99`，会变成跨应用放行。

- `RbacService::canAccess()` 目前会在角色为空时直接拒绝。新增超级管理员短路应放在角色查询之前，否则没有绑定角色但拥有所属应用的 `type=99` 员工仍会被错误拒绝。

- `StaffIdentity` 来源于服务端根据 Cookie 中的 uid 重新查询员工，不应信任前端提交的 `staff_type`。任何请求参数中的员工类型都不能参与授权。

- 菜单展示只能在当前模块菜单树内放行超级管理员可见项，不能因为超级管理员身份展示所有 `params['applications']` 或其他模块菜单。

- 应用授权撤销需要即时生效。现有身份解析每次会重新计算可访问应用并校验应用 Cookie；实现时不能把超级管理员可访问应用长期缓存到 Cookie。

- 普通员工兼容性要求高。`type=1` 或其他非 99 类型必须继续依赖角色、角色 action 和 action url 匹配，不得因新增字段默认值或空值处理出现隐式放行。

- 审计日志和操作日志不需要在本版本新增表结构，但执行管理操作时仍应保留现有 uid、merchant_id、app_id、route 等上下文；如日志里需要标识超级管理员绕过 RBAC，可在后续版本扩展日志字段，不应阻塞本版本授权改造。

- 静态检查只能兜底明显错误，最终仍需要 smoke test 覆盖授权顺序，尤其是“当前 app 放行、其他 app 拒绝、无 app 拒绝、普通员工不变”四类断言。
