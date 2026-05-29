# Tasks - v2.0

## task-01 · 建立漏覆盖数据表、模型和状态枚举
- 状态: pending
- 依赖: 无
- 文件范围:
  - migrations/m260529_000700_create_infosec_dns_table.php (新建)
  - common/models/infosec/InfosecDns.php (新建)
  - common/services/infosec/InfosecDnsStatus.php (新建)
- 关键约束:
  - 不能覆盖模型 `getDb()` 或引用 `cms_db`
  - 必须使用当前项目默认 `db` 连接和 `{{%infosec_dns}}` 表名前缀
  - 不能在 `safeDown()` 中无条件删除历史同名表
- 任务目的: 为 PRD 中漏覆盖 DNS/IP 数据存储、幂等入库、后台筛选和结果同步提供当前项目内的数据基础。
- 实现入口: 新建
- 期望行为: 项目存在 `infosec_dns` 迁移、默认数据库 ActiveRecord 模型和集中状态枚举；表字段、唯一索引、查询索引、默认值、长度限制和状态文案覆盖设计文档中的漏覆盖核心业务语义。
- 范围边界:
  - 必须: `safeUp()` 检查表存在性，`safeDown()` 只在核心字段和索引匹配本迁移时删除
  - 不能: 不能连接 `/data/adolph/project/cms_v2`、不能复制旧项目模型命名空间、不能把 `third_id` 做成跨商户全局唯一
  - 不做: 不导入旧数据、不创建后台页面、不实现 API 接口
- 验收标准:
  1. `php -l migrations/m260529_000700_create_infosec_dns_table.php && php -l common/models/infosec/InfosecDns.php && php -l common/services/infosec/InfosecDnsStatus.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -rn "cms_db\\|getDb" common/models/infosec migrations/m260529_000700_create_infosec_dns_table.php` → 无匹配结果
  3. `grep -n "uk_infosec_dns_merchant_third\\|idx_infosec_dns_status\\|filter_status\\|image_status" migrations/m260529_000700_create_infosec_dns_table.php common/services/infosec/InfosecDnsStatus.php` → 能命中唯一索引、同步索引和关键状态字段

## task-02 · 补充漏覆盖配置和外部 API 免登录白名单
- 状态: pending
- 依赖: task-01
- 文件范围:
  - config/params.php
- 关键约束:
  - 不能提交生产密钥、可用默认 secret、token 或明文签名样例
  - 必须保留现有 `auth.publicRoutes`、`wccOpenApi`、应用配置和环境变量读取方式
  - 不能把外部 API 接口接入员工 Cookie 登录链路
- 任务目的: 为 PRD 中 HMAC 鉴权、批量上限、结果同步限量、导出上限和外部接口可访问性提供配置入口。
- 实现入口: config/params.php:76 `auth.publicRoutes`
- 期望行为: `params.php` 中存在 `infosecApi` 和 `infosecDns` 配置段，外部漏覆盖 API 路径加入公共路由白名单，密钥配置默认为空并可由环境变量或 `params-local.php` 覆盖。
- 范围边界:
  - 必须: 配置包含签名时间窗口、nonce TTL、客户端 `app_key => merchant_id/secret/status`、接收批量上限、同步 limit、后台默认日期范围和导出上限
  - 不能: 不能把仓库默认值设置成生产可用密钥，不能移除现有登录、验证码、企业微信和错误页公共路由
  - 不做: 不实现签名算法、不新增控制器、不修改数据库迁移
- 验收标准:
  1. `php -l config/params.php` → 输出 `No syntax errors detected`
  2. `grep -n "infosecApi\\|infosecDns\\|api/infosec/received\\|api/icp/violation/info-sec-dns-sync" config/params.php` → 能命中配置段和外部 API 白名单路径
  3. `grep -n "secret.*[A-Za-z0-9]\\{16,\\}\\|token.*[A-Za-z0-9]\\{16,\\}" config/params.php` → 无生产密钥或长 token 默认值匹配

## task-03 · 实现接收链路的鉴权、payload 归一化和幂等入库服务
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - common/services/infosec/InfosecDnsPayloadService.php (新建)
  - common/services/infosec/InfosecDnsApiAuthService.php (新建)
  - common/services/infosec/InfosecDnsReceiveService.php (新建)
  - common/services/applog/AppLogService.php
- 关键约束:
  - 不能信任请求体里的 `merchant_id` 作为最终商户上下文
  - 必须只按白名单字段赋值，不能对外部 payload 调用 `setAttributes($data, null)`
  - 不能把 `sign`、`secret`、token、Cookie 或完整 raw body 明文写入日志
