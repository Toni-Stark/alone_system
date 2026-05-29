# v1.8 设计文档

## 1. 整体方案概述

在现有 ICP 模块的工具集合内新增备案查询页面和同模块 JSON 查询接口，继续继承 `modules/icp/controllers/BaseController.php` 以复用当前后台布局、登录态、应用访问控制和 RBAC 校验。页面采用 `ToolController` + `modules/icp/views/tool/*` + `web/js/icp/tools/*` 的既有组织方式，前端只负责按行收集域名、展示行数、提交 Ajax 请求和安全渲染表格；后端新增当前项目自己的 WCC/OpenAPI 服务封装，读取 `Yii::$app->params` 中的环境变量配置，逐条规范化域名并调用 `/beian/status`，将每个域名的备案号或错误摘要按输入顺序返回。这样可以最大限度沿用当前 Yii2、AdminLTE 3、Bootstrap 4 和权限体系，同时避免复制 `cms_v2` 的控制器、Bootstrap 3 视图、旧静态资源和旧全局 JS 依赖。

## 2. 涉及模块与改动范围

- 修改 `config/admin-menu.php`
  - 将 ICP / 工具集合 / 备案查询从 `placeholder` 改为真实路由 `['/icp/tool/icp-query']`。
  - `activeRoutes` 覆盖 `icp/tool/icp-query`、`icp/tool/icp-query/*` 以及查询接口路由，保证菜单展开和当前项高亮。
  - 不改动 IP 查询和机构查询的既有配置。

- 修改 `config/params.php`
  - 新增 `wccOpenApi` 或等价配置段，从环境变量读取 `baseUrl`、`appId`、`appKey`、`timeout`。
  - 环境变量建议命名为 `ICP_PLATFORM_WCC_API_BASE_URL`、`ICP_PLATFORM_WCC_API_APP_ID`、`ICP_PLATFORM_WCC_API_APP_KEY`、`ICP_PLATFORM_WCC_API_TIMEOUT`。
  - 默认值为空或安全超时值，不写入真实地址和密钥。

- 修改 `modules/icp/controllers/ToolController.php`
  - 新增 `actionIcpQuery()`，只负责渲染备案查询页面。
  - 新增 `actionIcpQuerySearch()` 或等价 JSON action，接收批量域名输入，调用服务层并返回统一 JSON。
  - 控制器不直接拼签名、不直接暴露第三方响应，不绕过 `BaseController`。

- 新建 `modules/icp/views/tool/icp-query.php`
  - 使用当前模块布局下的 Bootstrap 4 / AdminLTE 3 卡片、表单、提示和响应式表格。
  - 注册页面脚本 `@web/js/icp/tools/icp-query.js`，依赖 `IcpAsset::class`。
  - 用 `Html::encode()`、`Html::textarea()`、`Url::to()` 等 Yii helper 输出文案、输入框、接口地址和 CSRF 相关数据。

- 新建 `web/js/icp/tools/icp-query.js`
  - 使用页面根节点 `data-icp-icp-query` 做作用域隔离，并加单次初始化保护。
  - 实时统计非空域名行数，空输入在前端直接提示。
  - 通过 `fetch` 或 jQuery Ajax 提交 JSON/表单请求，携带 Yii CSRF token。
  - 查询中禁用按钮并展示加载态，返回后用 `textContent` / DOM API 渲染表格，避免 `innerHTML` 拼接用户输入或外部返回值。

- 新建 `common/services/wcc/OpenApiClient.php` 或 `common/services/icp/WccOpenApiClient.php`
  - 封装配置读取、必要配置校验、action 到路径映射、签名参数构造、HTTP POST、JSON 解析和错误摘要。
  - 先只开放 `queryBeianStatus(string $domain)` 或通用 `request(string $action, array $params)` 的受控能力。
  - action 映射包含 `query_beian_no => /beian/status`，为后续工具扩展保留清晰入口。

- 新建 `common/services/icp/IcpBeianQueryService.php`
  - 负责批量输入拆分、去空行、域名规范化、`.gov.cn` 特例处理、逐条调用 WCC 客户端、按输入顺序汇总结果。
  - 返回稳定结构，不向控制器或前端抛出未处理的第三方接口异常。

