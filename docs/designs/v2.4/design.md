# v2.4 设计文档

## 1. 整体方案概述

本版本以当前 ICP 后台的 `InfosecDnsController`、`InfosecDnsQueryService`、`InfosecDnsExportService`、`InfosecDnsStatus` 和 `modules/icp/views/infosec-dns/index.php` 为改造边界，把 `/icp/infosec-dns/index` 从明细表重排为聚合工作台：后端继续只负责分页查询、商户上下文、筛选参数规范化和下拉选项供给，前端视图负责聚合单元格、安全链接渲染、当前页批量选择和批量打开；导出和批量状态沿用现有接口与服务。参考 `cms_v2` 的展示口径只作为样式和信息架构输入，不引入其模型、控制器、资源或数据库连接，从而保持当前项目的数据权限、RBAC、日志和导出闭环不变。

## 2. 涉及模块与改动范围

- 修改 `modules/icp/controllers/InfosecDnsController.php`
  - 将页面标题数据改为“漏覆盖发现”所需上下文。
  - 在 `actionIndex()` 中继续构建分页 `ActiveDataProvider`，额外传入筛选下拉选项，如运营商、省份、城市、批次号、商户/数据来源展示项。
  - 继续通过 `merchantContext()` 限制商户范围；非超级管理员忽略请求中的 `merchant_id`。
  - 保留 `actionExport()`、`actionBatchStatus()`、`actionAuditHelper()` 的路由和语义，不改变已有调用方。

- 修改 `common/services/infosec/InfosecDnsQueryService.php`
  - 保留 `buildBackendQuery()` 的分页查询入口、默认日期范围和已有字段过滤。
  - 补充筛选参数白名单与枚举校验：`status`、`filter_status`、`is_export` 必须落在 `InfosecDnsStatus` 对应 options 内；非法值忽略。
  - 增加筛选选项查询能力，基于当前商户和日期窗口聚合 `isp`、`province_name`、`city_name`、`batch_no`，城市选项在选定省份时按省份收敛。
  - 关键字继续命中 IP、域名、批次号、记录 ID 或外部 ID；实现时优先复用当前 `keyword` 逻辑，若扩展 ID 命中需保持标量和数字校验。

- 修改 `modules/icp/views/infosec-dns/index.php`
  - 将 `$this->title`、面包屑和列表标题调整为“漏覆盖发现”。
  - 筛选区把运营商、省份、城市、批次号改为下拉选择；商户/数据来源优先显示可选商户项，缺名称时展示商户 ID。
  - 表格改为 6 类聚合列：序号、运营商/数据来源/批次、IP/端口/地域、网址、导出状态/业务状态/处理状态、发现时间。
  - 新增局部渲染 helper：空值占位、状态 badge、域名拆分、安全 URL 构造、首个有效 URL 数据属性。
  - 每个域名链接使用 `Html::a()` 输出，文本 HTML 转义，`target="_blank"` 并加 `rel="noopener noreferrer"`。
  - 行 checkbox 保留 `data-role="row-check"`，并在行或 checkbox 上挂载首个有效网址，供批量打开使用。
  - 空数据、分页、本页数量、当前筛选总数继续保留。

- 修改 `web/js/icp/infosec-dns/index.js`
  - 保留当前页全选、逐行选择、批量处理状态和导出确认逻辑。
  - 新增 `data-role="batch-open"` 按钮处理：读取已选行的首个有效 URL，未选择时提示；无 URL 的行跳过；逐个 `window.open(url, '_blank', 'noopener')`。
  - 批量打开完成后在现有 notice 区域提示打开数量和跳过数量；浏览器拦截时给出允许弹窗的提示。
  - 增加省份变更后的城市选项联动逻辑，优先使用视图注入的省市映射，不额外请求接口。

- 修改 `web/css/icp/admin.css`
  - 调整 `.infosec-dns-*` 页面级样式以适配 6 列聚合表。
  - 为聚合单元格、域名链接列表、状态堆叠、端口标签和长文本增加宽度、换行与横向滚动约束。
  - 保持样式作用域在 `.infosec-dns-page` 或 `.infosec-dns-*`，不覆盖全局 Bootstrap/AdminLTE 类。

- 修改 `tests/infosec/InfosecDnsStaticCheck.php`
  - 更新静态检查对页面标题、6 类聚合列、域名链接安全属性、批量打开按钮、现有接口入口和禁止 `cms_v2` 运行时依赖的断言。
  - 保留对 `infosec_dns` 表、查询服务、导出服务、批量状态接口、RBAC 菜单和配置的既有检查。

- 可能修改 `tests/infosec/InfosecDnsPayloadSmoke.php`
  - 仅当域名拆分规则抽到服务层或 helper 后需要覆盖 `|`、逗号、换行等分隔符时补充轻量断言；若拆分只在视图局部 helper 内完成，则不强制改动。

- 新建或修改 `docs/designs/v2.4/tasks.md`
  - 由 plan worker 后续生成，本设计不直接创建。

- 删除
  - 不删除现有路由、服务、模板、JS、CSS、迁移或测试文件。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

本版本不新增路由；以下接口沿用当前 ICP 后台鉴权、RBAC、CSRF 和商户上下文约束。

### 漏覆盖发现页面