- 任务目的: 满足 PRD 中外部系统单条/批量推送漏覆盖数据、字段校验、重复数据幂等和稳定错误响应的目标。
- 实现入口: common/services/applog/AppLogService.php:155 `filterSensitive()`
- 期望行为: 服务层可以校验 HMAC-SHA256 签名、时间戳和 nonce，解析可信商户；可以把单条对象或批量数组归一化为 `InfosecDns` 可保存字段；同商户同 `third_id` 已存在时返回幂等重复语义，并对每条失败给出稳定错误码和摘要。
- 范围边界:
  - 必须: 支持字段别名、数组到 `|` 分隔文本、IP 类型识别、日期/长度/必填校验、逐条批量结果和唯一键冲突兜底
  - 不能: 不能整批静默丢弃失败项，不能跨商户写入，不能直接依赖旧 `cms_v2` 控制器或 helper
  - 不做: 不实现结果同步查询、不实现后台列表、不做旧数据迁移
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsPayloadService.php && php -l common/services/infosec/InfosecDnsApiAuthService.php && php -l common/services/infosec/InfosecDnsReceiveService.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -rn "setAttributes\\s*(\\s*\\$data\\s*,\\s*null\\|cms_v2\\|cms_db" common/services/infosec common/models/infosec` → 无匹配结果
  3. `grep -rn "hash_hmac.*sha256\\|nonce\\|uk_infosec_dns_merchant_third\\|DUPLICATE\\|filterSensitive" common/services/infosec` → 能命中签名、重放防护、幂等和脱敏日志相关实现

## task-04 · 实现后台和同步共用的查询与结果同步服务
- 状态: pending
- 依赖: task-01, task-02
- 文件范围:
  - common/services/infosec/InfosecDnsQueryService.php (新建)
  - common/services/infosec/InfosecDnsResultSyncService.php (新建)
- 关键约束:
  - 不能让任何游标或筛选条件绕过 `merchant_id` 约束
  - 必须默认限量返回并限制后台默认日期范围
  - 不能返回鉴权、员工、日志或内部敏感字段
- 任务目的: 满足 PRD 中后台列表条件复用、普通结果同步、兼容 `info-sec-dns-sync` 截图成功语义和增量游标同步的目标。
- 实现入口: 新建
- 期望行为: 查询服务统一构造后台筛选和同步筛选条件；结果同步服务支持 `cursor_id`、`third_id_from`/`max_id`、`log_id`、省市、运营商、limit 和截图闭环过滤，并返回 `items`、`next_cursor`、`has_more` 的稳定结构。
- 范围边界:
  - 必须: 普通同步默认 `filter_status=1`、`status=1`，兼容 `info-sec-dns-sync` 必须额外要求 `image_status=1` 且默认要求省份和运营商
  - 不能: 不能无日期范围执行后台全表扫描，不能在同步响应中输出 `note` 中的敏感内容，不能使用字符串拼接 SQL
  - 不做: 不解析请求签名、不保存接收数据、不生成 CSV 文件
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsQueryService.php && php -l common/services/infosec/InfosecDnsResultSyncService.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -rn "merchant_id\\|cursor_id\\|third_id_from\\|max_id\\|log_id\\|has_more\\|next_cursor" common/services/infosec/InfosecDnsQueryService.php common/services/infosec/InfosecDnsResultSyncService.php` → 能命中商户隔离、游标和响应字段
  3. `grep -rn "image_status\\|filter_status\\|status\\|limit" common/services/infosec/InfosecDnsResultSyncService.php` → 能命中同步状态过滤和限量逻辑

## task-05 · 接入漏覆盖外部 API 控制器和路由
- 状态: pending
- 依赖: task-03, task-04
- 文件范围:
  - modules/api/controllers/InfosecController.php (新建)
  - modules/api/Module.php
  - config/web.php
- 关键约束:
  - 不能让 API 控制器继承 `StaffBaseController`
  - 必须关闭 CSRF 并对每个外部 action 调用 HMAC 鉴权服务
  - 不能在控制器里承载入库、查询或导出业务细节
- 任务目的: 满足 PRD 中 `/api/infosec/received`、`/api/infosec/result` 和兼容旧路径的外部接收与结果同步接口目标。
- 实现入口: modules/api/Module.php:9 `controllerNamespace`; config/web.php:64 `urlManager`
- 期望行为: `api/infosec` 控制器提供 `received`、`result`、`info-sec-dns-sync` 三个 action，统一返回 `success/code/message/data` JSON；`config/web.php` 将当前路径和旧路径映射到该控制器，且规则位于泛化 API 规则之前。
- 范围边界:
  - 必须: `received` 只接受 POST，`result` 和 `info-sec-dns-sync` 支持 GET/POST，控制器只负责请求解析、鉴权调用、服务调用和响应组装
  - 不能: 不能引用旧 `cms_v2`、旧控制器基类、旧 helper 或员工登录态，不能暴露异常堆栈
  - 不做: 不实现后台页面、不实现机器人插件 UI、不修改 `modules/api/controllers/DefaultController.php` 的占位响应除非路由必须
