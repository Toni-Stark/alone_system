# Tasks - v0.3

## task-01 · 接入数据库组件配置
- 状态: done
- 依赖: 无
- 文件范围:
  - config/db.php (新建)
  - config/web.php
  - config/console.php
- 关键约束:
  - 不能写死 cms_db、root 密码或任何生产数据库连接信息。
  - 必须从 ICP_PLATFORM_DB_DSN、ICP_PLATFORM_DB_USERNAME、ICP_PLATFORM_DB_PASSWORD、ICP_PLATFORM_DB_CHARSET 读取配置，并让 web/console 共用同一 db 组件。
- 任务目的: 对应 PRD/design 中“当前 Yii2 Basic 内新增 db 配置并支持迁移执行”的目标。
- 实现入口: config/web.php:15；config/console.php:12；config/db.php 新建
- 期望行为: Web 和 console 配置都加载 config/db.php，默认字符集为 utf8mb4，现有 /、/icp、/beian、/api 路由规则保持不变。
- 范围边界:
  - 必须: 保持 defaultRoute、errorAction 和现有 urlManager 规则可用。
  - 不能: 不能新增旧系统 cms_db 组件名或商户切换配置。
  - 不做: 不创建数据库表、不执行 migrate。
- 验收标准:
  1. `php -l config/db.php && php -l config/web.php && php -l config/console.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "ICP_PLATFORM_DB_DSN\\|ICP_PLATFORM_DB_CHARSET" config/db.php` -> 能命中环境变量读取
  3. `grep -n "require __DIR__ . '/db.php'" config/web.php config/console.php` -> web 和 console 均能命中 db 配置引入

## task-02 · 创建 RBAC 表迁移与初始数据
- 状态: pending
- 依赖: task-01
- 文件范围:
  - migrations/m260522_000300_create_rbac_tables.php (新建)
- 关键约束:
  - 不能依赖 cms_v2 的数据库名、外部 SQL 文件或旧 migration 基类。
  - 必须创建 action、department、role、role_action、staff、staff_role 六张表及必要唯一索引、查询索引和初始数据。
- 任务目的: 对应 PRD/design 中“RBAC 数据结构迁移和可展示初始数据”的目标。
- 实现入口: migrations/m260522_000300_create_rbac_tables.php 新建
- 期望行为: Yii migration 能一次性创建六张 RBAC 表，写入默认部门、系统管理员角色、admin 员工、RBAC 管理 action 以及角色/员工绑定数据，down() 能按依赖顺序删除表。
- 范围边界:
  - 必须: 使用 InnoDB、utf8mb4、created_time、updated_time、status，并固定 merchant_id=0、app_id=1。
  - 不能: 不能创建 staff_oauth_bind、staff_extend、saas_merchant、日志表或队列表。
  - 不做: 不执行真实数据库迁移命令，不要求本地存在 MySQL。
- 验收标准:
  1. `php -l migrations/m260522_000300_create_rbac_tables.php` -> 输出 `No syntax errors detected`
  2. `grep -n "createTable('{{%action}}'\\|createTable('{{%department}}'\\|createTable('{{%role}}'\\|createTable('{{%role_action}}'\\|createTable('{{%staff}}'\\|createTable('{{%staff_role}}'" migrations/m260522_000300_create_rbac_tables.php` -> 六张表均能命中
  3. `grep -n "batchInsert\\|insert" migrations/m260522_000300_create_rbac_tables.php` -> 能命中初始数据写入

## task-03 · 增加 RBAC 常量与树形数组 helper
- 状态: pending
- 依赖: task-02
- 文件范围:
  - common/services/rbac/RbacDefaults.php (新建)
  - common/helpers/rbac/TreeHelper.php (新建)
- 关键约束:
  - 不能引入 cms_v2 CommonConstant、BaseService、商户服务或请求上下文依赖。
  - 必须集中定义 STATUS_ACTIVE、STATUS_INACTIVE、DEFAULT_MERCHANT_ID、DEFAULT_APP_ID，并提供部门、角色、action 树组装能力。
