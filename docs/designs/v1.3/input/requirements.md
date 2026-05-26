## 优化旧入口、应用选择和应用授权边界

- 来源: Gitea #29
- 需求: 移除旧入口 `/site/index`。
- 需求: 移除 `/home/default/switch-application`，应用选择页只展示后端已过滤的可访问应用，点击应用直接跳转对应 `homeUrl`。
- 需求: 员工多应用授权来源改为 `staff` 表自身表达多个 `app_id`，不能再通过 `staff_role.app_id` 推导员工可访问应用。
- 需求: `staff_role.app_id` 只表示员工在该应用下绑定的角色上下文，不表示员工可访问哪些应用。
- 需求: 移除 `views/layouts/main.php` 旧模板及相关旧 sidebar/footer/样式方法，后台页面统一收敛到 ICP/AdminLTE 后台布局体系，应用选择页保持独立干净流程页。
- 边界: 应用选择页渲染前已完成应用过滤；前端不再通过切换接口二次提交 app_id。
- 边界: 角色权限查询仍按当前 app_id 查询 `staff_role`、`role`、`action`，但应用访问列表不能来自 `staff_role`。
- 边界: `type=99` 超级管理员也只能在 `staff` 表授权的 app_id 范围内生效。