- 验收标准:
  1. `php -l modules/api/controllers/InfosecController.php && php -l modules/api/Module.php && php -l config/web.php` → 三个文件均输出 `No syntax errors detected`
  2. `grep -rn "actionReceived\\|actionResult\\|actionInfoSecDnsSync\\|enableCsrfValidation.*false\\|FORMAT_JSON" modules/api/controllers/InfosecController.php` → 能命中三个 action、关闭 CSRF 和 JSON 响应
  3. `grep -n "api/infosec/received\\|api/icp/infosec/result\\|api/icp/violation/info-sec-dns-sync" config/web.php` → 能命中当前和兼容路由

## task-06 · 实现后台导出和 audit-helper 状态服务
- 状态: pending
- 依赖: task-01, task-04
- 文件范围:
  - common/services/infosec/InfosecDnsExportService.php (新建)
  - common/services/infosec/InfosecDnsAuditHelperService.php (新建)
  - common/services/applog/AppLogService.php
- 关键约束:
  - 不能把 `audit-helper` 做成匿名无鉴权写接口
  - 必须限制导出数量并在导出成功边界后标记 `is_export=1`
  - 不能恢复旧截图上传页、批量打开浏览器 UI 或机器人调度页面
- 任务目的: 满足 PRD 中后台导出标记、基础状态处理和机器人/插件回传推动 `filter_status/status/note` 状态变化的目标。
- 实现入口: common/services/applog/AppLogService.php:92 `addErrLog()`
- 期望行为: 导出服务能按后台筛选生成 CSV 数据并批量标记导出状态；audit-helper 服务能校验任务、商户、IP、备注和状态可变更性，按 IP 一致或不一致写入处理成功/失败/废弃语义，并记录脱敏操作摘要。
- 范围边界:
  - 必须: CSV 字段至少包含运营商、发现日期、IP、域名或链接、结论或状态；状态变化更新 `updated_time` 并记录操作摘要
  - 不能: 不能输出超过配置上限的数据，不能跨商户修改记录，不能明文记录 token/sign/Cookie
  - 不做: 不新增 Excel 依赖、不实现截图上传闭环、不实现完整机器人调度页面
- 验收标准:
  1. `php -l common/services/infosec/InfosecDnsExportService.php && php -l common/services/infosec/InfosecDnsAuditHelperService.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -rn "is_export\\|exportLimit\\|text/csv\\|addErrLog" common/services/infosec/InfosecDnsExportService.php common/services/infosec/InfosecDnsAuditHelperService.php` → 能命中导出限制、CSV 和日志摘要
  3. `grep -rn "task_id\\|filter_status\\|real_ip\\|PERMISSION_DENIED\\|merchant_id" common/services/infosec/InfosecDnsAuditHelperService.php` → 能命中插件回传字段、状态更新和商户校验

## task-07 · 接入 ICP 后台漏覆盖控制器和兼容后台路由
- 状态: pending
- 依赖: task-04, task-06
- 文件范围:
  - modules/icp/controllers/InfosecDnsController.php (新建)
  - modules/icp/controllers/BaseController.php
  - config/web.php
- 关键约束:
  - 不能绕过 `BaseController`、员工登录、应用访问和 RBAC 权限链路
  - 必须用 VerbFilter 限制状态写操作只允许 POST
  - 不能把导出、批量状态流转或 audit-helper 写成无需权限即可调用
- 任务目的: 满足 PRD 中 ICP 后台列表、筛选、导出、批量状态处理和兼容 `/icp/infosec/dns/*` 路径的目标。
- 实现入口: modules/icp/controllers/BaseController.php:7 `class BaseController extends StaffBaseController`; config/web.php:64 `urlManager`
- 期望行为: `InfosecDnsController` 继承当前 ICP `BaseController`，提供 `index`、`export`、`batch-status`、`audit-helper` action；当前路径 `/icp/infosec-dns/*` 和兼容路径 `/icp/infosec/dns/*` 都能到达同一控制器。
- 范围边界:
  - 必须: 列表 action 使用查询服务并传递筛选、分页、状态映射和商户上下文给视图；JSON 操作统一返回 `success/code/message/data`
  - 不能: 不能继承旧控制器基类，不能直接拼接 SQL，不能接受匿名请求修改状态
  - 不做: 不开发旧 Excel 导入页、不开发批量打开浏览器、不开发截图上传页面
