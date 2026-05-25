# v0.9 设计文档：RBAC 公共模板上下文与菜单维护方式优化

## 1. 整体方案概述

本版本采用“路径识别模块 + 模块后台约定解析 + 菜单集中展开 + 模板只渲染最终上下文”的方案：保留 v0.8 已建立的 `/home/{module_name}/rbac/*` URL rule、`modules/home/controllers/rbac/*` 公共控制器和 `views/layouts/module-admin.php` 公共后台模板，在 `RouteContextHelper` 或新拆出的上下文 resolver 中把 `module_name` 从请求路径解析为模块名，再按统一约定读取模块后台菜单、模块默认信息和公共默认值，生成标准化 `moduleAdmin`、`moduleAdminMenu`、`moduleAdminBreadcrumbs` 等视图参数。RBAC 菜单项不再通过 `params['rbacModuleContexts']` 维护，而是在模块自己的集中菜单配置中引用公共 RBAC 菜单组，展开阶段注入当前模块名并生成最终路由、active 匹配和默认入口。这样可以继续复用现有 RBAC 控制器和模板，同时把模块差异收敛到模块菜单和常规模块信息里，避免再复制一整段 RBAC 专用上下文配置。

## 2. 涉及模块与改动范围

- 修改 `config/params.php`
  - 删除 `rbacModuleContexts` 配置入口及其中的 ICP 上下文声明。
  - 保留与本次无关的 `systemName`、`visibleApps`、`defaultMerchantId` 等公共参数。

- 修改 `common/helpers/rbac/RouteContextHelper.php`
  - 移除 `contexts()`、`context()` 对 `Yii::$app->params['rbacModuleContexts']` 的读取依赖。
  - `resolveModuleName()` 以显式参数、`module_name` query 参数、`pathInfo` 中的 `home/{module}/rbac` 为来源顺序解析模块名。
  - `isValidModuleName()` 改为校验模块是否在 Yii 应用 `modules` 注册中存在，且能解析出可用后台菜单或模块默认信息；不得把未知模块回退为 `icp`。
  - `rbacRoute()` 保持输出内部路由数组 `['/home/rbac/...', 'module_name' => $module]`，继续由现有 URL rule 生成 `/home/{module}/rbac/*`。

- 新建 `common/services/rbac/ModuleAdminContextResolver.php`
  - 负责把模块名解析为最终 `moduleAdmin` 上下文。
  - 输入：模块名、当前 request、页面级覆盖参数。
  - 输出：标准数组，至少包含 `moduleName`、`module_name`、`label`、`navbarLabel`、`layout`、`menuConfig` 或 `menu`、`defaultRoute`、`homeLabel`、`brand`、`breadcrumbs`、`bodyClass`、`assetClass` 等模板需要的字段。
  - 优先级：公共默认值 < 模块约定值 < 模块菜单或模块元信息 < 页面级 `$this->params['moduleAdmin']` 覆盖。
  - 默认值约定：`layout` 为 `@app/views/layouts/module-admin`，`defaultRoute` 为当前模块的 RBAC 员工入口，`brand.label` 为模块标签加“管理后台”，`brand.url` 优先为 `/{module}/default/index` 或 `/{module}`，`bodyClass` 为 `module-admin-{module}`。
  - 对无法解析菜单或模块信息的模块返回 `null` 或抛出 404 用异常，由调用方记录 warning 并终止渲染。

- 新建 `common/services/rbac/RbacMenuGroup.php`
  - 提供公共 RBAC 菜单组定义，返回模块无关的菜单树。
  - 菜单项使用内部 RBAC 路由 `['/home/rbac/department/index']`、`['/home/rbac/staff/index']`、`['/home/rbac/role/index']`、`['/home/rbac/action/index']`、`['/home/rbac/auth/index']`。
  - active 模式使用占位符或统一展开规则，例如 `home/{module}/rbac/staff/*`，展开后再写入最终菜单。
  - 不在公共组中硬编码 `icp`、`beian` 等具体模块名。

- 新建或修改菜单展开 helper，建议位置为 `common/services/rbac/ModuleMenuResolver.php` 或继续收敛到 `ModuleAdminContextResolver`
  - 读取模块集中菜单配置，例如 `@app/modules/{module}/config/menu.php`。
  - 支持菜单项声明公共 RBAC 组，例如 `['group' => 'rbac', 'label' => '系统管理', 'icon' => 'fas fa-user-shield']`，展开为公共 RBAC 子菜单。
  - 展开时给 RBAC route 注入当前 `module_name`，把 activeRoutes 转为 `home/{module}/rbac/*` 形态。
  - 保留模块已有非 RBAC 菜单项、placeholder、icon、activeRoutes 和嵌套结构。

- 修改 `modules/icp/config/menu.php`
  - 将当前“系统管理”下手写的部门、员工、角色、资源、授权菜单替换为公共 RBAC 菜单组引用。
  - 去除菜单项里的硬编码 `module_name => 'icp'`；模块名由展开阶段注入。
  - ICP 自有的操作日志、登录日志、企微管理等菜单继续留在 ICP 集中菜单中，不被公共 RBAC 组覆盖。

