# ICP Platform v0.7 设计文档

## 1. 整体方案概述

v0.7 采用“ICP 模块专用布局 + 结构化菜单配置 + ICP 专用 AssetBundle”的方案：在 `modules/icp` 下建立只服务 ICP 模块的 AdminLTE 后台壳层，由模块控制器统一选择该布局，布局内注册现有 Font Awesome、Bootstrap v4、AdminLTE 3.2.0 资源并叠加少量 ICP 专用样式；左侧菜单由独立配置文件描述，再由局部视图按 AdminLTE sidebar/treeview 结构递归渲染；顶部栏、面包屑、脚部和用户入口都拆分为独立局部视图，由主布局按区域引用。这样既能让 ICP 首页成为首个落地点，也能让后续 ICP 页面复用同一壳层，同时避免改动全站 `views/layouts/main.php`、beian 模块和 RBAC 管理页。

主布局 `modules/icp/views/layouts/admin.php` 只负责 AdminLTE 外层结构编排和局部视图装配，不直接堆叠左侧菜单、顶部菜单、脚部等大量元素。内容区必须保持干净，只输出 `<?= $content ?>` 和必要的 AdminLTE content 容器，业务视图不得混入菜单、顶部栏、脚部、布局脚本或重复外壳。

## 2. 涉及模块与改动范围

- 新建 `assets/IcpAsset.php`
  - 定义 ICP 专用前端资源 bundle，依赖 `AdminLteAsset`。
  - 注册 ICP 专用 CSS，例如 `css/icp/admin.css`，只在 ICP 专用布局内加载。
  - 不新增第三方 CDN、前端框架、图标库或独立脚本依赖。

- 新建 `web/css/icp/admin.css`
  - 在 AdminLTE 3.2.0 和 Bootstrap v4 基础上补充 ICP 后台壳层所需的最小样式。
  - 重点限制深色品牌侧边栏、紧凑菜单层级、顶部栏、面包屑、用户入口、主内容背景等局部观感。
  - 所有选择器以 ICP 专用 body class 或 `.icp-admin-*` 命名空间约束，避免污染全站布局、beian 模块和 RBAC 页面。

- 新建 `modules/icp/config/menu.php`
  - 以数组维护 ICP 左侧菜单结构，字段包含 `label`、`icon`、`route` 或 `url`、`items`、`activeRoutes`、`placeholder` 等。
  - 覆盖仪表盘、核验管理、核验设置、违规管理、数据管理、未备案管理、信安漏覆盖、工具集合、系统管理等入口。
  - 已有真实路由优先使用 Yii route，例如 ICP 首页使用 `['/icp/default/index']`；尚未实现的入口使用安全占位链接，例如 `#` 或 `javascript:void(0)` 之外的本地空锚，并通过样式或 title 标识未接入，不能指向 beian 模块或远程地址。
  - 系统管理中已有 RBAC 路由可使用真实链接，如 `home/rbac/role/index`、`home/rbac/action/index`、`home/rbac/staff/index`；未实现的登录日志、企微管理等保持占位。

- 新建 `modules/icp/components/MenuHelper.php`
  - 封装菜单 active 判断、父级展开判断和 URL 生成。
  - 基于当前 route、pathInfo 和配置中的 `activeRoutes` 计算当前项是否 active。
  - 子菜单命中时向父节点返回 `menu-open` 和 `active` 状态，保证二级菜单高亮时父级同步展开。
  - 输出给视图的数据保持已编码前的结构化值，最终 HTML 编码仍在视图层完成。

- 新建 `modules/icp/views/layouts/admin.php`
  - 作为 ICP 模块专用后台布局，注册 `IcpAsset`，body 使用 AdminLTE 所需的 `hold-transition sidebar-mini layout-fixed` 并增加 ICP 专用 class。
  - 组合顶部栏、侧边栏、content-wrapper、content-header、content、footer 等 AdminLTE 基础结构。
  - 只做布局区域编排，通过 `$this->render()` 引用 `_sidebar.php`、`_navbar.php`、`_breadcrumbs.php`、`_footer.php` 等局部文件，不在主布局中堆叠具体菜单、顶部栏或脚部 HTML。
  - 主内容区域只承载 `<?= $content ?>`，不写死首页业务内容，保证后续 ICP 页面复用。
  - 内容区不输出左侧菜单、顶部栏、脚部、布局级脚本或重复的 `content-header`/`content` 外壳，确保业务视图内容干净。
  - 不修改或替换全站 `views/layouts/main.php`。

