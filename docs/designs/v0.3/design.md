# ICP Platform v0.3 设计文档

## 1. 整体方案概述

v0.3 采用“当前 Yii2 Basic 内原生落地 RBAC 管理能力”的方案：在项目内新增 `db` 配置和 Yii migration 创建六张 RBAC 基础表，用 `app\common\models\rbac` ActiveRecord 封装表访问，用 `app\common\services\rbac\RbacService` 承接授权和员工角色绑定的可复用业务规则；页面层全部挂载到现有 `home` 模块的 `home/rbac/...` 路由下，并继续复用当前 AdminLTE 布局和侧边栏。迁移时只吸收 `cms_v2` 中 RBAC 管理需要的模型、字段和服务思想，不复制旧系统的商户切换、完整登录、OAuth、队列、日志和无关 home/system/wechat 能力，避免把当前轻量 Yii2 Basic 项目拉回旧运行时依赖。

## 2. 涉及模块与改动范围

- 新建 `config/db.php`
  - 新增 Yii `db` 组件配置，读取 `ICP_PLATFORM_DB_DSN`、`ICP_PLATFORM_DB_USERNAME`、`ICP_PLATFORM_DB_PASSWORD`、`ICP_PLATFORM_DB_CHARSET` 环境变量。
  - 默认字符集使用 `utf8mb4`，不写死旧 `cms_db` 数据库名。

- 修改 `config/web.php`
  - 引入 `db` 组件。
  - 保持现有 `defaultRoute`、`urlManager` 中 `/`、`/icp`、`/beian`、`/api` 规则不变。
  - 可补充 `home/rbac/<controller>/<action>` 的可读路由规则；不增加默认权限拦截 behavior。

- 修改 `config/console.php`
  - 引入同一 `db` 组件，使 `yii migrate` 能执行 RBAC 表迁移。
  - 保持现有 console controllerNamespace，不迁移旧系统 console 命令。

- 新建 `migrations/m260522_000300_create_rbac_tables.php`
  - 创建 `action`、`department`、`role`、`role_action`、`staff`、`staff_role` 六张表。
  - 创建唯一索引、查询索引和必要的外键约束或软关联索引。
  - 写入一组可展示的初始部门、角色、员工、action 和授权绑定数据。

- 新建 `common/models/rbac/Action.php`
  - 适配 `app\common\models\rbac` 命名空间。
  - `tableName()` 返回 `{{%action}}`，使用默认 `Yii::$app->db`，不再访问 `cms_db`。
  - 提供 action 表字段 rules、labels、有效状态查询 scope 和 URL 规范化辅助。

- 新建 `common/models/rbac/Department.php`
  - 封装部门表，提供父子关系、有效状态查询、层级树构建所需方法。
  - 模型规则覆盖名称必填、名称长度、父级合法性、状态值。

- 新建 `common/models/rbac/Role.php`
  - 封装角色表，提供所属部门、父子角色、有效状态查询。
  - 模型规则覆盖角色名称、父级角色、部门 ID 和状态。

- 新建 `common/models/rbac/RoleAction.php`
  - 封装角色权限绑定表。
  - 保留 `role_id + action_id` 唯一约束对应的模型规则。

- 新建 `common/models/rbac/Staff.php`
  - 封装员工表，主键使用 `uid`。
  - 提供密码 hash/salt 字段处理、直属上级关系和部门关联能力。
  - 模型规则覆盖昵称、手机号、登录名、密码、部门、角色绑定前置校验所需字段。

- 新建 `common/models/rbac/StaffRole.php`
  - 封装员工角色绑定表。
  - 保留 `staff_id + role_id + app_id` 唯一约束对应的模型规则。

- 新建 `common/services/rbac/RbacService.php`
  - 提供 `getActionIdsByRoleIds()`、`getActionsByRoleIds()`、`saveRoleActions()`、`getRoleIdsByStaffId()`、`bindStaffRole()`、`getStaffByRoleId()`、`getStaffByDepartmentId()` 等方法。
  - 只处理数据查询、绑定差异计算、事务和错误返回，不读取 request，不渲染页面。

