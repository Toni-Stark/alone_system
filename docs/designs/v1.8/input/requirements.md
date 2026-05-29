## 工具集合增加备案号查询功能

- 来源: Gitea #38
- 描述: 在 ICP 模块的工具集合中新增备案号查询功能，参考 cms_v2 的备案查询实现，让用户输入域名列表后，系统调用后端 OpenAPI 查询并返回每个域名对应的备案号。
- issue整理:
  - 做什么: 将当前 ICP 工具集合中的“备案查询”从占位菜单改为真实页面，提供域名列表输入、查询按钮、域名行数提示和查询结果表格；后端按域名逐条调用备案状态接口并返回“域名 / 备案号”结果。
  - 边界: 本版只做“域名 -> 备案号”查询，不做备案详情、机构查询、IP 查询变更、数据库落库、查询记录保存或旧 `/tools/beian` 路由兼容；页面使用当前 AdminLTE 3 / Bootstrap 4 布局，不照搬 cms_v2 的 Bootstrap 3 页面结构。
  - 最终决策: 功能链路参考 `cms_v2/modules/icp/controllers/ToolsController.php::actionBeian()`、`cms_v2/modules/icp/views/tools/beian.php`、`cms_v2/modules/icp/views/tools/beian_table.php`、`cms_v2/web/static/icp/js/tools/beian.js`、`cms_v2/common/services/wcc/ToolsService.php`；当前项目需要新增自己的 OpenAPI/WCC 查询服务和配置项，不能硬编码 API 地址、app_id、app_key。
