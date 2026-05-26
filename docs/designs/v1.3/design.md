# v1.3 设计文档：入口清理、应用选择直跳与应用授权边界收敛

## 1. 整体方案概述

本版本采用“后端一次计算可访问应用、前端只做链接直跳、角色绑定只服务当前应用权限、后台布局全局化”的方案：员工可访问应用由 `staff` 表新增的授权应用列表字段统一表达，`ApplicationAccessService` 只读取该字段并与 `params['applications']`、模块上下文解析结果取交集；应用选择页渲染服务端过滤后的 `homeUrl` 链接，不再调用应用切换接口；后台入口和布局统一收敛到全局 AdminLTE 后台布局，删除旧 `site/index` 页面、旧全局后台模板和 ICP 私有布局 wrapper，避免旧入口、旧样式和旧授权语义继续被新流程复用。

## 2. 涉及模块与改动范围

- 修改 `migrations/m260522_000300_create_rbac_tables.php`
  - 在初始 RBAC 表结构中为 `staff` 表补充 `app_ids` 字段定义，便于新环境直接具备员工多应用授权能力。
  - 初始 RBAC 表结构不再创建 `staff.app_id`，初始化种子员工直接写入 `app_ids`。

- 新建 `migrations/m260526_000400_add_staff_app_ids.php`
  - 为已有环境的 `staff` 表新增 `app_ids` 字段。
  - 数据迁移时将历史 `staff.app_id` 写入 `app_ids`，确保升级后原有员工至少保留原应用访问入口。
  - 回填完成后删除历史 `staff.app_id` 字段，并将员工手机号唯一约束调整为 `merchant_id + mobile`。
  - 迁移只处理员工应用授权字段，不改 `staff_role`、`role`、`action` 的应用上下文字段。

- 修改 `common/models/rbac/Staff.php`
  - 增加 `app_ids` 属性说明、校验规则和字段标签。
  - 增加标准化授权应用列表的方法，例如 `getAuthorizedAppIds()`、`setAuthorizedAppIds()`、`hasAuthorizedApp()`。
  - `app_ids` 是员工应用授权的唯一来源；模型不再读取或回退 `staff.app_id`。
  - 部门、直属上级等仍按当前后台默认应用上下文处理，不把 `app_ids` 当作部门或角色范围。

- 修改 `common/services/auth/ApplicationAccessService.php`
  - 删除 `StaffRole` 依赖和通过 `staff_role.app_id` 推导可访问应用的逻辑。
  - `getAuthorizedAppIds()` 改为只读取 `Staff::getAuthorizedAppIds()`，并继续过滤停用员工。
  - `getAvailableApps()` 继续与 `params['applications']`、`ModuleAdminContextResolver` 取交集，避免仅有字段值但模块不可用时展示入口。
  - `type=99` 不增加额外应用，超级管理员与普通员工使用同一应用授权来源。

- 修改 `common/services/auth/StaffAuthService.php`
  - 保留认证 Cookie 和当前应用 Cookie 机制，用于登录态和已进入应用的上下文识别。
  - `login()` 多应用场景继续返回应用选择页地址；单应用或显式合法 `appId` 仍可直接返回目标 `homeUrl`。
  - 移除或停用 `switchApplication()` 对外流程依赖；若方法保留为内部兼容，必须继续调用 `ApplicationAccessService::getApp()` 校验，不能恢复 `staff_role.app_id` 授权来源。
  - 身份创建时只在选定且已授权的当前应用下查询 `staff_role`、`role`、`action`。

- 修改 `common/services/auth/StaffIdentity.php`
  - 保留 `available_apps`、`current_app_id`、`hasApp()` 等能力，应用范围来自新的 `staff.app_ids` 计算结果。
  - 不新增可由前端提交的授权字段，身份内容仍由服务端根据员工记录重新生成。

- 修改 `common/models/rbac/StaffRole.php`
  - `validateStaff()` 改为校验员工存在、启用且 `Staff::hasAuthorizedApp($this->app_id)` 为真。
  - 保留 `validateRole()` 对当前 `app_id` 下角色存在性的校验。
  - 字段注释和模型说明明确 `app_id` 是角色绑定上下文，不是员工应用访问授权来源。

- 修改 `common/services/rbac/RbacService.php`
  - `getRoleIdsByStaffId()`、`bindStaffRole()`、`staffExists()` 等员工角色相关逻辑继续使用传入的当前 `appId` 查询 `staff_role` 和 `role`。
  - 员工存在性校验不再要求 `staff.app_id == 当前 appId`，而是要求员工启用且 `staff.app_ids` 包含当前 `appId`。
  - `canAccess()` 保持顺序：基础参数校验、当前应用一致性校验、超级管理员短路、普通角色权限匹配。