- 任务目的: 对应 PRD/design 中“轻量默认值替代旧系统常量”和“树形展示纯数组转换”的目标。
- 实现入口: common/services/rbac/RbacDefaults.php 新建；common/helpers/rbac/TreeHelper.php 新建
- 期望行为: RBAC 模型、服务和页面可以复用统一默认值；TreeHelper 只接收数组并返回层级结构，不访问数据库。
- 范围边界:
  - 必须: TreeHelper 支持按 pid/id 构建部门树、角色树，并按 level1_name/level2_name/action 组装权限树。
  - 不能: 不能在 helper 中读取 Yii::$app->request、Yii::$app->db 或 session。
  - 不做: 不实现菜单权限过滤或访问拦截。
- 验收标准:
  1. `php -l common/services/rbac/RbacDefaults.php && php -l common/helpers/rbac/TreeHelper.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "STATUS_ACTIVE\\|DEFAULT_MERCHANT_ID\\|DEFAULT_APP_ID" common/services/rbac/RbacDefaults.php` -> 三类默认值均能命中
  3. `grep -n "function buildDepartmentTree\\|function buildRoleTree\\|function buildActionTree" common/helpers/rbac/TreeHelper.php` -> 三个树构建方法均能命中

## task-04 · 建立 RBAC 基础 ActiveRecord 模型
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - common/models/rbac/Action.php (新建)
  - common/models/rbac/Department.php (新建)
  - common/models/rbac/Role.php (新建)
- 关键约束:
  - 不能保留 cms_v2 的 namespace、cms_db 连接、CommonConstant 或旧 helper 引用。
  - 必须适配 app\common\models\rbac 命名空间和 Yii::$app->db 默认连接。
- 任务目的: 对应 PRD/design 中“Action、Department、Role 模型适配当前 Yii2 Basic”的目标。
- 实现入口: common/models/rbac/Action.php 新建；common/models/rbac/Department.php 新建；common/models/rbac/Role.php 新建
- 期望行为: 三个模型分别映射 {{%action}}、{{%department}}、{{%role}}，提供字段 rules、labels、有效状态查询和层级合法性辅助；Action 能规范化多行 URL。
- 范围边界:
  - 必须: 部门和角色保存前能校验父级不能是自身或子级，Action 能 trim、去空行、去重并统一换行。
  - 不能: 不能在模型中渲染页面、读取 POST 或直接输出 JSON。
  - 不做: 不实现员工绑定、角色授权保存事务。
- 验收标准:
  1. `php -l common/models/rbac/Action.php && php -l common/models/rbac/Department.php && php -l common/models/rbac/Role.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "namespace app\\\\common\\\\models\\\\rbac" common/models/rbac/Action.php common/models/rbac/Department.php common/models/rbac/Role.php` -> 三个文件均能命中命名空间
  3. `grep -n "return '{{%action}}'\\|return '{{%department}}'\\|return '{{%role}}'" common/models/rbac/Action.php common/models/rbac/Department.php common/models/rbac/Role.php` -> 三个 tableName 均能命中

## task-05 · 建立员工与绑定 ActiveRecord 模型
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - common/models/rbac/RoleAction.php (新建)
  - common/models/rbac/Staff.php (新建)
  - common/models/rbac/StaffRole.php (新建)
- 关键约束:
  - 不能保存明文密码，不能迁移 OAuth、员工扩展、队列重算或登录日志能力。
  - 必须保留 role_id/action_id、staff_id/role_id/app_id 唯一绑定规则对应的模型校验。
- 任务目的: 对应 PRD/design 中“员工账号、角色权限绑定和员工角色绑定模型”的目标。
- 实现入口: common/models/rbac/RoleAction.php 新建；common/models/rbac/Staff.php 新建；common/models/rbac/StaffRole.php 新建
- 期望行为: Staff 以 uid 为主键并支持安全密码 hash 写入、部门关联、直属上级合法性辅助；RoleAction 和 StaffRole 能表达新增、恢复、禁用绑定所需字段。
- 范围边界:
  - 必须: 新增员工时密码必填，编辑员工密码为空时保持原 hash 不变。
  - 不能: 不能实现完整登录、验证码、企微绑定、虚拟登录或商户切换。
  - 不做: 不编写员工管理控制器和视图。
