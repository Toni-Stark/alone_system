# v1.5 设计文档：后台用户中心应用切换入口

## 1. 整体方案概述

本版本采用“复用登录身份中的授权应用列表 + 后台通用 navbar 服务端渲染直链”的方案：在 `views/layouts/module-admin/_navbar.php` 读取 `staffAuth` 当前身份或组件暴露的可访问应用集合，过滤出带有效 `homeUrl` 的授权应用，在右上角用户下拉菜单中仅对多应用员工渲染“切换应用”分组；每个目标只输出服务端授权结果中的 `homeUrl` 链接，不新增控制器 action、URL rule、AJAX 请求或 `switch-application` POST 流程。这样可以复用 v1.3 已收敛的应用授权边界和现有 AdminLTE 下拉交互，同时把切换入口限制在后台登录后的用户中心区域。

## 2. 涉及模块与改动范围

- 修改 `views/layouts/module-admin/_navbar.php`
  - 在现有 `staffAuth` identity 读取逻辑旁新增授权应用读取与标准化逻辑。
  - 优先从 `StaffIdentity::$available_apps` 读取当前登录身份中的服务端授权应用集合；如 identity 形态不满足读取条件，可退回调用 `Yii::$app->staffAuth->getApps()`，仍只使用组件已计算出的当前员工应用集合。
  - 过滤 `app_id <= 0`、`module` 为空或 `homeUrl` 为空的无效目标，避免输出不可跳转或兜底到任意地址的菜单项。
  - 当过滤后的可跳转应用数量大于 1 时，在个人资料/账号设置与退出之间插入“切换应用”分组；数量小于等于 1 时不渲染分组、标题或分隔线。
  - 菜单项显示优先使用 `label`，缺失时回退 `brand`、`module` 或 `应用 #app_id`；链接直接使用该应用的 `homeUrl`。
  - 当前应用可以出现在列表中，设计上不额外发起状态切换；点击后与其他应用一致跳转到对应 `homeUrl`，由目标模块的既有 `StaffBaseController` 再次校验应用授权和动作权限。

- 修改 `tests/auth/LoginStaticCheck.php`
  - 将 `views/layouts/module-admin/_navbar.php` 纳入静态检查目标。
  - 增加断言：navbar 不得出现 `switch-application`、`fetch(`、表单 POST、`data-app-switch` 或调用 `staffAuth->switchApplication()` 的逻辑。
  - 增加断言：navbar 必须使用 `available_apps` 或 `getApps()` 作为应用菜单来源，并渲染 `homeUrl` 链接。

- 修改 `tests/auth/ApplicationAccessSmoke.php`
  - 增加对模块后台 navbar 的渲染用例，构造单应用、多应用、无 `homeUrl` 应用三类身份数据。
  - 断言单应用用户不出现“切换应用”入口。
  - 断言多应用用户出现 ICP/ISP 的授权直链，且缺少有效 `homeUrl` 的应用不输出为可点击目标。
  - 断言未授权或未配置模块不会因为前端菜单渲染而出现。

- 修改 `scripts/check-auth.sh`
  - 把 `views/layouts/module-admin/_navbar.php` 加入必检文件。
  - 复用现有禁止旧切换接口、POST/fetch 流程、旧数据 hook 的静态规则，覆盖用户中心应用切换入口。
  - 增加轻量 grep 检查，确保后台 navbar 的切换入口仍然基于 `homeUrl` 和当前身份的授权应用集合，而不是硬编码 `params['applications']` 全量应用。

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

- 使用 `StaffIdentity::available_apps` / `staffAuth->getApps()`，不在 navbar 中重新读取 `Yii::$app->params['applications']` 全量应用。
  - 选择原因：前者已经经过 `ApplicationAccessService` 按员工状态、`staff.app_ids`、模块可用性和应用配置过滤；后者只是系统配置，不能代表当前员工授权范围。
  - 边界：navbar 渲染层只消费授权结果，不参与授权计算，不把隐藏菜单项当作权限控制。

- 使用 `homeUrl` 直链跳转，不恢复 `switch-application` POST 接口。
  - 选择原因：应用选择页已经收敛为服务端过滤后的直链进入流程，用户中心入口应保持同一安全模型。
  - 边界：前端不提交 `app_id`，不调用 `staffAuth->switchApplication()`，不新增 AJAX 或表单流程；目标应用进入后仍由 `StaffBaseController` 基于请求模块和员工授权重新校验。

- 在通用模块后台 navbar 中实现，不在各业务模块单独实现。
  - 选择原因：ICP、ISP 等后台页面共用 `views/layouts/module-admin.php` 和 `_navbar.php`，右上角用户中心属于通用布局职责；集中实现可以避免每个模块重复维护同一安全边界。
  - 边界：独立应用选择页 `modules/home/views/default/application.php` 不纳入后台布局，也不因为本版本改成用户中心菜单。

- 只在多于一个有效授权跳转目标时展示入口。
  - 选择原因：单应用、无应用或授权数据异常时展示切换入口没有有效操作价值，也容易让用户误以为存在更多权限。
  - 边界：有效目标必须至少有正整数 `app_id`、非空 `module` 和非空 `homeUrl`；缺 `homeUrl` 的授权应用不输出链接，也不兜底到 `/`、当前页或应用选择页。

- 当前应用项保持为普通授权链接。
  - 选择原因：现有用户中心下拉菜单没有复杂状态控件，直接跳转当前应用 `homeUrl` 行为简单且可预期；禁用当前项会要求额外识别当前应用状态并增加交互差异。
  - 边界：可在文案或样式上弱提示当前应用，但不能影响其他授权应用跳转，也不能绕过服务端校验。

## 6. 风险与注意事项

- `views/layouts/module-admin/_navbar.php` 目前有一套兼容 array、`ArrayAccess`、`BaseObject` 和对象属性的身份字段读取逻辑。新增应用读取时不要把数组字段强行转成字符串，也不要复用只读 scalar 的 helper；应单独处理数组型 `available_apps`。

- `StaffIdentity::normalizeApps()` 当前会保留空 `homeUrl`。navbar 必须在展示前再次过滤空 `homeUrl`，避免输出不可用链接或引入任意兜底跳转。

- 如果实现时选择调用 `staffAuth->getApps()` 作为 fallback，要注意该调用可能触发当前身份解析；应只在 `staffAuth` 组件存在时调用，并继续用 try/catch 保持 navbar 局部失败不影响页面主体渲染。

- 后台用户中心菜单已有“个人资料”“账号设置”“退出”项。新增应用分组时要控制分隔线条件，避免单应用用户看到空分组或连续分隔线；退出入口必须保持可用且位置清晰。

- 不要为了给当前应用打标而信任 URL、query 参数或前端状态。若需要判断当前应用，只能使用 `identity.current_app_id` 或 `staffAuth->getAppId()`，且该判断仅用于展示，不作为授权依据。

- 测试要覆盖“未授权应用不出现”的静态和运行时两层边界。静态检查防止旧 `switch-application`、POST/fetch 和全量配置列表回归；smoke 测试验证多应用身份渲染出来的链接只来自授权集合。

- 现有 `StaffAuthService::switchApplication()` 方法仍存在于服务层，但本版本设计不使用它。验收重点是没有路由、控制器、navbar 或前端脚本重新调用旧切换流程；是否另行清理服务层历史方法应作为单独版本处理。
