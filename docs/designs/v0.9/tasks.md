# Tasks - v0.9

## task-01 · 建立公共 RBAC 菜单组与模块菜单展开器
- 状态: pending
- 依赖: 无
- 文件范围:
  - common/services/rbac/RbacMenuGroup.php (新建)
  - common/services/rbac/ModuleMenuResolver.php (新建)
  - modules/icp/components/MenuHelper.php
- 关键约束:
  - 不能在公共 RBAC 菜单组里硬编码 `icp`、`beian`、`/home/icp/rbac` 或 `module_name => 'icp'`。
  - 必须保留现有菜单项的 `label`、`icon`、`placeholder`、`activeRoutes` 和嵌套结构。
- 任务目的: 对应 PRD/design 中“菜单集中维护，并支持公共 RBAC 菜单组复用”的目标。
- 实现入口: modules/icp/components/MenuHelper.php:18；common/services/rbac/RbacMenuGroup.php 新建；common/services/rbac/ModuleMenuResolver.php 新建
- 期望行为: `RbacMenuGroup` 返回模块无关的部门、员工、角色、资源、授权菜单树；`ModuleMenuResolver` 能读取 `@app/modules/{module}/config/menu.php`，将 `['group' => 'rbac']` 展开为注入当前 `module_name` 的最终菜单，并把 active 规则展开为 `home/{module}/rbac/*`。
- 范围边界:
  - 必须: 展开后的 RBAC 菜单 route 保持内部路由 `['/home/rbac/...', 'module_name' => $module]`，由 URL rule 生成模块化路径。
  - 不能: 在展开器中访问数据库、session、权限表或旧系统 helper。
  - 不做: 不实现菜单权限过滤、登录鉴权或业务数据查询。
- 验收标准:
  1. `php -l common/services/rbac/RbacMenuGroup.php && php -l common/services/rbac/ModuleMenuResolver.php && php -l modules/icp/components/MenuHelper.php` → 均输出 `No syntax errors detected`
  2. `grep -n "function .*rbac\\|group.*rbac\\|module_name" common/services/rbac/RbacMenuGroup.php common/services/rbac/ModuleMenuResolver.php` → 能命中公共组和模块注入逻辑
  3. `! grep -n -E "home/icp/rbac|/home/icp/rbac|module_name.*icp" common/services/rbac/RbacMenuGroup.php` → 无命中且命令退出码为 0

## task-02 · 迁移 ICP 与 Beian 模块菜单配置
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/icp/config/menu.php
  - modules/beian/config/menu.php (新建)
  - common/services/rbac/ModuleMenuResolver.php
- 关键约束:
  - 不能在 ICP 菜单中继续手写五个 RBAC 子菜单的 `module_name => 'icp'`。
  - 必须保留 ICP “系统管理”下的操作日志、登录日志、企微管理等私有占位菜单。
- 任务目的: 对应 PRD/design 中“模块菜单仍集中维护，公共 RBAC 组由模块显式引用”的目标。
- 实现入口: modules/icp/config/menu.php:217；modules/beian/config/menu.php 新建
- 期望行为: ICP “系统管理”通过 `['group' => 'rbac', 'label' => '系统管理', 'icon' => 'fas fa-user-shield']` 或等价结构引用公共 RBAC 组；Beian 提供最小后台菜单配置并显式引用 RBAC 组，以便 `/home/beian/rbac/*` 能按同一约定生成菜单和品牌上下文。
- 范围边界:
  - 必须: Beian 菜单包含自身首页入口和公共 RBAC 菜单组引用，且模块标签、品牌、默认入口能被 resolver 使用。
  - 不能: 把 ICP 私有操作日志、登录日志、企微管理菜单迁入公共 RBAC 组。
  - 不做: 不新增 Beian 真实业务控制器、查询页面、编辑表单或导入流程。
- 验收标准:
  1. `php -l modules/icp/config/menu.php && php -l modules/beian/config/menu.php && php -l common/services/rbac/ModuleMenuResolver.php` → 均输出 `No syntax errors detected`
  2. `grep -n "'group' => 'rbac'" modules/icp/config/menu.php modules/beian/config/menu.php` → 两个模块菜单均至少命中 1 行
  3. `! grep -n -E "home/icp/rbac|/home/icp/rbac|module_name.*icp" modules/icp/config/menu.php` → 无命中且命令退出码为 0

