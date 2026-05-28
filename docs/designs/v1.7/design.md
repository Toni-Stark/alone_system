# v1.7 设计文档：ICP 工具集合 IP 查询

## 1. 整体方案概述

本版本采用“ICP 模块内新增页面路由 + 页面专属前端脚本本地计算 + 复用统一 AdminLTE 后台布局”的方案：服务端只新增 `icp/tool/ip-query` 页面承载入口和视图渲染，不新增数据表、服务端查询接口或跨项目静态依赖；IP 范围解析、IPv4 数值化、命中和反向筛选全部在浏览器脚本中完成。旧 `cms_v2` 实现只作为交互和算法参考，页面结构改用当前 Yii2 模块、`StaffBaseController` 权限链路、`IcpAsset` / 视图注册脚本和 AdminLTE 3 / Bootstrap 4 组件体系，避免恢复旧 Bootstrap 3 布局和旧 `common_ops` 提示对象。

## 2. 涉及模块与改动范围

- 修改 `config/admin-menu.php`
  - 将 ICP 模块“工具集合”下的“IP 查询”菜单项从占位项改为真实路由入口。
  - 为该菜单项增加 `route => ['/icp/tool/ip-query']`，移除或关闭 `placeholder`，保留 `activeRoutes` 覆盖 `icp/tool/ip-query` 和 `icp/tool/ip-query/*`。
  - “备案查询”和“机构查询”继续保持占位，不恢复相关路由。

- 新建 `modules/icp/controllers/ToolController.php`
  - 控制器继承 `modules/icp/controllers/BaseController`，继续走 `StaffBaseController` 的登录态、应用访问和 RBAC action 权限校验。
  - 新增 `actionIpQuery()`，只负责渲染 `ip-query` 视图，不接收 POST 数据，不调用数据库、旧 `ToolsService`、外部 API 或 `cms_v2` 命名空间。
  - 不重写布局和鉴权逻辑，依赖基类在 `beforeAction()` 中注入当前 ICP 模块后台布局上下文。

- 新建 `modules/icp/views/tool/ip-query.php`
  - 设置 `$this->title = 'IP 查询'`，面包屑追加“工具集合”和“IP 查询”。
  - 使用 AdminLTE 3 `card`、Bootstrap 4 `row` / `col-*` / `form-group` / `form-control` / `btn` 组织页面，不使用旧 `box`、`col-xs-*`、行内宽度样式或旧页面结构。
  - 渲染三个 textarea：IP 段输入、待查 IP 输入、结果输出；结果框使用普通 textarea value 输出，避免把用户输入拼接为 HTML。
  - 渲染两个按钮，分别通过稳定的 `data-mode="in"` 和 `data-mode="out"` 标识“在 IP 段中”“非 IP 段中”。
  - 在视图内通过 `$this->registerJsFile('@web/js/icp/tools/ip-query.js', ['depends' => [\app\assets\IcpAsset::class]])` 注册页面脚本，使脚本只在该页面加载。

- 新建 `web/js/icp/tools/ip-query.js`
  - 使用立即执行函数包裹实现，避免泄漏全局变量；入口只在页面存在 `data-icp-ip-query` 根节点时初始化。
  - 绑定按钮点击事件时使用根节点范围查找，初始化前清理同命名空间事件或确保只绑定一次，避免重复初始化导致重复计算。
  - 实现 IPv4 校验和转换：仅接受四段十进制 IPv4，每段必须为 `0` 到 `255`；包含 `:` 的 IPv6 或疑似 IPv6 输入直接忽略。
  - 实现范围解析：逐行 trim，空行忽略；无 `-` 的行视为单点范围；包含 `-` 的行按首尾 IPv4 解析；起止反向时自动交换为小值到大值。
  - 实现待查 IP 解析：逐行 trim，空行和无效 IPv4 忽略；保留原始有效行文本用于结果输出，比较时使用数值化结果。
  - 点击“在 IP 段中”输出命中任一范围的待查 IP；点击“非 IP 段中”输出未命中任一范围的待查 IP；输出顺序保持待查输入顺序。
  - 对“未填写 IP 段”“未填写待查 IP 列表”“有效 IP 段为空”等场景在页面内显示轻量 Bootstrap `alert`，不依赖旧 `common_ops.msg`。

- 修改 `web/css/icp/admin.css`
  - 如实现时需要补充页面局部样式，新增以 `.icp-ip-query-*` 命名的轻量规则，用于 textarea 高度、按钮组间距、提示区域间距和窄屏换行表现。
  - 不引入新的配色体系，不覆盖全局 AdminLTE / Bootstrap 基础样式，不影响 ICP 其他页面。

- 新建 `tests/icp/IpQueryStaticCheck.php`
  - 静态检查控制器继承链、菜单路由、IP 查询菜单非占位、视图脚本注册路径和旧资源依赖禁用。
  - 检查视图不得引用 `cms_v2`、`GlobalUrlService::buildWwwStaticUrl()`、`StaticAssetsHelper`、`common_ops`、旧 `box` / `col-xs-*` 布局。
  - 检查脚本包含 IPv4 四段校验、`0..255` 范围判断、反向范围归一化、IPv6 跳过、textarea value 输出和单次事件绑定边界。

