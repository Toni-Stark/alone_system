# Tasks - v1.5

## task-01 · 后台用户菜单渲染返回应用选择页入口
- 状态: done
- 依赖: 无
- 文件范围:
  - views/layouts/module-admin/_navbar.php
- 关键约束:
  - 不能新增控制器 action、URL rule、AJAX 请求、表单 POST 或 `switch-application` 流程。
  - 必须只使用当前登录身份的 `available_apps` 或 `Yii::$app->staffAuth->getApps()` 返回的服务端授权应用集合。
  - 必须过滤 `app_id <= 0` 或 `module` 为空的应用目标；navbar 不渲染单个应用 `homeUrl`。
- 任务目的: 实现 PRD/design 要求的右上角用户中心“切换应用”入口，并保持点击后返回现有应用选择页重新选择的模型。
- 实现入口: views/layouts/module-admin/_navbar.php:29, views/layouts/module-admin/_navbar.php:95
- 期望行为: 多于一个有效授权应用时，用户下拉菜单在个人资料/账号设置与退出之间展示单个“切换应用”菜单项，链接指向 `/home/default/application`；单应用或无有效应用时不展示入口或多余分隔线。
- 范围边界:
  - 必须: 兼容现有 identity 读取形态，包括数组、`ArrayAccess`、`BaseObject` 和对象属性，并为数组型 `available_apps` 使用独立读取逻辑。
  - 不能: 不能读取 `Yii::$app->params['applications']` 全量应用作为菜单来源，不能调用 `staffAuth->switchApplication()`，不能在 navbar 中渲染 ICP/ISP 等单应用直链。
  - 不做: 不改 `modules/home/controllers/DefaultController.php`、`common/services/auth/ApplicationAccessService.php`、`common/services/auth/StaffAuthService.php`、`common/components/StaffAuthComponent.php` 或 `config/web.php`。
- 验收标准:
  1. `php -l views/layouts/module-admin/_navbar.php` → 输出 `No syntax errors detected in views/layouts/module-admin/_navbar.php`
  2. `grep -n "切换应用" views/layouts/module-admin/_navbar.php` → 至少命中 1 行
  3. `grep -n "home/default/application" views/layouts/module-admin/_navbar.php` → 至少命中 1 行

## task-02 · 扩展登录静态检查覆盖后台 navbar
- 状态: pending
- 依赖: task-01
- 文件范围:
  - tests/auth/LoginStaticCheck.php
  - views/layouts/module-admin/_navbar.php
- 关键约束:
  - 不能只检查应用选择页，必须把后台通用 navbar 纳入静态检查目标。
  - 必须禁止 navbar 中出现 `switch-application`、`fetch(`、`<form`、POST 流程、`data-app-switch` 或 `staffAuth->switchApplication()`。
  - 必须断言 navbar 使用 `available_apps` 或 `getApps()` 判断展示，并渲染 `/home/default/application` 链接。
- 任务目的: 用静态检查防止用户中心应用切换入口回退到旧切换接口、前端提交或全量配置列表。
- 实现入口: tests/auth/LoginStaticCheck.php:10, tests/auth/LoginStaticCheck.php:69
- 期望行为: `LoginStaticCheck.php` 会读取 `views/layouts/module-admin/_navbar.php`，对旧切换接口、POST/fetch/form、旧数据 hook、服务端授权应用来源和应用选择页链接执行可机械验证的断言。
- 范围边界:
  - 必须: 保留现有登录页、应用选择页、控制器和配置静态规则，并在此基础上追加 navbar 专属规则。
  - 不能: 不能允许 `params['applications']` 成为 navbar 切换菜单来源，不能放宽现有 `switch-application` 禁止规则，不能要求 navbar 渲染单应用 `homeUrl`。
  - 不做: 不修改业务实现文件中除 `views/layouts/module-admin/_navbar.php` 外的任何文件。
- 验收标准:
  1. `php -l tests/auth/LoginStaticCheck.php` → 输出 `No syntax errors detected in tests/auth/LoginStaticCheck.php`
  2. `php tests/auth/LoginStaticCheck.php` → 输出 `Login static check passed.`
  3. `grep -n "views/layouts/module-admin/_navbar.php" tests/auth/LoginStaticCheck.php` → 至少命中 1 行