- 视实现需要新建 `common/helpers/DomainHelper.php` 或将私有规范化逻辑保留在 `IcpBeianQueryService`
  - 若当前项目没有主域名提取工具，使用轻量内部实现处理普通域名、IP 和 `.gov.cn` 特例。
  - 不引入 Composer / npm 第三方域名解析库。

- 新建 `tests/icp/IcpQueryStaticCheck.php`
  - 覆盖菜单真实路由、控制器继承和 action、视图脚本注册、页面根节点、CSRF/Ajax 边界、安全 DOM 渲染、未引用 `cms_v2` / `common_ops` / Bootstrap 3 `box` / `col-xs-*`。

- 新建 `tests/icp/IcpBeianQueryServiceSmoke.php` 或等价 smoke 检查
  - 覆盖空输入、配置缺失短路、域名规范化、`.gov.cn` 特例、单域名失败不影响整批返回、结果顺序稳定。
  - 使用假客户端或可注入回调，避免真实请求第三方接口。

- 不修改 `/data/adolph/project/cms_v2/*`
  - 旧项目仅作为行为参考，不作为运行时依赖。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

### 页面路由

- 路径：`GET /icp/tool/icp-query`
- 处理：`app\modules\icp\controllers\ToolController::actionIcpQuery()`
- 响应：渲染 `modules/icp/views/tool/icp-query.php`
- 鉴权：继承 `BaseController` / `StaffBaseController`，要求后台登录、当前应用访问权限和 RBAC action 权限。
- 失败行为：未登录跳转登录页；无权限跳转 forbidden 页；Ajax/JSON 请求由基类返回统一 JSON 错误。

### 查询接口

- 路径：`POST /icp/tool/icp-query-search`
- 处理：`app\modules\icp\controllers\ToolController::actionIcpQuerySearch()`
- 请求类型：`application/json` 或普通表单均可，优先支持页面脚本提交的 JSON。
- 鉴权：继承 `BaseController` / `StaffBaseController`，同页面路由；需要通过 Yii CSRF 校验。

请求格式：

```json
{
  "domains": "example.com\nwww.gov.cn\n192.0.2.1"
}
```

后端也可兼容数组形式，便于后续复用：

```json
{
  "domains": ["example.com", "www.gov.cn", "192.0.2.1"]
}
```

