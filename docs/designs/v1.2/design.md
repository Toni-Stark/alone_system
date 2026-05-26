# v1.2 Design

## 1. 整体方案概述

本版本采用“应用选择页独立布局 + 独立前端资源 + 保留现有授权服务链路”的方案：`/home/default/application` 仍由 `DefaultController::actionApplication()` 读取当前登录员工并调用 `ApplicationAccessService::getAvailableApps()` 得到可访问应用，应用切换仍走 `actionSwitchApplication()` 和 `StaffAuthService::switchApplication()` 二次校验；改动只发生在页面呈现层，为应用选择和无可用应用状态切换到一个不包含 AdminLTE 后台导航结构的轻量流程布局，并把原本散落在视图和共享卡片里的选择页样式、交互脚本收敛到专用 asset。这样可以从根上移除左侧菜单、顶部菜单、面包屑和旧选择样式，同时不触碰应用授权计算、登录态解析、目标应用路由权限校验等安全边界。

## 2. 涉及模块与改动范围

- 新建 `views/layouts/application-flow.php`
  - 提供应用选择流程页专用布局。
  - 只输出 HTML head、CSRF meta、页面主体容器和 `$content`。
  - 不渲染 `views/layouts/sidebar.php`、`views/layouts/footer.php`、`views/layouts/module-admin/*`、AdminLTE navbar、content-header 或面包屑。
  - 注册应用选择页专用 asset，body class 使用独立命名，例如 `application-flow-page`，避免继承后台布局的 `sidebar-mini`、`layout-fixed` 等状态类。

- 新建 `assets/ApplicationSelectAsset.php`
  - 注册应用选择页专用 CSS 与 JS。
  - 依赖最小公共前端能力；不依赖 `AppAsset`，避免连带加载 AdminLTE 布局行为。
  - 如需要 FontAwesome 图标，可只依赖 `LocalFontAwesomeAsset`；不把后台菜单、Bootstrap/AdminLTE JS 作为选择页必要依赖。

- 新建 `web/css/auth/application-select.css`
  - 承载应用选择页全部视觉样式，包括页面背景、顶栏品牌区域、应用入口网格、应用按钮、错误提示、空状态、响应式布局。
  - 替代 `modules/home/views/default/application.php` 内联 CSS 和 `views/site/_app-card.php` 中面向旧入口卡片的样式。
  - 类名前缀统一使用 `application-select-` 或 `application-flow-`，避免影响后台卡片、首页入口和 RBAC 页面。

- 新建 `web/js/auth/application-select.js`
  - 承载应用切换交互：读取页面上的 `data-switch-url`、`data-csrf-param`、`data-csrf-token` 和按钮 `data-app-id`，POST 到现有 `/home/default/switch-application`。
  - 保留当前成功跳转、失败展示消息、请求中禁用按钮、防重复提交的行为。
  - 不新增权限判断逻辑；前端只提交用户选择，最终权限仍由后端接口校验。

- 修改 `modules/home/controllers/DefaultController.php`
  - 在 `actionApplication()` 渲染应用选择页或无可用应用提示前切换到 `@app/views/layouts/application-flow`。
  - 保留 `currentStaffOrRedirect()`、`ApplicationAccessService::getAvailableApps()`、单应用直接跳转、多应用选择页、无应用 403 提示的既有流程。
  - `actionSwitchApplication()` 不改变路径、请求方式、响应结构和错误码，继续作为唯一应用切换接口。
  - 不修改 `actionForbidden()` 的通用后台无权限语义，除非实现时发现应用选择页复用了该 action；应用选择页的无可用应用状态应优先在 `actionApplication()` 下完成独立布局呈现。

- 修改 `modules/home/views/default/application.php`
  - 删除内联 CSS 和内联 JS 注册，改由 `ApplicationSelectAsset` 加载。
  - 不再渲染 `views/site/_app-card.php`，改为在本视图内输出应用选择页专用语义结构，避免共享旧卡片样式进入新流程页。
  - 页面只消费 `$available_apps`、切换 URL 和 CSRF 信息；不读取菜单、面包屑、模块后台上下文或 `visibleApps`。
  - 对空数组保留明确空状态或无权限提示，但仍保持独立流程布局。

- 保持不修改 `common/services/auth/ApplicationAccessService.php`
  - 继续作为可访问应用列表的唯一来源。
  - 继续基于员工状态、员工 `app_id`、角色应用授权、`params['applications']` 和 `ModuleAdminContextResolver` 计算应用集合。

- 保持不修改 `common/services/auth/StaffAuthService.php`
  - 继续由 `switchApplication()` 发放当前应用 cookie 并返回目标应用 `redirect_url`。
  - 不改变登录成功后的单应用直达、多应用进入选择页的路由决策。

