# Tasks - v3.5

## task-01 · 配置官网公开白名单与 canonical Yii 路由
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/web-router.php
  - common/components/GlobalLoginGuard.php
- 关键约束:
  - 不能把整个 `/company` 前缀加入 `publicPrefixes` 或等价公开前缀。
  - 必须只白名单放行 9 个官网展示页和 `company/inquiry/create` 公开提交接口。
  - 必须保留 `GlobalLoginGuard` 的 HTML 跳登录、JSON/AJAX 返回 401 JSON 行为。
- 任务目的: 对应 PRD F1、F2、F5，让官网页面和公开询盘接口可未登录访问，同时后台管理默认继续受保护。
- 实现入口: config/web-router.php:3 `$pagePublicRoutes`; config/web-router.php:13 `$jsonPublicRoutes`; config/web-router.php:31 `$companyRules`; common/components/GlobalLoginGuard.php:44 `isPublicRequest()`
- 期望行为: `company/default/index`、`products`、`product-detail`、`factory`、`cases`、`kitchen-cabinet`、`furniture-bedroom`、`furniture-dining`、`furniture-living` 均有明确 URL rule 并位于公开页面白名单；`POST /company/inquiry/create` 公开且 JSON 语义不变；`/company/inquiry/index`、`/company/product/*`、`/company/settings/*`、`/home/rbac/*` 不在公开集合中。
- 范围边界:
  - 必须: 在 `config/web-router.php` 集中维护公开路由和 URL rules。
  - 不能: 不能通过 `publicPrefixes => ['company']`、通配符或控制器类依赖绕过边界。
  - 不做: 不调整官网视图内链接和后台应用菜单。
- 验收标准:
  1. `php -l config/web-router.php && php -l common/components/GlobalLoginGuard.php` → 均输出 `No syntax errors detected`
  2. `php -r '$r=require "config/web-router.php"; $g=$r["components"]["globalLoginGuard"]; $rules=$r["components"]["urlManager"]["rules"]; $front=["company/default/index","company/default/products","company/default/product-detail","company/default/factory","company/default/cases","company/default/kitchen-cabinet","company/default/furniture-bedroom","company/default/furniture-dining","company/default/furniture-living"]; foreach($front as $x){if(!in_array($x,$g["publicRoutes"],true)||(($rules[$x]??null)!==$x)) exit(1);} exit(in_array("company",$g["publicPrefixes"]??[],true)?1:0);'` → 退出码为 0
  3. `php -r '$r=require "config/web-router.php"; $g=$r["components"]["globalLoginGuard"]; foreach(["company/inquiry/index","company/product/index","company/settings/index","home/rbac/staff/index"] as $x){if(in_array($x,$g["publicRoutes"],true)||in_array($x,$g["jsonPublicRoutes"],true)) exit(1);} exit(in_array("company/inquiry/create",$g["jsonPublicRoutes"],true)?0:1);'` → 退出码为 0

## task-02 · 分离根路径官网入口与后台 /admin 入口
- 状态: pending
- 依赖: task-01
- 文件范围:
  - config/web-router.php
  - config/params.php
  - common/services/menu/AppMenuService.php
  - common/services/rbac/ModuleAdminContextResolver.php
  - controllers/SiteController.php
- 关键约束:
  - 不能让 `/admin` 成为公开路由；未登录访问必须进入 `/home/user/login`。
  - 必须避免登录后单应用跳转到公开官网首页造成后台与前台混用。
  - 不能删除 `/home/default/application`、`/home/user/login` 等既有后台路由。
