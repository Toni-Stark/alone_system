# v2.0 设计文档：信安漏覆盖数据链路恢复

## 1. 整体方案概述

本版本在当前 Yii2 basic 项目内重新建立独立的漏覆盖链路：用默认 `db` 连接新增 `infosec_dns` 表和 `common/models/infosec/InfosecDns.php` ActiveRecord，通过 `common/services/infosec/*` 封装字段归一化、API 签名鉴权、幂等入库、结果查询、后台筛选、导出、状态流转和插件回传；`modules/api` 下新增专用控制器承接外部接收与结果同步，`modules/icp` 下新增 AdminLTE 3 列表页承接后台查看、筛选、导出、基础处理和 `audit-helper` 回传。旧 `cms_v2` 只作为字段语义和接口行为参考，不复制 `cms_db`、旧控制器基类、旧 helper 或 AdminLTE 2 `box` 页面结构；所有后台入口继续走当前项目 `StaffBaseController` 的员工登录、应用访问和 RBAC 权限链路，所有外部接口走 HMAC 签名和商户白名单配置，旧路径通过 URL rule 映射到当前控制器以降低调用方切换成本。

## 2. 涉及模块与改动范围

- 新建 `migrations/m260529_000700_create_infosec_dns_table.php`
  - 创建 `{{%infosec_dns}}` 表，使用当前项目默认数据库连接。
  - 写入字段、默认值、唯一索引和列表/同步常用索引。
  - `safeUp()` 检查表存在性；`safeDown()` 只在确认表结构由本迁移创建时删除，避免误删历史同名表。

- 新建 `common/models/infosec/InfosecDns.php`
  - ActiveRecord 映射 `{{%infosec_dns}}`。
  - 不覆盖 `getDb()`，禁止引用 `cms_db`。
  - 定义字段规则、最大长度、默认值、唯一约束和 labels。
  - 在 `beforeSave()` 内维护 `created_time`、`updated_time`，或只依赖数据库默认值并在更新时显式写 `updated_time`。

- 新建 `common/services/infosec/InfosecDnsStatus.php`
  - 集中定义业务状态、导出状态、过滤/处理状态、截图状态、可访问状态等枚举和文案。
  - 提供 `filterStatusMap()`、`businessStatusMap()`、`exportStatusMap()`、`isValidFilterStatus()` 等方法，避免控制器和视图散落魔法值。
  - 兼容旧值语义：`-20` 表示待处理/待过滤，`1` 表示已处理/已过滤，`0` 表示处理失败。

- 新建 `common/services/infosec/InfosecDnsPayloadService.php`
  - 负责外部 payload 白名单过滤、字段别名兼容、类型转换、长度校验、必填校验和错误摘要生成。
  - 支持单条对象和批量数组输入。
  - 忽略未知字段；拒绝缺少 `third_id`、`ip` 且无 `domain_list`、缺少商户上下文等核心错误。

- 新建 `common/services/infosec/InfosecDnsApiAuthService.php`
  - 读取 `Yii::$app->params['infosecApi']['clients']` 中的外部调用方配置。
  - 校验 `app_key`、`timestamp`、`nonce`、`sign`，用 HMAC-SHA256 计算签名。
  - 从配置解析可信 `merchant_id`，不信任请求体里的商户 ID。
  - 用 `cache` 记录短期 nonce，降低重放风险。

- 新建 `common/services/infosec/InfosecDnsReceiveService.php`
  - 调用 payload 服务归一化字段。
  - 以 `(merchant_id, third_id)` 做幂等检查和唯一约束兜底。
  - 单条入库成功返回本地 ID；重复记录返回幂等结果，不再次写入。
  - 批量接收采用逐条结果策略，不整批回滚；每条返回 `success/code/message/id/third_id`。
  - 捕获数据库异常，写脱敏错误日志，对外返回稳定错误码。

- 新建 `common/services/infosec/InfosecDnsQueryService.php`
  - 统一后台列表和结果同步查询条件。
  - 后台查询默认限制最近 7 天 `check_date` 或 `created_time`，除非用户显式提交日期范围。
  - 所有查询按商户上下文约束：普通员工固定当前 `merchant_id`；超级管理员才允许按筛选商户查看全部或指定商户。
  - 关键字搜索先覆盖 `ip`，同时支持 `domain_list`、`batch_no`、`third_id` 的受控 `LIKE` 或等值查询。

