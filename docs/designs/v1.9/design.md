# v1.9 设计文档

## 1. 整体方案概述

在当前 Yii2 basic 项目内新增一组 `applog` 边界能力：通过数据库迁移创建 `app_access_log` 和 `app_err_logs` 两张日志表，新增默认 `db` 连接下的 ActiveRecord 模型，并用 `common/services/applog/AppLogService.php` 统一封装请求上下文采集、敏感字段过滤、长度截断和静默降级。访问日志接入现有 `common/components/StaffBaseController.php::beforeAction()` 的登录态、应用权限和 RBAC 均通过之后、`parent::beforeAction()` 返回成功之后的链路，确保只记录真正通过统一后台权限入口的受控访问；错误日志接入 `modules/home/controllers/DefaultController.php::actionError()`，并同步覆盖根 `controllers/SiteController.php::actionError()` 的兜底入口。该方案不引入异步队列、不依赖旧项目的 `cms_db` 或通知逻辑，只复用 `cms_v2` 的字段语义和过滤思路，保证日志写入作为旁路能力上线。

## 2. 涉及模块与改动范围

- 新建 `migrations/m260529_000600_create_app_log_tables.php`
  - 创建 `{{%app_access_log}}` 和 `{{%app_err_logs}}`。
  - 使用当前项目迁移风格、`utf8mb4_unicode_ci` 表选项和可回滚的 `safeDown()`。
  - 为访问日志补充按员工、应用、商户和时间查询所需索引；错误日志补充按应用、商户和时间查询所需索引。

- 新建 `common/models/applog/AppAccessLog.php`
  - ActiveRecord 映射 `{{%app_access_log}}`。
  - 不覆盖 `getDb()`，使用当前项目默认数据库连接。
  - 声明字段规则、最大长度和 attribute labels，字段与迁移保持一致。

- 新建 `common/models/applog/AppErrLogs.php`
  - ActiveRecord 映射 `{{%app_err_logs}}`。
  - 不覆盖 `getDb()`，使用当前项目默认数据库连接。
  - 声明错误日志字段规则、最大长度和 attribute labels。

- 新建 `common/services/applog/AppLogService.php`
  - 提供 `addStaffAccessLog(StaffIdentity $identity, int $appId): bool` 或等价公开方法。
  - 提供 `addErrLog(string $appName, string $content, int $merchantId = 0): bool` 以及面向异常的 `addExceptionLog(?Throwable $exception, string $appName = ''): bool` 或等价方法。
  - 封装当前请求的 URL、Referer、User-Agent、客户端 IP、GET/POST 参数、Cookie 摘要、创建时间采集。
  - 内部完成敏感字段脱敏、数组稳定 JSON 化、字段长度截断、忽略路由判断和保存异常捕获；任何失败只返回 `false`，不向调用方抛异常。
  - 不继承旧项目 `BaseService`，除非实现阶段先在当前项目内补齐并证明有复用价值。

- 修改 `common/components/StaffBaseController.php`
  - 引入 `AppLogService`。
  - 在 `beforeAction()` 中完成当前身份、应用权限、RBAC 校验和 `exposeModuleContextToView()` 后，先调用 `parent::beforeAction($action)`。
  - 只有 `parent::beforeAction($action)` 返回 `true` 时才调用访问日志写入，随后原样返回 `parent` 的结果。
  - 公共认证路由、未登录、无应用权限、无 RBAC 权限、框架拒绝的请求均不写访问日志。

- 修改 `modules/home/controllers/DefaultController.php`
  - 在 `actionError()` 读取 `Yii::$app->errorHandler->exception` 后调用错误日志服务。
  - 复用现有错误页渲染和 `resolveErrorName()` / `resolveErrorMessage()` 行为，不改变用户看到的错误页文案与状态处理。

