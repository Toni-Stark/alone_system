# Tasks - v1.4

## task-01 · 迁移应用注册与本地环境参数
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/web.php
  - config/params.php
  - config/params-local.php
  - environments/dev/config/params-local.php
  - environments/test/config/params-local.php
- 关键约束:
  - 不能保留 `beian` URL rule、`beian` 模块注册或 `/beian` 到 `/isp` 的兼容跳转。
  - 必须保持应用 ID `2` 不变，只把模块名、展示名、品牌、入口和描述迁移为 ISP。
- 任务目的: 对应 PRD/design 中“Beian 模块命名改为 ISP”和“员工授权应用 ID 语义不变”的目标。
- 实现入口: config/web.php:64；config/params.php:18；config/params-local.php:9；environments/dev/config/params-local.php:9；environments/test/config/params-local.php:9
- 期望行为: Yii Web 配置只注册 `isp` 前台入口和 `app\modules\isp\Module`，默认与本地/测试环境可见应用列表均使用 `icp`、`isp`，应用 ID 1 描述为“工信数据核查系统”，应用 ID 2 入口为 `/isp` 且描述为“接入商信息核查系统”。
- 范围边界:
  - 必须: `config/web.php` 中新增 `'isp' => 'isp/default/index'` 和 `app\modules\isp\Module` 注册。
  - 不能: 新增或保留任何 `/beian` 前台入口、跳转、别名模块或双命名配置。
  - 不做: 不修改 DB、员工授权数据、登录态 Cookie 名或未涉及模块的 URL rule。
- 验收标准:
  1. `php -l config/web.php && php -l config/params.php && php -l config/params-local.php && php -l environments/dev/config/params-local.php && php -l environments/test/config/params-local.php` → 均输出 `No syntax errors detected`
  2. `grep -n "'isp' => 'isp/default/index'\\|'class' => 'app\\\\modules\\\\isp\\\\Module'\\|'homeUrl' => '/isp'" config/web.php config/params.php` → 三类配置均至少命中 1 行
  3. `! grep -n -E "'beian' =>|app\\\\\\\\modules\\\\\\\\beian|'/beian'|\\bbeian\\b" config/web.php config/params.php config/params-local.php environments/dev/config/params-local.php environments/test/config/params-local.php` → 无命中

## task-02 · 新建 ISP 占位模块
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/isp/Module.php (新建)
  - modules/isp/controllers/DefaultController.php (新建)
  - modules/isp/views/default/index.php (新建)
- 关键约束:
  - 不能在新 ISP 模块中继续使用 `app\modules\beian` 命名空间或 Beian/备案模块作为应用名文案。
  - 必须继续继承 `StaffBaseController`，复用现有登录、应用访问和 RBAC 权限边界。
- 任务目的: 对应 PRD/design 中“通过 `/isp` 进入接入商信息核查系统，页面展示、路由、权限命名一致”的目标。
- 实现入口: modules/beian/Module.php:3；modules/beian/controllers/DefaultController.php:3；modules/beian/views/default/index.php:7
- 期望行为: `modules/isp` 提供可由 Yii 自动加载的模块类、默认控制器和 ISP 占位首页，页面标题、正文、卡片标题和说明统一使用 ISP / 接入商信息核查系统语义。
- 范围边界:
  - 必须: `Module.php` 命名空间为 `app\modules\isp`，`controllerNamespace` 为 `app\modules\isp\controllers`。
  - 不能: 迁入旧业务 CRUD、查询、导入流程或保留“备案管理后台”“备案模块占位入口”等旧应用文案。
  - 不做: 不新增 ISP 真实业务模型、服务、数据库表或专用布局。
- 验收标准:
  1. `php -l modules/isp/Module.php && php -l modules/isp/controllers/DefaultController.php && php -l modules/isp/views/default/index.php` → 均输出 `No syntax errors detected`
  2. `grep -R -n "app\\\\modules\\\\isp\\|接入商信息核查系统\\|ISP" modules/isp` → 能命中新命名空间与 ISP 文案
  3. `! grep -R -n -E "app\\\\\\\\modules\\\\\\\\beian|Beian|备案管理后台|备案模块占位入口" modules/isp` → 无命中

## task-03 · 移除旧 Beian 模块入口
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/beian/Module.php
  - modules/beian/controllers/DefaultController.php
  - modules/beian/views/default/index.php
- 关键约束:
  - 不能留下空目录中的可加载 PHP 类或旧 `/beian/default/index` 控制器入口。
  - 必须让旧模块类、控制器和视图从有效代码路径中消失。