## task-03 · 重构 RBAC 路径上下文解析并移除全局配置入口
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - common/helpers/rbac/RouteContextHelper.php
  - common/services/rbac/ModuleAdminContextResolver.php (新建)
  - config/params.php
- 关键约束:
  - 不能把未知模块、缺失模块名或旧 `/home/rbac/*` 静默回退为 `icp`。
  - 必须直接删除 `params['rbacModuleContexts']` 配置入口及其 ICP 上下文声明。
- 任务目的: 对应 PRD/design 中“模块上下文从 RBAC 访问路径自动推导”和“去除 `rbacModuleContexts` 配置入口”的目标。
- 实现入口: common/helpers/rbac/RouteContextHelper.php:18；config/params.php:13；common/services/rbac/ModuleAdminContextResolver.php 新建
- 期望行为: `RouteContextHelper::resolveModuleName()` 依次从显式参数、`module_name` query 参数、`pathInfo` 的 `home/{module}/rbac` 解析模块名；`isValidModuleName()` 校验模块已在 Yii 应用 `modules` 注册中存在，且 `ModuleAdminContextResolver` 能为该模块生成可用后台上下文；`rbacRoute()` 继续返回 `['/home/rbac/...', 'module_name' => $module]`。
- 范围边界:
  - 必须: `extractModuleNameFromPath('home/icp/rbac/staff/index')` 返回 `icp`，普通 `home/rbac/staff/index` 不返回有效模块。
  - 不能: 继续保留或读取 `contexts()`、`context()` 对 `Yii::$app->params['rbacModuleContexts']` 的依赖。
  - 不做: 不修改 `config/web.php` 中现有 `/home/<module_name>/rbac/*` URL rule。
- 验收标准:
  1. `php -l common/helpers/rbac/RouteContextHelper.php && php -l common/services/rbac/ModuleAdminContextResolver.php && php -l config/params.php` → 均输出 `No syntax errors detected`
  2. `! grep -n "rbacModuleContexts" config/params.php common/helpers/rbac/RouteContextHelper.php` → 无命中且命令退出码为 0
  3. `grep -n "extractModuleNameFromPath\\|resolveModuleName\\|rbacRoute" common/helpers/rbac/RouteContextHelper.php` → 三个入口均能命中

## task-04 · 在 RBAC BaseController 注入最终模块后台上下文
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - modules/home/controllers/rbac/BaseController.php
  - common/services/rbac/ModuleAdminContextResolver.php
  - common/services/rbac/ModuleMenuResolver.php
- 关键约束:
  - 不能再调用 `RouteContextHelper::context()` 或读取 `params['rbacModuleContexts']`。
  - 必须保留 `jsonSuccess()`、`jsonFailure()`、`VerbFilter`、`rbacRoute()`、`rbacUrl()`、`redirectToRbac()` 的现有行为。
- 任务目的: 对应 PRD/design 中“RBAC 控制器只负责解析当前模块并向模板暴露最终上下文”的目标。
- 实现入口: modules/home/controllers/rbac/BaseController.php:30
- 期望行为: `beforeAction()` 拒绝旧 `/home/rbac/*`，用 `RouteContextHelper::requireModuleName()` 得到当前模块，再调用 `ModuleAdminContextResolver` 输出标准 `moduleAdmin`；视图参数只写入最终 `moduleAdmin`、`moduleAdminMenu`、`moduleAdminBreadcrumbs`、`rbacRoute`、`rbacUrl`，菜单加载和 RBAC route 注入由通用 resolver 完成。
- 范围边界:
  - 必须: 分页、筛选、表单提交、AJAX URL 和控制器 redirect 继续携带当前模块名。
  - 不能: 修改部门、员工、角色、资源、授权的查询、保存、删除和权限业务规则。
  - 不做: 不实现旧 URL 到新 URL 的兼容重定向。
- 验收标准:
  1. `php -l modules/home/controllers/rbac/BaseController.php && php -l common/services/rbac/ModuleAdminContextResolver.php && php -l common/services/rbac/ModuleMenuResolver.php` → 均输出 `No syntax errors detected`
  2. `! grep -n -E "RouteContextHelper::context|loadContextMenu|withCurrentRbacModule|rbacModuleContexts" modules/home/controllers/rbac/BaseController.php` → 无命中且命令退出码为 0
  3. `grep -n "moduleAdminMenu\\|moduleAdminBreadcrumbs\\|rbacUrl" modules/home/controllers/rbac/BaseController.php` → 三类视图参数均能命中