- 新建 `modules/beian/config/menu.php`
  - 提供 Beian 模块集中菜单的最小结构，用于验证新模块可按同一约定接入公共后台模板。
  - 如本版本需要暴露 RBAC，则显式引用公共 RBAC 菜单组；不引用时不自动出现 RBAC 菜单入口。

- 修改 `modules/home/controllers/rbac/BaseController.php`
  - `beforeAction()` 使用 `RouteContextHelper::requireModuleName()` 解析当前模块名，再调用 `ModuleAdminContextResolver` 生成最终上下文。
  - 不再调用 `RouteContextHelper::context()` 或读取 `params['rbacModuleContexts']`。
  - `exposeRbacContextToView()` 只写入标准化后的 `moduleAdmin`、`moduleAdminMenu`、`moduleAdminBreadcrumbs`、`rbacRoute`、`rbacUrl`。
  - 保留 `rbacRoute()`、`rbacUrl()`、`redirectToRbac()`，确保分页、筛选、表单提交和 AJAX 跳转继续携带当前模块名。

- 修改 `views/layouts/module-admin.php`
  - 删除对 `Yii::$app->params['rbacModuleContexts']` 的兜底合并逻辑。
  - 只读取 `$this->params['moduleAdmin']`，并对缺失字段使用模板本地的安全默认值。
  - `bodyClass` 只从最终上下文和模块名派生，不再二次读取 RBAC 专用配置。

- 修改 `views/layouts/module-admin/_sidebar.php`
  - 删除对 `rbacModuleContexts`、`menuConfig` 的即时读取和菜单解析逻辑。
  - 只消费 `$this->params['moduleAdminMenu']` 或最终 `moduleAdmin.menu`。
  - active 判断继续基于当前 `pathInfo` 优先，避免不同模块映射到同一内部 route 后菜单误高亮。

- 修改 `views/layouts/module-admin/_navbar.php`
  - 删除对 `rbacModuleContexts` 的合并逻辑。
  - 只使用最终 `moduleAdmin` 中的 `navbarLabel`、`label`、`brand`、`userMenu` 等字段。

- 修改 `views/layouts/module-admin/_breadcrumbs.php`
  - 删除对 `rbacModuleContexts` 的合并逻辑。
  - 使用最终 `moduleAdmin.defaultRoute`、`moduleAdmin.homeLabel`、`moduleAdmin.breadcrumbs`、`moduleAdminBreadcrumbs` 和页面级 `$this->params['breadcrumbs']` 拼装。

- 修改 `views/layouts/module-admin/_footer.php`
  - 删除对 `rbacModuleContexts` 的合并逻辑。
  - 只读取最终 `moduleAdmin.footerText` 或 `moduleAdmin.brand.footer`。

- 修改 `modules/icp/views/layouts/admin.php`
  - 保留 ICP 自身后台首页的页面级覆盖能力，但避免与 RBAC 公共上下文入口耦合。
  - 如 ICP 普通后台也希望复用同一 resolver，可改为仅设置 `assetClass`、页面标题等 ICP 私有覆盖，其余默认由 resolver 统一补齐；该调整不应影响 RBAC 页面。

- 修改 `modules/icp/components/MenuHelper.php`
  - 如公共菜单展开迁移到新的通用 helper，则 ICP helper 只保留兼容包装或改为调用通用 helper。
  - active 判断仍需同时支持 controller route、pathInfo、route array 中的 `module_name`，但不应写死 ICP。

- 修改 `scripts/check-rbac.sh`
  - 增加静态检查：禁止 `config/params.php`、`views/layouts/module-admin*.php`、`common/helpers/rbac/RouteContextHelper.php` 继续出现 `rbacModuleContexts`。
  - 检查公共 RBAC 菜单组中不得出现 `/home/icp/rbac`、`home/icp/rbac` 或 `module_name => 'icp'` 这类模块硬编码。
  - 保留 v0.8 对 `/home/rbac/*` 可点击旧入口的检查。

- 新建或修改测试文件，建议放在现有测试目录约定下
  - 覆盖 `RouteContextHelper::extractModuleNameFromPath()`、`rbacRoute()`、未知模块拒绝、旧 `/home/rbac/*` 拒绝。
  - 覆盖公共 RBAC 菜单组在 `icp`、`beian` 下展开后的 route、URL 和 activeRoutes。
  - 覆盖 `ModuleAdminContextResolver` 的默认值合并、页面级覆盖优先级、无菜单模块拒绝。
  - 覆盖 `module-admin` 模板缺失可选字段时不产生 PHP notice。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 继续保留 `home/rbac/*` 作为内部控制器 route，而不是复制到 `icp/rbac/*`、`beian/rbac/*`
  - 当前 RBAC 控制器、视图、服务和权限资源已经集中在 `modules/home` 与 `common/services/rbac` 下，复制控制器会扩大维护面。
  - 对外 URL 由现有 URL rule 表达模块上下文，内部 route 只作为 Yii 控制器定位和 RBAC 权限资源标识。