- 修改 `common/components/StaffBaseController.php`
  - 保持进入后台动作前先解析目标模块 `app_id`，再调用 `staffAuth->canAccessApp($requiredAppId)`。
  - 当前应用上下文不可解析或不在员工授权范围内时直接拒绝，不进入角色权限查询。
  - 超级管理员动作权限短路仍只在应用访问校验之后生效。

- 修改 `modules/home/controllers/DefaultController.php`
  - 删除 `actionSwitchApplication()` 和与其配套的请求体解析、JSON 失败响应等私有方法。
  - `actionApplication()` 对无可用应用使用独立流程页输出；多应用时传入已过滤应用列表；单应用可继续直接跳转该应用 `homeUrl`。
  - 不再为应用选择流程生成切换接口 URL 或接受前端提交的 `app_id`。

- 修改 `modules/home/views/default/application.php`
  - 应用项由 `<button data-app-switch>` 改为普通链接，`href` 使用服务端传入的 `homeUrl`。
  - 删除内联 JS、CSRF 提交配置、`switchUrl`、`app_id` POST 逻辑和切换失败提示。
  - 保留独立完整 HTML、空状态和干净流程页样式，不引入后台 sidebar、footer、面包屑。

- 修改 `modules/home/views/default/forbidden.php`
  - 确认无可用应用提示能在独立布局下正常展示，并提供返回登录或应用选择的安全入口。

- 修改 `modules/home/controllers/rbac/StaffController.php`
  - 员工表单加载和保存时处理授权应用列表字段。
  - 新增/编辑员工时可选择多个已注册应用，保存到 `staff.app_ids`。
  - 角色绑定仍只绑定当前 RBAC 管理上下文的角色，不把角色选择结果写成应用访问范围。

- 修改 `modules/home/views/rbac/staff/form.php`
  - 增加“授权应用”多选控件，选项来自 `params['applications']` 中可解析的应用。
  - 角色绑定区域文案区分“授权应用”和“当前应用角色”，避免运维人员误解 `staff_role.app_id`。

- 修改 `web/js/rbac/staff.js`
  - 如现有交互需要根据部门过滤角色，保持原逻辑。
  - 新增授权应用多选不应驱动角色列表自动扩张；角色列表仍属于当前 RBAC 应用上下文。

- 修改 `config/web.php`
  - 删除 `home/default/switch-application` URL 规则。
  - 保留 `home/default/application` 作为应用选择页入口。

- 修改 `controllers/SiteController.php`
  - 删除 `actionIndex()` 或改为对新有效入口的显式跳转。
  - 不再设置 `$this->layout = 'main'` 或渲染旧 `views/site/index.php`。

- 删除 `views/site/index.php`
  - 移除旧 `/site/index` 页面内容和旧入口卡片。

- 删除 `views/site/_app-card.php`
  - 移除旧入口卡片 partial，防止后续应用选择页或后台入口继续复用旧样式与旧切换语义。

- 修改 `views/layouts/module-admin.php` 与 `views/layouts/module-admin/*`
  - 作为全局唯一后台 AdminLTE 布局体系保留并强化。
  - 原 ICP 后台样式、左侧菜单、顶部菜单、面包屑、footer 的通用结构上移到该全局布局体系。
  - 布局本身不写死 ICP；模块差异通过 `ModuleAdminContextResolver`、`config/admin-menu.php`、`assetClass`、`bodyClass`、brand、menu 和 breadcrumbs 注入。
  - Home RBAC、ICP、Beian 等后台页面都通过该布局体系渲染。

- 修改 `common/services/rbac/ModuleAdminContextResolver.php`
  - 继续作为模块上下文解析入口。
  - 确保不同模块都解析到全局后台布局 `@app/views/layouts/module-admin`。
  - ICP 专属资源类、brand、bodyClass、默认入口等从模块上下文配置注入，而不是依赖 ICP 私有 layout wrapper。

- 修改 `config/admin-menu.php`
  - 确保 ICP、Beian 等模块的布局上下文信息集中维护。
  - 如果当前 ICP 私有 layout 中存在独有 brand、footer、assetClass、bodyClass 等配置，迁移到这里或 `ModuleAdminContextResolver` 可读取的模块 context 中。