## task-03 · 增加后台 navbar 应用切换 smoke 覆盖
- 状态: pending
- 依赖: task-01
- 文件范围:
  - tests/auth/ApplicationAccessSmoke.php
  - views/layouts/module-admin/_navbar.php
- 关键约束:
  - 不能通过全量 `params['applications']` 构造菜单断言，测试数据必须模拟当前身份或组件已过滤后的授权应用集合。
  - 必须覆盖单应用、多应用和无效授权应用数据。
  - 必须断言用户中心不会因为 navbar 渲染而输出 ICP/ISP 单应用直链。
- 任务目的: 验证后台用户中心菜单在运行时只对多应用员工渲染返回应用选择页的入口。
- 实现入口: tests/auth/ApplicationAccessSmoke.php:19, tests/auth/ApplicationAccessSmoke.php:178
- 期望行为: smoke 测试可以在 Yii 测试应用中渲染模块后台 navbar；单应用身份不出现“切换应用”，多应用身份出现指向 `/home/default/application` 的“切换应用”入口，navbar 不输出 ICP/ISP 单应用直链。
- 范围边界:
  - 必须: 为测试用 `staffAuth` stub 补齐 navbar 所需的 identity 或 `getApps()` 数据，并复用现有断言 helper 风格。
  - 不能: 不能新增真实网络请求、数据库依赖或浏览器自动化依赖，不能通过硬编码单应用链接让断言通过。
  - 不做: 不测试 `modules/home/views/default/application.php` 的已有应用选择页行为之外的新交互，不新增用户中心专用 controller action。
- 验收标准:
  1. `php -l tests/auth/ApplicationAccessSmoke.php` → 输出 `No syntax errors detected in tests/auth/ApplicationAccessSmoke.php`
  2. `php tests/auth/ApplicationAccessSmoke.php` → 输出 `ApplicationAccess smoke passed.`
  3. `grep -n "切换应用" tests/auth/ApplicationAccessSmoke.php` → 至少命中 1 行

## task-04 · 更新 auth 检查脚本纳入 navbar 防回归规则
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - scripts/check-auth.sh
  - tests/auth/LoginStaticCheck.php
  - tests/auth/ApplicationAccessSmoke.php
  - views/layouts/module-admin/_navbar.php
- 关键约束:
  - 不能从必检文件中移除任何现有 auth 相关文件。
  - 必须把 `views/layouts/module-admin/_navbar.php` 加入 `required_files` 和 PHP 语法检查范围。
  - 必须增加 grep 规则，确保 navbar 不含旧切换接口、POST/fetch/form 流程、旧数据 hook，并基于 `available_apps` 或 `getApps()` 判断展示且跳转 `/home/default/application`。
- 任务目的: 让项目级 auth 检查脚本覆盖本版本新增的用户中心应用切换入口，防止后续回归。
- 实现入口: scripts/check-auth.sh:7, scripts/check-auth.sh:70, scripts/check-auth.sh:165
- 期望行为: 执行 `scripts/check-auth.sh` 时会校验后台 navbar 文件存在、语法正确、未恢复旧切换流程，且继续运行 `LoginStaticCheck.php` 和 `ApplicationAccessSmoke.php`。
- 范围边界:
  - 必须: 保持脚本 `set -euo pipefail` 和现有检查顺序可用，新增变量或规则名称要清晰指向 navbar。
  - 不能: 不能屏蔽已有 smoke 测试、不能把失败改成 warning、不能用宽泛目录 grep 误伤服务层历史 `switchApplication()` 方法。
  - 不做: 不新增第三方脚本依赖，不改 CI 配置，不清理服务层历史 `StaffAuthService::switchApplication()` 方法。
- 验收标准:
  1. `bash -n scripts/check-auth.sh` → 无输出且退出码为 0
  2. `bash scripts/check-auth.sh` → 输出 `Auth static checks and smoke tests passed.`
  3. `grep -n "views/layouts/module-admin/_navbar.php" scripts/check-auth.sh` → 至少命中 1 行
