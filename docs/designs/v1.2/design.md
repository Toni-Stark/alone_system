# v1.2 Design

## 1. 整体方案概述

本版本采用最小改动方案优化应用选择页：`/home/default/application` 继续复用现有登录态、`ApplicationAccessService::getAvailableApps()` 和 `/home/default/switch-application` 切换接口，只调整页面渲染方式。应用选择页不再使用 `views/layouts/main.php` 后台壳布局，也不再复用带旧样式的 `views/site/_app-card.php`，而是在 `modules/home/views/default/application.php` 中直接输出一个独立、干净的选择界面。

本版本不新增复杂组件，不新增独立 asset，不新增专门 CSS/JS 文件。页面所需的少量 CSS 和切换 JS 仍保留在应用选择视图内，避免为一个简单选择流程引入过多文件。

## 2. 涉及模块与改动范围

- 修改 `modules/home/controllers/DefaultController.php`
  - 在 `actionApplication()` 渲染选择页前设置 `$this->layout = false`。
  - 只有当前登录员工可访问应用数量大于 1 时才渲染应用选择页。
  - 可访问应用数量等于 1 时继续直接跳转该应用首页，不进入选择页。
  - 可访问应用数量等于 0 时返回无权限/空状态提示，也不进入后台布局。
  - 多应用选择页和无可用应用提示都走独立页面输出，不进入 `views/layouts/main.php`。
  - 保留现有 `currentStaffOrRedirect()`、`ApplicationAccessService::getAvailableApps()`、单应用直接跳转、多应用选择、无应用 403 的流程。
  - 不修改 `actionSwitchApplication()` 的路径、请求方式、返回结构和二次权限校验。

- 修改 `modules/home/views/default/application.php`
  - 输出完整 HTML 页面，包括 head、CSRF meta、body 和选择内容。
  - 不渲染左侧菜单、顶部菜单、面包屑、footer、AdminLTE wrapper 等后台布局元素。
  - 不再调用 `views/site/_app-card.php`，直接在当前视图中渲染应用按钮。
  - 保留少量页面内 CSS，用于居中容器、应用按钮、错误提示和空状态。
  - 保留少量页面内 JS，用于点击应用按钮后 POST 到 `/home/default/switch-application`，成功后按 `redirect_url` 跳转。
  - 页面只消费控制器传入的 `$available_apps`，不读取菜单、面包屑、模块上下文或 `visibleApps`。

- 保持不修改 `views/layouts/main.php`
  - 后台壳布局继续服务后台页面。
  - 应用选择页通过 `layout=false` 绕开该布局，而不是给 `main.php` 增加页面特例。

- 保持不修改 `ApplicationAccessService`
  - 应用列表仍由后端授权服务计算。
  - 不新增、不扩张、不绕过任何应用权限。

- 保持不修改 `StaffAuthService`
  - 应用切换仍通过 `switchApplication()` 二次校验并发放当前应用 cookie。

- 可修改 `scripts/check-auth.sh` 或新增轻量静态检查
  - 检查应用选择页不再调用 `_app-card.php`。
  - 检查 `DefaultController::actionApplication()` 明确设置独立渲染方式。
  - 检查 `actionSwitchApplication()` 仍调用 `staffAuth->switchApplication()`。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 `layout=false`，不新增单独 layout 文件
  - 这个页面只有一个应用选择流程，单独建 layout 和 asset 文件收益不高。
  - 直接由视图输出完整页面，可以最直接地移除后台菜单、顶部栏和面包屑。

- 少量 CSS/JS 保留在视图内
  - 当前需求只是一个简单选择页，不需要额外拆 `ApplicationSelectAsset`、CSS 文件和 JS 文件。
  - 后续如果应用选择页复杂化，再抽独立资源文件。

- 不复用 `_app-card.php`
  - `_app-card.php` 带旧入口卡片样式，继续复用会保留旧视觉问题。
  - 本页直接渲染简单按钮，避免旧样式继续污染应用选择流程。

- 不改变权限链路
  - 应用列表仍由 `ApplicationAccessService` 提供。
  - 应用切换仍由 `/home/default/switch-application` 和 `StaffAuthService::switchApplication()` 校验。
  - 前端只提交选择，不承担权限判断。

## 6. 风险与注意事项

- 多应用选择和无可用应用提示都必须脱离后台布局，不能只处理多应用分支。
- 单应用用户必须保持直接跳转，不进入选择页；只有多应用用户才看到选择流程。
- 页面不能展示未授权应用，也不能读取 `params['visibleApps']` 自行拼应用入口。
- JS 请求失败后需要恢复按钮可点击，并展示简短错误提示。
- CSRF 仍按 Yii 当前配置提交，不能绕过 CSRF。
- 新样式只写在应用选择页内，避免覆盖后台全局类名。
