# v1.4 设计文档：Beian 迁移为 ISP 与 ICP 菜单收敛

## 1. 整体方案概述

本版本采用“模块重命名 + 集中配置替换 + 菜单白名单收敛”的方案：把现有 `modules/beian` 迁移为 `modules/isp`，同步调整 Yii 模块注册、Pretty URL、应用列表参数、应用选择页文案、模块后台上下文和 RBAC 菜单上下文，使前台入口、模块名、路由和权限上下文都以 `isp` 为唯一命名；ICP 左侧菜单不改渲染器和权限过滤机制，只在 `config/admin-menu.php` 的 `icp.items` 中保留 4 个入口，让现有 `ModuleMenuResolver`、模块后台布局和 RBAC 路由注入逻辑继续工作，降低对通用后台框架的影响范围。

## 2. 涉及模块与改动范围

- 修改 `config/web.php`
  - 删除 `beian` URL 规则和模块注册。
  - 新增 `isp` URL 规则：`'isp' => 'isp/default/index'`。
  - 新增 `isp` 模块注册：`'class' => 'app\\modules\\isp\\Module'`。
  - 不新增 `/beian` 到 `/isp` 的兼容跳转，确保 `/beian` 不再作为前台有效入口。

- 修改 `config/params.php`
  - `visibleApps` 中将 `beian` 替换为 `isp`。
  - `applications[1]` 的 ICP 说明补充或调整为“工信数据核查系统”，供应用选择页统一读取。
  - `applications[2]` 保持应用 ID 不变，仅将 `module` 改为 `isp`，`label` 改为 `ISP`，`brand` 改为 ISP 相关品牌文案，`homeUrl` 改为 `/isp`，并补充或调整说明为“接入商信息核查系统”。
  - 不改变员工授权中的应用 ID 语义，避免已有 `staff.app_ids=2` 的用户因模块重命名失去访问入口。

- 修改 `config/params-local.php`
  - 如果本地覆盖了 `visibleApps` 或应用文案，同步将 `beian` 改为 `isp`，保持本地环境与默认配置一致。

- 修改 `environments/dev/config/params-local.php`
  - 将 `visibleApps` 中的 `beian` 替换为 `isp`。
  - 如环境配置覆盖应用描述，同步使用 ICP/ISP 新文案。

- 修改 `environments/test/config/params-local.php`
  - 将 `visibleApps` 中的 `beian` 替换为 `isp`。
  - 确保 smoke 测试启动时可解析 `isp` 模块上下文。

- 修改 `modules/home/views/default/index.php`
  - 将应用选择页 ICP 卡片描述改为“工信数据核查系统”。
  - 将原“备案”卡片改为 `ISP`，入口改为 `/isp`，描述改为“接入商信息核查系统”。
  - 如当前页面仍使用硬编码 `$cards`，本版本只做硬编码替换；如实现阶段发现页面已改为消费 `params['applications']` 或控制器传入数据，则改为从统一应用配置读取，避免同一文案维护两份。

- 修改 `modules/home/controllers/DefaultController.php`
  - 检查应用选择页输出的可访问应用来源，确保 `ApplicationAccessService` 返回的 ISP 应用包含 `/isp`、`ISP` 和“接入商信息核查系统”。
  - 不恢复旧应用切换接口，不新增接口。

- 新建 `modules/isp/Module.php`
  - 从 `modules/beian/Module.php` 迁移，命名空间改为 `app\modules\isp`。
  - `controllerNamespace` 改为 `app\modules\isp\controllers`。

- 新建 `modules/isp/controllers/DefaultController.php`
  - 从 `modules/beian/controllers/DefaultController.php` 迁移，命名空间改为 `app\modules\isp\controllers`。
  - 继续继承 `StaffBaseController`，复用现有登录、应用访问和 RBAC 权限边界。

- 新建 `modules/isp/views/default/index.php`
  - 从 Beian 占位页迁移为 ISP 占位页。
  - 页面标题、正文、卡片标题和说明统一使用 ISP / 接入商信息核查系统语义。
  - 不再出现 Beian、备案模块、备案管理后台等作为应用名或模块名的前台文案。

- 删除 `modules/beian/Module.php`
  - 移除旧模块类，防止 Yii 继续注册或解析 `app\modules\beian`。

- 删除 `modules/beian/controllers/DefaultController.php`
  - 移除旧 `/beian/default/index` 控制器入口。

- 删除 `modules/beian/views/default/index.php`
  - 移除旧 Beian 占位页。

