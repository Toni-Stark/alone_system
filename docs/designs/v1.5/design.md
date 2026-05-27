# v1.5 设计文档：后台用户中心应用切换入口

## 1. 整体方案概述

本版本采用“复用登录身份中的授权应用数量 + 后台通用 navbar 跳回应用选择页”的方案：在 `views/layouts/module-admin/_navbar.php` 读取 `staffAuth` 当前身份或组件暴露的可访问应用集合，仅判断当前员工是否拥有多个有效应用；当有效应用数量大于 1 时，在右上角用户下拉菜单中渲染一个“切换应用”按钮，链接到现有应用选择页 `/home/default/application`。用户重新选择具体应用仍由应用选择页负责渲染服务端过滤后的应用列表；navbar 不展开应用列表、不直接输出各应用 `homeUrl`，也不新增控制器 action、URL rule、AJAX 请求或 `switch-application` POST 流程。

## 2. 涉及模块与改动范围

- 修改 `views/layouts/module-admin/_navbar.php`
  - 在现有 `staffAuth` identity 读取逻辑旁新增授权应用数量读取与标准化逻辑。
  - 优先从 `StaffIdentity::$available_apps` 读取当前登录身份中的服务端授权应用集合；如 identity 形态不满足读取条件，可退回调用 `Yii::$app->staffAuth->getApps()`，仍只使用组件已计算出的当前员工应用集合。
  - 过滤 `app_id <= 0` 或 `module` 为空的无效应用，仅用于判断是否存在多个可选择应用；navbar 不要求也不渲染单个应用的 `homeUrl`。
  - 当过滤后的应用数量大于 1 时，在个人资料/账号设置与退出之间插入一个“切换应用”菜单项，链接到 `/home/default/application`；数量小于等于 1 时不渲染该菜单项或多余分隔线。
  - “切换应用”是单个入口，不在用户中心内展开应用列表，不展示 ICP/ISP 单项，也不直接跳转各应用 `homeUrl`。

- 修改 `tests/auth/LoginStaticCheck.php`
  - 将 `views/layouts/module-admin/_navbar.php` 纳入静态检查目标。
  - 增加断言：navbar 不得出现 `switch-application`、`fetch(`、表单 POST、`data-app-switch` 或调用 `staffAuth->switchApplication()` 的逻辑。
  - 增加断言：navbar 必须使用 `available_apps` 或 `getApps()` 判断是否展示切换入口，并链接到 `/home/default/application`。

- 修改 `tests/auth/ApplicationAccessSmoke.php`
  - 增加对模块后台 navbar 的渲染用例，构造单应用、多应用和无效应用三类身份数据。
  - 断言单应用用户不出现“切换应用”入口。
  - 断言多应用用户出现“切换应用”入口，且链接到 `/home/default/application`。
  - 断言用户中心不输出 ICP/ISP 单应用直链，不因前端菜单渲染暴露未授权或未配置模块。

- 修改 `scripts/check-auth.sh`
  - 把 `views/layouts/module-admin/_navbar.php` 加入必检文件。
  - 复用现有禁止旧切换接口、POST/fetch 流程、旧数据 hook 的静态规则，覆盖用户中心应用切换入口。
  - 增加轻量 grep 检查，确保后台 navbar 的切换入口仍然基于当前身份的授权应用集合判断展示，并固定跳转应用选择页，而不是硬编码 `params['applications']` 全量应用或渲染单应用列表。

- 不修改 `modules/home/controllers/DefaultController.php`
  - 现有应用选择页继续承担登录后多应用选择页职责。
  - 不新增用户中心专用 action，不恢复 `/home/default/switch-application`。

- 不修改 `common/services/auth/ApplicationAccessService.php`
  - 继续作为授权应用集合的计算来源。
  - 不改变 `staff.app_ids`、模块注册过滤、`homeUrl` 解析和超级管理员应用边界。

- 不修改 `common/services/auth/StaffAuthService.php` / `common/components/StaffAuthComponent.php`
  - 本版本不通过 `switchApplication()` 完成用户中心切换，也不要求新增组件接口。
  - 后台布局只消费已有 `getIdentity()` / `getApps()` 暴露的当前登录身份数据。