- 验收标准:
  1. `php -l common/models/rbac/RoleAction.php && php -l common/models/rbac/Staff.php && php -l common/models/rbac/StaffRole.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "primaryKey\\|uid" common/models/rbac/Staff.php` -> 能命中 uid 主键处理
  3. `grep -n "role_id.*action_id\\|staff_id.*role_id.*app_id" common/models/rbac/RoleAction.php common/models/rbac/StaffRole.php` -> 能命中绑定唯一规则字段

## task-06 · 实现 RBAC 授权服务
- 状态: pending
- 依赖: task-04, task-05
- 文件范围:
  - common/services/rbac/RbacService.php (新建)
- 关键约束:
  - 不能读取 request、渲染页面、设置 flash 或直接构造 HTML。
  - 必须用事务处理角色授权保存和员工角色绑定，失败时回滚并返回明确错误。
- 任务目的: 对应 PRD/design 中“核心授权服务可复用边界”的目标。
- 实现入口: common/services/rbac/RbacService.php 新建
- 期望行为: 服务提供 getActionIdsByRoleIds、getActionsByRoleIds、saveRoleActions、getRoleIdsByStaffId、bindStaffRole、getStaffByRoleId、getStaffByDepartmentId 等方法，并按差异新增、恢复或禁用绑定记录。
- 范围边界:
  - 必须: 查询默认限定 merchant_id=0、app_id=1、status=1，绑定保存兼容历史无效记录恢复。
  - 不能: 不能依赖 cms_v2 BaseService、CommonConstant、旧商户服务或旧 app 菜单服务。
  - 不做: 不做权限拦截、不过滤侧边栏菜单。
- 验收标准:
  1. `php -l common/services/rbac/RbacService.php` -> 输出 `No syntax errors detected`
  2. `grep -n "function getActionIdsByRoleIds\\|function saveRoleActions\\|function bindStaffRole" common/services/rbac/RbacService.php` -> 核心方法均能命中
  3. `grep -n "beginTransaction\\|commit\\|rollBack" common/services/rbac/RbacService.php` -> 能命中事务处理

## task-07 · 补齐 home 默认控制器与 RBAC 基类
- 状态: pending
- 依赖: task-01
- 文件范围:
  - config/web.php
  - modules/home/controllers/DefaultController.php (新建)
  - modules/home/controllers/rbac/BaseController.php (新建)
  - modules/home/views/default/index.php (新建)
  - modules/home/views/default/error.php (新建)
- 关键约束:
  - 不能新增独立可见的 home 应用入口菜单，不能默认拒绝未授权访问。
  - 必须让 config/web.php 已引用的 home/default/index 和 home/default/error 可访问。
- 任务目的: 对应 PRD/design 中“补齐 home/default 路由并预留 RBAC 管理页通用能力”的目标。
- 实现入口: config/web.php:10；config/web.php:23；modules/home/Module.php:9
- 期望行为: home 默认首页和错误页可渲染当前 AdminLTE 布局；RBAC BaseController 提供 verb filter、JSON helper、成功/失败 flash 辅助，但不做登录或权限拦截。
- 范围边界:
  - 必须: BaseController 的保存/状态类动作支持 POST 方法限制的基础能力。
  - 不能: 不能接入 StaffBaseController、OAuth 登录态或权限白名单。
  - 不做: 不实现部门、角色、员工、Action 或授权页面业务。