- 新建 `common/services/rbac/RbacDefaults.php`
  - 集中定义 `STATUS_ACTIVE = 1`、`STATUS_INACTIVE = 0`、`DEFAULT_MERCHANT_ID = 0`、`DEFAULT_APP_ID = 1`。
  - 避免散落硬编码，也替代旧系统 `CommonConstant`。

- 新建 `common/helpers/rbac/TreeHelper.php`
  - 提供部门树、角色树、action 菜单树的数组组装能力。
  - 只做纯数组转换，不访问数据库。

- 新建 `modules/home/controllers/DefaultController.php`
  - 补齐当前 `home/default/index` 和 `home/default/error` 路由，继续渲染现有首页/错误页。
  - 不新增独立可见的 home 应用入口。

- 新建 `modules/home/controllers/rbac/BaseController.php`
  - 放置 RBAC 管理页通用行为，例如 verb filter、JSON 响应 helper、成功/失败 flash。
  - 本版本不在这里做“未授权默认拒绝”拦截。

- 新建 `modules/home/controllers/rbac/DepartmentController.php`
  - 提供部门列表、新增、编辑、停用、恢复页面与操作。
  - 负责调用模型和服务完成层级校验，页面失败时返回可理解错误。

- 新建 `modules/home/controllers/rbac/RoleController.php`
  - 提供角色列表、新增、编辑、停用、恢复，以及按部门查询角色的 JSON 接口。

- 新建 `modules/home/controllers/rbac/StaffController.php`
  - 提供员工列表、新增、编辑、启用、禁用。
  - 保存员工时通过 `RbacService::bindStaffRole()` 同步维护 `staff_role`。

- 新建 `modules/home/controllers/rbac/ActionController.php`
  - 提供 action 列表、新增、编辑、复制、停用、恢复。
  - 保存前统一规范化多行 URL，并校验有效范围内 URL 不重复。

- 新建 `modules/home/controllers/rbac/AuthController.php`
  - 提供角色授权页面、读取角色已有 action、保存角色授权。
  - 保存授权时通过 `RbacService::saveRoleActions()` 差异化新增、恢复或禁用 `role_action`。

- 新建 `modules/home/views/rbac/_form.php`、`_status.php`、`_tree.php`
  - 抽取 RBAC 页面常用表单、状态标签、树形展示片段。

- 新建 `modules/home/views/rbac/department/*.php`
  - 部门列表和表单视图。

- 新建 `modules/home/views/rbac/role/*.php`
  - 角色列表和表单视图。

- 新建 `modules/home/views/rbac/staff/*.php`
  - 员工列表和表单视图。

- 新建 `modules/home/views/rbac/action/*.php`
  - action 列表、表单和复制入口视图。

- 新建 `modules/home/views/rbac/auth/*.php`
  - 授权页视图，展示部门、角色、action 树和角色员工影响范围。

- 新建 `web/js/rbac/*.js`
  - 部门/角色联动、授权树勾选、多行 URL 输入、状态操作确认等轻量交互。
  - 只负责页面交互和提交，不承载核心业务规则。

- 修改 `views/layouts/sidebar.php`
  - 在现有首页、ICP、备案入口下新增 RBAC/权限管理分组。
  - 分组包含部门管理、员工管理、角色管理、权限管理、角色授权。
  - active 状态基于 `home/rbac/...` 路由判断；不显示独立 home 应用入口。

- 修改 `composer.json`
  - 增加 `scripts.check-rbac`，用于执行 PHP 语法检查、迁移 dry-run 相关命令和关键文件 grep。
  - 不新增旧系统 asset、OAuth、队列或商户相关依赖。

## 3. 数据设计

### 迁移策略

