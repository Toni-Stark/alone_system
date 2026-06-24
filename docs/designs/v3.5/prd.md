# PRD - v3.5：官网前后台边界隔离与路由修复

## 功能概述

v3.5 版本修复官网前台与后台管理系统边界混淆问题：将官网前台作为公开、多页面、可直接访问的站点开放，将后台管理能力收敛到独立入口（如 `/admin`）并保持登录与 RBAC 保护；同时补全 designer 目录 9 个官网页面对应的 Yii 路由，清理页面内 `.html` 硬编码跳转，确保官网访问、页面跳转、公开询盘提交和后台管理入口都按清晰边界运行。

## 用户故事

| # | 角色 | 场景 | 期望结果 |
|---|------|------|---------|
| 1 | 官网访客 | 直接访问官网首页、产品页、工厂页、案例页或分类落地页 | 不被后台登录拦截，页面正常展示 |
| 2 | 官网访客 | 在官网导航、产品卡片、页脚链接之间跳转 | 始终跳转到 Yii 路由下的官网页面，不进入不存在的 `.html` 文件 |
| 3 | 官网访客 | 在产品详情页或联系表单提交询盘 | 可以公开提交询盘，不需要后台账号登录 |
| 4 | 后台管理员 | 访问后台管理系统 | 通过清晰入口（如 `/admin`）进入登录/应用入口，不与官网首页混用 |
| 5 | 受限员工 | 访问询盘列表、产品管理、首页管理、设置、RBAC 等后台页面 | 必须先登录，并按现有 RBAC 权限校验访问范围 |

## 功能详细说明

### F1 - 官网前台公开访问与登录拦截隔离

**需求来源：** Gitea #3

官网前台必须从后台登录体系中隔离出来。当前项目存在 `GlobalLoginGuard` 全局守卫，非公开路由会被重定向到 `/home/user/login`；同时 `company/DefaultController` 继承 `StaffBaseController`，虽然部分 action 跳过 RBAC，但仍可能受全局守卫与登录态影响。本版本要求官网页面在未登录状态下可公开访问。

#### 前台公开页面范围

以下 designer 页面必须作为官网公开页面访问：

| designer HTML | 官网 Yii 路由 | 页面说明 |
|---|---|---|
| `index.html` | `/company/default/index` | 官网首页 |
| `products.html` | `/company/default/products` | 产品列表页 |
| `product-detail.html` | `/company/default/product-detail?id=<id>` | 产品详情页 |
| `factory.html` | `/company/default/factory` | 工厂介绍页 |
| `cases.html` | `/company/default/cases` | 客户案例页 |
| `kitchen-cabinet.html` | `/company/default/kitchen-cabinet` | 橱柜分类落地页 |
| `furniture-bedroom.html` | `/company/default/furniture-bedroom` | 卧室家具落地页 |
| `furniture-dining.html` | `/company/default/furniture-dining` | 餐厅家具落地页 |
| `furniture-living.html` | `/company/default/furniture-living` | 客厅家具落地页 |

#### 业务规则

- 上述官网页面必须加入公开访问范围，未登录访客访问时不得跳转后台登录页。
- 公开范围只覆盖官网展示页和公开询盘创建接口，不得扩大到后台管理功能。
- 官网页面继续使用 `modules/company/views/layouts/frontend.php` 和 designer 资源，不引入后台管理 layout。
- 访问不存在产品 ID 时继续返回 Yii 标准 404，不跳登录页。

#### 边界条件

- `GlobalLoginGuard` 的公开路由或公开前缀调整必须可读、可维护，不能简单将整个 `/company` 前缀全部放开，因为 `/company/inquiry/index`、`/company/product/index`、`/company/settings/*` 等后台功能仍在该模块下。
- 若新增短链接路由（如 `/products`），其必须映射到上述 Yii action，并与原 `/company/default/*` 路由行为一致。

### F2 - 官网多页面 Yii 路由补全

**需求来源：** Gitea #3

现有 `config/web-router.php` 只注册了 `/company` 和 `/company/default/index`，其余官网页面缺少显式 URL 规则。虽然 Yii 可按默认路由解析部分 action，但本版本要求每个 designer HTML 页面都有明确可访问路由，便于前台导航、SEO、测试和后续维护。

#### 路由要求

- `/company` 与 `/company/default/index` 均可访问官网首页。
- `/company/default/products`、`/company/default/product-detail`、`/company/default/factory`、`/company/default/cases`、`/company/default/kitchen-cabinet`、`/company/default/furniture-bedroom`、`/company/default/furniture-dining`、`/company/default/furniture-living` 必须有明确路由规则。
- 产品详情页必须保留 `id` 参数，`id <= 0` 或不存在时返回 404。
- 可以增加更友好的官网路径别名（如 `/products`、`/factory`、`/cases`），但不能替代上述 canonical Yii 路由的可访问性。

#### 验收规则

- 未登录状态访问 9 个页面均返回页面内容或业务 404，不返回后台登录页。
- URL 生成必须通过 Yii `Url::to()` 或等价路由 API 生成，不硬编码脱离路由系统的静态文件路径。
- 页面路由不得落入后台应用入口、RBAC 页面或后台 layout。

### F3 - 官网页面内跳转修复

**需求来源：** Gitea #3