- 任务目的: 对应 PRD F4，提供清晰后台入口并让 `/` 与后台应用选择页语义分离。
- 实现入口: config/web-router.php:17 `$homeRules`; config/params.php:17 `homeUrl`; common/services/menu/AppMenuService.php:73 `defaultRoute`; common/services/rbac/ModuleAdminContextResolver.php:102 fallback `defaultRoute`; controllers/SiteController.php:15 `actionIndex()`
- 期望行为: `/` 和 `SiteController::actionIndex()` 指向官网首页；`/admin` 明确映射到 `home/default/application`；后台应用 `homeUrl`、module defaultRoute、brand URL 指向受保护后台页面（如 `/company/inquiry/index` 或等价管理首页），不再指向公开官网 `/company` 或 `/company/default/index`。
- 范围边界:
  - 必须: `/admin`、`/home/default/application`、登录页和应用选择页继续使用后台 layout 或登录 layout。
  - 不能: 不能把 `home/default/application`、`home/default/forbidden`、`admin` 放入 `publicRoutes`。
  - 不做: 不新增后台管理功能页面，只调整入口和路由目标。
- 验收标准:
  1. `php -l config/web-router.php && php -l config/params.php && php -l common/services/menu/AppMenuService.php && php -l common/services/rbac/ModuleAdminContextResolver.php && php -l controllers/SiteController.php` → 均输出 `No syntax errors detected`
  2. `php -r '$r=require "config/web-router.php"; $rules=$r["components"]["urlManager"]["rules"]; $g=$r["components"]["globalLoginGuard"]; exit(($rules[""]??null)==="company/default/index" && ($rules["admin"]??null)==="home/default/application" && !in_array("admin",$g["publicRoutes"],true)?0:1);'` → 退出码为 0
  3. `rg -n "homeUrl'\\s*=>\\s*'/company'|defaultRoute'\\s*=>\\s*\\['/company/default/index'\\]|'url'\\s*=>\\s*\\['/company/default/index'\\]" config/params.php common/services/menu/AppMenuService.php common/services/rbac/ModuleAdminContextResolver.php` → 无匹配

## task-03 · 前台控制器公开旁路与产品详情 404 边界
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - modules/company/controllers/DefaultController.php
  - modules/company/controllers/InquiryController.php
  - modules/company/models/Product.php
- 关键约束:
  - 不能让 `DefaultController` 的非前台 action 或其他 company 后台控制器绕过登录/RBAC。
  - 必须让 `actionIndex()` 与其他 8 个前台 action 使用 `modules/company/views/layouts/frontend.php`。
  - 不能在产品 ID 无效或不存在时跳转登录页。
- 任务目的: 对应 PRD F1、F2、F5，确保公开路由进入控制器后不会被 `StaffBaseController` 再次拦截，并保持产品详情业务 404。
- 实现入口: modules/company/controllers/DefaultController.php:8 `class DefaultController extends StaffBaseController`; modules/company/controllers/DefaultController.php:10 `FRONTEND_ACTION_IDS`; modules/company/controllers/DefaultController.php:31 `actionProductDetail()`; modules/company/controllers/InquiryController.php:20 `shouldCheckActionPermission()`
- 期望行为: 9 个官网 action 在未登录时可执行并渲染前台 layout；`product-detail?id=<id>` 仅在有效且存在的产品上渲染详情，不存在或 `id <= 0` 抛 Yii 404；`InquiryController::actionCreate()` 保持公开 JSON 提交，列表/详情/状态/删除仍走后台认证与 RBAC。
- 范围边界:
  - 必须: 前台 action 的认证旁路只基于 `FRONTEND_ACTION_IDS` 白名单。
  - 不能: 不能修改 `StaffBaseController` 使整个 company 模块匿名可访问。
  - 不做: 不重构产品数据模型字段或询盘保存逻辑。
- 验收标准:
  1. `php -l modules/company/controllers/DefaultController.php && php -l modules/company/controllers/InquiryController.php && php -l modules/company/models/Product.php` → 均输出 `No syntax errors detected`
  2. `rg -n "Controller::beforeAction|FRONTEND_ACTION_IDS|Product::findOne|NotFoundHttpException" modules/company/controllers/DefaultController.php` → 命中前台旁路、产品查询和 404 处理
  3. `rg -n "actionIndex\\(|actionView\\(|actionUpdateStatus\\(|actionDelete\\(" modules/company/controllers/InquiryController.php` → 仍能命中后台询盘管理 action，未被删除

