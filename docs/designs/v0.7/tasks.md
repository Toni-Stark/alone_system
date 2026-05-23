# Tasks - v0.7

## task-01 · 建立 ICP 专用资源入口
- 状态: pending
- 依赖: 无
- 文件范围:
  - assets/AdminLteAsset.php
  - assets/IcpAsset.php (新建)
  - web/css/icp/admin.css (新建)
- 关键约束:
  - 不能修改 assets/AppAsset.php 或把 ICP 样式注册到全站资源。
  - 必须依赖现有 AdminLteAsset，继续复用 Font Awesome、Bootstrap v4、AdminLTE 3.2.0。
  - 不能新增 CDN、前端框架、图标库或独立脚本依赖。
- 任务目的: 为 ICP 专用布局提供隔离的 AssetBundle 和命名空间样式入口，对应 PRD 的前端资源与样式边界目标。
- 实现入口: assets/AdminLteAsset.php:56
- 期望行为: ICP 页面注册 IcpAsset 后加载 AdminLTE 资源链和 web/css/icp/admin.css，非 ICP 页面不自动加载 ICP 专用样式。
- 范围边界:
  - 必须: 新增 app\assets\IcpAsset 并声明 css/icp/admin.css，CSS 选择器以 body ICP class 或 .icp-admin-* 约束。
  - 不能: 改动 assets/AdminLteAsset.php 的资源路径策略、版本号或依赖链。
  - 不做: 不处理 AdminLTE 静态文件缺失问题，不迁移全站 AppAsset。
- 验收标准:
  1. php -l assets/IcpAsset.php → 输出 No syntax errors detected
  2. grep -rn "class IcpAsset" assets/IcpAsset.php → 能命中 1 条
  3. grep -rn "icp-admin" web/css/icp/admin.css → 能命中 ICP 专用命名空间样式

## task-02 · 结构化维护 ICP 菜单与 active 计算
- 状态: pending
- 依赖: 无
- 文件范围:
  - views/layouts/sidebar.php
  - modules/icp/config/menu.php (新建)
  - modules/icp/components/MenuHelper.php (新建)
- 关键约束:
  - 不能把 ICP 菜单硬编码进主布局或业务视图。
  - 必须支持 route、url、items、activeRoutes、placeholder 等配置字段。
  - 不能让占位菜单跳转到 beian 模块、远程地址或 javascript: 链接。
- 任务目的: 用结构化配置承载 ICP 菜单分组、真实路由、占位入口和 active 规则，对应 PRD 的 AdminLTE 原生侧边栏与菜单体系目标。
- 实现入口: views/layouts/sidebar.php:6
- 期望行为: 菜单配置覆盖仪表盘、核验管理、核验设置、违规管理、数据管理、未备案管理、信安漏覆盖、工具集合、系统管理等入口，MenuHelper 能根据当前 route/pathInfo 返回当前项和父级展开状态。
- 范围边界:
  - 必须: ICP 首页使用 ['/icp/default/index']，RBAC 已有入口使用 home/rbac/role/index、home/rbac/action/index、home/rbac/staff/index 等真实路由。
  - 不能: 输出 HTML 字符串或在 helper 中做最终 Html::encode 编码。
  - 不做: 不实现尚未存在的 ICP 业务控制器、查询页、统计页或接口。
- 验收标准:
  1. php -l modules/icp/config/menu.php && php -l modules/icp/components/MenuHelper.php → 均输出 No syntax errors detected
  2. grep -rn "'核验管理'\\|'系统管理'\\|'activeRoutes'" modules/icp/config/menu.php → 能命中菜单分组和 activeRoutes 配置
  3. grep -rn "javascript:" modules/icp/config/menu.php → 无输出

## task-03 · 搭建 ICP AdminLTE 主布局与面包屑/脚部局部视图
- 状态: pending
- 依赖: task-01
- 文件范围:
  - views/layouts/main.php
  - modules/icp/views/layouts/admin.php (新建)
  - modules/icp/views/layouts/_breadcrumbs.php (新建)
  - modules/icp/views/layouts/_footer.php (新建)
