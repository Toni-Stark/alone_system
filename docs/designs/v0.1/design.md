# CMS v2 v0.1 设计文档

## 1. 整体方案概述

v0.1 采用 `yii2-app-basic` 作为 `cms_v2` 的新基线，在现有仓库内重建为单入口 Yii2 Basic 项目：保留 `config / controllers / modules / views / web / commands / runtime` 等基础目录，移除或断开旧 advanced 模板和旧业务模块入口，只注册 `home / icp / beian / api` 四个边界模块。后台页面通过 Yii2 AssetBundle 注册本地 AdminLTE 3.2 静态资源，统一使用一个基础后台布局承载首页、应用选择页、`icp` 占位页和 `beian` 占位页；`home` 仅保留模块边界不展示独立入口，`api` 仅保留模块边界且不进入后台导航。这样可以先得到可安装、可启动、边界清晰的最小骨架，后续再按模块逐步恢复旧系统逻辑。

## 2. 涉及模块与改动范围

### 项目根与依赖

- 修改 `cms_v2/composer.json`
  - 将项目元信息从 advanced 模板调整为 basic 项目基线。
  - 依赖收敛到 Yii2 Basic 运行所需包和 AdminLTE 静态资源所需方式；移除 v0.1 不使用的旧业务三方依赖，避免第一版安装成本和隐式业务耦合。
  - 保留 PHP 版本约束、Yii2 核心依赖、基础开发依赖和 Composer 插件配置。
- 修改 `cms_v2/.gitignore`
  - 保留 `vendor/`、运行时缓存、环境本地配置、Composer lock 按项目策略处理等基础忽略规则。
- 新建或修改 `cms_v2/README.md`
  - 写明 v0.1 启动方式、依赖安装方式、Web 入口、Console 基础命令和当前只提供占位模块。

### 入口与配置

- 修改 `cms_v2/web/index.php`
  - 使用 Yii2 Basic 标准 Web 入口加载 `config/web.php`。
  - 不加载旧 advanced 环境初始化逻辑。
- 修改 `cms_v2/yii`
  - 使用 Yii2 Basic 标准 Console 入口加载 `config/console.php`。
- 修改 `cms_v2/config/web.php`
  - 设置 `id`、`basePath`、`bootstrap`、`components`、`params` 和 `modules`。
  - 只注册 `home`、`icp`、`beian`、`api` 四个业务边界模块。
  - 不注册 `admin`、`cms`、`company`、`oauth`、`wechat` 等旧模块。
  - 配置 `request.cookieValidationKey` 的本地覆盖机制，避免把生产密钥写死为后续正式配置。
  - 配置 `assetManager`、`urlManager`、`errorHandler`、`log`、`cache` 等基础组件。
- 修改 `cms_v2/config/console.php`
  - 使用 Basic 控制台配置，保留基础命令运行能力。
  - 不注册旧业务 Console 命令。
- 修改 `cms_v2/config/params.php`
  - 增加 v0.1 基础参数，例如系统名称、版本号、默认应用列表。
  - 增加单商户默认上下文参数，例如 `defaultMerchantId`，只作为后续占位，不驱动真实业务。
- 新建 `cms_v2/config/params-local.php.example`
  - 给出本地覆盖配置示例。
- 新建或修改 `cms_v2/config/web-local.php.example`
  - 如项目需要本地密钥或调试配置，通过示例文件说明，不把环境敏感信息绑定到版本逻辑。
- 修改 `cms_v2/config/web-router.php`
  - 路由只保留首页、错误页、`icp`、`beian` 和必要的模块默认路由。
  - 删除旧 `home/<app>/rbac`、`company`、`oauth`、旧 `icp` 业务细分路由等真实业务规则。

### 控制器与视图

- 修改 `cms_v2/controllers/DefaultController.php`
  - 作为后台占位入口或应用选择页控制器。
  - 展示 `icp`、`beian` 两个可见应用入口。
  - 不展示 `home`、`api`、`admin` 或任何旧业务应用入口。
- 修改 `cms_v2/controllers/ErrorController.php`
  - 保留基础错误页渲染，使用新布局。
- 删除或断开 `cms_v2/controllers/UploadController.php`
  - v0.1 不提供上传业务能力，不挂载入口。
- 删除或断开 `cms_v2/controllers/VersionController.php`
  - 如仅用于旧系统业务展示则不进入 v0.1；若保留，必须降级为纯版本占位信息且不依赖旧模型。