- 路径：`/icp/infosec-dns/index`
- 方法：`GET`
- 响应：HTML 页面
- 请求参数：
  - `merchant_id`：商户/数据来源。仅超级管理员可切换；普通员工传入也会被忽略。
  - `isp`：运营商，下拉选项值。
  - `province_name`：省份，下拉选项值。
  - `city_name`：城市，下拉选项值，受省份联动约束。
  - `status`：业务状态，必须是 `InfosecDnsStatus::statusOptions()` 内的值。
  - `filter_status`：处理状态，必须是 `InfosecDnsStatus::filterStatusOptions()` 内的值。
  - `batch_no`：批次号，下拉选项值。
  - `is_export`：导出状态，必须是 `InfosecDnsStatus::exportStatusOptions()` 内的值。
  - `date_begin` / `date_end`：发现时间范围；缺省时沿用查询服务默认后台日期窗口。
  - `keyword`：关键字，命中 IP、域名、批次号、记录 ID 或外部 ID。
  - `page` / `page_size`：分页参数，页大小继续限制在控制器允许范围内。
- 示例：

```http
GET /icp/infosec-dns/index?merchant_id=10001&isp=电信&province_name=广东&city_name=深圳&filter_status=-20&is_export=0&date_begin=2026-06-01&date_end=2026-06-03&keyword=example.com&page_size=20
```

### 导出当前筛选

- 路径：`/icp/infosec-dns/export`
- 方法：`GET` 或 `POST`，页面表单继续使用 `POST`
- 请求：同 `/icp/infosec-dns/index` 的筛选参数，需携带 CSRF。
- 成功响应：CSV 文件下载，文件名继续由 `InfosecDnsExportService` 生成。
- 失败响应：JSON。
- 失败示例：

```json
{"success":false,"code":"EXPORT_LIMIT_EXCEEDED","message":"导出数量超过上限，请缩小筛选范围。","data":{"exportLimit":5000}}
```

### 批量处理状态

- 路径：`/icp/infosec-dns/batch-status`
- 方法：`POST`
- 请求格式：`application/json`
- 请求示例：

```json
{"ids":[101,102,103],"filter_status":1,"_csrf":"<token>"}
```

- 成功响应示例：

```json
{"success":true,"code":"OK","message":"状态更新完成。","data":{"updated":3}}
```

- 错误码：
  - `PARAM_INVALID`：处理状态非法、ID 为空或参数格式不合法。
  - `PERMISSION_DENIED`：缺少有效登录态、商户上下文或越权访问。
  - `SERVER_ERROR`：服务端异常，需记录错误日志并向页面返回稳定提示。

### 批量打开

- 不调用服务端接口。
- 前端从当前页面已渲染的选中行读取首个有效 URL，逐条调用浏览器 `window.open()`。

## 5. 关键技术决策

- 使用当前项目 `infosec_dns` 和 `InfosecDnsQueryService`，不迁移 `cms_v2` 模型或城市服务：当前项目已经具备商户隔离、默认日期窗口、分页、导出和状态闭环，引入旧系统运行时依赖会破坏部署边界和权限边界。
- 筛选选项从当前商户可见数据聚合，不使用自由文本作为主操作方式：这样能贴近 `cms_v2` 操作口径，同时避免非法状态、非标量字段和越权商户 ID 进入查询。
- 域名拆分放在页面渲染层或轻量 helper，不落库、不新增字段：`domain_list` 已是来源字段，展示需要拆分为链接但导出、同步和接收服务仍应保留原始值。
- 链接构造采用“展示文本原样转义，href 安全规范化”的双轨策略：已有 `http://` 或 `https://` 协议的 URL 原样使用；无协议时补 `http://`；其他危险协议或空值不生成链接。
- 批量打开只使用当前页已选记录的第一条有效链接，不跨分页、不额外请求旧 `ops` 接口：该行为可完全在浏览器侧完成，也不会改变记录状态。
- 批量状态和导出不改服务契约：状态更新继续由 `InfosecDnsAuditHelperService` 执行，导出继续由 `InfosecDnsExportService` 控制数量上限、CSV 输出和已导出标记。
- 状态展示只使用 `InfosecDnsStatus` 映射：映射缺失时显示原始值或兜底文案，页面不能因为未知状态报错。
- 页面样式只作用于 `.infosec-dns-*`：本次是后台列表改版，不应影响 ICP 其他工具页、系统页或全局布局。

## 6. 风险与注意事项

- 筛选选项聚合必须带商户条件和日期窗口，否则超级管理员或大商户打开页面时可能产生大范围扫描；选项查询也要限制排序和返回量。
- 当前项目未确认存在可复用商户名称模型时，商户/数据来源展示先使用商户 ID；如后续接入商户名称，只能在当前项目内接入，不能引用 `cms_v2`。
- `domain_list` 可能包含 `|`、逗号、换行、空白或已经带协议的 URL；拆分后要去空、去重，并避免把 `javascript:` 等危险协议写入 href。
- 多窗口打开可能被浏览器拦截；JS 需要把打开数量和跳过数量反馈给用户，但不能把批量打开做成服务端状态变更。
- 表格聚合后单元格内容更长，必须保留 `.table-responsive` 横向滚动，并对域名、端口、批次等长文本设置换行，避免撑破后台布局。
- 导出按钮使用筛选表单提交，改筛选控件时要确保参数名不变，否则导出结果会和页面筛选不一致。
- 批量状态接口必须继续携带 CSRF，且只允许 `FILTER_HANDLED`、`FILTER_FAILED` 等当前项目允许的处理状态，不能接受任意状态值。
- 非超级管理员的 `merchant_id` 输入或下拉展示应为只读/固定值；服务端仍以 `merchantContext()` 为准，不能只依赖前端限制。
- 静态检查需要继续禁止 `cms_v2`、`cms_db` 和旧公共 JS 依赖，防止实现阶段把参考页面复制为运行依赖。