- 保持不修改 `views/layouts/main.php`、`views/layouts/module-admin.php`、`views/layouts/module-admin/*`
  - 后台整体布局、菜单、面包屑体系不纳入本版本重构。
  - 应用选择页通过新布局绕开这些模板，而不是在后台布局里增加条件分支隐藏局部区域。

- 可新增或修改 `tests/auth/LoginStaticCheck.php`、`tests/auth/ApplicationAccessSmoke.php` 或新增轻量静态检查脚本
  - 覆盖应用选择页不依赖后台布局、控制器不绕过 `ApplicationAccessService`、切换接口仍存在 POST/CSRF/JSON 流程等关键约束。
  - 测试粒度以静态检查和服务 smoke 为主，不引入数据库结构变更。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用独立布局，而不是在 `views/layouts/main.php` 中增加“应用选择页隐藏菜单”的条件判断。
  - 原因：`main.php` 的职责是后台壳布局，固定包含 navbar、sidebar、content header 和 footer。把选择页特殊逻辑塞入该布局会让后台通用模板承担流程页例外，后续容易影响首页、错误页和其他后台页面。
  - 约束：应用选择页必须从布局层面不渲染后台元素，而不是只用 CSS 隐藏 `.main-sidebar`、`.main-header` 或 `.breadcrumb`。

- 保留 `ApplicationAccessService` 和 `StaffAuthService`，不在前端重算授权。
  - 原因：当前授权链路已经把员工状态、员工直接应用、角色应用授权、已配置应用和模块上下文解析集中在服务层；本版本目标是页面呈现优化，不应改变权限来源。
  - 约束：`modules/home/views/default/application.php` 只能渲染控制器传入的 `$available_apps`，不能读取 `params['visibleApps']` 或自行拼接未授权模块入口。

- 应用切换继续使用现有 POST JSON 接口，而不是把卡片直接改成目标应用链接。
  - 原因：直接链接只能完成跳转，无法发放当前应用 cookie，也会绕过 `StaffAuthService::switchApplication()` 中的二次授权校验和返回结构。
  - 约束：应用按钮点击后必须提交 `app_id` 到 `/home/default/switch-application`；成功后使用响应中的 `data.redirect_url` 跳转。

- 新建专用 asset，而不是复用 `AppAsset` 或登录页 `LoginAsset`。
  - 原因：`AppAsset` 依赖 AdminLTE，会把后台布局行为带入流程页；`LoginAsset` 的 CSS/JS 与登录表单字段、验证码、二维码等强绑定，不适合作为应用选择页公共资源。
  - 约束：应用选择页资源应只包含本页需要的样式和交互；如复用颜色变量，也应复制为本页私有变量或抽出真正的公共基础资产，不能让登录 JS 在选择页执行。

- 停止在应用选择页复用 `views/site/_app-card.php`。
  - 原因：该局部模板包含内联样式，且同时服务旧首页入口和应用切换按钮两类场景。新流程页需要稳定、独立、可测试的选择样式，继续复用会让旧样式残留。
  - 约束：`_app-card.php` 可暂时保留给其他页面使用；本版本不做全站卡片组件重构。

## 6. 风险与注意事项

- 选择页必须在所有分支都使用独立布局：多应用列表、无可用应用 403 提示、刷新或直接访问 `/home/default/application` 都不能回落到 `main.php` 后台壳。

- 单应用用户仍应保持当前行为直接跳转目标应用，不应因为新增独立布局而多一次选择页展示。

- 无可用应用状态可以继续返回 403，但页面内容要放在独立布局中展示；不要用后台菜单作为替代导航，也不要展示未授权应用入口。

- 前端按钮禁用和错误提示要覆盖接口非 JSON、网络失败、后端 `APP_FORBIDDEN`、`UNAUTHENTICATED` 等失败场景；失败后应恢复按钮可点击，成功跳转前无需恢复。

- CSRF 处理要与当前 Yii 配置一致。若使用 URL encoded POST，继续提交 `csrfParam/csrfToken`；若实现改为 JSON 请求，则必须确认 Yii CSRF 校验能从 header 或 body 中读取 token。

- 新 CSS 不能依赖后台 `.content-wrapper`、`.card`、`.breadcrumb` 等 AdminLTE 类名，也不能覆盖这些全局类名，避免影响后台页面。

- 新 JS 需要在 DOM 元素缺失时静默退出，避免无应用空状态或未来模板调整时报错。

- 若实现时新增自动化检查，应重点验证：`application.php` 不再调用 `_app-card.php`，不再注册内联大段 CSS/JS；`actionApplication()` 仍调用 `getAvailableApps()`；`actionSwitchApplication()` 仍调用 `staffAuth->switchApplication()`。