- 验收标准:
  1. `php -l modules/home/controllers/DefaultController.php && php -l modules/home/controllers/rbac/BaseController.php && php -l modules/home/views/default/index.php && php -l modules/home/views/default/error.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function actionIndex\\|function actionError" modules/home/controllers/DefaultController.php` -> 两个默认动作均能命中
  3. `grep -n "Response::FORMAT_JSON\\|VerbFilter" modules/home/controllers/rbac/BaseController.php` -> 能命中 JSON 响应或 HTTP 方法限制基础能力

## task-08 · 实现部门管理页面
- 状态: pending
- 依赖: task-04, task-07
- 文件范围:
  - modules/home/controllers/rbac/DepartmentController.php (新建)
  - modules/home/views/rbac/_status.php (新建)
  - modules/home/views/rbac/_tree.php (新建)
  - modules/home/views/rbac/department/index.php (新建)
  - modules/home/views/rbac/department/form.php (新建)
- 关键约束:
  - 不能通过 GET 修改部门状态，不能物理删除部门记录。
  - 必须展示部门层级，并支持新增、编辑、停用、恢复和父级合法性错误提示。
- 任务目的: 对应 PRD/design 中“部门管理”的目标。
- 实现入口: modules/home/controllers/rbac/DepartmentController.php 新建
- 期望行为: /home/rbac/department/index 展示部门树；create/update 处理表单；status 仅接受 POST，并阻止停用仍有有效子部门的部门、阻止恢复父级无效的子部门。
- 范围边界:
  - 必须: 复用 Department 模型和 TreeHelper 组装层级显示。
  - 不能: 不能引入旧 DeptController 的企微同步、考勤或 OAuth 相关入口。
  - 不做: 不实现角色、员工、Action 或授权业务。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/DepartmentController.php && php -l modules/home/views/rbac/_status.php && php -l modules/home/views/rbac/_tree.php && php -l modules/home/views/rbac/department/index.php && php -l modules/home/views/rbac/department/form.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function actionIndex\\|function actionCreate\\|function actionUpdate\\|function actionStatus" modules/home/controllers/rbac/DepartmentController.php` -> 四个动作均能命中
  3. `grep -n "不能把自身\\|有效子部门\\|父级部门" modules/home/controllers/rbac/DepartmentController.php modules/home/views/rbac/department/form.php` -> 能命中层级或状态错误提示

## task-09 · 实现角色管理页面与部门联动接口
- 状态: pending
- 依赖: task-04, task-07, task-08
- 文件范围:
  - modules/home/controllers/rbac/RoleController.php (新建)
  - modules/home/views/rbac/role/index.php (新建)
  - modules/home/views/rbac/role/form.php (新建)
  - web/js/rbac/role.js (新建)
- 关键约束:
  - 不能通过 GET 停用或恢复角色，不能物理删除角色记录。
  - 必须提供按部门查询有效角色的 JSON 接口供员工表单和授权页复用。
- 任务目的: 对应 PRD/design 中“角色管理和按部门查询角色”的目标。
- 实现入口: modules/home/controllers/rbac/RoleController.php 新建
- 期望行为: /home/rbac/role/index 展示角色层级和所属部门；create/update/status 完成角色维护；by-department 返回 code/message/data 格式的有效角色列表。
- 范围边界:
  - 必须: 校验角色名非空、同范围不重复、父级不能是自身或子角色。
  - 不能: 不能把角色授权保存写进 RoleController。
  - 不做: 不实现员工保存或 action 授权页面。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/RoleController.php && php -l modules/home/views/rbac/role/index.php && php -l modules/home/views/rbac/role/form.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function actionByDepartment\\|function actionStatus" modules/home/controllers/rbac/RoleController.php` -> 能命中联动接口和状态动作
  3. `grep -n "home/rbac/role/by-department\\|department_id" web/js/rbac/role.js modules/home/views/rbac/role/form.php` -> 能命中部门联动相关代码

## task-10 · 实现员工管理与角色绑定
- 状态: pending
- 依赖: task-05, task-06, task-09
- 文件范围:
  - modules/home/controllers/rbac/StaffController.php (新建)
  - modules/home/views/rbac/staff/index.php (新建)
  - modules/home/views/rbac/staff/form.php (新建)
  - web/js/rbac/staff.js (新建)