- 任务目的: 对应 PRD/design 中“不保留历史 `/beian` 路由兼容”和“防止 Yii 继续解析 `app\modules\beian`”的目标。
- 实现入口: modules/beian/Module.php:3；modules/beian/controllers/DefaultController.php:3；modules/beian/views/default/index.php:7
- 期望行为: 代码库不再包含可被 Yii 注册或自动加载的 Beian 模块文件，旧 `/beian` 前台入口无法通过模块文件回流。
- 范围边界:
  - 必须: 删除旧模块类、默认控制器和旧占位视图。
  - 不能: 删除 ICP 模块中“备案查询”“未备案网站”“未备案域名”等业务词页面或菜单说明。
  - 不做: 不清理历史设计文档中的 Beian 记录，不修改 vendor 或运行时产物。
- 验收标准:
  1. `test ! -e modules/beian/Module.php && test ! -e modules/beian/controllers/DefaultController.php && test ! -e modules/beian/views/default/index.php` → 命令退出码为 0
  2. `! find modules/beian -type f -name '*.php' 2>/dev/null | grep .` → 无剩余 Beian PHP 文件
  3. `! grep -R -n -E "app\\\\\\\\modules\\\\\\\\beian|modules/beian" modules config common tests scripts --exclude-dir=vendor` → 无有效代码引用

## task-04 · 统一应用选择页与访问输出文案
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - modules/home/controllers/DefaultController.php
  - modules/home/views/default/application.php
  - modules/home/views/default/index.php
  - common/services/auth/ApplicationAccessService.php
  - common/components/StaffBaseController.php
- 关键约束:
  - 不能恢复旧应用切换接口、POST/fetch 切换流程或 `_app-card.php` 旧卡片局部模板。
  - 必须保证应用选择页消费的 `homeUrl`、`label`、`brand`、描述与 `params['applications']` 中的 ISP 配置一致。
- 任务目的: 对应 PRD/design 中“应用选择页 ICP/ISP 文案调整”和“ApplicationAccessService 返回 ISP 应用入口”的目标。
- 实现入口: modules/home/controllers/DefaultController.php:31；modules/home/views/default/application.php:8；modules/home/views/default/index.php:10；common/services/auth/ApplicationAccessService.php:103；common/components/StaffBaseController.php:62
- 期望行为: 多应用选择页展示 ICP“工信数据核查系统”和 ISP“接入商信息核查系统”，ISP 卡片链接为 `/isp`；旧硬编码首页入口不再展示“备案”或 `/beian`，应用访问校验仍通过应用 ID 2 映射到 `isp`。
- 范围边界:
  - 必须: 若 `modules/home/views/default/index.php` 仍保留硬编码 `$cards`，同步替换为 ICP/ISP 新文案；若实现时改为统一配置读取，输出字段必须来自过滤后的应用配置。
  - 不能: 改变 `ApplicationAccessService` 的 StaffRole 非授权来源规则或 `StaffBaseController` 的权限流程顺序。
  - 不做: 不新增应用切换接口，不改变单应用自动跳转和无应用 403 分支。
- 验收标准:
  1. `php -l modules/home/controllers/DefaultController.php && php -l modules/home/views/default/application.php && php -l modules/home/views/default/index.php && php -l common/services/auth/ApplicationAccessService.php && php -l common/components/StaffBaseController.php` → 均输出 `No syntax errors detected`
  2. `grep -R -n "工信数据核查系统\\|接入商信息核查系统\\|/isp" config/params.php modules/home` → 三类目标内容均有命中
  3. `! grep -R -n -E "Url::to\\(\\['/beian'\\]\\)|href=\"/beian\"|Beian|备案模块占位入口|备案管理后台" modules/home common/services/auth common/components config/params.php` → 无旧应用入口文案或链接命中

## task-05 · 收敛 ICP 菜单并迁移模块后台菜单为 ISP
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - config/admin-menu.php
- 关键约束:
  - 不能修改 `ModuleMenuResolver` 的权限过滤、RBAC group 展开或 activeRoutes 核心算法。
  - 必须只在 ICP `items` 中保留“仪表盘”“信安漏覆盖”“工具集合”“系统管理”4 个顶层菜单。