- 修改 `controllers/SiteController.php`
  - 在根错误兜底入口同步调用错误日志服务，避免未来配置或直接访问根错误入口时漏记。
  - 保持现有 `Response::FORMAT_HTML` 和 `views/site/error.php` 渲染行为。

- 新建 `tests/applog/AppLogStaticCheck.php`
  - 静态检查迁移、模型、服务和两个接入点均存在。
  - 检查模型未引用 `cms_db`，服务包含敏感字段过滤、截断、异常保护和忽略路由逻辑。
  - 检查 `StaffBaseController` 在权限通过路径写访问日志，错误控制器在 `actionError()` 写错误日志。

- 新建 `tests/applog/AppLogServiceSmoke.php`
  - 用可控输入验证敏感字段脱敏、长字段截断、数组参数 JSON 化和忽略路由判断。
  - 如无法在 smoke 中真实连接数据库，服务应支持将格式化/过滤逻辑拆为可静态调用或可反射验证的小方法，避免测试依赖真实数据库写入。

- 不修改 `/data/adolph/project/cms_v2/*` 或其它旧项目
  - 旧项目只作为字段、命名和过滤行为参考。

- 不新建日志页面、菜单、登录日志、通知推送、队列任务或前端资源
  - 本版本只完成入库链路。

## 3. 数据设计

新增两张表，通过 Yii migration 创建，均使用当前项目默认 `db` 连接和 `{{%table}}` 表名前缀写法。迁移命名建议为 `m260529_000600_create_app_log_tables.php`，与现有 `m260522_*`、`m260526_*`、`m260527_*` 序列保持递增。

### app_access_log

DDL 设计：

```sql
CREATE TABLE `app_access_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '访问日志ID',
  `merchant_id` int unsigned NOT NULL DEFAULT '0' COMMENT '商户ID',
  `app_id` int unsigned NOT NULL DEFAULT '0' COMMENT '应用ID',
  `staff_id` int unsigned NOT NULL DEFAULT '0' COMMENT '员工ID',
  `staff_name` varchar(100) NOT NULL DEFAULT '' COMMENT '员工展示名',
  `referer_url` varchar(1000) NOT NULL DEFAULT '' COMMENT '来源URL',
  `target_url` varchar(1000) NOT NULL DEFAULT '' COMMENT '目标URL',
  `query_params` varchar(10000) NOT NULL DEFAULT '' COMMENT '脱敏后的GET和POST参数',
  `ua` varchar(500) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '客户端IP',
  `ip_desc` varchar(100) NOT NULL DEFAULT '' COMMENT 'IP归属地描述，当前可为空',
  `note` varchar(1000) NOT NULL DEFAULT '' COMMENT 'JSON格式备注字段',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_access_staff_time` (`staff_id`, `created_time`),
  KEY `idx_access_app_time` (`app_id`, `created_time`),
  KEY `idx_access_merchant_time` (`merchant_id`, `created_time`),
  KEY `idx_access_created_time` (`created_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台员工访问日志';
