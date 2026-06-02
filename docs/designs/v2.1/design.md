# v2.1 设计文档：后台统一样式治理

## 1. 整体方案概述

本版本以当前 Yii2 + `module-admin` 布局为边界，在不改变路由、控制器、表单字段、Ajax 请求和权限链路的前提下，将已实现后台页面统一整理为 AdminLTE 3.2.0 + Bootstrap v4 的业务操作页形态：通用后台视觉能力沉淀到 `web/css/module-admin.css`，ICP 专属工具和漏覆盖样式沉淀到 `web/css/icp/admin.css`，各视图只调整 HTML 结构、Bootstrap 类名、Font Awesome 图标和少量语义化业务类名。实现思路是先抽出可复用的筛选工具栏、列表表格、状态标签、空状态、操作按钮、树形列表、工具双栏和应用入口样式，再按 RBAC、ICP 工具、信安漏覆盖和辅助页逐页替换零散样式；旧 `cms_v2` 只作为密度和信息组织参考，不引入 AdminLTE 2 / Bootstrap 3 资源，也不复制旧 `box`、`label`、`pull-right` 等写法。

## 2. 涉及模块与改动范围

- 修改 `web/css/module-admin.css`
  - 新增后台通用页面组件样式：页面卡片间距、卡片头操作区、筛选工具栏、表格容器、长文本单元格、状态 badge、空状态、分页区、批量操作条、应用入口卡片、树形列表、授权双栏布局。
  - 统一桌面端横向排列和窄屏换行规则，保证筛选区、按钮区和分页不溢出。
  - 保留现有 `body.module-admin`、侧边栏、导航、面包屑和内容区样式，不调整后台整体布局结构。

- 修改 `web/css/icp/admin.css`
  - 复用通用后台规范，并补充 ICP 工具页和信安漏覆盖专属样式。
  - 调整 IP 查询、备案查询的文本域高度、结果区最小高度、告警槽位、按钮组和移动端纵向排列。
  - 调整信安漏覆盖筛选网格、批量操作、表格最小宽度、域名/端口/批次号长文本换行、空状态和分页区样式。
  - 不覆盖 AdminLTE / Bootstrap 全局类，只通过 `.icp-*`、`.infosec-dns-*` 等页面级类约束影响范围。

- 修改 `modules/home/views/rbac/staff/index.php`
  - 将当前 `form-inline` 筛选表单整理为统一筛选工具栏结构，输入框、部门、状态、筛选和重置按钮使用稳定栅格/弹性布局。
  - 表格保留现有字段、状态 POST 表单和 JS 绑定，增加业务类名用于长岗位名、部门名、手机号等字段换行。
  - 员工状态和微信绑定状态继续使用 Bootstrap v4 `badge`，操作按钮统一为主操作、次操作和状态变更操作样式。
  - 空数据行改为统一空状态容器，但不改变无数据判断逻辑。

- 修改 `modules/home/views/rbac/action/index.php`
  - 将权限筛选区改为统一筛选工具栏，保留 `level1_name`、`level2_name`、`title` 参数名和 GET 提交。
  - 表格 URL 列增加长 URL 换行/代码样式约束，操作列固定宽度并允许窄屏横向滚动。
  - 保留复制、编辑、停用/恢复的现有链接和 POST 表单，不改变状态变更方式。

- 修改 `modules/home/views/rbac/role/index.php`
  - 保留岗位树数据和递归渲染方式，替换树节点容器、统计说明、状态标签和行内操作按钮的视觉类名。
  - 深层级缩进改为受控样式，窄屏下节点内容和按钮自动换行，避免树形结构横向失控。
  - 停用/恢复继续通过现有 POST 表单提交。

- 修改 `modules/home/views/rbac/department/index.php`
  - 统一部门树卡片头、统计说明、空状态和按钮视觉。
  - 保留当前 `_tree.php` 递归结构、停用/恢复规则说明和 POST 状态提交。

- 修改 `modules/home/views/rbac/_tree.php`
  - 为部门树节点增加统一业务类名，控制缩进、节点头、状态 badge、操作按钮组和窄屏换行。
  - 保留原有节点字段、链接生成和状态表单。