## task-05 · 精简公共 module-admin 模板消费接口
- 状态: pending
- 依赖: task-04
- 文件范围:
  - views/layouts/module-admin.php
  - views/layouts/module-admin/_navbar.php
  - views/layouts/module-admin/_sidebar.php
  - views/layouts/module-admin/_breadcrumbs.php
  - views/layouts/module-admin/_footer.php
- 关键约束:
  - 不能在模板或局部模板里读取 `rbacModuleContexts`、`moduleAdminContext` 或即时 require `menuConfig`。
  - 必须对缺失的可选字段使用本地安全默认值，不产生 PHP notice。
- 任务目的: 对应 PRD/design 中“公共模板只消费最终展开后的 `moduleAdmin` 上下文和菜单”的目标。
- 实现入口: views/layouts/module-admin.php:20；views/layouts/module-admin/_sidebar.php:38
- 期望行为: 主布局只读取 `$this->params['moduleAdmin']` 并注册最终上下文指定的 asset；`_sidebar.php` 只消费 `$this->params['moduleAdminMenu']` 或 `moduleAdmin.menu`，active 判断优先基于当前 `request->pathInfo`；`_navbar.php`、`_breadcrumbs.php`、`_footer.php` 只使用最终 `moduleAdmin` 的品牌、标题、默认入口、面包屑和页脚字段。
- 范围边界:
  - 必须: 页面级 `$this->params['moduleAdmin']` 与 `$this->params['breadcrumbs']` 仍可覆盖单页展示。
  - 不能: 在模板层按模块名写 ICP、Beian 或其他模块特例。
  - 不做: 不调整 AdminLTE HTML 结构、CSS class 命名或前端交互脚本。
- 验收标准:
  1. `php -l views/layouts/module-admin.php && php -l views/layouts/module-admin/_navbar.php && php -l views/layouts/module-admin/_sidebar.php && php -l views/layouts/module-admin/_breadcrumbs.php && php -l views/layouts/module-admin/_footer.php` → 均输出 `No syntax errors detected`
  2. `! grep -R -n -E "rbacModuleContexts|moduleAdminContext|menuConfig" views/layouts/module-admin.php views/layouts/module-admin` → 无命中且命令退出码为 0
  3. `grep -n "moduleAdminMenu\\|pathInfo" views/layouts/module-admin/_sidebar.php` → 能命中最终菜单消费和 pathInfo active 判断

## task-06 · 保持 ICP 普通后台兼容公共 resolver
- 状态: pending
- 依赖: task-01, task-03, task-05
- 文件范围:
  - modules/icp/views/layouts/admin.php
  - modules/icp/components/MenuHelper.php
  - common/services/rbac/ModuleAdminContextResolver.php
  - common/services/rbac/ModuleMenuResolver.php
- 关键约束:
  - 不能让 ICP 普通后台依赖 RBAC 专用上下文配置或 `rbacModuleContexts`。
  - 必须保留 ICP 自身 `IcpAsset`、首页路由、品牌文案和页面级覆盖能力。
- 任务目的: 对应设计文档中“ICP 普通后台入口不应因移除全局 RBAC 上下文而退化”的目标。
- 实现入口: modules/icp/views/layouts/admin.php:10；modules/icp/components/MenuHelper.php:18
- 期望行为: `modules/icp/views/layouts/admin.php` 作为薄封装继续复用公共 `module-admin` 布局，只设置 ICP 私有的 asset、标题或少量页面级覆盖，其余默认值和菜单由 resolver 统一补齐；`MenuHelper` 作为兼容包装调用通用菜单展开与 active 逻辑，仍支持 controller route、pathInfo 和带 `module_name` 的 route array。
- 范围边界:
  - 必须: ICP 首页、ICP 普通后台菜单与 RBAC 页面可以共用同一菜单展开规则。
  - 不能: 删除 `IcpAsset` 类、修改 `modules/icp/Module.php` 的 layout 约定或引入 Beian 私有配置。
  - 不做: 不新增 ICP 业务菜单对应的真实控制器或页面。
- 验收标准:
  1. `php -l modules/icp/views/layouts/admin.php && php -l modules/icp/components/MenuHelper.php && php -l common/services/rbac/ModuleAdminContextResolver.php && php -l common/services/rbac/ModuleMenuResolver.php` → 均输出 `No syntax errors detected`
  2. `grep -n "IcpAsset\\|moduleAdmin" modules/icp/views/layouts/admin.php` → 能命中 ICP 私有资源和公共上下文设置
  3. `! grep -n "rbacModuleContexts" modules/icp/views/layouts/admin.php modules/icp/components/MenuHelper.php` → 无命中且命令退出码为 0