- 关键约束:
  - 不能修改或替换 views/layouts/main.php 的全站布局行为。
  - 必须在 ICP 主布局中注册 IcpAsset，body 使用 AdminLTE 所需 class 并增加 ICP 专用 class。
  - 不能在主布局中写死首页业务内容或堆叠具体菜单 HTML。
- 任务目的: 建立只服务 ICP 模块的后台壳层，让内容区、面包屑和脚部由布局统一承载，对应 PRD 的专用后台模板骨架目标。
- 实现入口: views/layouts/main.php:36
- 期望行为: modules/icp/views/layouts/admin.php 只编排 wrapper、navbar、sidebar、content-wrapper、content-header、content、footer 等区域，主内容区域只输出具体业务视图内容；_breadcrumbs.php 优先使用 $this->params['breadcrumbs'] 与 $this->title，缺省时稳定兜底；_footer.php 独立承载 ICP 脚部信息。
- 范围边界:
  - 必须: 使用 $this->render() 引用 _breadcrumbs.php、_footer.php，并预留 _navbar.php、_sidebar.php 局部视图装配点。
  - 不能: 复制 docs/buddy/dashboard.html 的内联 SVG、独立脚本或大段内联 CSS。
  - 不做: 不把该布局设置为 beian、home、api 或全站默认布局。
- 验收标准:
  1. php -l modules/icp/views/layouts/admin.php && php -l modules/icp/views/layouts/_breadcrumbs.php && php -l modules/icp/views/layouts/_footer.php → 均输出 No syntax errors detected
  2. grep -rn "IcpAsset::register" modules/icp/views/layouts/admin.php → 能命中注册语句
  3. grep -rn "docs/buddy\\|<svg\\|<script" modules/icp/views/layouts/admin.php modules/icp/views/layouts/_breadcrumbs.php modules/icp/views/layouts/_footer.php → 无输出

## task-04 · 渲染 ICP 专用 AdminLTE 侧边栏
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - views/layouts/sidebar.php
  - modules/icp/views/layouts/admin.php
  - modules/icp/views/layouts/_sidebar.php (新建)
  - modules/icp/config/menu.php
  - modules/icp/components/MenuHelper.php
- 关键约束:
  - 不能复用或改造全站 views/layouts/sidebar.php 来承载 ICP 菜单。
  - 必须使用 AdminLTE 3.2.0 原生 sidebar/treeview 结构和 Font Awesome class。
  - 不能引入自定义折叠脚本或内联 SVG 图标。
- 任务目的: 让 ICP 页面显示参考模板信息组织的左侧菜单，并保持二级菜单 active 时父级同步展开，对应 PRD 的侧边栏交互目标。
- 实现入口: views/layouts/sidebar.php:72
- 期望行为: _sidebar.php 读取 modules/icp/config/menu.php，通过 MenuHelper 渲染 nav-sidebar/treeview；父级节点使用 nav-item has-treeview，展开态使用 menu-open，子级列表使用 nav nav-treeview，折叠箭头使用 right fas fa-angle-left，所有 label、icon、url、title 在视图层安全输出。
- 范围边界:
  - 必须: 占位菜单具备可识别 title 或样式状态，真实路由优先生成 Url::to() 链接。
  - 不能: 在 _sidebar.php 中直接写死全部菜单数组或访问 beian 路由作为 ICP 入口。
  - 不做: 不实现菜单项对应的业务页面、表单、批量任务或接口。
- 验收标准:
  1. php -l modules/icp/views/layouts/_sidebar.php → 输出 No syntax errors detected
  2. grep -rn "data-widget=\"treeview\"\\|has-treeview\\|menu-open\\|nav-treeview\\|right fas fa-angle-left" modules/icp/views/layouts/_sidebar.php → 能命中 AdminLTE treeview 关键结构
  3. grep -rn "<svg\\|toggleSubnav\\|docs/buddy" modules/icp/views/layouts/_sidebar.php → 无输出

