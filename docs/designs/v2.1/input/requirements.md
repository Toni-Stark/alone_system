## 已实现后台页面样式对齐 cms_v2

- 描述：对当前 icp_platform 已实现的后台页面做样式统一与视觉对齐，参考 cms_v2 的业务页面观感，但必须使用 Bootstrap v4 和 AdminLTE 3.2.0 来实现。
- 来源: Gitea #46
- 标题: 对齐cms_v2的样式. 使用bootstrap v4 和 adminlte3.2.0来操作
- issue整理:
  - 做什么：梳理并优化当前项目已经实现的页面样式，重点覆盖 RBAC 页面、ICP 工具集合/工具助手页面、信安漏覆盖列表页面，使其在筛选区、列表区、按钮、表格、状态标签、分页、空状态和批量操作等视觉与交互层面更接近 cms_v2 的业务操作页面体验。
  - 边界：技术栈必须基于当前项目 Bootstrap v4、AdminLTE 3.2.0、Font Awesome 和现有 module-admin/ICP 后台布局；除登录页外，当前已实现后台页面都按本版样式准则处理；不能引入或照搬 cms_v2 的旧 AdminLTE 2/Bootstrap 3 资源，不能破坏已实现的路由、API、RBAC、漏覆盖同步和工具查询业务逻辑。
  - 最终决策：本版先处理 icp_platform 已经实现的页面，包括 RBAC、工具助手/工具集合和漏覆盖列表；以样式与布局统一为主，不新增业务能力。
