## 工具集合增加 IP 对比查找工具

- 来源: Gitea #37
- 描述: 在 ICP 模块的工具集合中新增 IP 对比查找工具，参考 cms_v2 的 IP 查找实现，让用户输入 IP 段和待查 IP 列表后，可分别输出在 IP 段中的 IP 和不在 IP 段中的 IP。
- issue整理:
  - 做什么: 将当前 ICP 工具集合中的“IP 查询”从占位菜单改为真实页面，提供 IP 段输入、待查 IP 输入、结果输出，以及“在 IP 段中”“非 IP 段中”两个查找操作。
  - 边界: 本版只处理 IPv4 本地对比，不接入数据库、不调用外部 API、不恢复备案查询或机构查询；页面需要使用当前项目 ICP 后台 AdminLTE 3 / Bootstrap 4 布局，不照搬 cms_v2 的旧 Bootstrap 3 样式。
  - 最终决策: 功能逻辑参考 `cms_v2/modules/icp/controllers/ToolsController.php`、`cms_v2/modules/icp/views/tools/ip.php`、`cms_v2/web/static/icp/js/tools/ip.js`；当前项目落到 ICP 工具集合菜单和当前模块布局中，建议新增 `/icp/tool/ip-query` 页面和对应前端脚本。