## task-05 · 实现顶部栏与用户操作入口
- 状态: pending
- 依赖: task-03
- 文件范围:
  - views/layouts/main.php
  - controllers/SiteController.php
  - modules/icp/views/layouts/admin.php
  - modules/icp/views/layouts/_navbar.php (新建)
- 关键约束:
  - 不能假设 Yii::$app->user 或 identity 一定存在。
  - 必须使用 Bootstrap v4/AdminLTE 已有 dropdown 和 data-widget="pushmenu" 能力。
  - 不能写危险内联 JavaScript、远程退出链接或无效跨模块跳转。
- 任务目的: 在 ICP 专用布局中提供侧边栏折叠按钮、页面上下文和用户相关基础操作入口，对应 PRD 的顶部栏和用户入口目标。
- 实现入口: views/layouts/main.php:23
- 期望行为: _navbar.php 渲染 pushmenu 按钮、当前页面上下文、用户昵称 dropdown；昵称优先读取 identity 的 username/name/nickname 等可用字段，缺失时使用安全占位；个人资料、账号设置、退出入口在无认证路由时使用安全本地占位，不产生 PHP notice。
- 范围边界:
  - 必须: 所有动态文本和链接通过 Yii helper 编码或 Url::to() 生成。
  - 不能: 新增登录/退出业务流程，不能修改 controllers/SiteController.php 的现有行为。
  - 不做: 不接入头像上传、权限校验、企微用户体系或认证数据库。
- 验收标准:
  1. php -l modules/icp/views/layouts/_navbar.php → 输出 No syntax errors detected
  2. grep -rn "data-widget=\"pushmenu\"\\|dropdown-menu\\|个人资料\\|账号设置\\|退出" modules/icp/views/layouts/_navbar.php → 能命中顶部栏关键元素
  3. grep -rn "javascript:\\|onclick=\\|<script" modules/icp/views/layouts/_navbar.php → 无输出

## task-06 · 将 ICP 模块接入专用布局并清理首页内容区
- 状态: pending
- 依赖: task-03, task-04, task-05
- 文件范围:
  - modules/icp/Module.php
  - modules/icp/controllers/DefaultController.php
  - modules/icp/views/default/index.php
- 关键约束:
  - 不能把后台壳层、左侧菜单、顶部栏、脚部或面包屑容器写进首页业务视图。
  - 必须保证 ICP 模块内页面可以复用 modules/icp/views/layouts/admin.php。
  - 不能修改 modules/beian/*、views/layouts/main.php 或其它非 ICP 页面布局选择。
- 任务目的: 让 /icp 成为 ICP 专用后台壳层的首个落地点，同时保持业务视图只输出主体内容，对应 PRD 的模板适用边界目标。
- 实现入口: modules/icp/controllers/DefaultController.php:7, modules/icp/Module.php:7, modules/icp/views/default/index.php:17
- 期望行为: ICP 模块或 DefaultController 统一选择 admin 布局；actionIndex() 继续 render('index')；首页视图设置 $this->title 和 $this->params['breadcrumbs']，只保留业务内容卡片或占位内容，不再包含 content-header/content 外壳。
- 范围边界:
  - 必须: 保留 ICP 首页可渲染的业务占位内容，并让标题/面包屑由布局读取。
  - 不能: 将专用布局应用到 beian、home/RBAC、api 或站点首页。
  - 不做: 不新增 ICP 菜单项背后的业务 CRUD 页面。
- 验收标准:
  1. php -l modules/icp/Module.php && php -l modules/icp/controllers/DefaultController.php && php -l modules/icp/views/default/index.php → 均输出 No syntax errors detected
  2. grep -rn "layout.*admin\\|public \\$layout" modules/icp/Module.php modules/icp/controllers/DefaultController.php → 能命中 ICP 布局选择
  3. grep -rn "content-header\\|<section class=\"content\"\\|main-sidebar\\|main-header" modules/icp/views/default/index.php → 无输出