- 修改 `modules/home/views/rbac/_status.php`
  - 统一 RBAC 状态 badge 的颜色语义：有效/启用使用 `badge-success`，停用/禁用使用 `badge-secondary`，未知状态使用 `badge-light` 或受控兜底。
  - 不改变状态值和状态文案来源。

- 修改 `modules/home/views/rbac/auth/index.php`
  - 保留左侧部门/岗位选择、员工影响范围和右侧权限树的双栏结构，增加统一授权页布局类名。
  - 保存授权按钮、提示信息、已选数量、列表空状态和权限树容器使用通用后台组件样式。
  - 保留 `role_id`、`action_ids` 字段名、加载 URL、保存 URL 和现有 `web/js/rbac/auth.js` 交互。

- 修改 `modules/home/views/rbac/staff/form.php`
  - 统一新增/编辑员工表单的卡片、表单行、底部按钮和提示信息样式。
  - 保留字段名、提交方法、验证提示和控制器行为。

- 修改 `modules/home/views/rbac/action/form.php`
  - 统一权限新增/编辑/复制表单样式，URL 多行输入或展示区域保持可读。
  - 不改变权限 URL 字段、菜单层级字段、权重字段和提交方式。

- 修改 `modules/home/views/rbac/role/form.php`
  - 统一岗位表单布局、状态选择、父级/部门选择和按钮区样式。
  - 不改变岗位层级、部门归属和状态字段。

- 修改 `modules/home/views/rbac/department/form.php`
  - 统一部门表单布局、父级选择、状态选择和按钮区样式。
  - 不改变部门层级和状态字段。

- 修改 `modules/icp/views/default/index.php`
  - 将 ICP 工具集合入口整理为后台业务入口卡片，明确可用/不可用状态和进入按钮优先级。
  - 保留已有工具 URL、不可用工具禁用展示和文案边界，不新增工具路由。

- 修改 `modules/icp/views/tool/ip-query.php`
  - 保留 IP 段、待查 IP、结果输出和筛选命中/未命中按钮的现有 DOM `data-role` 标记。
  - 优化卡片头、输入区、告警区、按钮区和结果区样式，使加载/空状态切换时布局稳定。
  - 不改变 `web/js/icp/tools/ip-query.js` 的解析逻辑和前端筛选算法。

- 修改 `modules/icp/views/tool/icp-query.php`
  - 保留域名输入、查询按钮、CSRF、查询 URL、加载态、结果表格和错误摘要字段。
  - 优化桌面端左右双栏和移动端上下排列，结果表格保持 `table-responsive`，域名、备案号和错误摘要允许换行。
  - 不改变 `icp-query-search` 请求格式和 `web/js/icp/tools/icp-query.js` 的 Ajax 处理。

- 修改 `modules/icp/views/infosec-dns/index.php`
  - 在现有 v2.0 列表基础上统一筛选卡片、列表卡片、导出当前筛选按钮、批量操作、状态 badge、空状态和分页区视觉。
  - 保留全部筛选字段、表格字段、批量状态控件、CSRF 数据属性、导出 URL、批量处理 URL 和 LinkPager。
  - 强化长域名、端口、批次号和省市字段的换行/最小宽度约束，表格继续允许横向滚动。

- 修改 `modules/home/views/default/index.php`
  - 将后台首页/应用入口卡片改为统一后台入口样式，清理“基础路由占位”类历史说明。
  - 保留 ICP、ISP 入口 URL 和当前应用访问权限链路。

- 修改 `modules/home/views/default/application.php`
  - 将独立内联样式迁移到 `module-admin.css` 的应用选择样式，页面仍可独立渲染当前可访问应用列表。
  - 保留已授权应用过滤结果、进入应用链接和无应用空状态。

- 修改 `modules/home/views/default/forbidden.php`
  - 统一禁止访问页的提示区、按钮和内容宽度。
  - 不改变访问控制判断和返回状态。

- 修改 `modules/home/views/default/error.php`
  - 统一错误页标题、提示区、详情展示和返回按钮样式。
  - 保留当前错误消息编码和异常信息展示边界。