- 修改 `modules/icp/Module.php`
  - 不再使用模块私有 `public $layout = 'admin'` 指向 `modules/icp/views/layouts/admin.php`。
  - 改为通过控制器基类或模块上下文统一使用全局 `@app/views/layouts/module-admin`。

- 删除 `modules/icp/views/layouts/admin.php`
  - 该文件目前只是 ICP wrapper，内部再 render 全局 `views/layouts/module-admin.php`。
  - 删除后避免出现“全局后台布局”和“ICP 私有后台布局”两套入口。

- 删除或迁移 `modules/icp/views/layouts/_navbar.php`、`_sidebar.php`、`_breadcrumbs.php`、`_footer.php`
  - 若仍有未迁移的 ICP 私有局部视图，统一迁移到 `views/layouts/module-admin/*` 或配置化上下文。
  - 迁移后删除私有局部视图，防止后续继续引用旧布局体系。

- 删除 `views/layouts/main.php`
  - 移除旧全局后台壳模板。

- 删除 `views/layouts/sidebar.php`
  - 移除旧模板绑定的 sidebar。

- 删除 `views/layouts/footer.php`
  - 移除旧模板绑定的 footer。

- 修改 `assets/AppAsset.php`
  - 清理仅服务旧 `views/layouts/main.php`、旧 sidebar/footer 或旧 `site/index` 的样式和脚本依赖。
  - 保留仍被登录页、RBAC 表单或模块 AdminLTE 布局使用的资源依赖，避免误删共享资源。

- 保持应用选择页独立
  - 应用选择页不纳入全局后台布局，也不纳入 ICP 后台布局。
  - 它仍然是独立干净流程页，只展示可访问应用直链。

- 修改 `tests/auth/ApplicationAccessSmoke.php`
  - 覆盖 `staff.app_ids` 多应用授权来源。
  - 覆盖存在 `staff_role.app_id` 但 `staff.app_ids` 未授权时，应用列表不展示该应用。
  - 覆盖 `type=99` 只能看到 `staff.app_ids` 授权且模块可解析的应用。

- 修改 `tests/auth/SuperAdminPermissionSmoke.php`
  - 保留超级管理员先受应用范围约束、再绕过动作权限的断言。
  - 增加当前应用不在 `available_apps` 时拒绝的用例。

- 修改 `tests/auth/LoginStaticCheck.php`、`tests/auth/GlobalLoginGuardStaticCheck.php` 或新增静态检查
  - 检查代码中不再出现 `/home/default/switch-application` 路由规则和前端 fetch 提交。
  - 检查 `ApplicationAccessService` 不再引用 `StaffRole`。
  - 检查旧 `views/layouts/main.php`、`views/site/index.php`、`modules/icp/views/layouts/admin.php` 不再被控制器或视图渲染。

- 修改 `scripts/check-auth.sh`
  - 纳入新增/调整后的应用授权、登录、应用选择和静态检查脚本。
  - 增加 grep 级检查，防止 `staff_role.app_id` 重新出现在应用列表授权计算中。

## 3. 数据设计

涉及 DB 改动。

DDL：

```sql
ALTER TABLE `staff`
  ADD COLUMN `app_ids` varchar(500) NOT NULL DEFAULT '' COMMENT '授权应用ID列表，英文逗号分隔' AFTER `app_id`;

UPDATE `staff`
SET `app_ids` = CAST(`app_id` AS CHAR)
WHERE `app_ids` = '' AND `app_id` > 0;

ALTER TABLE `staff` DROP INDEX `uk_staff_mobile_scope`;
ALTER TABLE `staff` DROP COLUMN `app_id`;
ALTER TABLE `staff` ADD UNIQUE INDEX `uk_staff_mobile_scope` (`merchant_id`, `mobile`);
```

字段说明：

- `staff.app_ids`
  - 员工可访问应用的唯一授权来源。
  - 存储格式为升序、去重后的正整数 ID，使用英文逗号分隔，例如 `1`、`1,2`。
  - 空字符串表示未授权任何应用；运行时代码不再回退或读取历史 `staff.app_id`。
  - 写入时必须经过模型方法标准化，过滤非正整数、重复值和未注册应用 ID。

- `staff.app_id`
  - 本版本删除该字段。
  - 仅在迁移阶段作为历史数据回填来源，回填到 `staff.app_ids` 后立即移除。
  - 后续员工应用授权、员工查询和模型校验都不能再依赖该字段。

- `staff_role.app_id`
  - 不变更表结构。
  - 语义收窄为“员工在某应用下绑定角色”的上下文字段。
  - 不参与应用选择页、默认应用判断、可访问应用列表计算。

索引策略：