```

字段说明：

- `merchant_id`：来自 `StaffIdentity::$merchant_id`，无法获取时为 `0`。
- `app_id`：来自 `StaffBaseController::requiredAppId()` 的结果。
- `staff_id`：来自 `StaffIdentity::$uid`。
- `staff_name`：优先使用 `StaffIdentity::displayName()`，长度按字段截断。
- `referer_url`：来自 `Yii::$app->request->getReferrer()`。
- `target_url`：来自 `Yii::$app->request->url` 或 `$_SERVER['REQUEST_URI']` 的安全回退。
- `query_params`：GET/POST 合并后的脱敏摘要，稳定 JSON 字符串，整体最大 10000 字符。
- `ua`：来自 `Yii::$app->request->getUserAgent()`。
- `ip`：优先使用 `Yii::$app->request->userIP`，必要时回退 `REMOTE_ADDR`。
- `ip_desc`：当前项目没有 IP 归属地服务时保持空字符串。
- `note`：预留给后续记录路由、方法等扩展信息，本版本可写入 `{"route":"...","method":"..."}` 或保持空字符串。
- `created_time`：入库时间。

索引策略：

- `idx_access_staff_time` 支撑后续按员工查看访问轨迹。
- `idx_access_app_time` 支撑后续按应用筛选后台访问行为。
- `idx_access_merchant_time` 支撑后续商户维度审计。
- `idx_access_created_time` 支撑纯时间范围清理和列表查询。

### app_err_logs

DDL 设计：

```sql
CREATE TABLE `app_err_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '错误日志ID',
  `app_name` varchar(50) NOT NULL DEFAULT '' COMMENT '应用或模块名称',
  `merchant_id` int unsigned NOT NULL DEFAULT '0' COMMENT '商户ID',
  `request_uri` varchar(1000) NOT NULL DEFAULT '' COMMENT '请求URI',
  `referer` varchar(1000) NOT NULL DEFAULT '' COMMENT '来源URL',
  `content` varchar(5000) NOT NULL DEFAULT '' COMMENT '脱敏后的错误摘要',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '客户端IP',
  `ua` varchar(1000) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `cookies` varchar(1000) NOT NULL DEFAULT '' COMMENT '脱敏后的Cookie摘要',
  `created_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_err_app_time` (`app_name`, `created_time`),
  KEY `idx_err_merchant_time` (`merchant_id`, `created_time`),
  KEY `idx_err_created_time` (`created_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台错误日志';