- 修改 `modules/home/views/user/profile.php`
  - 统一个人资料页卡片、字段展示、状态标签和按钮样式。
  - 不改变登录账号信息、微信绑定状态和已有链接。

- 修改 `views/site/error.php`
  - 对已接入后台布局的错误展示做一致化样式约束；若该页仍由站点通用布局使用，只做最小范围调整。

- 修改 `web/js/rbac/staff.js`
  - 仅在需要时同步按钮确认文案或选择器，适配新增业务类名。
  - 不改变状态提交方式，不新增 GET 状态变更。

- 修改 `web/js/rbac/action.js`
  - 仅在需要时同步权限状态按钮选择器或确认文案。
  - 不改变复制、停用、恢复等业务行为。

- 修改 `web/js/rbac/auth.js`
  - 仅在需要时适配授权页提示、已选数量或按钮禁用态的类名变化。
  - 不改变部门/岗位加载、权限树加载和保存请求字段。

- 修改 `web/js/icp/infosec-dns/index.js`
  - 仅在需要时适配批量操作提示容器、导出按钮或全选控件的样式类名。
  - 不改变批量处理只作用于当前页勾选记录的行为。

- 不修改 `assets/AdminLteAsset.php`、`assets/ModuleAdminAsset.php`、`assets/IcpAsset.php`
  - 现有 AssetBundle 已按 `AdminLteAsset -> ModuleAdminAsset -> IcpAsset` 加载 CSS，本版本只复用该资源链路。

- 不修改 `/data/adolph/project/cms_v2/*`
  - 旧项目只作为视觉密度参考，不作为运行时依赖和静态资源来源。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 AdminLTE 3 / Bootstrap v4 组件语义，而不是复制 `cms_v2` 的 AdminLTE 2 / Bootstrap 3 页面结构。
  - 当前项目的后台布局、AssetBundle、按钮、表单和表格体系已经基于 AdminLTE 3.2.0 和 Bootstrap v4；直接复制旧 `box`、`label`、`pull-right`、Bootstrap 3 `form-inline` 会造成样式冲突和长期维护成本。
  - 等价视觉目标通过 `card`、`badge`、`btn`、`form-control`、`table-responsive`、`pagination` 和受控业务类名实现。

- 通用后台样式放在 `module-admin.css`，ICP 页面差异放在 `icp/admin.css`。
  - RBAC、后台首页、应用入口和辅助页共享筛选、列表、空状态、树形和按钮规范，应由通用 CSS 承载。
  - ICP 工具、备案查询和信安漏覆盖包含专属文本域、结果区、批量操作和长业务字段，放在 ICP CSS 中可以避免影响其他模块。

- 视图只调整结构和类名，不改变控制器、服务和请求字段。
  - 员工、权限、岗位、部门、授权、备案查询和漏覆盖页面已有业务逻辑完整；本版本目标是视觉统一，任何路由、参数名、POST/Ajax 方式或 RBAC 变动都属于越界。
  - 状态变更、授权保存、批量处理继续沿用 POST 或 Ajax，并保留 CSRF 和现有 JS 数据属性。

- 筛选区采用响应式工具栏/网格，而不是继续使用松散行内表单。
  - Bootstrap v4 的 `form-inline` 在复杂筛选项和窄屏下容易挤压按钮，信安漏覆盖等页面字段较多，统一使用可换行的 flex/grid 容器更稳定。
  - 表单控件保留原 `name` 和提交方法，只改变容器与视觉排列。

- 列表页表格保留横向滚动，长文本通过 CSS 换行或最大宽度控制。
  - RBAC 权限 URL、岗位名、部门名、域名、端口、批次号等字段无法可靠截断为固定长度；本版本优先保证操作列可见性和内容可读性。
  - 对字段多的表格设置最小宽度并放入 `table-responsive`，窄屏允许横向滚动，筛选区和主操作不应跟随表格溢出。

- 状态标签统一使用 Bootstrap v4 `badge`，不新增独立状态组件。
  - 有效/正常/已处理等正向状态使用绿色语义，停用/未绑定/未导出等中性状态使用灰色，失败/异常使用红色，待处理/警告使用黄色或信息色。
  - 状态文案和值仍来自现有模型、服务或视图变量，不在 CSS 中编码业务状态。