- 使用 Yii migration 一次性创建本版本需要的六张表，迁移类放在 `migrations/m260522_000300_create_rbac_tables.php`。
- 所有表使用 InnoDB、`utf8mb4`，时间字段使用 `created_time` 和 `updated_time`，状态字段使用 `1` 表示有效、`0` 表示无效。
- `merchant_id` 和 `app_id` 保留为兼容字段，但当前项目固定写入 `merchant_id = 0`、`app_id = 1`，查询也默认带同样范围，避免因未接入商户/应用体系导致数据不可见。
- 停用、恢复一律更新 `status`，不物理删除业务记录。
- 初始数据包含“默认部门”“管理员角色”“admin 员工”和若干 RBAC 管理 action，保证页面初次进入可以展示和授权验证。

### DDL 草案

```sql
CREATE TABLE `action` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '权限ID',
  `level1_name` varchar(100) NOT NULL DEFAULT '' COMMENT '一级菜单名称',
  `level2_name` varchar(100) NOT NULL DEFAULT '' COMMENT '二级菜单名称',
  `title` varchar(150) NOT NULL DEFAULT '' COMMENT '权限标题',
  `url` varchar(500) NOT NULL DEFAULT '' COMMENT '允许访问的URL，多个URL用换行规范化后的\\n保存',
  `level1_weight` int NOT NULL DEFAULT 0 COMMENT '一级菜单权重',
  `level2_weight` int NOT NULL DEFAULT 0 COMMENT '二级菜单权重',
  `weight` int NOT NULL DEFAULT 0 COMMENT 'action权重',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `merchant_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT 1 COMMENT '当前版本固定1',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_action_scope_status` (`merchant_id`, `app_id`, `status`),
  KEY `idx_action_menu` (`level1_name`, `level2_name`, `weight`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='权限表';

CREATE TABLE `department` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT 1 COMMENT '当前版本固定1',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '部门名称',
  `pid` int unsigned NOT NULL DEFAULT 0 COMMENT '上级部门ID',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_department_parent` (`pid`, `status`),
  UNIQUE KEY `uk_department_name_scope` (`merchant_id`, `app_id`, `pid`, `name`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='部门表';

CREATE TABLE `role` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '角色ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT 1 COMMENT '当前版本固定1',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '角色名称',
  `pid` int unsigned NOT NULL DEFAULT 0 COMMENT '父级角色ID',
  `dept_id` int unsigned NOT NULL DEFAULT 0 COMMENT '所属部门ID',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_role_parent` (`pid`, `status`),
  KEY `idx_role_department` (`dept_id`, `status`),
  UNIQUE KEY `uk_role_name_scope` (`merchant_id`, `app_id`, `dept_id`, `pid`, `name`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色表';

CREATE TABLE `role_action` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '角色权限ID',
  `role_id` int unsigned NOT NULL DEFAULT 0 COMMENT '角色ID',
  `action_id` int unsigned NOT NULL DEFAULT 0 COMMENT '权限ID',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_action` (`role_id`, `action_id`),
  KEY `idx_role_action_status` (`role_id`, `status`),
  KEY `idx_action_role_status` (`action_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色权限表';

CREATE TABLE `staff` (
  `uid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '员工ID',
  `merchant_id` bigint unsigned NOT NULL DEFAULT 0 COMMENT '当前版本固定0',
  `app_id` int unsigned NOT NULL DEFAULT 1 COMMENT '当前版本固定1',
  `type` tinyint NOT NULL DEFAULT 1 COMMENT '99管理员 1普通员工',
  `nickname` varchar(100) NOT NULL DEFAULT '' COMMENT '昵称',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号',
  `email` varchar(100) NOT NULL DEFAULT '' COMMENT '邮箱',
  `sex` tinyint NOT NULL DEFAULT 0 COMMENT '0未知 1男 2女',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `login_name` varchar(50) NOT NULL DEFAULT '' COMMENT '登录名',
  `login_pwd` varchar(255) NOT NULL DEFAULT '' COMMENT '密码hash',
  `login_salt` varchar(64) NOT NULL DEFAULT '' COMMENT '密码盐',
  `dept_id` int unsigned NOT NULL DEFAULT 0 COMMENT '所属部门ID',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `superior_id` int unsigned NOT NULL DEFAULT 0 COMMENT '直属上级员工ID',
  `superior_id_str` varchar(500) NOT NULL DEFAULT '' COMMENT '所有上级ID路径',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`uid`),
  UNIQUE KEY `uk_staff_login_name` (`login_name`),
  UNIQUE KEY `uk_staff_mobile_scope` (`merchant_id`, `app_id`, `mobile`),
  KEY `idx_staff_department` (`dept_id`, `status`),
  KEY `idx_staff_superior` (`superior_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='员工表';

CREATE TABLE `staff_role` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `staff_id` int unsigned NOT NULL DEFAULT 0 COMMENT '员工ID',
  `role_id` int unsigned NOT NULL DEFAULT 0 COMMENT '角色ID',
  `app_id` int unsigned NOT NULL DEFAULT 1 COMMENT '当前版本固定1',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1有效 0无效',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_staff_role` (`staff_id`, `role_id`, `app_id`),
  KEY `idx_staff_role_status` (`staff_id`, `status`),
  KEY `idx_role_staff_status` (`role_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='员工角色表';
```

### 索引和约束说明

- 部门、角色名称唯一性限定在当前有效范围内，业务层仍需在保存前做重复校验，避免不同数据库对 `status` 唯一约束边界理解不一致。
- `role_action` 和 `staff_role` 使用唯一索引支撑“新增、恢复、禁用”的差异保存策略，避免重复绑定。
- `action.url` 存多行 URL 的规范化文本；业务层按换行拆分后逐条校验有效 action 中 URL 不重复，数据库层不单独拆 URL 表。
- 不强制加外键。当前项目后续可能有初始化、清理和局部导入场景，软关联加索引比外键更贴合迁移成本；一致性由模型校验和服务事务保证。

### 初始数据

- `department`：默认部门。
- `role`：系统管理员，归属默认部门。
- `staff`：`admin`，密码通过 `Yii::$app->security->generatePasswordHash()` 或等价安全 hash 生成，不保存明文。
- `action`：部门管理、员工管理、角色管理、权限管理、角色授权相关页面和保存接口。
- `staff_role`：admin 绑定系统管理员。
- `role_action`：系统管理员绑定全部初始 action。

## 4. 接口设计

本版本接口主要是后台管理页面路由和少量 JSON 联动/保存接口，均挂载在现有 `home` 模块下。页面访问不启用 RBAC 拦截；保存、启停、授权类接口必须启用 CSRF 校验并限制 HTTP 方法。

### 页面路由

| 路径 | 方法 | 控制器动作 | 说明 |
| --- | --- | --- | --- |
| `/home/rbac/department/index` | GET | `DepartmentController::actionIndex()` | 部门列表和层级展示 |
| `/home/rbac/department/create` | GET, POST | `DepartmentController::actionCreate()` | 新增部门 |
| `/home/rbac/department/update?id=1` | GET, POST | `DepartmentController::actionUpdate()` | 编辑部门 |
| `/home/rbac/role/index` | GET | `RoleController::actionIndex()` | 角色列表和层级展示 |
| `/home/rbac/role/create` | GET, POST | `RoleController::actionCreate()` | 新增角色 |
| `/home/rbac/role/update?id=1` | GET, POST | `RoleController::actionUpdate()` | 编辑角色 |
| `/home/rbac/staff/index` | GET | `StaffController::actionIndex()` | 员工列表，支持筛选 |
| `/home/rbac/staff/create` | GET, POST | `StaffController::actionCreate()` | 新增员工 |
| `/home/rbac/staff/update?id=1` | GET, POST | `StaffController::actionUpdate()` | 编辑员工 |
| `/home/rbac/action/index` | GET | `ActionController::actionIndex()` | action 列表 |
| `/home/rbac/action/create` | GET, POST | `ActionController::actionCreate()` | 新增 action |
| `/home/rbac/action/update?id=1` | GET, POST | `ActionController::actionUpdate()` | 编辑 action |
| `/home/rbac/action/copy?id=1` | GET, POST | `ActionController::actionCopy()` | 复制 action |
| `/home/rbac/auth/index` | GET | `AuthController::actionIndex()` | 角色授权页 |

### JSON 和状态变更接口

| 路径 | 方法 | 请求示例 | 响应示例 | 说明 |
| --- | --- | --- | --- | --- |
| `/home/rbac/department/status` | POST | `{"id":1,"status":0}` | `{"code":0,"message":"ok","data":{"id":1,"status":0}}` | 停用/恢复部门 |
| `/home/rbac/role/status` | POST | `{"id":1,"status":1}` | `{"code":0,"message":"ok","data":{"id":1,"status":1}}` | 停用/恢复角色 |
| `/home/rbac/role/by-department` | GET | `?department_id=1` | `{"code":0,"message":"ok","data":[{"id":1,"name":"系统管理员"}]}` | 员工表单和授权页角色联动 |
| `/home/rbac/staff/status` | POST | `{"id":1,"status":0}` | `{"code":0,"message":"ok","data":{"id":1,"status":0}}` | 启用/禁用员工 |
| `/home/rbac/action/status` | POST | `{"id":1,"status":0}` | `{"code":0,"message":"ok","data":{"id":1,"status":0}}` | 停用/恢复 action |
| `/home/rbac/auth/actions` | GET | `?role_id=1` | `{"code":0,"message":"ok","data":{"checked":[1,2],"tree":[]}}` | 读取角色已有授权和 action 树 |
| `/home/rbac/auth/save` | POST | `{"role_id":1,"action_ids":[1,2,3]}` | `{"code":0,"message":"ok","data":{"role_id":1,"action_ids":[1,2,3]}}` | 保存角色授权 |

### 表单请求字段

- 部门保存：`name`、`pid`。
- 角色保存：`name`、`pid`、`dept_id`。
- 员工保存：`nickname`、`mobile`、`login_name`、`password`、`sex`、`dept_id`、`role_id`、`superior_id`、`email`。
- action 保存：`level1_name`、`level2_name`、`title`、`url`、`level1_weight`、`level2_weight`、`weight`。

### 鉴权要求

- 本版本不接入强制 RBAC 拦截，不因未授权数据阻止 `/`、`/icp`、`/beian`、`/api` 或 RBAC 管理页访问。
- 管理页仍使用 Yii 默认 CSRF 防护。
- 状态变更和授权保存必须通过 POST，不允许普通 GET 修改数据。
- 后续接入登录闭环后，可在 `modules/home/controllers/rbac/BaseController` 上增加登录校验和权限校验，但本版本不得默认拒绝。

### 错误码

- `0`：成功。
- `40001`：参数缺失或格式错误。
- `40002`：重复数据，例如部门名、角色名、手机号、登录名或 action URL 重复。
- `40003`：非法层级，例如父级设置为自身或子级。
- `40004`：状态切换不允许，例如停用仍有有效子部门的顶级部门，或恢复父级无效的子部门。
- `40400`：目标记录不存在。
- `50000`：数据库保存失败或事务异常。

失败响应示例：

```json
{
  "code": 40003,
  "message": "不能把自身或子级设置为上级",
  "data": {}
}
```

## 5. 关键技术决策

- 使用当前项目内 `common/` 目录和 `app\common\...` 命名空间，不直接复用 `cms_v2/common`
  - Yii2 Basic 的 `@app` 已覆盖项目根目录，`app\common\models\rbac\Action` 可以自然映射到 `common/models/rbac/Action.php`。
  - 直接复制旧命名空间会继续依赖 `cms_db`、`BaseService`、`CommonConstant` 和旧 helper，不符合当前项目边界。

- 使用默认 `Yii::$app->db`，不保留 `cms_db` 连接名
  - 当前项目尚无旧系统多库结构，新增独立 `cms_db` 会让配置、迁移和部署复杂化。
  - `config/db.php` 由环境变量指定真实数据库，既能本地部署，也能避免文档中旧库名泄漏到运行时。

- 保留 `merchant_id`、`app_id` 字段，但当前版本固定默认值
  - 这样兼容旧数据模型和后续多应用/商户扩展。
  - 同时避免本版本引入商户表、商户切换服务和登录态依赖。

- 使用差异保存绑定关系，不物理删除关系记录
  - `role_action` 和 `staff_role` 通过唯一索引识别历史绑定。
  - 本次未勾选的旧绑定置 `status = 0`，本次仍勾选的历史绑定恢复 `status = 1`，新绑定插入。
  - 该策略满足审计可追溯，也避免重复绑定。

- 密码保存使用安全 hash，不沿用旧 MD5 兼容格式
  - 本版本不实现登录闭环，但新增员工数据应能安全演进到后续登录版本。
  - 可保留 `login_pwd`、`login_salt` 字段名以降低迁移认知成本，实际内容使用 Yii security 生成的 password hash；`login_salt` 可保存空字符串或兼容随机值。

- 页面路由放在 `home/rbac/...`，不新增独立可见 home 入口
  - `home` 继续是后台承载模块。
  - 侧边栏只展示 RBAC 管理分组，不展示“Home 应用”或旧系统首页入口。

- 不在本版本启用默认拒绝权限拦截
  - RBAC 数据维护先于登录和鉴权闭环完成。
  - 默认拒绝会破坏 `/icp`、`/beian` 等已有页面验收路径，也会让未初始化授权数据的环境不可用。

- action URL 采用多行文本存储，不拆分 action_url 子表
  - PRD 要求本版本至少完成页面维护和角色授权，不要求 URL 粒度审计。
  - 多行文本能兼容旧系统一个权限项对应多个 URL 的习惯；重复校验在业务层按规范化 URL 执行。

- 不引入前端框架
  - 当前项目使用 AdminLTE + Yii 视图，RBAC 管理页继续使用 server-rendered PHP 模板和少量原生/现有 jQuery 交互。
  - 避免为管理表单引入构建链或 SPA 路由。

## 6. 风险与注意事项

- 当前项目缺少 DB 配置，执行迁移前必须提供可连接的 MySQL DSN 和账号；迁移失败要直接暴露 Yii migration 错误，不能静默忽略。

- `action`、`role` 等表名较通用，迁移中应使用 Yii schema builder 或反引号生成 SQL，避免关键字或历史表冲突；如果目标库已有同名旧表，需要先由部署侧确认是否复用或新库执行。

- `home/default/index` 当前配置已引用但仓库缺控制器，v0.3 实现时应先补齐默认控制器，避免新增 RBAC 入口后首页仍不可访问。

- 部门、角色、员工直属上级都存在树或链式关系，保存时必须检查“自身”和“子级”两类循环；只检查 `pid != id` 不够。

- 停用/恢复需要按父子有效性处理：停用顶级部门/角色前检查有效子级，恢复子级前检查父级有效；员工和授权绑定不因部门/角色停用被物理删除。

- 员工编辑时如果密码为空，应保持原密码不变；新增员工时密码必填；任何场景都不能保存明文密码。

- action URL 多行输入需要做 trim、去空行、去重、统一换行符后再保存；重复校验必须针对规范化后的每一条 URL，而不是整段文本。

- `RbacService` 的授权保存和员工角色绑定必须使用事务；唯一索引冲突、批量插入失败、状态更新失败都要回滚并返回明确错误。

- 侧边栏新增 RBAC 分组时要保持现有首页、ICP、备案入口和 active 状态可用，不要把 `/icp`、`/beian` 改成 home 子路由。

- 本版本不迁移旧系统登录、验证码、OAuth/企微绑定、商户切换、员工扩展、上下级队列重算、访问日志和错误日志；如果旧视图片段引用这些能力，实现时应删除入口或替换为不可触发展示。

- 后续权限拦截接入点只能预留在服务和 BaseController 中，不能在 v0.3 提前启用“没有授权数据就拒绝访问”的行为。