- 不修改 `config/web.php`
  - 不新增 URL rule，不恢复旧切换接口路由。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

不涉及，跳过。

## 5. 关键技术决策

- 使用 `StaffIdentity::available_apps` / `staffAuth->getApps()` 判断是否展示入口，不在 navbar 中重新读取 `Yii::$app->params['applications']` 全量应用。
  - 选择原因：前者已经经过 `ApplicationAccessService` 按员工状态、`staff.app_ids`、模块可用性和应用配置过滤；后者只是系统配置，不能代表当前员工授权范围。
  - 边界：navbar 渲染层只消费授权结果，不参与授权计算，不把隐藏菜单项当作权限控制。

- 使用应用选择页作为切换中转，不在用户中心渲染应用直链。
  - 选择原因：用户明确要求点击切换后直接回到应用选择页重新选择；应用选择页已经承担服务端过滤后的应用列表展示和 `homeUrl` 直链进入流程。
  - 边界：前端不提交 `app_id`，不调用 `staffAuth->switchApplication()`，不新增 AJAX 或表单流程；具体应用进入后仍由 `StaffBaseController` 基于请求模块和员工授权重新校验。

- 在通用模块后台 navbar 中实现，不在各业务模块单独实现。
  - 选择原因：ICP、ISP 等后台页面共用 `views/layouts/module-admin.php` 和 `_navbar.php`，右上角用户中心属于通用布局职责；集中实现可以避免每个模块重复维护同一安全边界。
  - 边界：独立应用选择页 `modules/home/views/default/application.php` 继续负责具体应用列表和跳转；后台 navbar 只提供返回该页面的入口。

- 只在多于一个有效授权跳转目标时展示入口。
  - 选择原因：单应用、无应用或授权数据异常时展示切换入口没有有效操作价值，也容易让用户误以为存在更多权限。
  - 边界：用于计数的有效应用必须至少有正整数 `app_id` 和非空 `module`；navbar 不读取单个应用 `homeUrl`，也不把缺失 `homeUrl` 的单个应用渲染为链接。

- 不在用户中心处理当前应用项。
  - 选择原因：用户中心只提供“返回应用选择页”的单入口，不展示应用列表，因此无需识别或禁用当前应用。
  - 边界：当前应用和其他应用的展示都交给应用选择页既有逻辑处理。

## 6. 风险与注意事项

- `views/layouts/module-admin/_navbar.php` 目前有一套兼容 array、`ArrayAccess`、`BaseObject` 和对象属性的身份字段读取逻辑。新增应用读取时不要把数组字段强行转成字符串，也不要复用只读 scalar 的 helper；应单独处理数组型 `available_apps`。

- navbar 不渲染单个应用 `homeUrl`，但仍需避免用无效应用撑大数量；计数时至少过滤无效 `app_id` 和空 `module`。

- 如果实现时选择调用 `staffAuth->getApps()` 作为 fallback，要注意该调用可能触发当前身份解析；应只在 `staffAuth` 组件存在时调用，并继续用 try/catch 保持 navbar 局部失败不影响页面主体渲染。

- 后台用户中心菜单已有“个人资料”“账号设置”“退出”项。新增“切换应用”菜单项时要控制分隔线条件，避免单应用用户看到空项或连续分隔线；退出入口必须保持可用且位置清晰。

- 不需要在 navbar 判断当前应用；如后续需要展示当前应用名称，也只能使用服务端身份或组件数据，且该判断仅用于展示，不作为授权依据。

- 测试要覆盖“只显示返回应用选择页入口”的静态和运行时边界。静态检查防止旧 `switch-application`、POST/fetch、全量配置列表和用户中心应用直链回归；smoke 测试验证多应用身份只渲染 `/home/default/application` 入口。

- 现有 `StaffAuthService::switchApplication()` 方法仍存在于服务层，但本版本设计不使用它。验收重点是没有路由、控制器、navbar 或前端脚本重新调用旧切换流程；是否另行清理服务层历史方法应作为单独版本处理。