## task-04 · 修复官网首页静态 HTML 跳转和询盘 action
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - modules/company/views/default/index.php
- 关键约束:
  - 不能保留 `index.html`、`products.html`、`factory.html`、`cases.html`、`about.html` 或 `products.html#...` 静态跳转。
  - 必须通过 `Url::to()` 或等价 Yii 路由 API 生成官网页面 URL 和询盘提交 URL。
  - 不能改变 designer 首页的主要 HTML 结构、CSS class、资源引用和响应式布局。
- 任务目的: 对应 PRD F3，修复首页导航、CTA、产品分类、案例入口、页脚和表单 action 的路由脱离问题。
- 实现入口: modules/company/views/default/index.php:48 `$footerLinks`; modules/company/views/default/index.php:399 顶部导航; modules/company/views/default/index.php:711 询盘表单
- 期望行为: 首页所有站内导航跳向 Yii 路由；产品分类卡片可跳产品页、分类落地页或带 Yii 基础路径的锚点；`Request a Quote` 指向页面询盘区或公开询盘流程；首页表单 action 使用 `Url::to(['/company/inquiry/create'])`。
- 范围边界:
  - 必须: 保留外部 WhatsApp、mailto、tel 链接。
  - 不能: 不能新增静态 HTML 文件或把首页改成单页应用。
  - 不做: 不调整 products、factory、cases 等其他视图。
- 验收标准:
  1. `php -l modules/company/views/default/index.php` → 输出 `No syntax errors detected`
  2. `rg -n "\\b(index|products|factory|cases|about|product-detail)\\.html" modules/company/views/default/index.php` → 无匹配
  3. `rg -n "Url::to\\(\\['/company/default/(index|products|factory|cases|kitchen-cabinet|furniture-bedroom|furniture-dining|furniture-living)'\\]|Url::to\\(\\['/company/inquiry/create'\\]" modules/company/views/default/index.php` → 命中首页路由和询盘 action

## task-05 · 修复产品、详情、工厂、案例页站内路由
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - modules/company/views/default/products.php
  - modules/company/views/default/product-detail.php
  - modules/company/views/default/factory.php
  - modules/company/views/default/cases.php
- 关键约束:
  - 不能引入或保留站内 `.html` 链接。
  - 必须让产品详情链接使用 `/company/default/product-detail?id=<id>` 对应 Yii 路由。
  - 不能改变页面视觉结构、表单字段名称和 designer 资源路径。
- 任务目的: 对应 PRD F3，修复产品列表、详情、工厂、案例页的导航、CTA、产品卡片、页脚和询盘表单。
- 实现入口: modules/company/views/default/products.php:111 导航; modules/company/views/default/products.php:152 产品详情 URL; modules/company/views/default/product-detail.php:88 导航; modules/company/views/default/factory.php:340 导航; modules/company/views/default/cases.php:265 导航
- 期望行为: 4 个页面的 Home/Products/Factory/Client Showcase、产品详情、询盘、页脚 Company/Collections 链接均由 Yii 路由生成；无有效产品 ID 的卡片不跳不存在 HTML，可跳询盘区或产品列表；所有表单 action 指向 `Url::to(['/company/inquiry/create'])`。
- 范围边界:
  - 必须: 保留页面内锚点，但锚点前的基础路径必须来自 Yii 路由或当前页合法锚点。
  - 不能: 不能把产品详情降级成静态 HTML 或统一跳首页。
  - 不做: 不处理 4 个分类落地页链接。
- 验收标准:
  1. `php -l modules/company/views/default/products.php && php -l modules/company/views/default/product-detail.php && php -l modules/company/views/default/factory.php && php -l modules/company/views/default/cases.php` → 均输出 `No syntax errors detected`
  2. `rg -n "\\b(index|products|factory|cases|about|product-detail)\\.html" modules/company/views/default/products.php modules/company/views/default/product-detail.php modules/company/views/default/factory.php modules/company/views/default/cases.php` → 无匹配
  3. `rg -n "Url::to\\(\\['/company/default/product-detail', 'id' => \\$id\\]|Url::to\\(\\['/company/inquiry/create'\\]" modules/company/views/default/products.php modules/company/views/default/product-detail.php modules/company/views/default/factory.php modules/company/views/default/cases.php` → 命中产品详情和询盘路由