- 使用 resolver 生成最终 `moduleAdmin`，而不是在模板里继续做上下文发现
  - 模板职责应稳定为渲染，避免 `_sidebar`、`_navbar`、`_breadcrumbs`、`_footer` 各自重复读取配置并产生不一致。
  - resolver 可以集中处理优先级、默认值、日志和错误，便于测试。

- 从 Yii 模块注册和模块菜单约定识别模块，而不是继续维护 `rbacModuleContexts`
  - `rbacModuleContexts` 会把布局、菜单、品牌、面包屑和默认入口复制到全局参数里，新增模块时容易遗漏或分叉。
  - Yii `modules` 和 `modules/{module}/config/menu.php` 已经是模块存在与导航结构的自然来源。

- 公共 RBAC 菜单组必须模块无关，展开阶段再注入模块名
  - 这样 ICP、Beian 和后续模块复用同一菜单定义时不会携带 `/home/icp/rbac/*` 这类历史硬编码。
  - activeRoutes 必须按展开后的 `home/{module}/rbac/*` 匹配，因为内部 controller route 无法区分多个模块上下文。

- 未引用公共 RBAC 菜单组的模块不自动出现 RBAC 菜单入口
  - 路径层面的 `/home/{module}/rbac/*` 可由模块可用性校验决定是否可访问，但导航暴露必须由模块集中菜单显式表达。
  - 这避免新增模块仅因注册存在就暴露 RBAC 管理入口。

- 页面级覆盖只允许覆盖最终上下文，不恢复 RBAC 专用配置入口
  - `$this->params['moduleAdmin']` 和 `$this->params['breadcrumbs']` 继续作为单页标题、面包屑、品牌文案的覆盖能力。
  - 覆盖发生在 resolver 输出之后，且不允许页面重新指定另一套 `rbacModuleContexts` 来源。

- 旧 `/home/rbac/*` 继续 404，而不是静默回退到 ICP
  - 模块上下文必须来自路径或显式 route 参数，缺失模块名时无法可靠决定布局、菜单和 active 状态。
  - 回退到 ICP 会掩盖错误链接，并让未来多模块复用时出现错误授权感知和导航错配。

- 本版本不修改 RBAC 权限数据模型和 action 资源标识
  - 现有权限资源中可能仍使用 `home/rbac/*` 作为动作标识，这与浏览器访问 URL 不完全等价。
  - 菜单和跳转 URL 的模块化不应改变权限校验、授权树保存和历史数据含义。

## 6. 风险与注意事项

- 删除 `rbacModuleContexts` 后，所有旧兜底都必须清理干净；如果 `module-admin` 局部模板仍残留读取逻辑，后续会出现模板与控制器上下文不一致。

- `RouteContextHelper::isValidModuleName()` 的校验边界要谨慎：未知模块必须拒绝，但已注册且提供菜单或模块默认信息的模块应能按约定接入，不应只允许 ICP。

- 菜单展开必须保留原有菜单结构和顺序。ICP “系统管理”中的 RBAC 公共菜单与 ICP 私有操作日志、登录日志、企微管理等条目应能共存。

- `Url::to(['/home/rbac/staff/index', 'module_name' => 'beian'])` 必须继续命中现有 URL rule 并输出 `/home/beian/rbac/staff/index`；实现后要覆盖路由生成、表单 action、redirect、AJAX data-url、分页和筛选链接。

- active 判断不能只依赖 `Yii::$app->controller->route`。`/home/icp/rbac/staff/index` 和 `/home/beian/rbac/staff/index` 映射后内部 route 都可能是 `home/rbac/staff/index`，必须优先用 `request->pathInfo` 或展开后的 path pattern。

- 公共 `RbacMenuGroup` 里不能写模块名，也不能生成旧 `/home/rbac/*` 可点击 URL；它只提供内部 route 和相对 active 模式，最终路径由展开器负责。

- Beian 当前只有基础模块页面，若新增 `modules/beian/config/menu.php`，需要明确最小品牌、首页和菜单约定；未引用 RBAC 组时不应暴露 RBAC 菜单。

- `modules/icp/views/layouts/admin.php` 是 ICP 普通后台入口，不应因为移除全局 RBAC 上下文而丢失 ICP 自身 asset、品牌和菜单。RBAC 页面走 `BaseController` 注入，ICP 首页走页面级 `moduleAdmin` 覆盖，两条路径都要验收。

- 如果 resolver 在每次请求读取菜单配置，应保持为轻量 `require` 和数组处理，不引入数据库查询或复杂扫描；需要缓存时优先使用请求内静态缓存。

- 异常与日志要能定位模块名、pathInfo 和缺失内容。未知模块、未注册模块、菜单文件不存在、公共 RBAC 菜单组声明错误应给出可排查的 warning 或 404 信息。

- 静态检查要区分权限资源字符串和可点击 URL。RBAC action 表单里展示或录入的 `home/rbac/*` 权限标识可以保留，但菜单、跳转、表单 action 和 JS 请求不能生成旧访问路径。
