# Tasks - v0.8

## task-01 · 增加 RBAC 模块上下文路由与配置
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/web.php
  - config/params.php
  - common/helpers/rbac/RouteContextHelper.php (新建)
- 关键约束:
  - 不能新增 modules/icp/controllers/rbac 控制器副本。
  - 必须保留现有 home 模块和 home/rbac 控制器命名空间。
  - 不能把 module_name 只做成 query string 入口，pretty URL 必须支持 /home/{module_name}/rbac/*。
- 任务目的: 支撑 PRD 中“RBAC 路由统一为带模块上下文路径”的目标。
- 实现入口: config/web.php:46
- 期望行为: Yii 能解析并生成 /home/icp/rbac/{controller}/{action}，内部仍分发到 home/rbac/{controller}/{action}，RouteContextHelper 能解析、校验 icp 上下文并生成带 module_name 的 RBAC 路由数组。
- 范围边界:
  - 必须: 在 urlManager.rules 增加 /home/<module_name>/rbac/<controller>/<action> 到 home/rbac/<controller>/<action> 的规则，并在 params 中新增 rbacModuleContexts.icp。
  - 不能: 修改 common/models/rbac、common/services/rbac 或数据库迁移。
  - 不做: 不适配 icp 以外模块的专用菜单和品牌，只保留配置扩展能力。
- 验收标准:
  1. `php -l common/helpers/rbac/RouteContextHelper.php && php -l config/web.php && php -l config/params.php` → 均输出 No syntax errors detected
  2. `grep -n "rbacModuleContexts" config/params.php` → 至少命中 1 行
  3. `grep -n "<module_name>.*/rbac" config/web.php` → 至少命中 1 行

## task-02 · 抽取公用后台布局与局部视图
- 状态: pending
- 依赖: task-01
- 文件范围:
  - views/layouts/module-admin.php (新建)
  - views/layouts/module-admin/_navbar.php (新建)
  - views/layouts/module-admin/_sidebar.php (新建)
  - views/layouts/module-admin/_breadcrumbs.php (新建)
  - views/layouts/module-admin/_footer.php (新建)
- 关键约束:
  - 不能在 RBAC 视图中输出顶部栏、左侧菜单、页脚、content-wrapper 或重复 content-header。
  - 必须让布局通过上下文配置接收品牌、菜单、默认入口、面包屑和 active 信息。
  - 不能把公用布局写死为 ICP 私有路径。