- 新建 `cms_v2/views/layouts/main.php`
  - 作为 AdminLTE 3.2 基础布局，包含顶部栏、侧边导航、内容区、页脚和资源注册。
  - 侧边导航仅包含首页、ICP 占位、备案占位。
- 新建 `cms_v2/views/default/index.php`
  - 渲染项目启动成功和应用入口占位。
  - 页面文案只说明当前为初始化版本，不暴露不可操作功能。
- 新建或修改 `cms_v2/views/error/error.php`
  - 提供基础错误展示。

### 静态资源与 AssetBundle

- 新建或修改 `cms_v2/assets/AppAsset.php`
  - 注册项目基础 CSS/JS。
- 新建 `cms_v2/assets/AdminLteAsset.php`
  - 注册 AdminLTE 3.2、Bootstrap、jQuery、Font Awesome 或 AdminLTE 必需插件的本地静态文件。
- 删除或断开旧 `cms_v2/assets/AdminAsset.php`、`HomeAsset.php`、`ICPAsset.php`、`BeianAsset.php`、`WwwAsset.php`、`H5Asset.php`
  - 旧 AssetBundle 若引用旧业务样式或旧页面结构，不在 v0.1 布局中注册。
  - 如保留文件用于后续参考，必须确保当前配置和视图不依赖它们。
- 新建 `cms_v2/web/static/adminlte/`
  - 放置 AdminLTE 3.2 运行所需的最小本地资源，包括 CSS、JS、字体和图标资源。
- 新建或修改 `cms_v2/web/css/site.css`
  - 写少量项目级布局修正，不承载业务样式。
- 新建或修改 `cms_v2/web/js/site.js`
  - 只保留基础交互初始化，不加入业务逻辑。

### 模块边界

- 新建或修改 `cms_v2/modules/icp/Module.php`
  - 定义 ICP 模块边界和默认控制器命名空间。
- 新建或修改 `cms_v2/modules/icp/controllers/DefaultController.php`
  - 返回 ICP 占位首页。
- 新建或修改 `cms_v2/modules/icp/views/default/index.php`
  - 展示 ICP 业务后续恢复占位，不提供查询、筛选、详情或状态操作。
- 删除或断开 `cms_v2/modules/icp/services/` 下旧业务服务入口
  - v0.1 不接入备案查询、IP 查询、机构查询、漏覆盖列表等真实逻辑。
- 新建或修改 `cms_v2/modules/beian/Module.php`
  - 定义备案模块边界和默认控制器命名空间。
- 新建或修改 `cms_v2/modules/beian/controllers/DefaultController.php`
  - 返回备案占位首页。
- 新建或修改 `cms_v2/modules/beian/views/default/index.php`
  - 展示备案业务后续恢复占位，不提供主体、网站、地区、导入或备案用户功能。
- 删除或断开 `cms_v2/modules/beian/services/` 下旧业务服务入口
  - v0.1 不接入真实备案业务。
- 新建或修改 `cms_v2/modules/home/Module.php`
  - 仅保留公共菜单与权限体系的模块边界。
- 删除或断开 `cms_v2/modules/home/controllers/` 和 `cms_v2/modules/home/views/` 中旧真实管理页面入口
  - 不展示部门、员工、角色、权限、菜单管理等页面。
- 新建或修改 `cms_v2/modules/api/Module.php`
  - 仅保留外部接口应用边界。
- 删除或断开 `cms_v2/modules/api/controllers/` 中旧真实接口入口
  - v0.1 不提供签名鉴权、入库、同步或日志处理接口。
- 删除或断开 `cms_v2/modules/admin/`
  - v0.1 不建设 admin 平台应用，配置和导航均不得引用。
- 删除或断开 `cms_v2/modules/cms/`、`cms_v2/modules/company/`、`cms_v2/modules/oauth/`、`cms_v2/modules/wechat/`
  - 这些不属于 v0.1 应用边界，不注册、不展示、不挂路由。

### 公共代码与旧逻辑隔离

- 修改 `cms_v2/common/`
  - v0.1 仅保留后续可复用的空目录、基础 helper 或无业务副作用的公共代码。
  - 旧模型、旧服务、旧 RBAC、旧商户、旧微信、旧队列等代码不由当前配置自动加载和调用。
- 修改 `cms_v2/commands/`
  - 保留基础 Console 控制器，例如 `HelloController` 或 `DefaultController`。
  - 删除或断开旧业务命令，包括同步、修复、统计、队列、备案、ICP 批处理等。