- 新建 `common/services/infosec/InfosecDnsResultSyncService.php`
  - 为外部结果同步接口提供限量增量查询。
  - 默认只返回已处理/已过滤且业务状态正常的数据。
  - 支持可选截图闭环过滤、`cursor_id`/`log_id` 本地游标、`third_id_from`/`max_id` 外部游标、运营商、省份、城市条件。
  - 区分普通 result 语义和兼容 `info-sec-dns-sync` 语义：后者必须同时满足 `filter_status=1` 和 `image_status=1`，并默认要求省份与运营商。
  - 返回 `items`、`next_cursor`、`has_more` 和稳定消息。

- 新建 `common/services/infosec/InfosecDnsExportService.php`
  - 根据后台筛选条件导出 CSV 文件。
  - 限制单次导出数量，默认上限 5000，可通过 `params['infosecDns']['exportLimit']` 调整。
  - 导出成功后按导出的 ID 批量标记 `is_export=1` 并更新 `updated_time`。
  - 导出和状态变更调用 `AppLogService::addErrLog()` 或新增轻量操作日志摘要记录操作人、记录数和结果；不写敏感参数。

- 新建 `common/services/infosec/InfosecDnsAuditHelperService.php`
  - 处理机器人/插件回传的 `task_id`/`id`、`ip`、`remark` 参数。
  - 按旧语义更新 `filter_status`、`status`、`note`：IP 与任务 IP 一致时标记已处理；IP 不一致时标记业务废弃或处理失败并记录真实 IP 与备注。
  - 校验任务存在、商户上下文、状态可变更和备注长度；返回插件可识别的稳定 JSON 消息。
  - 只迁移回传状态变化语义，不恢复旧截图上传页、批量打开浏览器 UI 或完整机器人调度页面。

- 新建 `modules/api/controllers/InfosecController.php`
  - `public $enableCsrfValidation = false`，只接受 JSON/表单 API 请求。
  - 新增 `actionReceived()`：接收外部漏覆盖数据。
  - 新增 `actionResult()`：提供外部结果同步。
  - 新增 `actionInfoSecDnsSync()`：兼容旧 `/api/icp/violation/info-sec-dns-sync`，内部复用 `InfosecDnsResultSyncService` 并强制截图成功语义。
  - 统一返回 `success/code/message/data` JSON。
  - 控制器只做请求解析、鉴权调用和响应组装，业务落到 service。

- 修改 `modules/api/Module.php`
  - 保持 `controllerNamespace` 不变。
  - 如实现需要，可在 `beforeAction()` 中统一设置 JSON response；不在模块层绕过每个接口的鉴权服务。

- 修改 `config/web.php`
  - 增加当前 API URL rule：`POST api/infosec/received => api/infosec/received`。
  - 增加当前 API URL rule：`GET,POST api/infosec/result => api/infosec/result`。
  - 增加兼容 API URL rule：`POST api/icp/infosec/received => api/infosec/received`。
  - 增加兼容 API URL rule：`GET,POST api/icp/infosec/result => api/infosec/result`。
  - 增加兼容 API URL rule：`GET,POST api/icp/violation/info-sec-dns-sync => api/infosec/info-sec-dns-sync`。
  - 增加兼容后台 URL rule：`icp/infosec/dns/<action> => icp/infosec-dns/<action>`，让 `/icp/infosec/dns/index` 和 `/icp/infosec/dns/audit-helper` 继续可用。
  - 保留现有 `/api` placeholder，不影响旧默认页。

- 修改 `config/params.php`
  - 新增 `infosecApi` 配置段，包含签名时间窗口、nonce TTL、客户端 `app_key => merchant_id/secret/status`。
  - 新增 `infosecDns` 配置段，包含接收批量上限、结果同步默认 limit/max limit、后台默认日期范围、导出上限。
  - 密钥优先从环境变量或本地 `params-local.php` 注入，仓库默认值为空且不可用于生产。

- 新建 `modules/icp/controllers/InfosecDnsController.php`
  - 继承 `modules/icp/controllers/BaseController.php`，复用员工认证、应用访问和 RBAC。
  - `actionIndex()` 渲染列表和筛选。
  - `actionExport()` 按筛选导出并标记导出状态。
  - `actionBatchStatus()` 支持单条或批量基础处理状态流转。
  - `actionAuditHelper()` 兼容旧 `icp/infosec/dns/audit-helper` 插件回传；仅接受 POST，并要求已登录员工上下文或专用签名 token，不能匿名改状态。
  - 通过 VerbFilter 限制状态操作只允许 POST，导出允许 GET 或 POST 但必须经过 RBAC。