- 验收标准:
  1. `php -l modules/icp/controllers/InfosecDnsController.php && php -l config/web.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -rn "class InfosecDnsController extends BaseController\\|actionIndex\\|actionExport\\|actionBatchStatus\\|actionAuditHelper\\|VerbFilter" modules/icp/controllers/InfosecDnsController.php` → 能命中继承、四个 action 和请求方法过滤
  3. `grep -n "icp/infosec/dns/<action>\\|icp/infosec-dns/<action>" config/web.php` → 能命中兼容后台 URL rule

## task-08 · 实现 ICP 后台漏覆盖列表视图、交互脚本和样式
- 状态: pending
- 依赖: task-07
- 文件范围:
  - modules/icp/views/infosec-dns/index.php (新建)
  - web/js/icp/infosec-dns/index.js (新建)
  - web/css/icp/admin.css
- 关键约束:
  - 不能使用旧 AdminLTE 2 `box`、Bootstrap 3 `col-xs-*` 或内联脚本
  - 必须使用当前 `IcpAsset` 依赖注册页面脚本并对输出文本做 HTML 转义
  - 不能让长域名、端口列表或窄屏表格撑破后台布局
- 任务目的: 满足 PRD 中 ICP 后台漏覆盖数据查看、筛选、导出和基础状态操作的用户界面目标。
- 实现入口: modules/icp/views/tool/icp-query.php:12 `registerJsFile()`; web/css/icp/admin.css:178 `icp-query-table-wrap`
- 期望行为: 后台页面使用 `module-admin` 布局和 AdminLTE 3 `card/table/form-control/badge/btn` 样式，提供日期范围、关键字、运营商、省市、商户、批次号、业务状态、处理状态、导出状态筛选，表格展示核心字段、空状态、分页、导出按钮和批量状态操作。
- 范围边界:
  - 必须: JS 处理全选/反选、批量操作确认、导出限制提示和 AJAX 或表单提交；CSS 使用 `overflow-wrap:anywhere` 和 `.table-responsive`
  - 不能: 不能引用旧 `layer`、旧静态资源 helper、`innerHTML` 渲染用户可控内容或硬编码外部 HTTP 地址
  - 不做: 不实现完整机器人调度 UI、不做截图上传闭环、不做 Excel 导入页
- 验收标准:
  1. `php -l modules/icp/views/infosec-dns/index.php` → 输出 `No syntax errors detected`
  2. `grep -rn "registerJsFile.*@web/js/icp/infosec-dns/index.js\\|IcpAsset::class\\|table-responsive\\|card\\|form-control" modules/icp/views/infosec-dns/index.php` → 能命中资源注册和 AdminLTE 3 布局要素
  3. `grep -rn "innerHTML\\|outerHTML\\|insertAdjacentHTML\\|\\bbox\\b\\|col-xs-" modules/icp/views/infosec-dns/index.php web/js/icp/infosec-dns/index.js` → 无匹配结果

## task-09 · 接入菜单入口和 RBAC 权限种子
- 状态: pending
- 依赖: task-07, task-08
- 文件范围:
  - config/admin-menu.php
  - migrations/m260529_000800_seed_infosec_dns_rbac_actions.php (新建)
- 关键约束:
  - 不能删除“信安漏覆盖”分组或其它占位菜单项
  - 必须让真实“漏覆盖数据”菜单不再是 placeholder
  - 不能只做菜单可见性而不补后台 action 权限数据
- 任务目的: 满足 PRD 中 ICP 后台“信安漏覆盖”菜单下提供真实漏覆盖数据入口，并通过当前 RBAC 体系控制列表、导出和状态操作权限的目标。
- 实现入口: config/admin-menu.php:83 `信安漏覆盖`; migrations/m260522_000300_create_rbac_tables.php:243 RBAC seed actions
- 期望行为: 菜单中“信安漏覆盖”分组包含 route 指向 `['/icp/infosec-dns/index']` 的“漏覆盖数据”项，并覆盖 `icp/infosec-dns/*` 和 `icp/infosec/dns/*` activeRoutes；新增迁移向 RBAC action 表补充 index、export、batch-status、audit-helper 等权限。
- 范围边界:
  - 必须: 权限迁移可重复执行或检测已存在，失败回滚时只移除本迁移创建的权限记录
  - 不能: 不能改坏工具集合、系统管理或现有 RBAC 菜单，不能把导出和批量操作混进只有列表权限的 action
  - 不做: 不开发权限管理页面、不自动给所有角色授权、不改员工认证逻辑