- 删除或断开 `cms_v2/environments/`
  - Yii2 Basic 不使用 advanced 的环境初始化目录；如保留历史参考，不能作为 v0.1 启动路径。
- 删除或断开 `cms_v2/docs/mysql/`、`cms_v2/docs/nginx/` 中旧业务部署说明对 v0.1 的强依赖
  - v0.1 文档只说明最小启动要求。

### 验收与测试

- 新建或修改 `cms_v2/tests/smoke/`
  - 增加最小冒烟检查脚本或说明，覆盖首页、`icp` 占位页、`beian` 占位页、Console 基础命令。
- 新建 `cms_v2/docs/v0.1-boundaries.md`
  - 记录 v0.1 不接入旧业务逻辑的边界，给后续版本恢复功能时引用。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 Yii2 Basic，而不是 Yii2 Advanced。
  - v0.1 目标是建立单入口、低复杂度、可运行的重构基线；Advanced 的 frontend/backend/common/environments 分层会把旧系统复杂度继续带入第一版。
  - 当前后台可见应用只有 `icp` 和 `beian`，不需要独立 backend 应用或多应用部署结构。
- 使用 Yii2 module 表达 `home / icp / beian / api` 边界，而不是拆成多个 Yii application。
  - 模块足以承载后续业务恢复，同时保持 v0.1 启动和验收简单。
  - `home` 与 `api` 可以作为已注册但不可见的边界存在，避免后续引入时重构目录结构。
- 不建设 `admin` 平台应用。
  - v0.1 的单商户模式不需要租户管理、应用开通、初始化管理员和统一日志查看。
  - 任何 `admin` 路由、菜单、模块注册都应视为越界。
- AdminLTE 3.2 使用本地静态资源注册。
  - 验收需要确认 CSS、JS、字体、图标加载正常，本地资源能减少外部 CDN 不稳定带来的误判。
  - AssetBundle 负责统一注册，页面视图不直接散落大量资源引用。
- 单商户上下文只做配置占位。
  - 可以在参数中保留默认商户 ID 和后续 `merchant_id` 语义，但不创建商户表、不做商户切换、不做应用开通。
  - 后续 `staff.app_id` 使用逗号分隔字符串的方向只写入边界文档，不在 v0.1 建员工表或权限页面。
- 旧业务代码不能半接入。
  - v0.1 可以保留旧代码作为参考，但不得通过配置、路由、导航、控制器调用链进入真实流程。
  - 如实现时选择物理删除旧模块，需保证后续版本可从 Git 历史或旧仓库参考恢复；如选择保留目录，必须做到不可路由、不可导航、不可自动执行。
- 路由采取白名单收敛。
  - 只保留首页、错误页、`icp/default/index`、`beian/default/index` 和框架必要默认路由。
  - 不保留旧通配业务路由，避免旧控制器被意外访问。

## 6. 风险与注意事项

- 现有 `cms_v2` 目录包含大量旧 advanced 和旧业务代码，实施时要优先处理配置、路由和导航引用；否则即使页面不展示，旧路由仍可能可访问。
- 删除旧代码会降低仓库体积和误接入风险，但可能影响后续按旧逻辑恢复时的就近参考；如团队更重视参考便利，可以保留目录但必须从自动加载、模块注册和路由入口上断开。
- Composer 依赖收敛可能影响旧脚本或旧测试；v0.1 应以新项目可安装、可启动为准，不为旧业务命令保留依赖。
- AdminLTE 3.2 静态资源需要包含匹配版本的 CSS、JS、字体和图标文件；缺少字体或插件文件会导致验收时资源加载不完整。
- `request.cookieValidationKey` 不能继续使用旧系统硬编码生产密钥；本地默认值只用于开发，正式环境应通过本地配置覆盖。
- 不涉及数据库迁移，任何新增 migration、建表、旧表连接或 ActiveRecord 业务查询都应视为范围外。
- 不涉及真实 API，任何签名校验、同步入库、请求日志和错误日志都应放到后续版本。
- 页面文案要明确是占位状态，但不能提供不可点击的真实业务菜单，以免验收误认为功能已进入范围。
- `home` 模块后续会承载公共菜单和权限体系，但 v0.1 不应在后台入口展示 `home` 应用卡片。
- `api` 模块后续是外部接口边界，不应出现在后台应用选择页、侧边栏或顶部导航中。