- 新建 `modules/icp/views/infosec-dns/index.php`
  - 使用 `views/layouts/module-admin.php`、`IcpAsset` 和 AdminLTE 3 `card`、`table`、`form-control`、`badge`、`btn` 样式。
  - 提供日期范围、关键字、运营商、省份、城市、商户、批次号、业务状态、处理状态、导出状态筛选。
  - 表格展示 ID、运营商、商户/来源、批次、IP、端口、域名、地区、导出状态、业务状态、处理状态、核查日期。
  - 列表为空时展示空状态；窄屏下表格横向滚动。

- 新建 `web/js/icp/infosec-dns/index.js`
  - 处理全选/反选、批量操作确认、导出限制提示、状态操作 AJAX 或表单提交。
  - 支持 `is_robot=1` 场景下的待处理目标列表交互，但不实现旧系统的批量打开浏览器、截图上传或机器人调度页面。

- 修改 `web/css/icp/admin.css`
  - 增加漏覆盖表格长域名、端口列表、筛选区和批量操作条的样式。
  - 使用 `overflow-wrap:anywhere`、`table-responsive` 和稳定按钮宽度，避免撑破 AdminLTE 3 布局。

- 修改 `config/admin-menu.php`
  - 将“信安漏覆盖”下的占位入口替换为真实菜单项“漏覆盖数据”，route 指向 `['/icp/infosec-dns/index']`。
  - 设置 activeRoutes 覆盖 `icp/infosec-dns/*` 和兼容路径 `icp/infosec/dns/*`。
  - 保留其它占位项不动。

- 新建或修改 RBAC 初始化/测试相关文件
  - 若当前项目已有权限初始化迁移，则补充 `icp/infosec-dns/index`、`export`、`batch-status`、`audit-helper` 等权限；如果没有统一初始化入口，则在设计任务中要求通过后台“资源管理”配置这些 URL。
  - 新建 `tests/infosec/InfosecDnsStaticCheck.php`，静态检查模型不引用 `cms_db`、菜单不是 placeholder、API 控制器存在签名鉴权、后台控制器继承 `BaseController`、兼容路由存在。
  - 新建 `tests/infosec/InfosecDnsPayloadSmoke.php`，覆盖字段白名单、必填校验、长度校验、重复数据语义、`audit-helper` 状态更新和签名敏感字段脱敏逻辑。

- 不修改 `/data/adolph/project/cms_v2/*`
  - 旧项目只作为行为参考，不作为运行时依赖。

- 不恢复旧导入页、批量打开浏览器、机器人调度页面、截图上传闭环或旧 AdminLTE 2 页面
  - 本版本只兼容插件/机器人回传接口与 `is_robot=1` 待处理列表语义，完整旧插件 UI 和调度能力超出边界。

## 3. 数据设计

新增 `infosec_dns` 表，使用当前项目默认 `db` 连接和 `{{%infosec_dns}}` 表名前缀写法。迁移命名建议为 `m260529_000700_create_infosec_dns_table.php`，接在现有 `m260529_000600_create_app_log_tables.php` 之后。

DDL 设计：