- 修改 `scripts/check-rbac.sh` 或新增独立 `scripts/check-icp.sh`
  - 将 `modules/icp/controllers/ToolController.php`、`modules/icp/views/tool/ip-query.php`、`web/js/icp/tools/ip-query.js`、`tests/icp/IpQueryStaticCheck.php` 纳入语法和静态检查。
  - 如果复用 `check-rbac.sh`，只追加 ICP 工具页相关检查，不改变已有 RBAC 菜单收敛断言的语义。

- 修改 `tests/rbac/ModuleMenuResolverSmoke.php`
  - 增加针对 `icp/tool/ip-query` 的菜单状态断言：访问该路由时“工具集合”展开，“IP 查询”高亮，且该菜单项不带 placeholder。
  - 保持 ICP 顶层菜单标签数量和顺序不变。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

不涉及，跳过。

## 5. 关键技术决策

- 使用 `ToolController::actionIpQuery()` 承载页面，而不是恢复旧 `ToolsController::actionIp()`。
  - 当前模块已有 `BaseController` 统一接入 `StaffBaseController`，新增单数 `ToolController` 与目标路由 `icp/tool/ip-query` 对齐，避免把旧项目的控制器命名、基类和接口职责带入当前项目。
  - 页面路由是 Yii2 常规 action 路由，不需要额外服务端 API；如默认 URL 解析可以访问 `/icp/tool/ip-query`，不修改 `config/web.php`。

- 页面脚本通过视图注册，而不是加入 `IcpAsset` 全局 js 列表。
  - IP 查询逻辑只服务单个工具页，加入全局 ICP asset 会让脚本在仪表盘、RBAC 和后续 ICP 页面上执行初始化判断，增加无意义耦合。
  - 视图注册仍依赖 `IcpAsset`，可以复用当前 AdminLTE / Bootstrap / jQuery 资产链路，同时保持页面级资源边界清晰。

- IPv4 比较使用无符号 32 位数值，而不是字符串比较或正则范围判断。
  - 字符串比较会在 `192.168.1.9` 和 `192.168.1.10` 等场景产生错误顺序；数值化后可以统一处理单点、正向范围和反向范围。
  - JavaScript number 可以安全表示 IPv4 的 `0` 到 `4294967295` 整数范围；实现时避免使用有符号位运算造成大于 `2147483647` 的地址变成负数。

- 无效输入采用“忽略无效行 + 页面提示关键错误”的策略。
  - 空行、IPv6、明显非法 IPv4 和非法范围不参与计算，避免错误归入命中或非命中结果。
  - 缺少 IP 段或待查 IP 这类阻断性输入错误直接提示并停止计算；局部无效行不阻断整批有效输入。

- 结果只写入 textarea value，不渲染 HTML 表格或状态列。
  - 用户后续动作是复制筛选结果，逐行纯文本最符合使用场景，也能天然规避把用户输入拼接为未转义 HTML 的风险。
  - 不额外输出序号、命中状态或错误说明，避免破坏可复制性。

- 不新增 npm、Composer 或第三方 IP 解析库。
  - 本版本只做 IPv4 本地对比，校验、数值化和范围命中逻辑足够小，新增依赖会扩大构建、部署和安全审查成本。
  - 后续如果需要 CIDR、IPv6 或数据库范围检索，应作为独立版本重新设计。

## 6. 风险与注意事项

- `StaffBaseController` 默认会检查 action 权限。新增 `icp/tool/ip-query` 后，需要确认当前 RBAC 初始化或测试账号权限包含该 action；设计上不通过 public route 或跳过权限来绕过后台访问控制。

- Yii2 action 命名需要与路由一致：`actionIpQuery()` 对应 `ip-query`，视图目录应使用 `modules/icp/views/tool/ip-query.php`，菜单 route 使用 `['/icp/tool/ip-query']`，避免出现 `tools/ip`、`ip`、`ipQuery` 等旧路由混用。

- IP 转数值实现不能用 `parseInt(parts[i], 10).toString(2)` 这类缺少严格校验的旧写法直接迁移。每段必须先校验是十进制整数且在 `0..255`，否则 `999.1.1.1`、`1.2.3`、`1.2.3.4abc` 等输入会被错误纳入比较。

- JavaScript 位运算默认使用有符号 32 位整数，实现时优先使用乘法累加：`(((a * 256) + b) * 256 + c) * 256 + d`。如使用 `>>> 0`，需要确保所有比较都按无符号值处理。

- 范围解析只支持一个 `-` 表示起止范围。包含多个 `-`、缺起点、缺终点或起止任一端无效的行应整体忽略，不能把部分片段误当作合法单点。

- 页面提示组件要局限在 IP 查询页面根节点内，不能依赖登录页或旧系统全局对象；提示内容使用 text 写入，不拼接用户输入。

- 宽屏布局建议采用 IP 段、待查 IP、操作按钮、结果输出的四列结构；中小屏通过 Bootstrap 栅格自然换行。textarea 高度应稳定，按钮区域不应因提示出现而造成布局大幅跳动。

- 菜单 activeRoutes 需要同时覆盖 `icp/tool/ip-query` 和可能的子路径通配，确保直接访问页面时“工具集合”展开并高亮“IP 查询”。菜单项移除 placeholder 后，侧边栏渲染会生成真实链接，测试要覆盖 disabled class 不再出现。

- 测试重点是防止旧项目依赖回流和算法边界回归。静态检查可以覆盖资源、布局、路由和脚本结构；核心算法如有条件应在 `IpQueryStaticCheck.php` 中通过读取脚本或抽出纯函数后增加命中、未命中、反向范围、IPv6 忽略、非法 IPv4 忽略的 smoke 用例。