- 修改 `config/admin-menu.php`
  - 将 `modules.beian` 整段迁移为 `modules.isp`。
  - `moduleName` 改为 `isp`，`label` 改为 `ISP`，`defaultRoute` 改为 `['/isp/default/index']`。
  - `brand.label`、`brand.shortLabel`、`brand.url` 改为 ISP 语义和 `/isp/default/index`。
  - ISP 菜单中的仪表盘路由、activeRoutes 改为 `isp`、`isp/default`、`isp/default/index`。
  - 保留 `group => rbac` 的系统管理入口，让 `/home/isp/rbac/*` 继续由现有 `ModuleMenuResolver` 注入模块上下文。
  - 将 `icp.items` 收敛为 4 个顶层菜单：仪表盘、信安漏覆盖、工具集合、系统管理。
  - ICP 菜单收敛只删除配置中的前台入口，不删除对应页面代码、占位 activeRoutes 或后端能力；被移除菜单不会再进入左侧导航和由该配置驱动的菜单搜索。

- 修改 `common/services/rbac/ModuleMenuResolver.php`
  - 原则上不改核心算法。
  - 仅在实现阶段发现存在 `beian` 字符串硬编码、缓存键假设或测试辅助逻辑时替换为配置驱动或 `isp` 命名。

- 修改 `common/services/rbac/ModuleAdminContextResolver.php`
  - 原则上不改核心算法。
  - 确认 `isp` 能通过 `Yii::$app->hasModule('isp')` 和 `config/admin-menu.php` 解析到模块后台上下文。

- 修改 `common/helpers/rbac/RouteContextHelper.php`
  - 原则上不改核心算法。
  - 如存在测试或路径解析示例中的 `beian` 固定用例，同步改为 `isp`，保持 `/home/isp/rbac/*` 可解析。

- 修改 `common/components/StaffBaseController.php`
  - 原则上不改权限流程。
  - 确认通过 `params['applications']` 解析 appId 时，应用 ID 2 映射到 `isp` 后仍能完成应用访问校验。

- 修改 `tests/auth/ApplicationAccessSmoke.php`
  - 将测试应用配置中的 `beian` 改为 `isp`，断言多应用可访问列表仍包含 ID 2。
  - 覆盖 `homeUrl=/isp` 和模块可解析后应用选择可用。

- 修改 `tests/rbac/RouteContextHelperSmoke.php`
  - 将 `/home/beian/rbac/*` 相关断言改为 `/home/isp/rbac/*`。
  - 保留 legacy `/home/rbac/*` 不直接解析模块的断言。

- 修改 `tests/rbac/ModuleAdminContextResolverSmoke.php`
  - 将 Beian 上下文断言改为 ISP 上下文断言。
  - 检查 `label=ISP`、`defaultRoute=['/isp/default/index']`、`brand.moduleName=isp`、`bodyClass=module-admin-isp`。

- 修改 `tests/rbac/ModuleMenuResolverSmoke.php`
  - 遍历模块从 `['icp', 'beian']` 改为 `['icp', 'isp']`。
  - 将 `/home/beian/rbac/staff/index`、`/home/beian/rbac/*` 等断言改为 ISP。
  - 将旧“ICP private placeholder menu items were not preserved”类断言调整为新菜单收敛预期：ICP 只存在仪表盘、信安漏覆盖、工具集合、系统管理 4 个顶层菜单，且旧顶层菜单如核验管理、核验设置、违规管理、数据管理、未备案管理不再出现。

- 修改 `tests/auth/RbacPermissionSmoke.php`
  - 如测试包含 `/home/beian/rbac/*` 或 beian 模块名，同步替换为 `/home/isp/rbac/*` 和 `isp`。
  - 保持 RBAC 权限归一化仍使用内部 `home/rbac/*` 的断言。

- 修改 `tests/rbac/ModuleAdminLayoutSmoke.php`
  - 如测试 fixture 使用 `moduleName => beian`，改为 `isp`。
  - 保持全局模块后台布局 partial 渲染断言不变。

- 修改 `scripts/check-rbac.sh`
  - 将扫描范围和禁止规则中与 `beian` 模块上下文相关的允许项改为 `isp`。
  - 增加静态检查：`config/admin-menu.php` 的 `icp.items` 顶层菜单只能包含 4 个保留菜单。
  - 增加静态检查：`config/admin-menu.php`、`config/web.php`、`config/params*.php` 不再注册 `beian` 模块或 `/beian` 前台入口。

- 修改 `scripts/check-auth.sh`
  - 如应用选择页或应用访问 smoke 检查中包含 Beian 文案和 `/beian`，同步改为 ISP 和 `/isp`。
  - 增加静态检查应用选择页不再出现 Beian 作为应用入口文案。