- 关键约束:
  - 不能保存明文密码，不能迁移员工扩展、应用分配、OAuth/企微绑定或商户切换入口。
  - 必须通过 RbacService::bindStaffRole() 同步维护 staff_role。
- 任务目的: 对应 PRD/design 中“员工管理、启停员工和绑定角色”的目标。
- 实现入口: modules/home/controllers/rbac/StaffController.php 新建
- 期望行为: /home/rbac/staff/index 支持昵称/手机号关键字、部门和状态筛选；create/update 保存员工基础字段、密码策略、部门、角色和直属上级；status 仅接受 POST 启用/禁用员工。
- 范围边界:
  - 必须: 新增员工密码必填，编辑员工密码为空保持不变，直属上级不能是自己或下级员工。
  - 不能: 不能实现登录闭环、验证码、虚拟登录或上下级队列重算。
  - 不做: 不实现角色授权保存和 action 管理。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/StaffController.php && php -l modules/home/views/rbac/staff/index.php && php -l modules/home/views/rbac/staff/form.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "bindStaffRole\\|actionStatus\\|password" modules/home/controllers/rbac/StaffController.php` -> 能命中角色绑定、状态动作和密码处理
  3. `grep -n "nickname\\|mobile\\|dept_id\\|role_id" modules/home/views/rbac/staff/index.php modules/home/views/rbac/staff/form.php` -> 能命中列表/表单关键字段

## task-11 · 实现菜单权限 Action 管理
- 状态: pending
- 依赖: task-04, task-07
- 文件范围:
  - modules/home/controllers/rbac/ActionController.php (新建)
  - modules/home/views/rbac/action/index.php (新建)
  - modules/home/views/rbac/action/form.php (新建)
  - web/js/rbac/action.js (新建)
- 关键约束:
  - 不能通过 GET 停用或恢复 action，不能按整段 url 文本绕过单条 URL 重复校验。
  - 必须支持新增、编辑、复制、停用、恢复和多行 URL 规范化。
- 任务目的: 对应 PRD/design 中“菜单权限/action 管理”的目标。
- 实现入口: modules/home/controllers/rbac/ActionController.php 新建
- 期望行为: /home/rbac/action/index 支持按一级菜单、二级菜单、标题搜索；表单保存前将 URL trim、去空行、去重、统一换行，并阻止有效范围内单条 URL 重复。
- 范围边界:
  - 必须: action 列表展示一级菜单、二级菜单、权限标题、URL、权重和状态。
  - 不能: 不能拆分新增 action_url 表，不能引入前端构建链。
  - 不做: 不实现实际请求访问拦截或按钮权限判断。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/ActionController.php && php -l modules/home/views/rbac/action/index.php && php -l modules/home/views/rbac/action/form.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function actionCopy\\|function actionStatus\\|normalize" modules/home/controllers/rbac/ActionController.php common/models/rbac/Action.php` -> 能命中复制、状态动作和 URL 规范化
  3. `grep -n "level1_name\\|level2_name\\|title\\|url\\|weight" modules/home/views/rbac/action/index.php modules/home/views/rbac/action/form.php` -> 能命中 action 关键字段

## task-12 · 实现角色授权页面
- 状态: pending
- 依赖: task-06, task-09, task-11
- 文件范围:
  - modules/home/controllers/rbac/AuthController.php (新建)
  - modules/home/views/rbac/auth/index.php (新建)
  - web/js/rbac/auth.js (新建)
- 关键约束:
  - 不能把授权保存逻辑直接写成物理删除 role_action。
  - 必须通过 RbacService::saveRoleActions() 差异化新增、恢复或禁用授权绑定。