- Font Awesome 只作为按钮辅助图标，不替代中文按钮语义。
  - 新增、筛选、重置、导出、保存、批量应用等操作可加图标提升扫描效率，但按钮必须保留中文文本，避免后台操作语义不清。
  - 图标类使用当前 AdminLTE 资源已包含的 Font Awesome，不新增外部图标库。

- 应用入口和辅助页统一为后台业务页，不做营销式独立落地页。
  - 当前用户是后台运营/管理员，页面需要高密度、稳定、可扫描，而不是大幅 hero 或独立视觉体系。
  - `application.php` 当前有大量内联样式，本版本将其迁移为可维护的后台入口样式，同时保留独立页面渲染能力。

## 6. 风险与注意事项

- 不能因样式调整破坏现有提交链路。
  - RBAC 状态变更必须继续使用 POST 表单；岗位授权、备案查询、漏覆盖批量处理必须保留原 Ajax URL、CSRF 参数和字段名。
  - 按钮从链接视觉改成按钮视觉时，需要确认 `href`、`method`、`data-*` 属性没有丢失。

- Asset 加载顺序必须保持稳定。
  - `IcpAsset` 依赖 `ModuleAdminAsset`，`ModuleAdminAsset` 依赖 `AdminLteAsset`；新增样式应利用这个顺序覆盖局部呈现，不应改 AssetBundle 依赖或重复加载 AdminLTE / Bootstrap。
  - 不允许引入 CDN、旧 AdminLTE 2、Bootstrap 3 或 `cms_v2` 静态资源。

- 样式类名需要避免污染 Bootstrap 和 AdminLTE 全局行为。
  - 新增选择器应尽量以 `body.module-admin`、`.admin-*`、`.rbac-*`、`.icp-*`、`.infosec-dns-*` 等作用域开头。
  - 避免直接重写 `.table`、`.card`、`.btn` 等全局类，除非限定在后台页面作用域内。

- 内联样式迁移要谨慎。
  - `application.php` 当前是独立完整页面，迁移样式时需要确认页面仍调用 `beginPage()`、`head()`、`beginBody()`，且 CSS 可被正确注册或保留必要的极小内联兜底。
  - 其他视图中的表格列宽内联样式可以替换为类名，但不能让关键列宽完全失控。

- 窄屏和长文本是主要视觉风险。
  - 权限 URL、域名、端口列表、批次号、岗位/部门长名称必须使用 `overflow-wrap:anywhere`、受控 `max-width` 或横向滚动。
  - 筛选按钮、导出按钮、批量操作按钮在移动端应纵向排列或完整换行，不能相互重叠。

- 空状态和分页不能因为无数据被移除。
  - 员工、权限、岗位、部门、工具结果和漏覆盖列表在无数据时仍要保持卡片、表格或结果区结构稳定。
  - 漏覆盖总数为 0 或当前页为空时，分页区和本页统计仍应按现有数据提供者逻辑渲染。

- 信安漏覆盖页面已经有 v2.0 实现基础。
  - v2.1 只做视觉统一和响应式增强，不应重写 `InfosecDnsController`、查询服务、导出服务或状态枚举。
  - 导出按钮文案和位置需要强调“当前筛选”，但请求仍按当前筛选条件提交，不隐式导出当前页或所有未筛选数据。

- ICP 工具页的 JS 依赖 DOM `data-role` 标记。
  - `data-role="ranges"`、`targets`、`result`、`submit`、`loading`、`result-wrap`、CSRF 数据属性等不能被改名或删除。
  - 文本域高度和结果区最小高度应通过 CSS 控制，不通过 JS 动态改布局。

- 验收需要覆盖真实后台页面组合。
  - 至少检查 RBAC 员工列表、权限列表、岗位授权、岗位/部门树、ICP 工具集合、IP 查询、备案查询和信安漏覆盖清单。
  - 每个页面都需要检查桌面端和窄屏下筛选区换行、按钮可点击性、表格横向滚动、状态标签颜色、空状态、分页或结果区位置。
