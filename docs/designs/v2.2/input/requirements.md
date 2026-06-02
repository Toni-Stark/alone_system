## 增加访问日志和错误日志展示列表

- 来源: Gitea #48
- 描述: 当前项目已存在访问日志表 `app_access_log`、错误日志表 `app_err_logs`、对应 ActiveRecord 模型和日志写入服务，本版本需要把这两类日志在后台系统管理中展示出来。
- issue整理:
  - 做什么: 新增访问日志列表和错误日志列表页面，读取现有 `app_access_log` 与 `app_err_logs` 数据，提供后台可查看的列表展示入口。
  - 边界: 不新增日志表；不重做日志写入逻辑；不引入登录日志表；展示页面沿用当前 ICP/AdminLTE 3 后台模板和现有列表页样式。
  - 最终决策: 复用现有日志表、模型和写入服务，只补列表展示与菜单入口。
- 代码事实:
  - `migrations/m260529_000600_create_app_log_tables.php` 已创建 `app_access_log` 和 `app_err_logs`。
  - `common/models/applog/AppAccessLog.php`、`common/models/applog/AppErrLogs.php` 已存在。
  - `common/services/applog/AppLogService.php` 已负责访问日志、错误日志和异常日志写入。
  - `common/components/StaffBaseController.php` 已在后台动作通过权限校验后调用 `AppLogService::addStaffAccessLog()`。
  - `config/admin-menu.php` 的系统管理下已有日志占位菜单，但尚未指向实际日志列表路由。
