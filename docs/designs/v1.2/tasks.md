# Tasks - v1.2

## task-01 · 隔离应用选择页控制器渲染
- 状态: pending
- 依赖: 无
- 文件范围:
  - modules/home/controllers/DefaultController.php
- 关键约束:
  - 不能修改 actionSwitchApplication() 的路由、请求方式、JSON 返回结构或二次权限校验。
  - 必须保留 currentStaffOrRedirect()、ApplicationAccessService::getAvailableApps()、单应用直接跳转和多应用选择的现有权限链路。
- 任务目的: 对应 PRD/design 中“应用选择页脱离后台布局，且不改变应用权限范围”的目标。
- 实现入口: modules/home/controllers/DefaultController.php:30 actionApplication()
- 期望行为: 访问 /home/default/application 时，控制器在多应用和无可用应用场景都使用独立页面输出；只有可访问应用数量大于 1 时展示选择页，等于 1 时仍直接跳转该应用首页，等于 0 时返回 403 语义的无权限/空状态页面且不进入后台壳布局。
- 范围边界:
  - 必须: 在 actionApplication() 渲染选择页或空状态前明确绕开 views/layouts/main.php。
  - 不能: 不能从 params['visibleApps'] 或前端传参拼装应用列表。
  - 不做: 不重构 ApplicationAccessService、StaffAuthService 或后台整体菜单体系。
- 验收标准:
  1. `grep -n "\\$this->layout = false" modules/home/controllers/DefaultController.php` → 至少输出 1 行且位于 actionApplication() 内。
  2. `grep -n "getAvailableApps" modules/home/controllers/DefaultController.php` → 至少输出 1 行，证明仍由授权服务提供应用列表。
  3. `grep -n "switchApplication" modules/home/controllers/DefaultController.php` → 仍能看到 actionSwitchApplication() 内调用 staffAuth->switchApplication()。

## task-02 · 重写独立应用选择视图
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/home/views/default/application.php
- 关键约束:
  - 不能调用 views/site/_app-card.php 或复用旧入口卡片样式。
  - 必须只消费控制器传入的 $available_apps，并继续携带 Yii CSRF 参数发起切换请求。
- 任务目的: 对应 PRD/design 中“移除后台菜单、顶部栏、面包屑和旧选择样式，聚焦可访问应用选择入口”的目标。
- 实现入口: modules/home/views/default/application.php:107
- 期望行为: application.php 输出完整独立 HTML 页面，包含 head、CSRF meta/body、居中选择内容、可访问应用按钮、失败提示和无应用空状态；点击应用按钮后 POST 到 /home/default/switch-application，成功时按 redirect_url 跳转，失败时恢复按钮可点击并展示简短错误。
- 范围边界:
  - 必须: 直接在当前视图内渲染应用按钮、页面内 CSS 和页面内 JS。
  - 不能: 不能读取菜单、面包屑、模块上下文、visibleApps 或渲染 AdminLTE wrapper 元素。
  - 不做: 不新增独立 layout、asset、CSS 文件或 JS 文件。
- 验收标准:
  1. `grep -n "_app-card.php\\|renderFile" modules/home/views/default/application.php` → 无输出。
  2. `grep -n "<!DOCTYPE html>\\|<html" modules/home/views/default/application.php` → 至少输出 1 行，证明视图输出完整页面骨架。
  3. `grep -n "switch-application\\|csrfParam\\|csrfToken" modules/home/views/default/application.php` → 能命中切换地址和 CSRF 提交相关代码。

## task-03 · 补充应用选择页静态检查
- 状态: pending
- 依赖: task-02
- 文件范围:
  - scripts/check-auth.sh
  - modules/home/controllers/DefaultController.php
  - modules/home/views/default/application.php
- 关键约束:
  - 不能删除现有 auth 静态检查、PHP lint 或 smoke test 调用。
  - 必须覆盖应用选择页不再调用旧卡片、控制器独立渲染、切换接口仍走 staffAuth->switchApplication() 三类约束。
- 任务目的: 对应 design 中“可修改 scripts/check-auth.sh 或新增轻量静态检查，验证本次独立选择页改动不回退”的目标。
- 实现入口: scripts/check-auth.sh:7 required_files
- 期望行为: 执行 scripts/check-auth.sh 时，除现有认证检查外，还能机械验证应用选择页不再调用 _app-card.php、actionApplication() 明确使用独立渲染方式、actionSwitchApplication() 仍调用 staffAuth->switchApplication()。
- 范围边界:
  - 必须: 将新增检查并入现有脚本或以现有脚本可调用的轻量检查形式落地。
  - 不能: 不能让检查依赖浏览器、数据库或外部网络。
  - 不做: 不新增覆盖整个后台布局的端到端测试。
- 验收标准:
  1. `grep -n "_app-card.php" scripts/check-auth.sh` → 至少输出 1 行，证明脚本包含旧卡片调用回归检查。
  2. `grep -n "layout = false\\|layout=false" scripts/check-auth.sh` → 至少输出 1 行，证明脚本包含独立布局回归检查。
  3. `bash scripts/check-auth.sh` → 输出 `Auth static checks and smoke tests passed.` 且退出码为 0。