- 任务目的: 对应 PRD/design 中“角色授权页面、回显已有 action 并保存授权结果”的目标。
- 实现入口: modules/home/controllers/rbac/AuthController.php 新建
- 期望行为: /home/rbac/auth/index 按部门选择角色，展示 action 树和当前角色员工影响范围；actions 接口返回 checked 和 tree；save 仅接受 POST 并返回 code/message/data。
- 范围边界:
  - 必须: 授权页复用 RoleController 的部门联动数据语义和 TreeHelper 的 action 树结构。
  - 不能: 不能在本版本启用“无授权数据就拒绝访问”的默认策略。
  - 不做: 不实现菜单过滤、按钮权限或统一请求拦截。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/AuthController.php && php -l modules/home/views/rbac/auth/index.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "function actionActions\\|function actionSave\\|saveRoleActions" modules/home/controllers/rbac/AuthController.php` -> 能命中授权读取、保存动作和服务调用
  3. `grep -n "checked\\|tree\\|action_ids\\|role_id" modules/home/views/rbac/auth/index.php web/js/rbac/auth.js` -> 能命中授权页关键数据字段

## task-13 · 注入 RBAC 侧边栏入口
- 状态: pending
- 依赖: task-08, task-09, task-10, task-11, task-12
- 文件范围:
  - views/layouts/sidebar.php
- 关键约束:
  - 不能移除或改写现有首页、ICP 占位、备案占位入口和 active 状态。
  - 必须新增 RBAC/权限管理分组并匹配 home/rbac/... 路由 active 状态。
- 任务目的: 对应 PRD/design 中“后台侧边栏出现 RBAC 管理入口且 home 不作为独立可见应用入口”的目标。
- 实现入口: views/layouts/sidebar.php:6
- 期望行为: 侧边栏在现有入口下新增权限管理分组，包含部门管理、员工管理、角色管理、权限管理、角色授权；当前路径为 home/rbac/... 时对应分组和子项高亮。
- 范围边界:
  - 必须: 保持 /、/icp、/beian 原有 URL 和 active 判断。
  - 不能: 不能新增“Home 应用”独立菜单项，不能修改 /icp 或 /beian 为 home 子路由。
  - 不做: 不根据当前员工权限动态过滤菜单。
- 验收标准:
  1. `php -l views/layouts/sidebar.php` -> 输出 `No syntax errors detected`
  2. `grep -n "权限管理\\|部门管理\\|员工管理\\|角色管理\\|角色授权" views/layouts/sidebar.php` -> RBAC 分组和子项均能命中
  3. `grep -n "'icp' => 'icp/default/index'\\|'beian' => 'beian/default/index'" config/web.php` -> 现有 icp/beian 路由仍能命中

## task-14 · 增加 RBAC 静态检查脚本
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05, task-06, task-07, task-08, task-09, task-10, task-11, task-12, task-13
- 文件范围:
  - composer.json
- 关键约束:
  - 不能新增 Composer 运行依赖、npm 依赖或旧系统 asset 依赖。
  - 必须增加 scripts.check-rbac 覆盖 PHP 语法检查、关键文件存在性和旧依赖禁用 grep。
- 任务目的: 对应 PRD/design 中“可机械验证 RBAC 改动落地且不回引旧系统依赖”的目标。
- 实现入口: composer.json:30
- 期望行为: composer.json 中存在 check-rbac 脚本，可集中执行新增配置、迁移、模型、服务、控制器、视图的语法检查，并 grep 确认未引入 cms_db、CommonConstant、BaseService、OAuth/企微入口和默认拒绝权限拦截。
- 范围边界:
  - 必须: 保留现有 check-static-assets 脚本不变。
  - 不能: 不能生成 composer.lock，不能执行需要真实 MySQL 的 migrate 命令作为脚本必经项。
  - 不做: 不启动 Web 服务、不执行浏览器端到端测试。
- 验收标准:
  1. `php -r "json_decode(file_get_contents('composer.json'), true, 512, JSON_THROW_ON_ERROR); echo 'ok';"` -> 输出 `ok`
  2. `grep -n "check-rbac" composer.json` -> 能命中新增脚本
  3. `composer run-script check-rbac` -> 退出码为 0
