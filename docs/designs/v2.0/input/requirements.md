## 漏覆盖 数据 API 同步

- 描述：参考 cms_v2 的 infosec/dns/index 与相关 API，在当前项目恢复信安漏覆盖数据接收、后台列表查看筛选和结果同步能力。
- 来源: Gitea #12
- 标题: 漏覆盖 数据 API同步
- issue整理:
  - 做什么：新增/恢复 `infosec_dns` 数据模型与表结构，提供外部漏覆盖数据接收接口、结果同步接口，并在 ICP 后台信安漏覆盖菜单下提供漏覆盖数据列表、筛选、导出或状态操作所需的基础能力。
  - 边界：直接迁移 cms_v2 的漏覆盖链路，优先兼容原字段、原状态值和原路由语义；参考 `modules/icp/controllers/infosec/DnsController.php`、`modules/api/controllers/icp/InfosecController.php`、`modules/api/controllers/icp/ViolationController.php::actionInfoSecDnsSync()`、`common/models/infosec/InfosecDns.php`；当前项目不能运行时依赖 cms_v2 的 `cms_db`，页面样式必须使用当前 ICP 后台模板体系，不能照搬 cms_v2 旧 AdminLTE 2 风格。
  - 最终决策：本版先做兼容迁移，不重新设计一套新接口。`infosec_dns` 以 cms_v2 表结构为基础，字段名和状态值保持兼容，只做必要的长度增强、索引增强、`third_id bigint` 和 `batch_no` 正式化；后台和 API 路由优先沿用 cms_v2 约定，确保后续机器人/插件/外部同步低成本接入。