- 验收标准:
  1. `php -l config/admin-menu.php && php -l migrations/m260529_000800_seed_infosec_dns_rbac_actions.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "漏覆盖数据\\|/icp/infosec-dns/index\\|icp/infosec/dns/\\*" config/admin-menu.php` → 能命中菜单标签、当前路由和兼容 activeRoutes
  3. `grep -n "icp/infosec-dns/index\\|icp/infosec-dns/export\\|icp/infosec-dns/batch-status\\|icp/infosec-dns/audit-helper" migrations/m260529_000800_seed_infosec_dns_rbac_actions.php` → 能命中四类后台权限 URL

## task-10 · 增加漏覆盖链路静态检查
- 状态: pending
- 依赖: task-05, task-07, task-09
- 文件范围:
  - tests/infosec/InfosecDnsStaticCheck.php (新建)
- 关键约束:
  - 不能依赖真实数据库、外部接口、浏览器或 `/data/adolph/project/cms_v2`
  - 必须检查模型不引用 `cms_db` 且 API 控制器存在签名鉴权
  - 不能把静态检查写成仅判断文件存在
- 任务目的: 覆盖 PRD 非功能需求中当前项目依赖边界、鉴权、路由、菜单、后台继承和兼容路径的轻量回归验证。
- 实现入口: 新建
- 期望行为: 静态检查能验证迁移、模型、状态枚举、服务、API 控制器、后台控制器、路由、菜单和 RBAC 迁移均存在关键代码，并禁止旧项目依赖、旧 AdminLTE 2 页面结构和匿名写接口风险。
- 范围边界:
  - 必须: 失败时输出具体缺失项和相对文件路径，检查兼容 API 路由和兼容后台路由
  - 不能: 不能执行迁移、不能访问网络、不能要求真实登录态或真实商户数据
  - 不做: 不验证数据库真实写入、不做端到端浏览器测试、不检查旧 `cms_v2` 文件内容
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsStaticCheck.php` → 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsStaticCheck.php` → 输出静态检查通过信息并以 0 退出
  3. `grep -n "cms_db\\|InfosecController\\|InfosecDnsController\\|info-sec-dns-sync\\|漏覆盖数据" tests/infosec/InfosecDnsStaticCheck.php` → 能命中旧库禁用、控制器、兼容路由和菜单检查规则

## task-11 · 增加 payload、签名、幂等和 audit-helper smoke 测试
- 状态: pending
- 依赖: task-03, task-06
- 文件范围:
  - tests/infosec/InfosecDnsPayloadSmoke.php (新建)
  - common/services/infosec/InfosecDnsPayloadService.php
  - common/services/infosec/InfosecDnsApiAuthService.php
  - common/services/infosec/InfosecDnsReceiveService.php
  - common/services/infosec/InfosecDnsAuditHelperService.php
- 关键约束:
  - 不能依赖真实外部系统或生产密钥
  - 必须覆盖敏感字段脱敏、字段白名单、必填校验、长度校验、重复语义和 `audit-helper` 状态规则
  - 不能把测试写成必须连接生产数据库才能通过
- 任务目的: 覆盖 PRD 中外部数据接收安全性、payload 归一化、幂等语义和插件回传状态闭环的可机械验证。
- 实现入口: common/services/infosec/InfosecDnsPayloadService.php（task-03 新建服务）
- 期望行为: smoke 测试可用本地可控配置和输入验证 payload 归一化、HMAC 签名基串、重复数据返回语义、敏感日志脱敏、超长字段拒绝或截断、`task_id/id` 兼容和 IP 一致/不一致时的状态更新决策。
- 范围边界:
  - 必须: 如数据库写入不可用，测试应覆盖可拆分的纯函数或使用测试替身验证服务决策，不访问外部网络
  - 不能: 不能明文输出 secret/sign/token/Cookie，不能修改生产配置，不能依赖旧项目运行时代码
  - 不做: 不测试后台页面视觉、不跑浏览器、不做大批量性能压测
- 验收标准:
  1. `php -l tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 `No syntax errors detected`
  2. `php tests/infosec/InfosecDnsPayloadSmoke.php` → 输出 smoke 通过信息并以 0 退出
  3. `grep -n "third_id\\|hash_hmac\\|DUPLICATE\\|audit-helper\\|FILTERED\\|domain_list" tests/infosec/InfosecDnsPayloadSmoke.php` → 能命中 payload、签名、幂等、插件回传和脱敏验证