- 任务目的: 支撑 PRD 中“/home/icp/rbac/* 使用 ICP 后台模板且模板能力可复用”的目标。
- 实现入口: modules/icp/views/layouts/admin.php:26
- 期望行为: 新的 module-admin 布局提供 AdminLTE 外壳、顶部栏、左侧菜单、面包屑、页脚和内容区，渲染时根据当前模块上下文增加 module-admin 与 module-admin-{module_name} body class。
- 范围边界:
  - 必须: 公用布局结构与现有 ICP 后台布局一致，并允许菜单数据从 view params 或上下文配置传入。
  - 不能: 让公用布局直接 require modules/icp/config/menu.php 作为唯一菜单来源。
  - 不做: 不改 RBAC 业务控制器跳转和视图链接。
- 验收标准:
  1. `test -f views/layouts/module-admin.php && test -f views/layouts/module-admin/_sidebar.php` → 命令退出码为 0
  2. `php -l views/layouts/module-admin.php && php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php && php -l views/layouts/module-admin/_breadcrumbs.php && php -l views/layouts/module-admin/_footer.php` → 均输出 No syntax errors detected
  3. `grep -R -n "module-admin" views/layouts/module-admin.php views/layouts/module-admin` → 至少命中 body class 或样式 class

## task-03 · 抽取公用后台资源并保留 ICP 兼容布局
- 状态: pending
- 依赖: task-02
- 文件范围:
  - assets/ModuleAdminAsset.php (新建)
  - assets/IcpAsset.php
  - web/css/module-admin.css (新建)
  - web/css/icp/admin.css
  - modules/icp/views/layouts/admin.php
- 关键约束:
  - 不能让 RBAC 页面直接依赖 IcpAsset 才获得公共后台样式。
  - 必须保留 modules/icp/views/layouts/admin.php 作为 ICP 已有页面的兼容入口。
  - 不能造成 ICP 页面视觉相对 v0.7 回退。
- 任务目的: 支撑设计中“ICP 模板样式抽象为公用后台模板资源”的目标。
- 实现入口: assets/IcpAsset.php:12
- 期望行为: ModuleAdminAsset 依赖 AdminLteAsset 并加载 web/css/module-admin.css，ICP 私有 IcpAsset 兼容依赖 ModuleAdminAsset，ICP admin.php 作为薄封装复用 views/layouts/module-admin.php。
- 范围边界:
  - 必须: 将原 body.icp-admin 样式迁移或兼容到 body.module-admin 与 body.module-admin-icp 选择器。
  - 不能: 删除 IcpAsset 类或破坏 modules/icp/Module.php 中 layout=admin 的入口。
  - 不做: 不新增 npm、composer 或前端构建依赖。
- 验收标准:
  1. `php -l assets/ModuleAdminAsset.php && php -l assets/IcpAsset.php && php -l modules/icp/views/layouts/admin.php` → 均输出 No syntax errors detected
  2. `grep -n "ModuleAdminAsset" assets/IcpAsset.php modules/icp/views/layouts/admin.php` → 至少命中 1 行
  3. `grep -n "module-admin" web/css/module-admin.css` → 至少命中 1 行

## task-04 · 在 RBAC BaseController 统一校验上下文与切换布局
- 状态: pending
- 依赖: task-01, task-02, task-03
- 文件范围:
  - modules/home/controllers/rbac/BaseController.php
  - common/helpers/rbac/RouteContextHelper.php
  - config/params.php
  - views/layouts/module-admin.php
- 关键约束:
  - 不能让普通 /home/rbac/* 在缺少 module_name 时继续展示有效 RBAC 页面。
  - 必须保持 jsonSuccess/jsonFailure 和 VerbFilter 行为不变。
  - 不能在子控制器里重复实现上下文解析。
- 任务目的: 支撑 PRD 中“普通 /home/rbac/* 不再作为有效访问形态”和“RBAC 页面进入模块模板”的目标。
- 实现入口: modules/home/controllers/rbac/BaseController.php:10
- 期望行为: BaseController::beforeAction() 解析当前 RBAC 上下文，缺失或未配置时抛出 404；上下文有效时切换到公用 module-admin 布局，并向视图暴露当前上下文、上下文 URL 生成能力、菜单、品牌和面包屑父级数据。
- 范围边界:
  - 必须: 增加 rbacRoute()、rbacUrl()、redirectToRbac() 等受保护方法，控制器内部跳转默认带当前 module_name。
  - 不能: 修改员工、部门、角色、权限、授权的查询、保存和校验业务规则。
  - 不做: 不实现旧 /home/rbac/* 到 /home/icp/rbac/* 的兼容重定向。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/BaseController.php && php -l common/helpers/rbac/RouteContextHelper.php` → 均输出 No syntax errors detected
  2. `grep -n "beforeAction" modules/home/controllers/rbac/BaseController.php` → 至少命中 1 行
  3. `grep -n "redirectToRbac\\|rbacRoute\\|rbacUrl" modules/home/controllers/rbac/BaseController.php` → 至少命中 1 行

## task-05 · 改造 ICP 菜单 active 规则并移除全局旧 RBAC 入口
- 状态: pending
- 依赖: task-01, task-04
- 文件范围:
  - modules/icp/config/menu.php
  - modules/icp/components/MenuHelper.php
  - views/layouts/sidebar.php
  - config/params.php
- 关键约束:
  - 不能在 ICP 菜单中继续生成普通 /home/rbac/* 链接。
  - 必须优先兼容 pathInfo 形态 home/icp/rbac/* 的 active 判断。
  - 不能移除首页、ICP、备案这些全局入口。
- 任务目的: 支撑 PRD 中“ICP 菜单、顶部栏和 active 状态保持一致”的目标。
- 实现入口: modules/icp/config/menu.php:217
- 期望行为: ICP 系统管理下的部门、员工、角色、资源、授权菜单均生成 /home/icp/rbac/* URL，activeRoutes 匹配 home/icp/rbac/*；全局 sidebar 不再展示会跳到 /home/rbac/* 的 RBAC 分组。
- 范围边界:
  - 必须: ICP 菜单 route 使用 ['/home/rbac/...', 'module_name' => 'icp'] 或等效上下文路由数组，Url::to 后生成 /home/icp/rbac/*。
  - 不能: 仅依赖 Yii 内部 route home/rbac/* 判断 ICP 菜单高亮。
  - 不做: 不实现操作日志、登录日志、企微管理等占位菜单。
- 验收标准:
  1. `php -l modules/icp/config/menu.php && php -l modules/icp/components/MenuHelper.php && php -l views/layouts/sidebar.php` → 均输出 No syntax errors detected
  2. `grep -n "module_name.*icp" modules/icp/config/menu.php` → 至少命中 5 行
  3. `! grep -n "Url::to(\\['/home/rbac" views/layouts/sidebar.php` → 无旧全局 RBAC 链接命中

## task-06 · 改造部门管理控制器与视图的上下文 URL
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/rbac/DepartmentController.php
  - modules/home/views/rbac/department/index.php
  - modules/home/views/rbac/department/form.php
  - modules/home/views/rbac/_tree.php
- 关键约束:
  - 不能改变部门树、父级校验、状态启停的业务逻辑。
  - 必须让新增、编辑、启停、返回和保存后跳转都保留当前 module_name。
  - 不能在部门视图或 _tree 局部视图中硬编码 /home/rbac/department/*。
- 任务目的: 支撑 PRD 中“部门管理在 /home/icp/rbac/* 下不丢失上下文”的目标。
- 实现入口: modules/home/controllers/rbac/DepartmentController.php:22
- 期望行为: 部门列表、表单和部门树内所有可点击链接与 POST 表单 action 均由 BaseController 的上下文 URL 能力生成，访问和操作后仍停留在 /home/icp/rbac/department/*。
- 范围边界:
  - 必须: render 时向 index/form/_tree 提供上下文 URL 或 helper，redirect(['index']) 改为上下文跳转。
  - 不能: 修改 common/models/rbac/Department 或 TreeHelper 的树构造行为。
  - 不做: 不重构部门页面 HTML 结构和交互文案。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/DepartmentController.php && php -l modules/home/views/rbac/department/index.php && php -l modules/home/views/rbac/department/form.php && php -l modules/home/views/rbac/_tree.php` → 均输出 No syntax errors detected
  2. `! grep -R -n "\\['/home/rbac/department\\|Url::to(\\['/home/rbac/department" modules/home/views/rbac/department modules/home/views/rbac/_tree.php` → 无旧部门链接命中
  3. `! grep -n "redirect(\\['index'\\])" modules/home/controllers/rbac/DepartmentController.php` → 无旧跳转命中

## task-07 · 改造员工管理控制器与视图的上下文 URL
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/rbac/StaffController.php
  - modules/home/views/rbac/staff/index.php
  - modules/home/views/rbac/staff/form.php
- 关键约束:
  - 不能改变员工新增、编辑、角色绑定、直属上级过滤、状态启停的业务逻辑。
  - 必须让筛选表单、重置、新增、编辑、启停、返回和保存后跳转都保留当前 module_name。
  - 不能在员工视图中硬编码 /home/rbac/staff/*。
- 任务目的: 支撑 PRD 中“员工管理在 ICP 模块内地址栏和布局上下文保持一致”的目标。
- 实现入口: modules/home/controllers/rbac/StaffController.php:28
- 期望行为: 员工列表筛选和表单提交不回落到旧 /home/rbac/staff/*，所有可点击链接和 POST action 均生成当前上下文 URL。
- 范围边界:
  - 必须: renderForm() 或 actionIndex() 向视图传入新增、编辑、状态、返回、筛选等 URL 数据。
  - 不能: 修改 web/js/rbac/staff.js 的本地确认和角色显示逻辑，除非发现硬编码 URL。
  - 不做: 不新增员工分页、权限校验或认证逻辑。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/StaffController.php && php -l modules/home/views/rbac/staff/index.php && php -l modules/home/views/rbac/staff/form.php` → 均输出 No syntax errors detected
  2. `! grep -R -n "\\['/home/rbac/staff\\|Url::to(\\['/home/rbac/staff" modules/home/views/rbac/staff` → 无旧员工链接命中
  3. `! grep -n "redirect(\\['index'\\])" modules/home/controllers/rbac/StaffController.php` → 无旧跳转命中

## task-08 · 改造角色与授权页面的上下文 URL 和 AJAX 地址
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/rbac/RoleController.php
  - modules/home/controllers/rbac/AuthController.php
  - modules/home/views/rbac/role/index.php
  - modules/home/views/rbac/role/form.php
  - modules/home/views/rbac/auth/index.php
- 关键约束:
  - 不能改变角色树、同部门父级约束、授权树读取和授权保存逻辑。
  - 必须让 by-department、actions、save 这三个 AJAX URL 都生成当前上下文路径。
  - 不能在角色或授权视图中硬编码 /home/rbac/role/* 或 /home/rbac/auth/* 页面链接。
- 任务目的: 支撑 PRD 中“角色管理与角色授权的页面跳转和 AJAX 请求都停留在 /home/icp/rbac/*”的目标。
- 实现入口: modules/home/controllers/rbac/AuthController.php:24
- 期望行为: 角色新增、编辑、启停、父级联动和授权保存请求在 ICP 上下文下分别落到 /home/icp/rbac/role/* 与 /home/icp/rbac/auth/*，刷新后 ICP 菜单仍高亮系统管理分组。
- 范围边界:
  - 必须: RoleController 的保存/状态跳转改为上下文跳转，AuthController 传出的 roleByDepartmentUrl、actionsUrl、saveUrl 改为上下文 URL。
  - 不能: 修改 RbacService 或授权数据结构。
  - 不做: 不改 web/js/rbac/auth.js 和 web/js/rbac/role.js 的请求参数名。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/RoleController.php && php -l modules/home/controllers/rbac/AuthController.php && php -l modules/home/views/rbac/role/index.php && php -l modules/home/views/rbac/role/form.php && php -l modules/home/views/rbac/auth/index.php` → 均输出 No syntax errors detected
  2. `! grep -R -n "\\['/home/rbac/role\\|Url::to(\\['/home/rbac/role\\|\\['/home/rbac/auth\\|Url::to(\\['/home/rbac/auth" modules/home/views/rbac/role modules/home/views/rbac/auth/index.php` → 无旧角色/授权链接命中
  3. `! grep -R -n "\\['/home/rbac/role\\|\\['/home/rbac/auth" modules/home/controllers/rbac/RoleController.php modules/home/controllers/rbac/AuthController.php` → 控制器不再传旧 AJAX 路由数组

## task-09 · 改造权限管理页面的上下文 URL
- 状态: pending
- 依赖: task-04
- 文件范围:
  - modules/home/controllers/rbac/ActionController.php
  - modules/home/views/rbac/action/index.php
  - modules/home/views/rbac/action/form.php
- 关键约束:
  - 不能修改 action 表中的权限资源标识语义，数据库里的 home/rbac/* 仍只是权限字符串。
  - 必须让新增、编辑、复制、启停、筛选、重置、返回和保存后跳转都保留当前 module_name。
  - 不能在权限页面生成可点击的旧 /home/rbac/action/* 页面入口。
- 任务目的: 支撑 PRD 中“权限管理页面入口和操作路径不再丢失 ICP 上下文”的目标。
- 实现入口: modules/home/controllers/rbac/ActionController.php:23
- 期望行为: 权限列表和表单的页面 URL 均在 /home/icp/rbac/action/* 下流转；权限 URL 文本框仍允许展示或编辑 home/rbac/action/index 这类业务权限资源标识。
- 范围边界:
  - 必须: ActionController 的 create/update/copy/status 跳转改为上下文跳转，视图链接和表单 action 改为上下文 URL。
  - 不能: 修改 common/models/rbac/Action::normalizeUrlList 或唯一性校验逻辑。
  - 不做: 不迁移历史 seed action 或数据库权限数据。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/ActionController.php && php -l modules/home/views/rbac/action/index.php && php -l modules/home/views/rbac/action/form.php` → 均输出 No syntax errors detected
  2. `! grep -R -n "\\['/home/rbac/action\\|Url::to(\\['/home/rbac/action" modules/home/views/rbac/action` → 无旧权限页面链接命中
  3. `! grep -n "redirect(\\['index'\\])" modules/home/controllers/rbac/ActionController.php` → 无旧跳转命中

## task-10 · 更新 RBAC 静态检查并确认 JS 不硬编码路由
- 状态: pending
- 依赖: task-05, task-06, task-07, task-08, task-09
- 文件范围:
  - web/js/rbac/auth.js
  - web/js/rbac/role.js
  - web/js/rbac/staff.js
  - web/js/rbac/action.js
  - scripts/check-rbac.sh
- 关键约束:
  - 不能在 JS 中新增 /home/rbac、/home/icp/rbac 或 home/rbac 硬编码。
  - 必须让 JS 只消费 PHP 视图注入的 data-* URL。
  - 不能放宽现有 RBAC 依赖、PHP 语法和安全守卫静态检查。
- 任务目的: 支撑设计中“JS 只消费上下文 URL”和“静态验收禁止旧入口残留”的目标。
- 实现入口: scripts/check-rbac.sh:7
- 期望行为: check-rbac.sh 将 RouteContextHelper、ModuleAdminAsset、module-admin 布局/样式、ICP 菜单纳入必备或扫描范围，并对 ICP 菜单、RBAC 视图、全局 sidebar、RBAC JS 中的旧可点击入口和硬编码路径做 grep 失败检查。
- 范围边界:
  - 必须: 保留 web/js/rbac/auth.js 通过 data-role-url/data-actions-url/data-save-url 请求，web/js/rbac/role.js 通过 data-by-department-url 请求。
  - 不能: 在 JS 中拼接 module_name 或自行推导路由上下文。
  - 不做: 不引入前端单元测试框架或浏览器自动化。
- 验收标准:
  1. `! grep -R -n "/home/rbac\\|/home/icp/rbac\\|home/rbac" web/js/rbac/*.js` → RBAC JS 无硬编码路径命中
  2. `grep -n "RouteContextHelper\\|ModuleAdminAsset\\|module-admin\\|modules/icp/config/menu.php" scripts/check-rbac.sh` → 至少命中 1 行
  3. `bash scripts/check-rbac.sh` → 输出 RBAC static checks passed.