## task-06 · 修复四个产品分类落地页站内路由
- 状态: pending
- 依赖: task-01, task-03
- 文件范围:
  - modules/company/views/default/kitchen-cabinet.php
  - modules/company/views/default/furniture-bedroom.php
  - modules/company/views/default/furniture-dining.php
  - modules/company/views/default/furniture-living.php
- 关键约束:
  - 不能把分类页合并成产品列表页或单页应用。
  - 必须保留每个分类页原有 designer HTML 结构和分类视觉内容。
  - 不能让无效产品卡片跳到不存在 HTML。
- 任务目的: 对应 PRD F2、F3，保证 4 个分类落地页作为独立官网页面可访问且站内跳转走 Yii 路由。
- 实现入口: modules/company/views/default/kitchen-cabinet.php:135 导航; modules/company/views/default/kitchen-cabinet.php:197 产品详情 URL; modules/company/views/default/furniture-bedroom.php:112 导航; modules/company/views/default/furniture-dining.php:107 导航; modules/company/views/default/furniture-living.php:107 导航
- 期望行为: 四个分类落地页的导航、移动导航、产品详情、询盘表单、页脚链接均走 `Url::to()`；产品详情使用 `['/company/default/product-detail', 'id' => $id]`；无有效 ID 时跳询盘区或产品列表。
- 范围边界:
  - 必须: 四个 Yii action 与四个视图保持一一对应。
  - 不能: 不能删除分类页中的产品循环、联系表单或页脚。
  - 不做: 不新增分类数据后台或数据库字段。
- 验收标准:
  1. `php -l modules/company/views/default/kitchen-cabinet.php && php -l modules/company/views/default/furniture-bedroom.php && php -l modules/company/views/default/furniture-dining.php && php -l modules/company/views/default/furniture-living.php` → 均输出 `No syntax errors detected`
  2. `rg -n "\\b(index|products|factory|cases|about|product-detail)\\.html" modules/company/views/default/kitchen-cabinet.php modules/company/views/default/furniture-bedroom.php modules/company/views/default/furniture-dining.php modules/company/views/default/furniture-living.php` → 无匹配
  3. `rg -n "Url::to\\(\\['/company/default/(index|products|product-detail|factory|cases)'\\]|Url::to\\(\\['/company/inquiry/create'\\]" modules/company/views/default/kitchen-cabinet.php modules/company/views/default/furniture-bedroom.php modules/company/views/default/furniture-dining.php modules/company/views/default/furniture-living.php` → 命中站内导航、产品详情或询盘路由

## task-07 · 补齐官网前后台边界静态检查
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05, task-06
- 文件范围:
  - tests/company/FrontendRouteBoundaryStaticCheck.php (新建)
  - tests/auth/GlobalLoginGuardStaticCheck.php
  - tests/menu/AppMenuServiceSmoke.php
  - tests/rbac/ModuleAdminContextResolverSmoke.php
  - tests/auth/ApplicationAccessSmoke.php
- 关键约束:
  - 不能让测试继续断言 `company` 或 `company/default/index` 必须受登录保护。
  - 必须显式断言受保护后台路由没有进入公开白名单。
  - 不能只检查文件存在，必须检查路由、公开集合、`.html` 清理、后台 homeUrl 目标。
