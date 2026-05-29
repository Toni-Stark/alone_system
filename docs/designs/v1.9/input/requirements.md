## 增加访问日志和错误日志入库

- 来源: Gitea #43
- 描述: 参考 cms_v2 增加访问日志和错误日志入库能力，使系统访问行为和运行异常可以沉淀到数据库，便于后续审计、排查和日志页面扩展。
- issue整理:
  - 做什么: 新增访问日志和错误日志表、模型与日志服务；访问日志在当前后台统一权限入口校验通过后写入，错误日志在当前错误处理入口捕获异常时写入。
  - 边界: 本版只做访问日志和错误日志入库，不做日志管理页面、不做登录日志改造、不做通知推送；日志写入失败不能影响正常请求或错误页展示。
  - 最终决策: 参考 `cms_v2/common/services/applog/AppLogService.php`、`cms_v2/common/models/applog/AppAccessLog.php`、`cms_v2/common/models/applog/AppErrLogs.php`、`cms_v2/common/components/StaffBaseController.php`、`cms_v2/controllers/ErrorController.php` 和 `cms_v2/docs/mysql/home.md` 中的 `app_access_log` / `app_err_logs` 表结构；当前项目允许按当前命名空间新增或引入 `BaseService`、`UtilHelper` 作为公共基类和工具类，但不能照搬 cms_v2 的旧 `cms_db` 连接方式。