```sql
CREATE TABLE `infosec_dns` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '自增ID',
  `merchant_id` int unsigned NOT NULL DEFAULT '0' COMMENT '商户ID',
  `third_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '外部系统数据ID',
  `dns_index` varchar(64) NOT NULL DEFAULT '' COMMENT 'DNS文档编号',
  `batch_no` varchar(64) NOT NULL DEFAULT '' COMMENT '批次号',
  `check_date` date DEFAULT NULL COMMENT '核查日期',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT 'IP',
  `ip_type` tinyint NOT NULL DEFAULT '0' COMMENT 'IP类型：4=IPv4，6=IPv6，0=未知',
  `province_name` varchar(64) NOT NULL DEFAULT '' COMMENT '省份名称',
  `city_name` varchar(64) NOT NULL DEFAULT '' COMMENT '城市名称',
  `isp` varchar(32) NOT NULL DEFAULT '' COMMENT '运营商',
  `is_basis` tinyint NOT NULL DEFAULT '0' COMMENT '基础数据命中：1=是，0=否',
  `is_active` tinyint NOT NULL DEFAULT '0' COMMENT '活跃数据命中：1=是，0=否',
  `port_active_num` int unsigned NOT NULL DEFAULT '0' COMMENT '存活端口数量',
  `port_active_list` varchar(500) NOT NULL DEFAULT '' COMMENT '存活端口明细',
  `domain_num` int unsigned NOT NULL DEFAULT '0' COMMENT '域名数量',
  `domain_list` varchar(1000) NOT NULL DEFAULT '' COMMENT '域名明细',
  `is_cdn` tinyint NOT NULL DEFAULT '0' COMMENT '疑似CDN：1=是，0=否',
  `is_cloud` tinyint NOT NULL DEFAULT '0' COMMENT '疑似云：1=是，0=否',
  `is_export` tinyint NOT NULL DEFAULT '0' COMMENT '导出状态：1=已导出，0=未导出',
  `filter_status` smallint NOT NULL DEFAULT '-20' COMMENT '处理状态：-20=待处理，0=处理失败，1=已处理',
  `reachable_status` tinyint NOT NULL DEFAULT '0' COMMENT '可访问状态：1=可访问，0=不可访问或未知',
  `audit_image_url` varchar(1000) NOT NULL DEFAULT '' COMMENT '研判截图地址',
  `image_status` smallint NOT NULL DEFAULT '-2' COMMENT '截图状态：-2=待截图，0=失败，1=成功',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '业务状态：1=正常，0=废弃，-2=人工删除',
  `note` varchar(2000) NOT NULL DEFAULT '' COMMENT '备注',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_infosec_dns_merchant_third` (`merchant_id`, `third_id`),
  KEY `idx_infosec_dns_merchant_id` (`merchant_id`, `id`),
  KEY `idx_infosec_dns_check_date` (`check_date`, `id`),
  KEY `idx_infosec_dns_merchant_check` (`merchant_id`, `check_date`, `id`),
  KEY `idx_infosec_dns_area_isp` (`merchant_id`, `province_name`, `city_name`, `isp`, `id`),
  KEY `idx_infosec_dns_batch` (`merchant_id`, `batch_no`, `id`),
  KEY `idx_infosec_dns_filter_export` (`merchant_id`, `filter_status`, `is_export`, `id`),
  KEY `idx_infosec_dns_status` (`merchant_id`, `status`, `filter_status`, `image_status`, `id`),
  KEY `idx_infosec_dns_created` (`created_time`, `id`),
  KEY `idx_infosec_dns_ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='信安漏覆盖DNS/IP数据';