- 修改或新增静态检查测试
  - 检查代码中不再存在 `app\\modules\\beian`、`modules/beian`、`'/beian' =>`、`Url::to(['/beian'])` 等有效入口引用。
  - 对中文“备案”的处理需要区分业务词和旧应用名：ICP 工具中的“备案查询”、未备案业务相关文案可以保留；旧应用名“备案管理后台”“备案模块占位入口”等应删除。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

不涉及，跳过。

## 5. 关键技术决策

- 使用直接迁移为 `isp`，不保留 `/beian` 兼容路由。
  - 选择原因：PRD 明确要求 `/beian` 迁移后不可继续作为前台访问路径；保留 301/302 或别名路由会让旧入口继续可用，也会使路由、菜单和权限上下文出现双命名。
  - 约束：`config/web.php` 不注册 `beian` 模块，不保留 `'beian' => ...` URL 规则，不新增旧路径跳转。

- 保持应用 ID 2 不变，只替换模块名和展示信息。
  - 选择原因：员工应用授权依赖 `staff.app_ids` 中的应用 ID，应用命名变更不应导致现有授权失效。
  - 不选择新增应用 ID：新增 ID 会要求迁移员工授权、角色上下文和历史数据，风险高且与“命名迁移”目标不匹配。

- ICP 菜单收敛放在 `config/admin-menu.php`，不改 `ModuleMenuResolver` 过滤算法。
  - 选择原因：当前左侧导航、RBAC 模块上下文和菜单 active 状态都由统一菜单配置驱动；在配置层删除入口即可覆盖左侧导航和配置驱动的菜单搜索，同时不影响直接 URL 访问的既有权限行为。
  - 不选择在视图层隐藏：视图层隐藏会留下搜索、active、权限配置等其他入口继续暴露的风险。

- ISP 继续复用全局模块后台布局和 RBAC group 注入机制。
  - 选择原因：现有 `ModuleAdminContextResolver` 和 `ModuleMenuResolver` 已支持按模块配置解析 layout、brand、defaultRoute、RBAC 菜单和 `/home/{module}/rbac/*` active 状态；迁移为 ISP 只需替换模块配置，不需要新增专用布局或控制器分支。

- 对 `beian` 字符串清理采用“有效入口必须清零、业务词允许保留”的边界。
  - 有效入口包括模块注册、命名空间、目录路径、路由、应用配置、后台上下文、测试 fixture 和脚本检查。
  - 业务词包括 ICP 模块内“备案查询”“未备案网站”“未备案域名”等 ICP 业务能力描述；这些不是 Beian 应用名，不应因本次迁移被误删。

## 6. 风险与注意事项

- Yii 自动加载和模块注册必须同步迁移。只移动目录但未改命名空间或 `config/web.php` 会导致 `/isp` 解析失败；只改配置但保留 `modules/beian` 会让旧入口在后续维护中被误恢复。

- `/home/isp/rbac/*` 依赖 `config/admin-menu.php` 中存在 `modules.isp`，并且 `Yii::$app->hasModule('isp')` 为真。实现时需要同时验证模块上下文解析、RBAC 路由注入、菜单 URL 生成和 activeRoutes。

- 应用选择页可能存在两种来源：硬编码 `$cards` 或控制器传入的可访问应用列表。实现阶段必须以实际代码为准统一文案来源，避免 `params['applications']` 是 ISP 但页面仍硬编码“备案”。

- ICP 菜单收敛会影响超级管理员可见菜单。当前超级管理员菜单放行仍只在当前模块菜单树内生效，因此删除 ICP 菜单配置后，超级管理员也不应看到被移除的 ICP 顶层入口。

- 被移除的 ICP 菜单不要求删除页面代码或接口。验收时应聚焦左侧导航和配置驱动入口是否消失，不应把直接访问历史 URL 是否 404 作为本需求的强制目标。

- 现有 RBAC 权限表通常使用内部 `home/rbac/*` 权限路径，不直接存储 `beian` 模块名；因此本版本不设计 DB 结构变更。上线前仍需用 SQL 或后台权限页巡检 `action.url`、`level1_name`、`level2_name`、`title` 中是否存在旧 Beian 应用命名；若生产环境存在历史自定义数据，应按运营确认结果做一次性数据修正，避免权限页面展示旧应用名。

- 静态清理不要简单全局删除“备案”。ICP 工具集合中的“备案查询”和未备案相关业务词属于 ICP 能力范围，PRD 未要求移除；只有作为原 Beian 应用名、模块名、入口名和后台上下文的使用需要替换为 ISP。

- 测试需要覆盖三个方向：`/isp` 可访问且 `/beian` 不再注册；应用选择页展示 ICP/ISP 新文案；ICP 菜单顶层只剩 4 个保留项且 RBAC 系统管理仍可展开并生成 `/home/icp/rbac/*`。