- 新建 `modules/icp/views/layouts/_sidebar.php`
  - 读取 `modules/icp/config/menu.php` 和 `MenuHelper` 结果，渲染 AdminLTE 3.2.0 原生 sidebar/treeview。
  - 父级菜单使用 `nav-item has-treeview`、展开态使用 `menu-open`，子级列表使用 `nav nav-treeview`，折叠箭头使用 `right fas fa-angle-left`。
  - 图标全部使用 Font Awesome class，不引入内联 SVG。
  - 所有菜单文本、图标 class、链接、title 通过 Yii helper 安全输出。

- 新建 `modules/icp/views/layouts/_navbar.php`
  - 渲染侧边栏折叠按钮、当前页面上下文区域和用户 dropdown。
  - 折叠按钮使用 AdminLTE `data-widget="pushmenu"`。
  - 用户昵称优先读取 `Yii::$app->user->identity` 中可用字段；未登录或身份缺失时兜底为安全占位值。
  - 个人资料、账号设置、退出等入口通过 Bootstrap v4 dropdown 承载；已有认证路由存在时接入真实退出链接，否则使用安全占位链接。

- 新建 `modules/icp/views/layouts/_breadcrumbs.php`
  - 统一渲染 ICP 页面标题和面包屑。
  - 优先读取 `$this->params['breadcrumbs']`，结合 `$this->title` 输出当前位置。
  - 未设置 breadcrumbs 时使用“首页 / 当前标题”一类稳定兜底，不复制 `docs/buddy/dashboard.html` 中的固定路径。
  - 动态标题、文本和链接使用 `Html::encode()`、`Url::to()` 或 Yii breadcrumb 数据结构安全生成。

- 新建 `modules/icp/views/layouts/_footer.php`
  - 渲染 ICP 专用布局脚部区域，例如版权、版本或安全占位信息。
  - 脚部只承担布局信息展示，不放业务内容、不注册资源、不写页面级脚本。
  - 如当前阶段不需要展示复杂脚部内容，也保留独立局部文件作为后续扩展点，避免未来把脚部 HTML 混入主布局或业务视图。

- 修改 `modules/icp/controllers/DefaultController.php`
  - 将控制器布局指定为 ICP 专用布局，例如 `$layout = 'admin'` 或在 `beforeAction()` 中统一设置。
  - 保持 `actionIndex()` 继续渲染 `modules/icp/views/default/index.php`，不把后台壳层写进首页视图。

- 修改 `modules/icp/Module.php`
  - 如需模块级统一布局入口，可设置 `public $layout = 'admin'` 或保留控制器级布局；最终只影响 ICP 模块。
  - 可增加模块别名或参数读取辅助，但不引入全局配置依赖。

- 修改 `modules/icp/views/default/index.php`
  - 移除与全站布局重复的 `content-header`、`content` 外壳，只保留首页业务内容卡片或占位内容。
  - 设置 `$this->title` 和 `$this->params['breadcrumbs']`，用于验证专用布局的面包屑输出。
  - 不在视图内重复注册 AdminLTE、Bootstrap、Font Awesome 或菜单 HTML。
  - 不输出左侧菜单、顶部栏、脚部、面包屑容器或布局脚本，保持业务内容区干净。

- 不修改 `views/layouts/main.php`
  - 全站首页、home/RBAC、beian、api 等非 ICP 页面继续使用原有布局。
  - 本版本只在 ICP 模块入口选择专用布局。

- 不修改 `modules/beian/*`
  - beian 模块继续保持现有路由、视图和布局行为。

- 不修改 `assets/AdminLteAsset.php`
  - 继续复用现有 Font Awesome、Bootstrap v4、AdminLTE 3.2.0 注册链。
  - 如实现中发现路径错误，应另开修复，不把资源路径策略混入本版本设计。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 ICP 模块专用布局，而不是改造全站 `views/layouts/main.php`
  - PRD 明确模板只服务 ICP 模块，不应用于 beian 或全站。
  - 模块布局可以让 ICP 后续页面自然复用同一后台壳层，同时把视觉和菜单影响面限制在 `modules/icp`。

- 使用独立菜单配置和渲染局部视图，而不是在布局中堆叠大量导航 HTML
  - 菜单入口多、层级多，结构化配置更便于后续接入真实路由和调整 active 规则。
  - 局部视图只负责把配置渲染为 AdminLTE treeview，减少重复 HTML 和状态判断分散。