```

字段说明：

- `merchant_id`：可信商户上下文。API 场景来自签名配置解析结果，后台场景来自员工身份或超级管理员筛选，不使用未签名请求体原始值作为最终值。
- `third_id`：外部系统数据 ID，同一商户内唯一；不同商户允许相同 `third_id`。
- `dns_index`：外部 DNS 文档编号，兼容旧链路字段。
- `batch_no`：批次号，用于后台筛选和导出归组；旧模型注释未列出但旧后台已使用，当前表显式保留。
- `check_date`：核查/发现日期，后台默认按该字段限制日期范围；无法解析时可为空，但接收服务应优先要求外部传入。
- `ip`、`ip_type`：IP 和版本。`ip_type` 可由 payload 提供，也可由服务用 `filter_var()` 识别 IPv4/IPv6 后回填。
- `province_name`、`city_name`、`isp`：地区与运营商文本，长度受控，不在本版本新建地区表。
- `is_basis`、`is_active`、`is_cdn`、`is_cloud`：布尔型业务命中和识别标记。
- `port_active_num`、`port_active_list`、`domain_num`、`domain_list`：端口/域名数量与明细。明细以外部传入字符串或数组归一化后的 `|` 分隔文本保存。
- `is_export`：新接收默认 `0`，导出成功后置 `1`。
- `filter_status`：新接收默认 `-20`，后台基础状态操作可改为 `1` 或 `0`。
- `reachable_status`、`audit_image_url`、`image_status`：保留截图/访问闭环字段，本版本只展示和供同步接口过滤，不实现截图上传流程。
- `status`：新接收默认 `1` 正常；后台基础操作不做人工删除，除非后续单独扩展。
- `note`：服务端备注、失败摘要或人工说明，必须脱敏并限制长度。
- `created_time`、`updated_time`：数据库默认维护，业务更新时允许显式设置 `updated_time`。

索引策略：

- `uk_infosec_dns_merchant_third` 保证同商户幂等，防止并发重复写入。
- `idx_infosec_dns_merchant_id` 支撑商户隔离和同步游标查询。
- `idx_infosec_dns_check_date`、`idx_infosec_dns_merchant_check` 支撑后台默认日期范围和列表倒序分页。
- `idx_infosec_dns_area_isp` 支撑省市、运营商筛选和结果同步条件。
- `idx_infosec_dns_batch` 支撑批次筛选。
- `idx_infosec_dns_filter_export` 支撑处理状态、导出状态筛选。
- `idx_infosec_dns_status` 支撑只同步已处理、截图成功、业务正常数据。
- `idx_infosec_dns_created` 支撑按创建时间清理和兜底查询。
- `idx_infosec_dns_ip` 支撑关键字 IP 等值/前缀查询；域名 `LIKE` 只作为低频辅助，默认仍要求日期范围降低扫描风险。

迁移方案：

- `safeUp()` 先通过 schema 检查 `{{%infosec_dns}}` 是否存在；不存在则一次性创建表和索引。
- 如果表已存在但字段不完整，本版本不自动迁移旧数据；实现可选择抛出清晰异常或只补缺失索引，但不能删除已有数据。
- `safeDown()` 只有在表包含本设计的核心字段和索引时才允许删除；否则直接跳过，避免误删手工或历史表。
- 不做旧数据导入，不连接 `cms_v2`，不读取 `cms_db`。

## 4. 接口设计

### 通用约定

外部接口统一返回：

```json
{
  "success": true,
  "code": "OK",
  "message": "操作成功",
  "data": {}
}
```

失败时：

```json
{
  "success": false,
  "code": "PARAM_INVALID",
  "message": "third_id 不能为空",
  "data": {}
}
```

通用错误码：

- `OK`：成功。
- `AUTH_FAILED`：鉴权失败、签名错误、客户端禁用。
- `SIGN_EXPIRED`：时间戳超出允许窗口。
- `REPLAY_REJECTED`：nonce 在有效期内重复。
- `REQUEST_INVALID`：请求方法、Content-Type 或 JSON 格式错误。
- `PARAM_INVALID`：业务参数缺失或非法。
- `DUPLICATE`：同商户同 `third_id` 已入库，语义上为幂等重复。
- `SERVER_ERROR`：服务端异常，响应不暴露堆栈。

鉴权要求：

- 请求必须包含 `app_key`、`timestamp`、`nonce`、`sign`，可放在 Header 或请求参数；推荐 Header：`X-App-Key`、`X-Timestamp`、`X-Nonce`、`X-Sign`。
- 服务端按 `app_key` 查 `params['infosecApi']['clients']`，拿到 `secret`、`merchant_id` 和 `status`。
- `timestamp` 与服务器时间差默认不超过 300 秒。
- `nonce` 在 `timestamp` 窗口内不可重复，缓存 key 为 `infosec_api_nonce:{app_key}:{nonce}`。
- 签名基串为 `METHOD + "\n" + PATH + "\n" + timestamp + "\n" + nonce + "\n" + rawBodySha256`；`sign = hash_hmac('sha256', baseString, secret)`。
- `sign`、`secret`、`token`、`app_key`、Cookie 等敏感字段写日志前必须由 `AppLogService::filterSensitive()` 或等价逻辑脱敏。

### 接收漏覆盖数据

- 当前路径：`POST /api/infosec/received`
- 兼容路径：`POST /api/icp/infosec/received`
- Controller：`modules/api/controllers/InfosecController.php::actionReceived()`
- Content-Type：`application/json`
- 鉴权：必须通过 HMAC 签名；商户 ID 来自 `app_key` 对应配置。

单条请求示例：

```json
{
  "data": {
    "third_id": 10001,
    "dns_index": "DNS-20260529-001",
    "batch_no": "B20260529",
    "check_date": "2026-05-29",
    "ip": "203.0.113.10",
    "ip_type": 4,
    "province_name": "浙江",
    "city_name": "杭州",
    "isp": "电信",
    "is_basis": 0,
    "is_active": 1,
    "port_active_num": 2,
    "port_active_list": "80|443",
    "domain_num": 1,
    "domain_list": "example.com",
    "is_cdn": 0,
    "is_cloud": 0,
    "note": "外部检测同步"
  }
}
```

批量请求示例：

```json
{
  "data": [
    {
      "third_id": 10001,
      "check_date": "2026-05-29",
      "ip": "203.0.113.10",
      "domain_list": "example.com"
    },
    {
      "third_id": 10002,
      "check_date": "2026-05-29",
      "ip": "2001:db8::1",
      "domain_list": ["a.example.com", "b.example.com"]
    }
  ]
}
```

成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "接收完成",
  "data": {
    "total": 2,
    "success_count": 2,
    "failed_count": 0,
    "duplicate_count": 0,
    "items": [
      {
        "success": true,
        "code": "OK",
        "message": "入库成功",
        "id": 123,
        "third_id": 10001
      },
      {
        "success": true,
        "code": "OK",
        "message": "入库成功",
        "id": 124,
        "third_id": 10002
      }
    ]
  }
}
```

重复数据响应示例：

```json
{
  "success": true,
  "code": "DUPLICATE",
  "message": "当前记录已经入库，无需再次入库",
  "data": {
    "id": 123,
    "third_id": 10001
  }
}
```

接收策略：

