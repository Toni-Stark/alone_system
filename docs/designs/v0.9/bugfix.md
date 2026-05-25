# Bugfix

## 菜单配置继续分散，未真正统一维护

- 反馈: 已移除 `rbacModuleContexts`，但菜单仍分散在公共 RBAC 菜单组、ICP 模块菜单、Beian 模块菜单等多个位置，和“菜单统一到一个地方维护”的目标不一致。
- 处理: 将后台菜单收敛到单一配置入口 `config/admin-menu.php`，统一维护 `groups` 与 `modules`。`ModuleMenuResolver` 只读取该配置，不再读取 `modules/{module}/config/menu.php`。
- 清理: 删除 `common/services/rbac/RbacMenuGroup.php`、`modules/icp/config/menu.php`、`modules/beian/config/menu.php`，并更新静态检查禁止模块级菜单配置回流。