- 任务目的: 对应非功能需求“回归测试”，用轻量静态/烟测覆盖 9 个官网页面、后台保护、公开询盘和官网链接清理。
- 实现入口: tests/auth/GlobalLoginGuardStaticCheck.php:37 `$guardConfig`; tests/auth/GlobalLoginGuardStaticCheck.php:83 `$requiredPublicRoutes`; tests/auth/GlobalLoginGuardStaticCheck.php:120 `$requiredUrlRules`; tests/menu/AppMenuServiceSmoke.php:140 company defaultRoute; tests/rbac/ModuleAdminContextResolverSmoke.php:51 company defaultRoute
- 期望行为: 新增公司官网边界检查脚本验证 9 个官网路由都在 `publicRoutes` 且有 URL rule，`company/inquiry/create` 在 `jsonPublicRoutes`，受保护后台路由不公开，9 个前台视图无站内 `.html` 链接且表单 action 使用 Yii 路由；现有菜单/RBAC smoke 改为期望后台 homeUrl/defaultRoute 指向受保护管理页面。
- 范围边界:
  - 必须: 新测试可直接通过 `php tests/company/FrontendRouteBoundaryStaticCheck.php` 运行。
  - 不能: 不能把测试写成依赖真实数据库数据或外部网络。
  - 不做: 不新增浏览器 E2E 或 HTTP 服务启动测试。
- 验收标准:
  1. `php -l tests/company/FrontendRouteBoundaryStaticCheck.php && php -l tests/auth/GlobalLoginGuardStaticCheck.php && php -l tests/menu/AppMenuServiceSmoke.php && php -l tests/rbac/ModuleAdminContextResolverSmoke.php && php -l tests/auth/ApplicationAccessSmoke.php` → 均输出 `No syntax errors detected`
  2. `php tests/company/FrontendRouteBoundaryStaticCheck.php && php tests/auth/GlobalLoginGuardStaticCheck.php` → 两个脚本退出码为 0
  3. `rg -n "company/default/index.*must require login|Company defaultRoute mismatch|href=\\\"/company\\\"" tests/auth/GlobalLoginGuardStaticCheck.php tests/menu/AppMenuServiceSmoke.php tests/rbac/ModuleAdminContextResolverSmoke.php tests/auth/ApplicationAccessSmoke.php` → 无旧断言匹配

## task-08 · 更新认证与脚本回归对后台入口的预期
- 状态: pending
- 依赖: task-02, task-07
- 文件范围:
  - tests/auth/AuthServiceSmoke.php
  - tests/auth/LoginStaticCheck.php
  - tests/applog/AppLogServiceSmoke.php
  - scripts/check-auth.sh
  - scripts/check-rbac.sh
- 关键约束:
  - 不能让认证 smoke 继续把登录后的 Company 单应用跳转断言为公开官网 `/company`。
  - 必须保留 `/home/default/application` 作为多应用选择页和既有后台入口。
  - 不能放宽 RBAC、菜单或访问日志脚本对后台管理页面的保护检查。
- 任务目的: 对应 PRD F4、F5，防止旧测试/脚本把公开官网路径继续当作后台应用首页。
- 实现入口: tests/auth/AuthServiceSmoke.php:267 单应用 redirect 断言; tests/auth/LoginStaticCheck.php:196 default Company application; tests/applog/AppLogServiceSmoke.php:116 Company route 日志断言; scripts/check-auth.sh:120 company 路由检查; scripts/check-rbac.sh:209 Company defaultRoute 检查
- 期望行为: 登录成功的单应用 redirect、应用列表链接、脚本中的 Company 管理入口断言全部指向受保护后台页面或 `/admin` 入口；多应用选择仍使用 `/home/default/application`；访问日志和 RBAC 检查认可官网前台公开，但继续覆盖后台管理路由。
- 范围边界:
  - 必须: 更新断言时同步保留旧登录、验证码、微信、RBAC smoke 的核心安全检查。
  - 不能: 不能为了通过脚本删除 `scripts/check-auth.sh` 或 `scripts/check-rbac.sh` 中的安全检查。
  - 不做: 不改登录服务签发 cookie、验证码、微信绑定业务逻辑。
- 验收标准:
  1. `php -l tests/auth/AuthServiceSmoke.php && php -l tests/auth/LoginStaticCheck.php && php -l tests/applog/AppLogServiceSmoke.php` → 均输出 `No syntax errors detected`
  2. `php tests/auth/AuthServiceSmoke.php && php tests/auth/LoginStaticCheck.php && php tests/applog/AppLogServiceSmoke.php` → 三个脚本退出码为 0
  3. `bash scripts/check-auth.sh && bash scripts/check-rbac.sh` → 两个脚本退出码为 0