- 将布局元素模块化拆分，而不是把所有壳层 HTML 写进主布局或业务视图
  - 左侧菜单、顶部栏、面包屑、脚部分别由 `_sidebar.php`、`_navbar.php`、`_breadcrumbs.php`、`_footer.php` 承载。
  - 主布局只描述区域顺序和 AdminLTE 外层容器，便于后续替换单个区域而不影响业务内容。
  - 业务视图只负责输出页面主体内容，避免菜单、顶部栏、脚部和 content 容器嵌套污染内容区。

- 使用 AdminLTE 3.2.0 原生 treeview 结构，而不是复制 `docs/buddy/dashboard.html` 的自定义折叠脚本
  - 项目已经通过 AssetBundle 接入 AdminLTE 3.2.0、Bootstrap v4 和 Font Awesome。
  - AdminLTE 原生 `data-widget="treeview"`、`has-treeview`、`menu-open`、`nav-treeview` 能满足展开收起和高亮需求，避免引入新脚本和维护两套交互。

- 使用 Font Awesome class 替代参考模板内联 SVG
  - PRD 明确不引入内联 SVG 图标系统。
  - 现有 `LocalFontAwesomeAsset` 已提供图标库，菜单配置只维护 icon class，视图统一输出。

- 使用 ICP 专用 CSS 做少量视觉贴合，而不是原样复制参考模板大段内联 CSS
  - 参考模板用于视觉和信息组织参考，不是运行代码来源。
  - 自定义样式只补足 AdminLTE 默认样式无法覆盖的品牌色、密度和局部观感，并通过命名空间限制影响面。

- 面包屑由 Yii 视图变量驱动，而不是在模板中硬编码路径
  - `$this->params['breadcrumbs']` 是页面上下文的自然入口，后续页面只需设置标题和面包屑。
  - 兜底逻辑只处理缺省展示，不表达具体业务路径，避免首页模板内容泄漏到其它页面。

- 用户入口采用安全兜底，而不是强依赖完整登录态
  - 当前项目登录态和退出路由可能尚未完整接入。
  - 布局层需要在 `Yii::$app->user`、`identity` 或身份字段缺失时仍能渲染，不产生 PHP notice 或异常。

- 占位菜单使用安全本地占位，而不是跳转到其它模块或外链
  - 未实现业务入口不能误导为已完成能力。
  - 占位链接不得触发前端异常、内联脚本或跨模块跳转；真实路由接入时只需更新菜单配置。

## 6. 风险与注意事项

- `yii2-bootstrap5` 已在 Composer 依赖中出现，但本版本前端运行约束是 Bootstrap v4；布局不要使用 Bootstrap 5 专属组件或 class，dropdown 行为应依赖当前 `LocalBootstrapAsset` 注册的 v4 bundle。
- 当前全站布局和 ICP 首页视图都包含 content-header/content 容器；切换到 ICP 专用布局后，首页视图需要去掉重复外壳，否则会出现嵌套 header、间距异常或重复标题。
- 布局拆分后需要坚持“主布局装配、局部视图承载壳层、业务视图只输出内容”的边界；后续新增 ICP 页面不得把侧边栏、顶部栏、脚部或面包屑 HTML 复制进内容视图。
- AdminLTE treeview 依赖正确的 HTML 层级和 `data-widget="treeview"` 初始化；渲染局部视图时不能遗漏 `nav-sidebar`、`has-treeview`、`menu-open`、`nav-treeview` 等关键 class。
- 菜单 active 判断需要同时覆盖 pretty URL path 和 Yii route；二级菜单命中时父级必须同步展开，否则用户进入子页面后侧边栏状态会丢失。
- Font Awesome 当前资源为 v6.4.2，部分旧 `fa`/`far`/`fas` 图标 class 兼容性需在浏览器中确认；菜单配置优先使用现有页面已使用过的 `fas` 图标。
- 用户身份字段在不同认证实现中可能是 `username`、`name`、`nickname` 或其它属性；实现时需要用 `isset()`、`property_exists()`、数组访问判断等方式兜底，不能直接访问不确定字段。
- 退出链接如果接入 Yii logout，通常需要 POST；若项目尚无退出动作，本版本应保留占位，不要写危险内联 JavaScript 或无效远程 URL。
- ICP 专用 CSS 必须只在 `IcpAsset` 注册，不能放入 `AppAsset` 或全站布局，避免 beian、RBAC、首页继承新视觉。
- 参考模板中的菜单信息可用于命名和分组，但不能复制其内联 SVG、自定义折叠函数或大段内联样式。
- 验收时需要分别访问 `/icp`、`/beian`、站点首页和 RBAC 页面，确认只有 ICP 页面显示新后台壳层，其它页面仍保持原有布局。
