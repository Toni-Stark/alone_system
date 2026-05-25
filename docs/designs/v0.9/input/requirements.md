# Requirements

## 优化 RBAC 公共模板上下文与菜单维护方式

- 需求: 去除当前繁琐的 `rbacModuleContexts` 上下文声明，改造为“菜单集中维护 + 上下文自动推导”的约定式方案。
- 来源: Gitea #23
- 说明: 菜单仍需要集中维护，便于全局查找、复用和审计；模块上下文应从 `/home/{module}/rbac/*` 路径和集中菜单配置自动推导，`params['rbacModuleContexts']` 不再作为配置入口。
- 边界: 公共 RBAC 菜单作为公共菜单组被 ICP、Beian 等模块引用；模板只消费最终展开后的 `moduleAdmin` 上下文和菜单，不关心配置来源。