```

字段说明：

- `app_name`：优先从 `Yii::$app->controller->module->id`、当前路由首段或 `Yii::$app->id` 推断；无法识别时为空字符串。
- `merchant_id`：能安全读取 `Yii::$app->staffAuth->getIdentity()` 时使用其 `merchant_id`，否则为 `0`。
- `request_uri`：当前请求 URI，最大 1000 字符。
- `referer`：当前请求 Referer，最大 1000 字符。
- `content`：异常消息、文件、行号、错误码和请求参数摘要组成的脱敏文本，最大 5000 字符。
- `ip`、`ua`：当前请求客户端信息。
- `cookies`：Cookie 键名和脱敏值摘要，最大 1000 字符，不保存认证 Cookie 明文。
- `created_time`：入库时间。

迁移方案：

- `safeUp()` 先判断表是否存在；不存在则创建，存在则跳过创建或只补缺失索引，避免破坏已有同名表和数据。
- `safeDown()` 仅在表存在时删除本迁移创建的两张表；如果实现阶段为了兼容已有表选择“只补索引/字段”，需要用迁移内标记或保守策略避免回滚误删历史表。
- 字段类型按本设计一次创建，不依赖手写 SQL 文档。
- 模型规则中的字符串最大长度必须与迁移字段上限一致或更严格。

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用当前项目默认数据库连接，而不是复制 `cms_v2` 的 `Yii::$app->get('cms_db')`。当前项目 `config/web.php` 只合并默认 `db` 组件，现有 RBAC 模型也不覆盖 `getDb()`；日志模型继续使用默认连接可以避免引入额外环境配置和跨库部署风险。

- 访问日志写在 `StaffBaseController::beforeAction()` 权限通过之后，而不是全局 `GlobalLoginGuard` 或 `StaffAuthComponent` 中。全局 guard 只处理登录态，无法代表应用权限和 RBAC 已通过；认证组件是身份服务，不应耦合请求级审计。放在 `StaffBaseController` 可以精确覆盖后台受控访问，并天然排除公开登录、验证码、错误页等公共路由。

- 访问日志调用点应在 `parent::beforeAction($action)` 成功之后，而不是权限判断刚结束就立即写。Yii 控制器或行为仍可能在 `parent::beforeAction()` 阶段拒绝请求；只有 parent 返回 `true` 才记录“访问通过”，可以避免误导性日志。

- 错误日志同时接入 home 错误入口和根 Site 错误入口。当前配置使用 `home/default/error`，但根 `SiteController::actionError()` 仍存在；两个入口都调用同一服务可避免未来配置变更或兜底访问导致漏记。

- 日志服务负责脱敏和截断，而不是由控制器逐个字段处理。访问日志和错误日志都要处理 GET、POST、Cookie、URL、UA、异常内容等不可信文本，集中在服务层可以保证规则一致，也便于 smoke 测试覆盖。

- 敏感字段过滤使用大小写不敏感的键名规则，并递归处理数组。默认敏感关键词包括 `password`、`passwd`、`pwd`、`token`、`access_token`、`refresh_token`、`secret`、`key`、`auth`、`cookie`、`captcha`、`verify_code`、`signature`、`sign`、`csrf`、`salt`。命中字段值替换为 `[FILTERED]`，不要只在顶层 `unset`。

- 长文本使用“字段级截断 + 整体截断”。单个参数值先截断到较小长度，例如 150 或 300 字符；JSON 后再按数据库字段长度整体截断，确保模型保存不会因超长失败。

- 日志写入失败必须静默降级。`AppLogService` 外层捕获 `Throwable`，模型 `save(false)` 返回 `false` 时也只返回 `false`；调用方不检查或只忽略结果，不能影响权限返回值、跳转、JSON 响应或错误页渲染。

- 不记录登录日志、不记录 JS 错误、不发通知、不做异步队列。原因是这些能力会引入新的交互面、外部依赖或运行时流程，超出本版本“入库链路”边界。

- 访问日志忽略规则在当前项目路由上定义，不照搬旧项目路径。建议忽略 `home/user/*`、`home/default/error`、`home/default/forbidden`、`home/default/application`、`*/log/*`、`*/default/menu`、`home/user/profile` 以及验证码、退出登录、微信登录回调等认证路由；实现时以 `getRoute()` 和 `request->pathInfo` 双重判断。

## 6. 风险与注意事项

- 高频访问会带来同步写库开销。实现必须保持一次受控请求最多写一条访问日志，不做 IP 归属地远程调用、通知推送或复杂查询；如后续发现性能压力，再评估采样或异步化。

- 迁移需要兼容已有同名表。虽然当前项目未发现 `app_access_log` 和 `app_err_logs`，实现仍应在迁移中检查表存在性，避免在有历史环境的部署中误删或重复创建。

- `query_params` 字段较长但仍可能被大请求打满。服务层必须限制参数数量、单值长度和整体 JSON 长度；超过上限时截断并可在 `note` 中标记 `truncated=true`。

- Cookie 和认证信息风险高。错误日志的 `cookies` 只能保存脱敏摘要，认证 Cookie、CSRF、验证码、token、签名和密钥类字段不得明文入库。

- 404、403 等可预期错误可能造成日志膨胀。错误入口可默认跳过常见 `HttpException` 的 404 和 403，或仅记录 500 级及非 `HttpException` 异常；如果实现选择记录 404/403，必须保留忽略高频静态资源和公共路由的能力。

- `app_name` 和 `merchant_id` 获取不能假设登录态存在。错误入口可能发生在未登录、认证 Cookie 损坏或组件不可用场景，服务层读取 `staffAuth` 前必须先判断组件存在并捕获异常。

- `StaffBaseController::beforeAction()` 当前多个私有方法参与权限链路，修改时要保持原返回值语义。访问日志写入只能插入成功路径，不能改变未登录跳转、无权限 JSON、forbidden 重定向和视图上下文注入顺序。

- 模型规则与数据库字段长度必须同步。尤其 `AppErrLogs::content` 应允许 5000 字符，不能沿用旧项目模型中更小的 3000 限制，否则会在服务截断和数据库字段之间产生不一致。

- 测试以静态检查和服务过滤 smoke 为主。不要在普通测试中依赖真实数据库写入；迁移存在性、模型连接、接入点和脱敏截断规则足以覆盖本版本主要风险。
