# ICP Platform v0.8 设计文档

## 1. 整体方案概述

v0.8 采用“保留现有 home/RBAC 控制器实现 + 新增带模块上下文的 URL 规则 + 按上下文切换布局”的方案：RBAC 业务代码仍集中在 `modules/home/controllers/rbac` 和 `modules/home/views/rbac`，避免为 ICP 复制一套控制器、模型或视图；对外访问路径统一改为 `/home/{module_name}/rbac/*`，由 Yii URL rule 映射回现有 `home/rbac/*` 控制器，并把 `{module_name}` 作为模块上下文参数传入；RBAC 基础控制器根据上下文选择模块专用布局，`icp` 上下文使用 `modules/icp/views/layouts/admin.php`，从而复用 ICP 顶部栏、侧边栏、面包屑、资源和视觉样式。菜单、视图链接、表单 action、AJAX URL 和 active 判断统一通过上下文生成，不再生成普通 `/home/rbac/*`。

## 2. 涉及模块与改动范围

- 修改 `config/web.php`
  - 在 `urlManager.rules` 中新增 `/home/<module_name>/rbac/<controller>/<action>` 到 `home/rbac/<controller>/<action>` 的规则。
  - 保留现有 `home` 模块注册和 RBAC 控制器命名空间，不新增 `icp/rbac` 控制器副本。
  - 不为普通 `/home/rbac/*` 增加新的有效 pretty URL 入口；直接访问旧路径时由控制器上下文校验兜底拒绝。

- 修改 `config/params.php`
  - 新增 RBAC 模块上下文配置，例如 `rbacModuleContexts`。
  - 首期配置 `icp` 上下文，记录布局路径 `@app/modules/icp/views/layouts/admin`、菜单上下文名和默认入口。
  - 后续其他模块需要复用 `/home/{module_name}/rbac/*` 时，只通过配置扩展，不修改 RBAC 控制器结构。

- 新建 `common/helpers/rbac/RouteContextHelper.php`
  - 集中封装 RBAC 模块上下文解析、校验和 URL 生成。
  - 从当前请求参数 `module_name`、pathInfo 或显式参数中解析上下文，当前版本至少支持 `icp`。
  - 提供生成上下文路由数组的方法，把 `['/home/rbac/staff/index']` 这类内部控制器路由转换为带 `module_name` 的 URL 参数，交给 URL rule 生成 `/home/icp/rbac/staff/index`。
  - 提供旧路径判断能力，供控制器拒绝缺少模块上下文的 `/home/rbac/*` 访问。

- 修改 `modules/home/controllers/rbac/BaseController.php`
  - 在 `beforeAction()` 中解析并保存当前 RBAC 模块上下文。
  - 缺少上下文或上下文未配置时抛出 404，避免普通 `/home/rbac/*` 继续作为有效入口。
  - 当上下文为 `icp` 时，将控制器布局切换为 ICP 专用布局 `@app/modules/icp/views/layouts/admin`。
  - 向视图传递当前上下文、上下文 URL helper、面包屑父级等公共数据。
  - 增加 `rbacRoute()`、`rbacUrl()`、`redirectToRbac()` 一类受保护方法，控制器内部跳转必须自动带上当前 `module_name`。

- 修改 `modules/home/controllers/rbac/DepartmentController.php`
  - 将保存、启停后的 `redirect(['index'])` 等跳转改为通过 `BaseController` 的上下文跳转方法生成。
  - 渲染视图时传入当前上下文需要的 URL 数据，避免视图自行硬编码 `/home/rbac/department/*`。

- 修改 `modules/home/controllers/rbac/StaffController.php`
  - 将新增、编辑、启停后的跳转改为上下文跳转。
  - 渲染员工列表和表单时传入新增、编辑、状态切换、返回等上下文 URL。
  - 保持员工、角色绑定和状态变更业务逻辑不变。

- 修改 `modules/home/controllers/rbac/RoleController.php`
  - 将新增、编辑、启停后的跳转改为上下文跳转。
  - `by-department` AJAX 地址由上下文 URL 生成，保证 ICP 页面内联动请求仍停留在 `/home/icp/rbac/role/by-department`。
  - 保持角色树、同部门父级约束和状态逻辑不变。

- 修改 `modules/home/controllers/rbac/ActionController.php`
  - 将列表筛选、复制、新增、编辑、启停后的跳转和视图 URL 改为上下文生成。
  - 表单中的 action 路由字段示例仍可展示业务权限字符串，但页面跳转链接不得再指向 `/home/rbac/action/*`。

- 修改 `modules/home/controllers/rbac/AuthController.php`
  - 将 `roleByDepartmentUrl`、`actionsUrl`、`saveUrl` 改为当前上下文下的 URL。
  - 保持角色授权、权限树读取和保存接口逻辑不变。