- 任务目的: 对应 PRD/design 中“ICP 左侧菜单收敛为 4 个核心入口”和“Beian 后台上下文迁移为 ISP”的目标。
- 实现入口: config/admin-menu.php:55；config/admin-menu.php:317
- 期望行为: `config/admin-menu.php` 中 `modules.icp.items` 顶层菜单只剩 4 个保留入口，`modules.beian` 整段迁移为 `modules.isp`，ISP 后台品牌、默认路由、仪表盘路由和 activeRoutes 全部使用 `isp` 命名，并保留 `group => rbac` 系统管理入口。
- 范围边界:
  - 必须: ISP 配置包含 `moduleName => isp`、`label => ISP`、`defaultRoute => ['/isp/default/index']`、品牌 URL `['/isp/default/index']`。
  - 不能: 删除 ICP 被隐藏菜单对应的页面代码、接口、业务词“备案查询”或 RBAC 公共菜单组。
  - 不做: 不把隐藏菜单改成视图层条件隐藏，不新增 ISP 专用菜单解析器。
- 验收标准:
  1. `php -l config/admin-menu.php` → 输出 `No syntax errors detected`
  2. `php -r '$m=require "config/admin-menu.php"; echo implode(",", array_column($m["modules"]["icp"]["items"], "label"));'` → 输出 `仪表盘,信安漏覆盖,工具集合,系统管理`
  3. `php -r '$m=require "config/admin-menu.php"; exit(isset($m["modules"]["isp"]) && !isset($m["modules"]["beian"]) && ($m["modules"]["isp"]["defaultRoute"] ?? null) === ["/isp/default/index"] ? 0 : 1);'` → 命令退出码为 0

## task-06 · 更新 RBAC 模块上下文与菜单 smoke 测试
- 状态: pending
- 依赖: task-05
- 文件范围:
  - tests/rbac/RouteContextHelperSmoke.php
  - tests/rbac/ModuleAdminContextResolverSmoke.php
  - tests/rbac/ModuleAdminLayoutSmoke.php
  - tests/rbac/ModuleMenuResolverSmoke.php
  - common/helpers/rbac/RouteContextHelper.php
- 关键约束:
  - 不能把 RBAC 权限归一化改成存储 `/home/isp/rbac/*`，内部权限仍应归一到 `home/rbac/*`。
  - 必须把测试 fixture 和断言中的 Beian 模块名、路径、品牌、bodyClass 全部迁移为 ISP。
- 任务目的: 对应 PRD/design 中“`/home/isp/rbac/*` 可解析模块后台上下文”和“菜单收敛测试覆盖”的目标。
- 实现入口: common/helpers/rbac/RouteContextHelper.php:15；tests/rbac/RouteContextHelperSmoke.php:34；tests/rbac/ModuleAdminContextResolverSmoke.php:13；tests/rbac/ModuleAdminLayoutSmoke.php:30；tests/rbac/ModuleMenuResolverSmoke.php:61
- 期望行为: RBAC 路由 helper 仍由通用路径规则解析模块名，`isp` 与 `icp` 均能展开公共 RBAC 菜单；ISP 上下文断言为 `label=ISP`、`defaultRoute=['/isp/default/index']`、`brand.moduleName=isp`、`bodyClass=module-admin-isp`；ICP 菜单测试断言只存在 4 个顶层菜单且旧顶层菜单不再出现。
- 范围边界:
  - 必须: 保留 legacy `/home/rbac/*` 不直接解析模块的断言。
  - 不能: 在 `RouteContextHelper` 中硬编码 `icp`、`isp` 或旧 `beian` 白名单。
  - 不做: 不调整 RBAC 控制器、表结构、权限种子或菜单渲染模板。
- 验收标准:
  1. `php tests/rbac/RouteContextHelperSmoke.php && php tests/rbac/ModuleAdminContextResolverSmoke.php && php tests/rbac/ModuleAdminLayoutSmoke.php && php tests/rbac/ModuleMenuResolverSmoke.php` → 均输出对应 `smoke passed`
  2. `grep -R -n "home/isp/rbac\\|module-admin-isp\\|label=ISP\\|ISP" tests/rbac` → 能命中 ISP 路由或上下文断言
  3. `! grep -R -n -E "home/beian/rbac|module-admin-beian|\\bbeian\\b|Beian" tests/rbac common/helpers/rbac/RouteContextHelper.php` → 无旧模块测试命中

## task-07 · 更新应用访问与权限 smoke 测试
- 状态: pending
- 依赖: task-01, task-04, task-06
- 文件范围:
  - tests/auth/ApplicationAccessSmoke.php
  - tests/auth/RbacPermissionSmoke.php
  - tests/auth/SuperAdminPermissionSmoke.php
