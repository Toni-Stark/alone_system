# Tasks - v1.7

## task-01 · 打通 IP 查询菜单入口
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/admin-menu.php
  - tests/rbac/ModuleMenuResolverSmoke.php
- 关键约束:
  - 不能恢复“备案查询”和“机构查询”的真实路由，这两个菜单仍保持占位。
  - 必须只把“工具集合”下的“IP 查询”从 placeholder 改为真实 route。
  - 不能改变 ICP 顶层菜单标签数量和顺序。
- 任务目的: 对应 PRD/design 中“工具集合 IP 查询入口”目标，让左侧菜单可点击并能正确高亮。
- 实现入口: config/admin-menu.php:117; tests/rbac/ModuleMenuResolverSmoke.php:97
- 期望行为: ICP 菜单“IP 查询”项拥有 `route => ['/icp/tool/ip-query']`，不再带 placeholder；访问 `icp/tool/ip-query` 时“工具集合”展开且“IP 查询”为当前项。
- 范围边界:
  - 必须: 保留 `activeRoutes` 对 `icp/tool/ip-query` 和 `icp/tool/ip-query/*` 的覆盖，并在 smoke 测试中断言当前菜单项非占位。
  - 不能: 修改“仪表盘”“信安漏覆盖”“系统管理”的路由、标签或排序。
  - 不做: 不新增工具集合中其他占位项的控制器或页面。
- 验收标准:
  1. `php tests/rbac/ModuleMenuResolverSmoke.php` → 输出 `ModuleMenuResolver smoke passed.`
  2. `php -r '$m=require "config/admin-menu.php"; $ip=$m["modules"]["icp"]["items"][2]["items"][1]; if (($ip["route"][0]??null)!=="/icp/tool/ip-query" || !empty($ip["placeholder"])) exit(1);'` → 退出码为 0

## task-02 · 新增 ICP 工具控制器路由
- 状态: pending
- 依赖: task-01
- 文件范围:
  - modules/icp/controllers/BaseController.php
  - modules/icp/controllers/ToolController.php (新建)
- 关键约束:
  - 不能继承旧项目 `cms_v2` 控制器或恢复 `ToolsController::actionIp()`。
  - 必须继承当前 `app\modules\icp\controllers\BaseController`，继续走 `StaffBaseController` 登录态和权限链路。
  - 不能在控制器中接收 POST、查询数据库、调用旧 `ToolsService`、外部 API 或静态资源 helper。
- 任务目的: 对应 PRD/design 中“新增当前项目内的 ICP 工具控制器承载页面”目标。
- 实现入口: modules/icp/controllers/BaseController.php:7; modules/icp/controllers/DefaultController.php:7
- 期望行为: 新增 `ToolController::actionIpQuery()`，Yii2 路由 `/icp/tool/ip-query` 可渲染 `modules/icp/views/tool/ip-query.php` 视图。
- 范围边界:
  - 必须: 控制器命名空间为 `app\modules\icp\controllers`，action 返回 `$this->render('ip-query')`。
  - 不能: 重写布局、跳过鉴权、配置 public route 或引入旧 `cms_v2` 命名空间。
  - 不做: 不实现服务端 IP 对比接口，不新增数据表或模型。
- 验收标准:
  1. `php -l modules/icp/controllers/ToolController.php` → 输出 `No syntax errors detected`
  2. `grep -n "function actionIpQuery" modules/icp/controllers/ToolController.php` → 至少 1 行匹配
  3. `grep -n -E "cms_v2|ToolsService|StaticAssetsHelper|GlobalUrlService" modules/icp/controllers/ToolController.php` → 无匹配

## task-03 · 新建 IP 查询页面视图
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/icp/views/default/index.php
  - modules/icp/views/tool/ip-query.php (新建)
  - assets/IcpAsset.php
  - web/js/icp/tools/ip-query.js (新建)
- 关键约束:
  - 不能使用旧 Bootstrap 3 `box`、`col-xs-*`、行内宽度样式或旧 `cms_v2` 页面结构。
  - 必须通过视图注册 `@web/js/icp/tools/ip-query.js`，依赖 `\app\assets\IcpAsset::class`。
  - 不能把用户输入拼接为 HTML 输出，结果区域必须是普通 textarea。
- 任务目的: 对应 PRD/design 中“IP 对比查找页面”和“当前项目资源接入”目标。
- 实现入口: modules/icp/views/default/index.php:17; assets/IcpAsset.php:7
- 期望行为: 页面标题和面包屑为“工具集合 / IP 查询”，页面根节点带 `data-icp-ip-query`，三个 textarea 分别承载 IP 段、待查 IP、结果输出，两个按钮用 `data-mode="in"` 和 `data-mode="out"` 标识筛选模式。
- 范围边界:
  - 必须: 使用 AdminLTE 3 `card` 和 Bootstrap 4 `row`、`col-*`、`form-group`、`form-control`、`btn` 组织页面。
  - 不能: 在视图中引用 `common_ops`、`GlobalUrlService::buildWwwStaticUrl()`、`StaticAssetsHelper` 或 `cms_v2` 静态地址。
  - 不做: 不把 IP 对比逻辑写入 PHP 视图，不把页面脚本加入 `IcpAsset` 全局 js 列表。
- 验收标准:
  1. `test -f modules/icp/views/tool/ip-query.php && grep -n "data-icp-ip-query" modules/icp/views/tool/ip-query.php` → 至少 1 行匹配
  2. `grep -n "registerJsFile('@web/js/icp/tools/ip-query.js'" modules/icp/views/tool/ip-query.php` → 至少 1 行匹配
  3. `grep -n -E "cms_v2|common_ops|GlobalUrlService|StaticAssetsHelper|\\bbox\\b|col-xs-" modules/icp/views/tool/ip-query.php` → 无匹配