成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "查询完成",
  "data": {
    "items": [
      {
        "input": "www.example.com",
        "domain": "example.com",
        "beianNo": "京ICP备00000000号-1",
        "error": ""
      },
      {
        "input": "x.y.gov.cn",
        "domain": "x.y.gov.cn",
        "beianNo": "",
        "error": "未查询到备案号"
      }
    ]
  }
}
```

失败响应示例：

```json
{
  "success": false,
  "code": "EMPTY_DOMAIN",
  "message": "请输入域名后再查询",
  "data": {
    "items": []
  }
}
```

错误码：

- `OK`：接口处理完成。即使个别域名失败，只要批量流程完成也返回 `success=true`，失败域名写入对应 item 的 `error`。
- `EMPTY_DOMAIN`：输入为空、仅空行或清洗后没有可查询域名。
- `CONFIG_MISSING`：WCC/OpenAPI 基础地址、`appId` 或 `appKey` 缺失；不发起第三方请求。
- `REQUEST_INVALID`：请求格式无法解析或字段类型不支持。
- `PERMISSION_DENIED` / `UNAUTHENTICATED`：沿用 `StaffBaseController` 的 Ajax/JSON 鉴权错误。
- `SERVER_ERROR`：不可预期的服务端错误，message 只给可理解摘要，不返回密钥、签名、堆栈和本地路径。

响应字段说明：

- `input`：用户输入的原始非空行，供逐行核对。
- `domain`：后端实际提交给 WCC/OpenAPI 的规范化域名或 IP。
- `beianNo`：从 `phylicnum` 或等价字段提取的备案号；没有备案号时为空字符串。
- `error`：该域名的错误摘要；成功时为空字符串。

## 5. 关键技术决策

- 使用 `ToolController` 继续承载工具集合，而不是新增独立模块或独立登录入口。原因是当前 ICP 工具已有 `ip-query` 页面结构，沿用它可以自动获得模块布局、菜单上下文、登录态、应用访问控制和 RBAC 校验。

- 使用 JSON 接口返回结构化数据，而不是沿用 `cms_v2` 的服务端片段 HTML。原因是当前页面需要在同一视图内处理加载态、错误提示和表格刷新；结构化响应更容易保证 HTML 转义、局部失败展示和后续测试。

- 新增当前项目自己的 WCC/OpenAPI 客户端，而不是复制 `cms_v2/common/services/wcc/ToolsService.php`。原因是旧服务依赖旧 `AppHelper`、旧 `HttpClient`、旧配置键和旧错误模型；当前项目应通过 `Yii::$app->params` 和 Yii HTTP 能力或 PHP stream/cURL 封装独立实现，并禁止硬编码真实 API 地址和密钥。

- 服务端逐条查询并保持输入顺序，而不是调用旧 `query_base_beian_no` 批量详情链路。原因是本版本只做“域名 -> 备案号”，PRD 指定优先参考 `/beian/status`，逐条处理可以隔离单个域名失败，避免整批中断。

- 域名规范化在后端集中实现，前端只做空行清洗和基础提示。原因是域名、IP、`.gov.cn` 特例和第三方接口约束属于服务端业务规则；前端不应成为安全或正确性的唯一入口。

- 前端渲染必须使用 DOM text API 或模板节点赋值，不能把用户输入或 OpenAPI 返回值拼接成 HTML。原因是域名输入和第三方返回均不可信，表格展示必须默认转义。

- 不引入第三方域名解析库。原因是当前需求只需要普通主域名提取、IP 原值保留和已知 `.gov.cn` 特例；引入新依赖会扩大安装、部署和维护风险。实现时可用保守规则：去协议、去路径、去端口、转小写、普通域名取后两段；常见二级后缀无法完全覆盖时作为已知限制写入测试边界。

- 不恢复旧 `/tools/beian`、`/icp/tools/beian` 或 `cms_v2` 路由。原因是本版本只在当前 ICP 后台工具集合内开放新入口，避免产生未经权限和菜单体系验证的兼容面。

## 6. 风险与注意事项

- WCC/OpenAPI 配置是外部依赖。未配置、地址不可达、响应非 200、响应不是 JSON、缺少 `phylicnum` 字段都必须变成可展示的错误摘要，不能抛出未处理异常或把堆栈返回给浏览器。

- 签名逻辑需要与旧系统兼容但不能泄露敏感信息。构造参数时可参考旧系统的 `app_id`、`app_key`、`timestamp`、排序后 `md5(http_build_query(...))` 思路；日志、异常、测试快照和前端响应中都不能包含 `app_key`、签名串或完整第三方请求参数。

- Yii CSRF 和 JSON 请求要一起验证。页面脚本应读取 `csrf-param` / `csrf-token` meta 或 Yii JS helper，查询接口不要通过关闭 CSRF 来规避提交问题。

- RBAC 资源可能需要同步。新增 `icp/tool/icp-query` 和 `icp/tool/icp-query-search` 后，若当前环境的资源表不是自动发现，需要实现阶段确认资源管理中能授权这两个 action；超级管理员旁路不能替代普通角色验证。

- 域名规范化存在公共后缀边界。普通域名按后两段提取能覆盖多数场景，但对 `com.cn`、`net.cn` 等多级公共后缀可能不完美；本版本重点保留 PRD 指定的 `.gov.cn` 子域名特例和 IP 原值行为，后续如需更精确再引入公共后缀表。

- 查询数量应做温和限制。前端提示建议约 20 个，后端可设置最大行数保护，例如超过限制返回 `REQUEST_INVALID` 或只处理上限内数据并提示；不能让超大输入拖垮 PHP 请求或第三方接口。

- 单个域名失败不能影响整批。实现时 WCC 客户端的异常应在服务层按域名捕获并写入 item `error`，控制器只在请求格式、空输入、全局配置缺失等批量前置错误时返回 `success=false`。

- 页面脚本必须限定在备案查询页面。沿用 IP 查询脚本的根节点查找和绑定保护模式，避免污染 IP 查询、机构查询占位页、登录页或其它 ICP 页面。

- 测试不要发真实第三方请求。服务 smoke 测试通过假客户端覆盖解析和错误路径；静态检查确认没有硬编码真实 API 地址、真实密钥、`cms_v2` 运行时引用和旧 Bootstrap 3 页面结构。