- 关键约束:
  - 不能改变 smoke 测试中应用 ID 2 的授权含义，必须继续验证 `staff.app_ids=2` 可访问 ISP 应用。
  - 必须保持 RBAC 权限归一化断言使用内部 `home/rbac/*` 权限路径。
- 任务目的: 对应 PRD/design 中“应用 ID 2 迁移为 ISP 后授权不丢失”和“RBAC 权限展示与前台入口一致”的目标。
- 实现入口: tests/auth/ApplicationAccessSmoke.php:42；tests/auth/ApplicationAccessSmoke.php:122；tests/auth/ApplicationAccessSmoke.php:195；tests/auth/RbacPermissionSmoke.php:117；tests/auth/SuperAdminPermissionSmoke.php:62
- 期望行为: 应用访问 smoke 使用 `app\modules\isp\Module`、`module=isp`、`label=ISP`、`homeUrl=/isp` 和“接入商信息核查系统”，多应用页面断言出现 `/isp` 且不出现 `/beian`；权限 smoke 将 `/home/beian/rbac/*` 相关样例替换为 `/home/isp/rbac/*` 并保持归一化结果不变。
- 范围边界:
  - 必须: 测试覆盖多应用授权列表仍包含 `[1, 2]`，且 unsupported module 仍被过滤。
  - 不能: 通过给测试降低断言、删除授权分支或跳过页面渲染来通过 smoke。
  - 不做: 不新增外部服务依赖，不改真实员工、角色或 action 数据。
- 验收标准:
  1. `php tests/auth/ApplicationAccessSmoke.php && php tests/auth/RbacPermissionSmoke.php && php tests/auth/SuperAdminPermissionSmoke.php` → 均输出对应 `smoke passed`
  2. `grep -n "app\\\\\\\\modules\\\\\\\\isp\\\\|homeUrl.*'/isp'\\|接入商信息核查系统" tests/auth/ApplicationAccessSmoke.php` → 三类 ISP fixture 均有命中
  3. `! grep -R -n -E "app\\\\\\\\modules\\\\\\\\beian|home/beian/rbac|href=\"/beian\"|\\bbeian\\b|Beian" tests/auth` → 无旧模块测试命中

## task-08 · 强化静态检查与用户文档清理
- 状态: pending
- 依赖: task-03, task-05, task-06, task-07
- 文件范围:
  - scripts/check-rbac.sh
  - scripts/check-auth.sh
  - README.md
- 关键约束:
  - 不能把静态检查写成全局禁止中文“备案”，必须允许 ICP 工具中的“备案查询”和未备案业务词。
  - 必须阻止 `app\modules\beian`、`modules/beian`、`'/beian' =>`、`Url::to(['/beian'])`、应用选择页 Beian 入口文案等有效入口引用回流。
- 任务目的: 对应 PRD/design 中“静态清理有效入口必须清零”和“应用选择页不再出现 Beian 入口文案”的目标。
- 实现入口: scripts/check-rbac.sh:7；scripts/check-rbac.sh:78；scripts/check-auth.sh:7；scripts/check-auth.sh:50；README.md:76
- 期望行为: `check-rbac.sh` 额外校验 ICP 顶层菜单只包含 4 个保留项，并禁止配置/模块/测试脚本中的旧 Beian 有效入口；`check-auth.sh` 校验应用选择页和访问 smoke 使用 ISP 文案与 `/isp`，且旧 Beian 应用入口文案不回流；README 中用户可访问入口更新为 `/isp`。
- 范围边界:
  - 必须: 静态检查排除历史设计文档和业务词误伤，只覆盖当前有效代码、配置、脚本和用户文档入口。
  - 不能: 删除现有 `php -l`、RBAC JS、应用切换接口禁止等既有检查。
  - 不做: 不修改 cc-drive-agent 运行目录、历史版本设计文档、vendor、runtime 或 web/assets 产物。
- 验收标准:
  1. `bash scripts/check-rbac.sh && bash scripts/check-auth.sh` → 均输出通过信息
  2. `grep -n "icp.items\\|app\\\\\\\\modules\\\\\\\\beian\\|Url::to(\\['/beian'\\])\\|/beian" scripts/check-rbac.sh scripts/check-auth.sh` → 能命中新静态检查规则
  3. `! grep -R -n -E "app\\\\\\\\modules\\\\\\\\beian|modules/beian|'/beian'[[:space:]]*=>|Url::to\\(\\['/beian'\\]\\)|href=\"/beian\"|Beian placeholder" config modules common tests scripts README.md --exclude-dir=vendor --exclude-dir=runtime --exclude-dir=web/assets` → 无旧有效入口引用