- 修改 `modules/home/views/rbac/department/index.php`
  - 新增子部门、编辑、启停表单等链接全部改为使用控制器传入的上下文 URL 或 helper。
  - 页面主体结构和现有表格、树形片段不做业务改造。

- 修改 `modules/home/views/rbac/department/form.php`
  - 表单提交和返回链接保持当前上下文。
  - 不在视图中硬编码 `/home/rbac/department/index`。

- 修改 `modules/home/views/rbac/staff/index.php`
  - 新增员工、筛选表单、重置、编辑、启停表单全部改为上下文 URL。
  - `@web/js/rbac/staff.js` 注册方式不变。

- 修改 `modules/home/views/rbac/staff/form.php`
  - 返回链接使用上下文 URL。
  - 表单默认提交到当前 `/home/icp/rbac/staff/create|update` 页面，避免提交后回到旧路径。

- 修改 `modules/home/views/rbac/role/index.php`
  - 新增角色、新增子角色、编辑、启停表单全部改为上下文 URL。
  - 保持树形渲染和状态按钮行为不变。

- 修改 `modules/home/views/rbac/role/form.php`
  - `data-by-department-url` 改为控制器传入的上下文 URL。
  - 返回链接和表单提交保持当前上下文。

- 修改 `modules/home/views/rbac/action/index.php`
  - 新增权限、筛选表单、重置、编辑、复制、启停表单全部改为上下文 URL。
  - 搜索和分页继续使用当前控制器查询参数，不改变模型查询条件。

- 修改 `modules/home/views/rbac/action/form.php`
  - 返回链接使用上下文 URL。
  - 权限路径输入示例可继续说明内部 action 标识，但不得作为页面跳转地址生成旧 URL。

- 修改 `modules/home/views/rbac/auth/index.php`
  - 继续读取控制器传入的 `roleByDepartmentUrl`、`actionsUrl`、`saveUrl`，确保页面 AJAX 请求全部落在 `/home/icp/rbac/auth/*` 或 `/home/icp/rbac/role/*`。
  - 页面结构和授权树交互不做业务重写。

- 修改 `modules/home/views/rbac/_tree.php`
  - 部门树内新增子部门、编辑、启停表单改为上下文 URL。
  - 避免局部视图成为旧 `/home/rbac/*` 链接残留点。

- 修改 `modules/icp/config/menu.php`
  - 系统管理下 RBAC 分组的 route 和 activeRoutes 全部改为带 ICP 上下文的目标，例如 `['/home/rbac/staff/index', 'module_name' => 'icp']`，由 URL rule 生成 `/home/icp/rbac/staff/index`。
  - activeRoutes 改为匹配 `home/icp/rbac/*`、`home/icp/rbac/staff/*` 等 path 形态。
  - 保持系统管理下未实现的操作日志、登录日志、企微管理等占位项不变。

- 修改 `modules/icp/components/MenuHelper.php`
  - 确认 active 判断优先兼容 pathInfo 模式，使 `/home/icp/rbac/*` 可正确命中 ICP 菜单。
  - 如保留 route 匹配，需要同时允许配置中写入带模块上下文的 path 模式，避免 Yii 内部 route `home/rbac/*` 抢先匹配导致不同模块 active 混淆。

- 修改 `views/layouts/sidebar.php`
  - 移除全局布局里的普通 RBAC 菜单入口，或将其调整为明确的模块上下文入口。
  - 首选移除全局 RBAC 分组，避免首页、beian 或其它普通页面继续生成 `/home/rbac/*`。
  - 全局首页、ICP、备案入口保持原有行为。

- 修改 `scripts/check-rbac.sh`
  - 将新建 helper 和被改造的 ICP 菜单纳入必备文件或静态检查范围。
  - 增加 grep 检查，禁止 `modules/icp/config/menu.php`、`modules/home/views/rbac`、`views/layouts/sidebar.php` 中继续出现可点击的 `/home/rbac` 或 `['/home/rbac/...']` 旧入口。
  - 保留现有 PHP 语法检查和旧系统依赖检查。

- 不修改 `common/models/rbac/*`
  - RBAC 数据模型不因路由上下文变化而调整。

- 不修改 `common/services/rbac/RbacService.php`
  - 员工、角色、权限、授权保存等业务能力保持原实现。

- 不修改 `migrations/m260522_000300_create_rbac_tables.php`
  - 不新增表、不改字段、不迁移历史 seed action。
  - 数据库中 action 路径仍是权限资源标识，不作为本版本页面 URL 入口判断来源。

- 不修改 `web/js/rbac/*.js`
  - JS 继续读取 DOM 上的 `data-*` URL，URL 由 PHP 视图提供。
  - 如实现时发现某个 JS 内部拼接旧路径，必须改为读取 DOM 数据，不新增硬编码路径。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 保留 RBAC 控制器在 `home` 模块，而不是复制到 `modules/icp/controllers/rbac`
  - RBAC 的员工、部门、角色、权限和授权能力是同一套管理能力，复制控制器会导致业务修复和安全规则分叉。
  - URL rule 可以把 `/home/icp/rbac/*` 映射到现有控制器，同时保留模块上下文参数，能解决布局和菜单问题而不扩大业务代码面。