- `data` 可以是对象或数组；数组长度默认不超过 100，超过返回 `PARAM_INVALID`。
- 批量接收不整批回滚，逐条返回结果；单条失败不会静默丢弃。
- 未知字段忽略；白名单字段之外不调用 `setAttributes($data, null)`。
- 必填字段：`third_id`、`check_date`、`ip` 或 `domain_list` 至少一个有效值；商户上下文必须由鉴权服务解析成功。
- 长度非法、日期非法、IP 非法、布尔/状态枚举非法时该条失败并记录错误摘要。
- 数据库唯一键冲突按重复记录处理，保证并发幂等。

### 同步处理结果

- 当前路径：`GET /api/infosec/result` 或 `POST /api/infosec/result`
- 兼容路径：`GET|POST /api/icp/infosec/result`，兼容旧 `max_id` 参数，等价映射为 `third_id_from`
- Controller：`modules/api/controllers/InfosecController.php::actionResult()`
- 鉴权：必须通过 HMAC 签名；查询范围固定在鉴权解析出的 `merchant_id`。

请求参数：

```json
{
  "cursor_id": 0,
  "third_id_from": 0,
  "province_name": "浙江",
  "city_name": "",
  "isp": "电信",
  "limit": 20,
  "require_image": 0
}
```

参数说明：

- `cursor_id`：本地 `infosec_dns.id` 增量游标，默认 `0`。
- `third_id_from`：外部数据 ID 起点，可选；与 `cursor_id` 同时存在时优先使用 `cursor_id` 防止跨商户绕过。
- `province_name`、`city_name`、`isp`：可选筛选；本版本允许不传，表示当前商户下所有地区/运营商。
- `limit`：默认 20，最大 100。
- `require_image`：为 `1` 时只返回 `image_status=1` 的记录；默认不强制截图闭环。