## task-07 · 更新 RBAC 静态检查脚本
- 状态: pending
- 依赖: task-02, task-03, task-05
- 文件范围:
  - scripts/check-rbac.sh
- 关键约束:
  - 不能继续要求 `modules/icp/config/menu.php` 出现 `module_name => 'icp'`。
  - 必须继续禁止可点击旧入口 `/home/rbac/*` 和硬编码 `/home/icp/rbac/*`。
- 任务目的: 对应设计文档中“静态检查防止 `rbacModuleContexts` 和模块硬编码回流”的目标。
- 实现入口: scripts/check-rbac.sh:76
- 期望行为: `check-rbac.sh` 检查 `config/params.php`、`views/layouts/module-admin*.php`、`common/helpers/rbac/RouteContextHelper.php` 不再出现 `rbacModuleContexts`；检查 `common/services/rbac/RbacMenuGroup.php` 不出现 `/home/icp/rbac`、`home/icp/rbac` 或 `module_name => 'icp'`；保留 JS、RBAC views、旧 `/home/rbac/*` 可点击入口的检查。
- 范围边界:
  - 必须: `required_files` 覆盖新增的 resolver、公共菜单组和 Beian 菜单配置。
  - 不能: 把权限资源字符串 `home/rbac/*` 的合法展示误判为可点击旧 URL。
  - 不做: 不引入 shell 以外的新检查框架或外部依赖。
- 验收标准:
  1. `bash -n scripts/check-rbac.sh` → 命令退出码为 0
  2. `grep -n "rbacModuleContexts\\|RbacMenuGroup\\|modules/beian/config/menu.php" scripts/check-rbac.sh` → 能命中新检查与新增文件
  3. `bash scripts/check-rbac.sh` → 输出 `RBAC static checks passed.`

## task-08 · 增加 RBAC 路由、菜单、上下文与模板轻量回归测试
- 状态: pending
- 依赖: task-03, task-04, task-05, task-06
- 文件范围:
  - tests/rbac/RouteContextHelperSmoke.php (新建)
  - tests/rbac/ModuleMenuResolverSmoke.php (新建)
  - tests/rbac/ModuleAdminContextResolverSmoke.php (新建)
  - tests/rbac/ModuleAdminLayoutSmoke.php (新建)
- 关键约束:
  - 不能要求本地存在真实 MySQL 数据库、浏览器服务或 phpunit/codeception 配置。
  - 必须使用轻量 PHP 脚本验证当前代码路径，不依赖人工点页面判断。
- 任务目的: 对应 PRD/design 中“覆盖路径推导、菜单展开、上下文生成优先级和模板缺失字段兜底”的测试性目标。
- 实现入口: 新建
- 期望行为: 轻量测试脚本能 bootstrap Yii Web 应用配置并验证：`extractModuleNameFromPath()` 正确解析 ICP/Beian 且拒绝旧 `/home/rbac/*`；`rbacRoute()` 对 ICP/Beian 注入 `module_name`；公共 RBAC 菜单组展开后 URL 与 activeRoutes 使用当前模块；`ModuleAdminContextResolver` 的默认值、页面级覆盖、无菜单模块拒绝可验证；公共模板在缺少可选字段时不产生 PHP notice。
- 范围边界:
  - 必须: 测试覆盖 `icp` 和 `beian` 两个模块上下文。
  - 不能: 修改生产配置来适配测试，不能连接数据库或执行 migration。
  - 不做: 不新增端到端浏览器测试或视觉截图测试。
- 验收标准:
  1. `php -l tests/rbac/RouteContextHelperSmoke.php && php -l tests/rbac/ModuleMenuResolverSmoke.php && php -l tests/rbac/ModuleAdminContextResolverSmoke.php && php -l tests/rbac/ModuleAdminLayoutSmoke.php` → 均输出 `No syntax errors detected`
  2. `php tests/rbac/RouteContextHelperSmoke.php && php tests/rbac/ModuleMenuResolverSmoke.php && php tests/rbac/ModuleAdminContextResolverSmoke.php` → 三个脚本均退出码为 0
  3. `php tests/rbac/ModuleAdminLayoutSmoke.php` → 退出码为 0，且 stderr 无 PHP notice/warning