- 本版本不新增 `app_ids` 索引。
- 理由是应用选择按登录员工单行读取后在 PHP 内解析，典型查询不会按 `app_ids` 反向检索员工集合；给逗号分隔字段加普通索引也无法可靠服务包含查询。
- 删除 `staff.app_id` 后，`uk_staff_mobile_scope` 调整为 `(merchant_id, mobile)`；登录名唯一约束保持不变。

迁移方案：

1. 新增迁移文件为已有 `staff` 表添加 `app_ids`。
2. 执行数据回填：

```sql
UPDATE `staff`
SET `app_ids` = CAST(`app_id` AS CHAR)
WHERE `app_ids` = '' AND `app_id` > 0;
```

3. 删除旧 `uk_staff_mobile_scope (merchant_id, app_id, mobile)`，删除 `staff.app_id`，重建 `uk_staff_mobile_scope (merchant_id, mobile)`。
4. 对测试种子和初始迁移补写 `app_ids`，确保新库和升级库行为一致。
5. 部署顺序为先迁移数据库，再发布代码；代码读取阶段不兼容缺失 `app_ids` 的旧表结构。
6. 回滚迁移会用 `app_ids` 的第一个应用恢复 `app_id`，再删除 `app_ids`；多应用授权信息会丢失，因此生产回滚前需先导出员工授权列表。

## 4. 接口设计

涉及 Web 路由调整，不新增开放 API。

- 保留应用选择页
  - 路径：`/home/default/application`
  - 方法：`GET`
  - 鉴权要求：必须存在有效员工登录态；未登录跳转 `/home/user/login`。
  - 请求参数：无。
  - 响应：
    - 0 个可访问应用：HTTP 403，渲染独立无权限/空状态页面。
    - 1 个可访问应用：HTTP 302，跳转该应用 `homeUrl`。
    - 多个可访问应用：HTTP 200，渲染独立应用选择页，每个应用为服务端生成的 `homeUrl` 链接。
  - HTML 示例：

```html
<a class="application-button" href="/icp">
  <span class="application-button__name">ICP</span>
  <span class="application-button__module">icp</span>
  <span class="application-button__summary">ICP Platform</span>
</a>
```

- 删除应用切换接口
  - 路径：`/home/default/switch-application`
  - 原方法：`POST`
  - 调整：删除 URL 规则、控制器 action 和前端调用。
  - 升级后历史请求应由 Yii 路由返回 404，或在控制器中保留短期兼容分支返回 410；不能继续执行应用切换和发放当前应用 Cookie。
  - 兼容错误响应示例：

```json
{
  "success": false,
  "code": "APPLICATION_SWITCH_REMOVED",
  "message": "应用切换接口已下线，请通过应用选择页直接进入应用。",
  "data": []
}
```

- 后台目标应用访问
  - 路径示例：`/icp`、`/beian`、`/home/{module}/rbac/{controller}/{action}`
  - 方法：沿用现有后台页面或动作定义。
  - 布局要求：后台页面统一使用全局 `@app/views/layouts/module-admin` AdminLTE 布局，模块差异由上下文配置注入。
  - 鉴权要求：必须登录，且目标模块解析出的 `app_id` 必须包含在员工 `staff.app_ids` 授权范围内。
  - 错误码：
    - HTML 请求：无登录跳转登录页；无应用或动作权限跳转 `/home/default/forbidden`。
    - JSON/AJAX 请求：沿用 `UNAUTHENTICATED`、`PERMISSION_DENIED`。

## 5. 关键技术决策

- 使用 `staff.app_ids` 而不是继续复用 `staff_role.app_id`
  - `staff_role.app_id` 是角色绑定上下文，天然依赖角色配置；把它反向当作应用授权会导致“有角色记录就能看到应用入口”。
  - 员工应用授权需要独立于角色绑定存在，员工可以被授权进入某应用但暂时没有任何角色，此时可以看到入口但进入具体功能仍受 RBAC 限制。

- 使用 `varchar` 逗号分隔列表而不是 JSON 字段
  - 当前项目的迁移和模型以简单整数字段为主，未体现对 MySQL JSON 能力的依赖。
  - 应用授权读取是单员工、低频、小集合场景，标准化字符串足够，且对旧 MySQL/MariaDB 兼容性更好。
  - 所有读写必须集中在 `Staff` 模型方法，避免业务代码散落字符串解析。