成功响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "同步成功",
  "data": {
    "items": [
      {
        "id": 123,
        "third_id": 10001,
        "dns_index": "DNS-20260529-001",
        "batch_no": "B20260529",
        "check_date": "2026-05-29",
        "ip": "203.0.113.10",
        "ip_type": 4,
        "province_name": "浙江",
        "city_name": "杭州",
        "isp": "电信",
        "port_active_list": "80|443",
        "domain_list": "example.com",
        "filter_status": 1,
        "reachable_status": 1,
        "audit_image_url": "",
        "image_status": -2,
        "status": 1,
        "updated_time": "2026-05-29 12:00:00"
      }
    ],
    "next_cursor": 123,
    "has_more": false
  }
}
```

无数据响应示例：

```json
{
  "success": true,
  "code": "OK",
  "message": "暂时没有需要同步的数据",
  "data": {
    "items": [],
    "next_cursor": 0,
    "has_more": false
  }
}
```

查询规则：

- 默认条件：`merchant_id = 当前鉴权商户`、`filter_status = 1`、`status = 1`、`id > cursor_id`。
- `require_image=1` 时追加 `image_status = 1`。
- 当请求使用旧 `max_id` 参数且未传 `cursor_id` 时，查询条件使用 `third_id >= max_id`，并默认限制最近 7 天数据，兼容旧 `InfosecController::actionResult()` 语义。
- 返回字段只包含外部闭环需要的业务字段，不返回后台员工、鉴权、日志或内部备注中的敏感内容。
- 按 `id ASC` 返回，便于调用方保存 `next_cursor`。
- 游标非法、limit 非法、签名失败返回明确错误码；没有数据不算失败。

### 兼容 info-sec-dns-sync

- 兼容路径：`GET|POST /api/icp/violation/info-sec-dns-sync`
- Controller：`modules/api/controllers/InfosecController.php::actionInfoSecDnsSync()`
- 鉴权：必须通过 HMAC 签名；查询范围固定在鉴权解析出的 `merchant_id`。

请求参数：

```json
{
  "log_id": 123,
  "province_name": "浙江",
  "isp": "电信",
  "limit": 100
}
```

参数说明：

- `log_id`：本地 `infosec_dns.id` 游标，默认 `0`。
- `province_name`、`isp`：必填，保持旧接口只按省份和运营商拉取的边界。
- `limit`：默认 100，最大 100。

查询规则：

- 固定条件：`merchant_id = 当前鉴权商户`、`id > log_id`、`province_name = 入参`、`isp = 入参`、`filter_status = 1`、`image_status = 1`、`status = 1`。
- 无数据返回 `success=true`、空 `items` 和“暂时没有需要同步的数据”语义。
- 响应字段沿用结果同步字段集合；`next_cursor` 使用本批最大本地 `id`。

### 后台页面相关接口

后台页面使用普通服务端页面和 POST 操作，不作为外部 API：

- `GET /icp/infosec-dns/index`：列表、筛选、分页；兼容 `GET /icp/infosec/dns/index`。
- `GET|POST /icp/infosec-dns/export`：按筛选条件导出 CSV 并标记导出状态；兼容 `GET|POST /icp/infosec/dns/export`。
- `POST /icp/infosec-dns/batch-status`：将选中记录标记为待处理、已处理或处理失败。
- `POST /icp/infosec-dns/audit-helper`：兼容机器人/插件回传；兼容 `POST /icp/infosec/dns/audit-helper`。

后台 JSON 操作统一返回：

```json
{
  "success": true,
  "code": "OK",
  "message": "状态已更新",
  "data": {
    "success_count": 3,
    "failed_count": 0
  }
}
```

后台权限：

- 所有后台 action 继承 `BaseController`，必须登录、拥有 ICP 应用访问权，并通过 RBAC action URL 校验。
- 导出和批量状态操作必须配置独立按钮权限；无权限用户不能看到按钮，也不能直接调用成功。
- `audit-helper` 属于状态写接口，必须满足登录员工 Cookie 或专用签名 token 其中一种可信身份；如果采用专用签名 token，仍要把 token 绑定到允许的 `merchant_id` 并写入脱敏操作日志。

### 机器人/插件回传

请求示例：

```json
{
  "task_id": 123,
  "ip": "203.0.113.10",
  "remark": "插件确认该 IP 为漏覆盖目标"
}
```

兼容字段：

- `task_id` 和 `id` 都表示本地 `infosec_dns.id`，二者同时存在时优先 `task_id`。
- `ip` 为插件实际访问或判定得到的 IP，必填。
- `remark` 写入 `note` 的 `msg` 字段，超过长度截断并记录摘要。

状态规则：

- 找不到记录、商户不匹配、状态不可变更时返回 `PARAM_INVALID` 或 `PERMISSION_DENIED`。
- `ip` 与记录 `ip` 一致时，将 `filter_status` 更新为 `1`，表示已处理/已过滤。
- `ip` 与记录 `ip` 不一致时，将 `status` 更新为系统废弃值或将 `filter_status` 更新为 `0`，最终值由 `InfosecDnsStatus` 集中定义；同时在 `note` 记录 `real_ip` 和 `msg`。
- 响应保持统一 JSON 结构，`message` 可包含“研判成功”语义，便于旧插件展示。

## 5. 关键技术决策

- 使用当前项目默认 `db` 连接，而不是 `cms_v2` 的 `cms_db`。当前项目已有 RBAC、日志、认证模型均使用默认连接；漏覆盖作为 ICP 平台内的新链路应随当前项目部署和迁移，不引入跨库配置和旧项目运行时依赖。

- 使用独立 service 承载同步业务，而不是把旧 `InfosecController::actionReceived()` 逻辑直接搬进新控制器。旧逻辑直接 `setAttributes($data, null)` 且鉴权、白名单、字段长度和错误处理不足；当前实现需要可测试、可复用、可脱敏的接收、查询、导出和状态流转服务。

- `merchant_id` 由 API 签名配置解析，不信任请求体。外部调用方可以传商户字段用于兼容，但服务最终会覆盖为鉴权结果，避免伪造商户导致跨商户写入或同步。

- 批量接收采用逐条结果策略，不整批事务回滚。漏覆盖数据天然适合幂等补偿，逐条返回可以让外部系统只重试失败项；整批回滚会让一条脏数据阻塞整批有效数据。

- 同商户 `third_id` 用唯一索引做最终幂等边界。服务层先查重可以返回友好语义，数据库唯一键负责并发兜底；`third_id` 不做全局唯一，避免不同商户的外部 ID 冲突。

- 结果同步默认使用本地 `id` 游标，而不是只用外部 `third_id`。本地 ID 单调、索引稳定且不会被外部数据 ID 缺口影响；`third_id_from` 作为兼容条件保留，但不能绕过商户隔离。

- 兼容旧 API 路径但不保留旧命名空间结构。当前项目 `modules/api` 只有一级 `controllers` 命名空间，继续新增 `modules/api/controllers/icp/*` 会制造并行控制器体系；因此通过 `urlManager` 把 `/api/icp/infosec/*` 和 `/api/icp/violation/info-sec-dns-sync` 映射到 `api/infosec/*`。

- 后台首选当前路径 `/icp/infosec-dns/index`，同时兼容旧路径 `/icp/infosec/dns/index`。当前 Yii 控制器放在 `modules/icp/controllers/InfosecDnsController.php`，视图放在 `modules/icp/views/infosec-dns/`，旧三段路径仅作为 URL rule，不引入旧的嵌套控制器目录。

- 后台默认限制日期范围。旧列表按 `check_date between today and today` 的思路避免全表扫描；当前设计默认最近 7 天，并允许用户显式调整，兼顾可用性和性能。

- 导出采用 CSV 而不是引入 Excel 依赖。当前 `composer.json` 未包含 Excel 库，旧 `ExcelHelper` 不存在于当前项目；CSV 能满足运营商、发现日期、IP、域名、结论等字段导出，避免新增重量依赖。若必须输出 XLSX，应作为后续版本显式引入依赖和测试。

- 后台页面采用 AdminLTE 3 `card` 和当前 `IcpAsset`，不复用旧 AdminLTE 2 `box` 页面。当前模块后台布局已统一为 `views/layouts/module-admin.php`，菜单和资源都由 `config/admin-menu.php` 与 `IcpAsset` 驱动；旧页面结构会破坏视觉和资源一致性。

- 基础状态操作和 `audit-helper` 只处理 `filter_status`、`status`、`note` 的最小闭环，不恢复旧截图、批量打开能力和机器人调度页面。PRD 本版本要求兼容回传语义，复杂研判闭环依赖外部插件和旧项目 helper，属于后续独立版本。

- 操作日志优先复用 `AppLogService`，不新建完整审计表。当前项目已有访问日志和错误日志能力；本版本可在导出/状态操作时写结构化摘要到错误/业务日志，后续如需要完整审计再设计专门表。

- 省市筛选不硬编码全国列表。首版可从 `infosec_dns` 已有数据 distinct 出省市选项；如后续接入地区数据源，再替换为统一地区服务。这样能避免维护一份静态地区表。

- API 控制器不继承 `StaffBaseController`。外部接口不是员工后台请求，不能要求员工登录 Cookie；它必须使用独立 HMAC 鉴权，并只暴露最小 JSON 响应。

## 6. 风险与注意事项

- 签名配置必须由环境或 `params-local.php` 注入。仓库中的 `config/params.php` 只能提供结构和空默认值，不能提交生产密钥。

- 当前项目没有商户资料模型。后台列表里的“商户或数据来源”首版可展示 `merchant_id` 或从配置映射的来源名称；不要依赖旧 `IcpMerchant`。如产品需要商户昵称，需要先在当前项目补齐商户数据源。

- API 日志必须脱敏。失败日志可以记录 `event`、`app_key` 的脱敏摘要、`merchant_id`、错误码、字段名和请求 ID，但不能明文记录 `sign`、`secret`、token、Cookie 或完整原始 body。

- `domain_list` 和 `port_active_list` 可能很长。接收阶段必须限制数组长度、单项长度和整体长度；后台表格必须换行或折叠，避免撑破布局。

- 关键字搜索中的域名 `LIKE` 可能无法充分利用索引。后台默认日期范围和导出上限必须保留；如果域名搜索成为高频需求，后续再增加独立明细表或全文索引。

- 批量导出需要事务边界清晰。建议先查询待导出 ID 和数据，成功写出响应前不要过早标记；由于 Web 响应流式导出难以确认客户端下载完成，本版本以“服务端成功生成导出内容并开始响应”为导出成功边界，并记录操作摘要。

- 批量状态操作需要处理部分失败。记录不存在、商户不匹配、状态非法或保存失败时应返回失败数量和简短原因，不能静默忽略。

- 结果同步不能返回跨商户数据。所有查询必须先绑定鉴权解析出的 `merchant_id`，再叠加游标和筛选条件；任何游标都不能作为独立查询入口。

- 兼容路径需要在 `config/web.php` 中放在泛化规则之前。否则 `/api/icp/violation/info-sec-dns-sync` 或 `/icp/infosec/dns/index` 可能被 Yii 按默认控制器解析成不存在的模块/控制器。

- `audit-helper` 不能因为兼容旧插件而成为匿名写接口。如果旧插件无法携带员工 Cookie，必须使用专用签名 token 或短期任务 token，并绑定商户与任务 ID。

- 迁移回滚要保守。生产环境可能存在手工创建或历史同名表，`safeDown()` 不应无条件 drop。

- RBAC 菜单可见性不等于权限控制。视图隐藏导出/批量按钮只是体验优化，控制器 action 仍必须依赖 `StaffBaseController` 和 RBAC 拦截。

- 测试不要依赖真实外部系统。静态检查覆盖依赖边界和菜单路由，payload smoke 覆盖签名、白名单、长度、幂等和枚举；数据库写入可用 SQLite/测试 DB 或通过 service 小方法拆分验证。
