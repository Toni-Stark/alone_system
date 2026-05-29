# Tasks - v1.9

## task-01 · 创建访问日志和错误日志迁移
- 状态: pending
- 依赖: 无
- 文件范围:
  - migrations/m260529_000600_create_app_log_tables.php (新建)
- 关键约束:
  - 不能修改或引用 /data/adolph/project/cms_v2 下任何文件
  - 必须使用当前项目默认 db 连接和 `{{%table}}` 表名前缀
  - 不能在 safeDown 中误删非本迁移创建之外的其它表
- 任务目的: 为 PRD 中访问日志和错误日志入库能力提供数据库表结构。
- 实现入口: 新建
- 期望行为: 项目迁移中存在 `app_access_log` 和 `app_err_logs` 两张表的可回滚定义，字段、长度、索引和表选项与设计文档一致，并兼容已有同名表。
- 范围边界:
  - 必须: `safeUp()` 检查表是否存在，缺失时创建完整字段和索引，存在时避免重复创建
  - 不能: 不能引入 `cms_db`、通知逻辑、队列逻辑或手写外部 SQL 文件作为唯一表结构来源
  - 不做: 不创建 `app_login_log`、日志页面、菜单入口或前端资源
- 验收标准:
  1. `php -l migrations/m260529_000600_create_app_log_tables.php` → 输出 `No syntax errors detected`
  2. `grep -n "app_access_log\\|app_err_logs\\|idx_access_staff_time\\|idx_err_app_time" migrations/m260529_000600_create_app_log_tables.php` → 能同时命中两张表名和核心索引名
  3. `grep -n "utf8mb4_unicode_ci\\|getTableSchema" migrations/m260529_000600_create_app_log_tables.php` → 能命中表选项和表存在性检查

## task-02 · 新增 applog ActiveRecord 模型
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/models/applog/AppAccessLog.php (新建)
  - common/models/applog/AppErrLogs.php (新建)
- 关键约束:
  - 不能覆盖 `getDb()` 或调用 `Yii::$app->get('cms_db')`
  - 必须让模型字段规则中的字符串最大长度与迁移字段上限一致或更严格
  - 不能把错误日志 `content` 限制为小于 5000 字符
- 任务目的: 为日志写入服务提供当前项目命名空间下的默认数据库 ActiveRecord 模型。
- 实现入口: 新建
- 期望行为: `AppAccessLog` 映射 `{{%app_access_log}}`，`AppErrLogs` 映射 `{{%app_err_logs}}`，两个模型声明完整字段规则、默认值和 attribute labels，可被服务直接实例化保存。
- 范围边界:
  - 必须: 模型命名空间使用 `app\common\models\applog`
  - 不能: 不能复用旧项目模型命名空间、旧数据库连接或旧通知依赖
  - 不做: 不实现查询页面、筛选器、GridView 或控制器
- 验收标准:
  1. `php -l common/models/applog/AppAccessLog.php && php -l common/models/applog/AppErrLogs.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -rn "cms_db\\|getDb" common/models/applog` → 无匹配结果
  3. `grep -rn "app_access_log\\|app_err_logs\\|5000\\|10000" common/models/applog` → 能命中两张表名和关键长度限制

## task-03 · 实现 AppLogService 日志格式化与静默写入
- 状态: pending
- 依赖: task-02
- 文件范围:
  - common/services/applog/AppLogService.php (新建)
  - common/services/auth/StaffIdentity.php
- 关键约束:
  - 不能向调用方抛出日志写入异常或让 `save(false)` 失败影响主流程
  - 必须递归过滤敏感字段并限制参数数量、单值长度和整体字段长度
  - 不能引入异步队列、远程 IP 归属地调用、钉钉或企业微信通知