- 删除 `staff.app_id`，只保留 `staff.app_ids` 作为员工应用授权来源
  - 本版本目标就是解决员工单应用字段造成的授权表达混乱，因此不能继续保留旧字段作为兼容路径。
  - `staff_role.app_id`、`role.app_id`、`action.app_id`、`department.app_id` 仍保留，它们表示应用内 RBAC 上下文，不表示员工能访问哪些应用。
  - 删除旧字段后，员工查询、直属上级、部门校验和角色绑定都必须显式区分“员工是否存在”和“员工是否授权当前应用”。

- 应用选择页使用直链而不是隐藏提交切换接口
  - 服务端渲染前已经过滤出可访问应用，前端不需要再次提交 `app_id`。
  - 直接进入目标 `homeUrl` 后，目标模块仍会通过 `StaffBaseController` 和 `staffAuth->canAccessApp()` 做服务端校验。
  - 前端修改链接或手工访问未授权应用不会绕过服务端边界。

- 将后台布局上移为全局布局，而不是保留 ICP 私有 wrapper
  - 现有 `modules/icp/views/layouts/admin.php` 已经只是包装全局 `views/layouts/module-admin.php`，继续保留会制造两套布局入口。
  - 全局 `module-admin` 应承载 AdminLTE 后台骨架，ICP 只通过模块上下文提供 brand、menu、asset、bodyClass 等差异。
  - 这样 Beian、Home RBAC 和后续模块都能走同一个后台布局体系。

- 删除旧模板而不是继续绕开
  - v1.2 通过 `layout=false` 绕开旧 `views/layouts/main.php`，但旧模板、旧 sidebar/footer 和旧 `site/index` 仍可能被后续误引用。
  - 本版本目标是入口和布局职责收敛，因此应在完成引用迁移后删除旧实现。

- 超级管理员只绕过动作权限，不绕过应用授权
  - `type=99` 的判断必须发生在当前应用已解析且 `staff.app_ids` 授权通过之后。
  - 这保证高权限身份不能进入未授权应用，也不会因为缺少普通角色动作而影响其在已授权应用内的管理能力。

## 6. 风险与注意事项

- `ApplicationAccessService` 目前显式引用 `StaffRole` 推导应用列表，这是最关键的越权风险点；实现时必须删除该依赖，并用测试防止回归。

- `StaffRole::validateStaff()` 必须按员工启用状态和 `staff.app_ids` 授权校验，不能再通过 `staff.app_id` 判断是否属于当前应用。

- `RbacService::bindStaffRole()` 和 `getRoleIdsByStaffId()` 必须继续按当前应用查询角色绑定；不能因为员工有多个 `app_ids` 就跨应用绑定或读取所有角色。

- 应用选择页改成直链后，多应用用户进入目标应用时当前应用 Cookie 可能仍是旧值或为空；目标应用鉴权应以请求模块解析出的 `app_id` 与员工授权范围为准，必要时在成功进入目标应用时刷新当前应用 Cookie，但不能依赖选择页 POST。

- 删除 `/home/default/switch-application` 可能影响历史浏览器页面、自动化脚本或旧前端缓存；如需要兼容，应只返回 410/明确错误，不保留真实切换逻辑。

- 删除 `views/layouts/main.php` 和 `modules/icp/views/layouts/admin.php` 前必须先 grep 全项目引用，包括控制器 `$this->layout = 'main'`、模块 `$layout = 'admin'`、视图 `renderFile()` 和测试脚本；否则升级后会出现模板缺失异常。

- 全局 `module-admin` 布局不能写死 ICP 文案、ICP 路由或 ICP 资源；这些必须通过模块上下文注入，否则 Beian 和 Home RBAC 会被 ICP 品牌污染。

- `views/site/_app-card.php` 既被旧首页使用，也具备应用切换 button 分支；删除时要确认没有其他视图复用，否则会出现渲染错误。

- `staff.app_ids` 使用逗号分隔字段时，不能在业务查询里写 `LIKE '%1%'` 之类包含判断；授权判断必须读取员工记录后通过模型方法解析精确整数列表。

- 历史员工如果依赖 `staff_role.app_id` 获得额外应用入口，迁移后这些入口会消失；上线前需要用查询脚本对比 `staff.app_ids` 与 `staff_role.app_id` 差异，确认是否需要人工补写 `staff.app_ids`。

- `type=99` 用例要覆盖“授权应用内放行动作权限”和“未授权应用拒绝”两条路径，防止实现时把超级管理员重新变成跨应用身份。

- 静态检查只能发现明显引用残留，最终仍需要 smoke test 跑通登录、应用列表、无应用 403、单应用跳转、多应用直链、RBAC 角色绑定和超级管理员边界。