现有官网视图中仍有 `index.html`、`products.html`、`factory.html`、`cases.html`、`about.html`、`products.html#...` 等静态链接残留，导致页面跳转进入不存在文件或脱离 Yii 路由。本版本必须逐页修复导航、CTA、产品卡片、页脚和表单 action。

#### 修复范围

- `modules/company/views/default/index.php`
- `modules/company/views/default/products.php`
- `modules/company/views/default/product-detail.php`
- `modules/company/views/default/factory.php`
- `modules/company/views/default/cases.php`
- `modules/company/views/default/kitchen-cabinet.php`
- `modules/company/views/default/furniture-bedroom.php`
- `modules/company/views/default/furniture-dining.php`
- `modules/company/views/default/furniture-living.php`

#### 业务规则

- 顶部导航 Home / Products / Factory / Client Showcase 必须跳到对应 Yii 路由。
- 首页产品分类卡片必须跳到产品页或对应分类落地页；可保留锚点，但基础 URL 必须由 Yii 路由生成。
- 产品卡片详情链接必须跳到 `/company/default/product-detail?id=<id>`；没有有效产品 ID 时不得跳到不存在 HTML，可跳到询盘区或产品列表。
- 所有联系/询盘表单 action 必须指向公开接口 `/company/inquiry/create`，且不得跳后台登录。
- `about.html` 这类 designer 清单之外的链接必须替换为现有业务路由或移除。

#### 边界条件

- 不能把 9 个页面压缩成一个单页应用，也不能统一跳到新的静态 HTML 文件。
- 修复链接时必须保留页面原有视觉结构和 designer 资源引用。
- 页面内锚点可以保留，但锚点前的路径必须是 Yii 路由生成结果。

### F4 - 后台管理系统独立入口

**需求来源：** Gitea #3

后台管理系统需要有清晰入口，避免官网首页、后台应用选择页和登录页混淆。当前默认路由为 `home/default/application`，访问根路径可能进入后台应用入口。本版本要求提供明确后台入口，例如 `/admin`，并使官网入口与后台入口语义分离。

#### 后台入口要求

- `/admin` 必须进入后台管理系统入口；未登录时跳转 `/home/user/login`，登录后进入应用选择页或可访问应用首页。
- `/home/default/application`、`/home/user/login` 等现有后台路由继续可用，避免破坏既有登录流程。
- 根路径 `/` 的目标必须明确：如果作为官网入口，应访问官网首页；如果保留后台默认入口，也必须提供不含歧义的 `/admin` 后台入口并在文档/菜单中使用它。
- 后台登录后的 redirect 参数不能把官网公开页面错误带入后台流程。

#### 交互规则

- 后台入口页面、登录页、应用选择页继续使用后台 layout 或独立登录 layout。
- 官网页面不得展示后台菜单、后台面包屑、后台应用选择入口。
- 后台菜单中与公司官网管理相关的功能应归入后台管理系统，不作为官网前台导航的一部分。

### F5 - 后台受保护范围与公开询盘接口边界

**需求来源：** Gitea #3

询盘创建可以作为官网公开提交接口，但询盘列表、产品管理、首页管理、系统设置、RBAC 等后台管理功能必须继续受登录态和 RBAC 保护。本版本需明确并校验公开与受保护路由边界。

#### 公开接口

- `POST /company/inquiry/create` 为官网公开询盘提交接口。
- 公开提交接口必须保留表单校验、频率限制和 JSON 响应，不要求后台登录。
- 公开接口不得暴露询盘列表、详情、状态流转、删除等后台能力。

#### 受保护后台范围

以下功能必须保持后台保护：

- `/company/inquiry/index`、`/company/inquiry/view`、`/company/inquiry/update-status`、`/company/inquiry/delete`
- `/company/product-category/*`
- `/company/product/*`
- `/company/upload/image`
- `/company/homepage/*`
- `/company/case/*`
- `/company/settings/*`
- `/home/rbac/*`
- `/home/user/profile` 以及其他员工后台相关页面

#### 权限规则

- 未登录访问后台受保护页面时，HTML 请求跳转登录页，JSON/AJAX 请求返回 401 JSON。
- 已登录但无权限访问后台 action 时，按现有 RBAC 逻辑返回禁止访问页面或 JSON 错误。
- 不得通过配置公开前缀的方式误放开整个 `/company` 模块。

## 非功能需求

| 类别 | 要求 |
|---|---|
| 安全 | 官网公开范围必须采用白名单；后台管理功能默认受登录态和 RBAC 保护；不得因修复官网访问而放开管理接口 |
| 兼容性 | 保持现有 Yii2 pretty URL 行为；已有 `/home/*` 后台登录和应用入口路由继续可用 |
| 可维护性 | 路由映射集中配置在 `config/web-router.php` 或等价路由配置中；页面链接统一使用 Yii URL 生成方式 |
| 回归测试 | 至少覆盖未登录访问 9 个官网页面、未登录访问后台页面、公开询盘提交、官网导航链接不含 `.html` 四类检查 |
| 视觉稳定性 | 修复路由和链接不得改变 designer 页面视觉结构、CSS/JS 引用和响应式表现 |
| 可观测性 | 后台受保护页面的拒绝访问行为沿用现有错误/访问日志；公开询盘提交失败继续记录错误日志 |