## task-04 · 实现浏览器端 IPv4 对比脚本
- 状态: pending
- 依赖: task-03
- 文件范围:
  - web/js/icp/tools/ip-query.js (新建)
- 关键约束:
  - 不能新增 npm、Composer 或第三方 IP 解析库。
  - 必须使用立即执行函数包裹，只在存在 `data-icp-ip-query` 根节点时初始化。
  - 不能使用有符号 32 位位运算导致大于 `2147483647` 的 IPv4 比较出错。
- 任务目的: 对应 PRD/design 中“IP 段命中和反向筛选全部在浏览器脚本中完成”目标。
- 实现入口: 新建
- 期望行为: 脚本解析 IPv4 单点和 `start-end` 范围，四段均严格校验为 `0..255` 十进制整数；反向范围自动归一化；IPv6、空行和非法 IPv4 忽略；点击“在 IP 段中”输出命中任一范围的待查 IP，点击“非 IP 段中”输出未命中任一范围的待查 IP，顺序保持待查输入顺序。
- 范围边界:
  - 必须: 在页面根节点范围内查找 textarea、按钮和 alert 容器，绑定事件前使用命名空间解绑或等价单次绑定保护。
  - 不能: 依赖旧 `common_ops.msg`、向服务端提交输入、把用户输入写入 HTML。
  - 不做: 不支持 CIDR、IPv6、数据库范围查询或外部 API 查询。
- 验收标准:
  1. `node --check web/js/icp/tools/ip-query.js` → 退出码为 0
  2. `grep -n -E "0.*255|255.*0|data-mode|data-icp-ip-query" web/js/icp/tools/ip-query.js` → 至少 1 行匹配
  3. `grep -n -E "common_ops|cms_v2|fetch\\(|ajax\\(|innerHTML" web/js/icp/tools/ip-query.js` → 无匹配

## task-05 · 补充 IP 查询局部样式
- 状态: pending
- 依赖: task-03, task-04
- 文件范围:
  - web/css/icp/admin.css
  - modules/icp/views/tool/ip-query.php
- 关键约束:
  - 不能引入新的配色体系或覆盖全局 AdminLTE / Bootstrap 基础样式。
  - 必须使用 `.icp-ip-query-*` 命名前缀限制样式作用域。
  - 不能影响 ICP 其他页面的卡片、表单、按钮或侧边栏样式。
- 任务目的: 对应 design 中“textarea 高度、按钮组间距、提示区域间距和窄屏换行表现”目标。
- 实现入口: web/css/icp/admin.css:1; modules/icp/views/tool/ip-query.php:1
- 期望行为: IP 查询页的输入、按钮和提示区域在宽屏便于并排对比，在窄屏自然换行；textarea 高度稳定，提示出现不造成大幅布局跳动。
- 范围边界:
  - 必须: 只追加轻量 `.icp-ip-query-*` CSS，并在视图中使用这些类名。
  - 不能: 修改 `assets/IcpAsset.php` 以外的全局 asset 行为，不能新增外部 CSS 依赖。
  - 不做: 不重设全站主题色、字号系统或 AdminLTE card 默认视觉。
- 验收标准:
  1. `grep -n ".icp-ip-query-" web/css/icp/admin.css` → 至少 1 行匹配
  2. `grep -n ".icp-ip-query-" modules/icp/views/tool/ip-query.php` → 至少 1 行匹配
  3. `grep -n -E "body\\s|\\.card\\s|\\.btn\\s|linear-gradient|background:[[:space:]]*#"` web/css/icp/admin.css` → 无新增的 IP 查询全局覆盖匹配

## task-06 · 增加 ICP 工具页静态检查
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05
- 文件范围:
  - tests/icp/IpQueryStaticCheck.php (新建)
  - scripts/check-rbac.sh
- 关键约束:
  - 不能改变已有 RBAC 菜单收敛断言的语义。
  - 必须把控制器、视图、脚本和新静态检查纳入语法或静态检查。
  - 不能让旧 `cms_v2`、`common_ops`、旧布局类或旧静态资源 helper 回流。
- 任务目的: 对应 design 中“静态检查控制器继承链、菜单路由、视图脚本注册路径和脚本算法边界”目标。
- 实现入口: scripts/check-rbac.sh:7; tests/rbac/ModuleMenuResolverSmoke.php:97
- 期望行为: 新增 `tests/icp/IpQueryStaticCheck.php` 读取相关文件并断言控制器继承、菜单非占位、视图资源注册、旧依赖禁用、IPv4 校验、反向范围归一化、IPv6 跳过、textarea value 输出和单次事件绑定边界；`scripts/check-rbac.sh` 会执行该检查并包含新增 ICP 文件的 PHP 语法校验。
- 范围边界:
  - 必须: 静态检查失败时向 STDERR 输出可定位的失败原因。
  - 不能: 在检查脚本中启动浏览器、访问外部网络、依赖数据库或要求人工输入。
  - 不做: 不为备案查询、机构查询或信安漏覆盖补测试。
- 验收标准:
  1. `php tests/icp/IpQueryStaticCheck.php` → 输出 `ICP IP query static checks passed.`
  2. `bash scripts/check-rbac.sh` → 输出 `RBAC static checks passed.`
  3. `grep -n "tests/icp/IpQueryStaticCheck.php" scripts/check-rbac.sh` → 至少 1 行匹配