- 任务目的: 实现 PRD 中统一封装请求上下文采集、脱敏、截断和日志入库的服务层能力。
- 实现入口: common/services/auth/StaffIdentity.php:44 `displayName()`
- 期望行为: `AppLogService` 提供访问日志、错误日志和异常日志写入方法，能从当前请求采集 URL、Referer、User-Agent、IP、GET/POST、Cookie、route、method、merchant_id 和 app_name，并在任何内部失败时仅返回 `false`。
- 范围边界:
  - 必须: 提供可由 smoke 测试调用或反射验证的脱敏、稳定 JSON 化、截断和忽略路由判断逻辑
  - 不能: 不能保存密码、token、cookie、验证码、签名、密钥等敏感值明文
  - 不做: 不记录登录日志、JS 错误上报、通知推送或批量重试
- 验收标准:
  1. `php -l common/services/applog/AppLogService.php` → 输出 `No syntax errors detected`
  2. `grep -n "addStaffAccessLog\\|addErrLog\\|addExceptionLog\\|FILTERED" common/services/applog/AppLogService.php` → 能命中三个公开能力和脱敏占位符
  3. `grep -n "catch (Throwable\\|save(false)\\|shouldIgnore" common/services/applog/AppLogService.php` → 能命中异常保护、静默保存和忽略路由逻辑

## task-04 · 接入后台受控访问日志
- 状态: pending
- 依赖: task-03
- 文件范围:
  - common/components/StaffBaseController.php
  - common/services/applog/AppLogService.php
- 关键约束:
  - 不能改变未登录、无应用权限、无 RBAC 权限和公共认证路由的既有返回语义
  - 必须只在 `parent::beforeAction($action)` 返回 `true` 后写访问日志
  - 不能让日志写入结果影响 `beforeAction()` 最终返回值
- 任务目的: 满足 PRD 中“后台统一权限入口校验通过后自动记录访问日志”的目标。
- 实现入口: common/components/StaffBaseController.php:18 `beforeAction()`
- 期望行为: 受控后台请求完成登录态、应用权限、RBAC 校验和视图上下文注入后，若框架父级 `beforeAction()` 允许继续执行，则调用日志服务写入一条访问日志；公共认证、错误页、无权限页和框架拒绝请求不写访问日志。
- 范围边界:
  - 必须: 保持 `exposeModuleContextToView()` 的调用顺序在权限通过后、日志写入前
  - 不能: 不能在 `isPublicAuthRoute()`、`denyUnauthenticated()`、`denyPermission()` 或 parent 拒绝路径写访问日志
  - 不做: 不调整登录流程、验证码、应用选择页、RBAC 权限算法或响应格式
- 验收标准:
  1. `php -l common/components/StaffBaseController.php` → 输出 `No syntax errors detected`
  2. `grep -n "AppLogService\\|addStaffAccessLog" common/components/StaffBaseController.php` → 能命中服务引入和访问日志调用
  3. `grep -n "parent::beforeAction" common/components/StaffBaseController.php` → 能看到 parent 结果被保存或判断后再返回

## task-05 · 接入 home 与根错误日志入口
- 状态: pending
- 依赖: task-03
- 文件范围:
  - modules/home/controllers/DefaultController.php
  - controllers/SiteController.php
  - common/services/applog/AppLogService.php
- 关键约束:
  - 不能改变现有错误页渲染模板、文案解析和 `Response::FORMAT_HTML` 行为
  - 必须在读取 `Yii::$app->errorHandler->exception` 后调用错误日志服务
  - 不能让错误日志保存失败影响错误页返回
- 任务目的: 满足 PRD 中“当前错误处理入口捕获异常后自动记录错误日志”的目标。
- 实现入口: modules/home/controllers/DefaultController.php:20 `actionError()`；controllers/SiteController.php:19 `actionError()`
- 期望行为: `home/default/error` 和根 `site/error` 两个入口在渲染原有错误页之前调用同一日志服务记录异常摘要、请求 URI、Referer、POST 摘要、Cookie 摘要、IP、UA、app_name 和 merchant_id。
- 范围边界:
  - 必须: 对未登录、认证组件不可用或异常为空的场景保持安全降级
  - 不能: 不能把完整密码、token、cookie、验证码、签名或密钥写入 `content` 或 `cookies`
  - 不做: 不新增 JS 错误采集接口、错误通知推送或新的错误页 UI