- 使用 URL rule 承载 `/home/{module_name}/rbac/*`，而不是把 `{module_name}` 写成普通 query string
  - PRD 要求地址栏体现模块上下文，path 形态比 `?module_name=icp` 更清晰。
  - Yii URL rule 可以同时支持解析和生成，视图只要传入 `module_name` 即可生成稳定路径。

- 在 `BaseController` 统一解析上下文和切换布局，而不是每个 RBAC 控制器自行判断
  - 所有 RBAC 页面都需要相同的上下文校验、布局选择、公共 URL 生成和旧路径拒绝逻辑。
  - 放在基类可以避免部门、员工、角色、权限、授权页面出现行为差异。

- `icp` 上下文使用 ICP 专用布局，而不是在 RBAC 视图中手动引入 ICP 侧边栏
  - ICP 顶部栏、左侧菜单、面包屑、footer 和专用 CSS 已由 `modules/icp/views/layouts/admin.php` 管理。
  - RBAC 视图应继续只输出内容区主体，避免出现双层布局、重复 content-header 或菜单 HTML 泄漏。

- 使用集中 helper 生成上下文 URL，而不是在每个视图手写 `/home/icp/rbac/*`
  - 当前版本只验收 ICP，但 PRD 要求路由形态支持后续模块复用。
  - helper 能把“内部控制器 route”和“外部上下文 path”分开，后续新增模块只改配置和菜单，不需要批量替换视图字符串。

- 普通 `/home/rbac/*` 选择 404 拒绝，而不是静默展示或继续套默认布局
  - PRD 明确普通路径不再作为有效访问形态。
  - 直接拒绝可以尽早暴露遗漏入口，避免用户误入无模块上下文的 RBAC 页面。
  - 如未来需要旧书签兼容，应单独设计显式重定向策略，不能让旧路径继续成为正常业务入口。

- 菜单 active 以 pathInfo 的 `home/{module_name}/rbac/*` 为准，而不是只看 Yii 内部 route
  - URL rule 映射后 Yii 内部 route 仍可能是 `home/rbac/staff/index`，仅用 route 无法区分 ICP 与未来其它模块。
  - pathInfo 带有真实模块上下文，适合作为 ICP 菜单高亮和父级展开依据。

- 不修改数据库 action seed
  - 现有 action 表中的 `home/rbac/*` 更接近权限资源标识，不是菜单跳转 URL。
  - 本版本目标是页面入口、布局和上下文，不应引入数据迁移风险。
  - 若后续权限校验需要按模块上下文区分 action，应另行设计权限资源模型和迁移方案。

## 6. 风险与注意事项

- Yii URL 生成时如果缺少 `module_name`，会退回内部 `home/rbac/*` 路由或生成不可预期地址；实现阶段必须逐一替换视图、控制器 redirect、筛选表单、局部视图和 AJAX URL。
- `redirect(['index'])`、`Html::a(['index'])`、`ActiveForm::begin()` 的默认行为容易丢失上下文；需要明确哪些表单可提交当前 URL，哪些链接必须使用上下文 helper。
- ICP 菜单 active 不能只依赖控制器 route，因为 `/home/icp/rbac/staff/index` 和未来 `/home/other/rbac/staff/index` 可能映射到同一内部 route。
- 使用 ICP 布局渲染 RBAC 页面时，视图中不要再输出全站侧边栏、顶部栏、content-wrapper 或重复 content-header，避免布局嵌套。
- 全局 `views/layouts/sidebar.php` 当前存在普通 RBAC 菜单，必须处理，否则仍会从首页生成旧路径入口。
- 旧 `/home/rbac/*` 若被外部书签直接访问会变为 404；这是本版本设计选择，需要验收时明确旧路径不再是有效入口。
- `web/js/rbac/*.js` 应继续从 DOM 读取 URL，不要在 JS 中新增 `/home/icp/rbac/*` 或 `/home/rbac/*` 硬编码。
- 如果未来其他模块也接入 RBAC，上下文配置需要同时声明布局、菜单 active 规则和默认入口；不能默认把未知模块套用 ICP 模板。
- 现有 RBAC 权限数据中 action 路径仍包含 `home/rbac/*`，本版本不要把它直接替换成 `home/icp/rbac/*`，否则可能影响授权树、保存逻辑和历史数据兼容。
- 验收时需要覆盖刷新、浏览器前进后退、列表筛选、表单保存后跳转、AJAX 联动、状态切换、授权保存等路径，确认地址栏始终保持 `/home/icp/rbac/*`。