- 验收标准:
  1. `php -l modules/home/controllers/DefaultController.php && php -l controllers/SiteController.php` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "AppLogService\\|addExceptionLog\\|addErrLog" modules/home/controllers/DefaultController.php controllers/SiteController.php` → 两个控制器均能命中错误日志调用
  3. `grep -n "resolveErrorName\\|resolveErrorMessage\\|FORMAT_HTML" modules/home/controllers/DefaultController.php controllers/SiteController.php` → 原有错误页行为仍有对应代码

## task-06 · 增加 applog 静态检查
- 状态: pending
- 依赖: task-04, task-05
- 文件范围:
  - tests/applog/AppLogStaticCheck.php (新建)
- 关键约束:
  - 不能依赖真实数据库连接或执行迁移
  - 必须检查模型未引用 `cms_db`
  - 不能把静态检查写成只判断文件存在而不验证关键行为
- 任务目的: 覆盖 PRD 非功能需求中迁移、模型、服务、访问日志接入点和错误日志接入点的轻量可观测性。
- 实现入口: 新建
- 期望行为: 静态检查能验证迁移、两个模型、日志服务、`StaffBaseController`、home 错误入口和根错误入口均存在关键代码，并验证服务包含敏感字段过滤、截断、异常保护和忽略路由逻辑。
- 范围边界:
  - 必须: 失败时输出具体缺失项和相对文件路径
  - 不能: 不能访问外部网络、真实数据库、旧项目目录或依赖运行中的 Web 服务
  - 不做: 不验证数据库真实写入、不做端到端浏览器测试
- 验收标准:
  1. `php -l tests/applog/AppLogStaticCheck.php` → 输出 `No syntax errors detected`
  2. `php tests/applog/AppLogStaticCheck.php` → 输出静态检查通过信息并以 0 退出
  3. `grep -n "cms_db\\|AppLogService\\|addStaffAccessLog\\|addExceptionLog" tests/applog/AppLogStaticCheck.php` → 能命中模型连接和接入点检查规则

## task-07 · 增加 AppLogService smoke 测试
- 状态: pending
- 依赖: task-03
- 文件范围:
  - tests/applog/AppLogServiceSmoke.php (新建)
  - common/services/applog/AppLogService.php
- 关键约束:
  - 不能要求真实日志表存在或真实数据库写入成功
  - 必须覆盖敏感字段脱敏、长字段截断、数组参数稳定 JSON 化和忽略路由判断
  - 不能暴露认证 cookie、CSRF、token、签名或密钥明文到测试期望中
- 任务目的: 覆盖 PRD 非功能需求中日志服务脱敏截断规则和失败不阻断主流程的 smoke 验证。
- 实现入口: common/services/applog/AppLogService.php（task-03 新建服务）
- 期望行为: smoke 测试可在本地 CLI 运行，通过可控输入验证服务格式化输出中敏感值为 `[FILTERED]`、长文本被截断、数组参数 JSON 结果稳定、忽略路由返回 true，并验证缺表或保存失败路径不会抛出未捕获异常。
- 范围边界:
  - 必须: 如私有方法不可直接调用，使用反射或服务公开的只读格式化方法完成验证
  - 不能: 不能依赖 `/data/adolph/project/cms_v2`、远程服务、真实浏览器或真实生产 Cookie
  - 不做: 不测试日志列表页面、后台菜单、异步队列或通知推送
- 验收标准:
  1. `php -l tests/applog/AppLogServiceSmoke.php` → 输出 `No syntax errors detected`
  2. `php tests/applog/AppLogServiceSmoke.php` → 输出 smoke 通过信息并以 0 退出
  3. `grep -n "FILTERED\\|shouldIgnore\\|truncate\\|json" tests/applog/AppLogServiceSmoke.php` → 能命中脱敏、忽略、截断和 JSON 验证
