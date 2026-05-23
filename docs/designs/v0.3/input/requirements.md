# 新功能需求

## 参考 cms_v2 同步 home/RBAC 管理能力

- 来源: Gitea #6
- 目标: 参考 `../cms_v2` 的 RBAC 实现，在当前平台 `v0.3` 中同步 home/RBAC 管理能力。
- 范围: 部门管理、员工管理、角色管理、角色授权、菜单权限/action 管理。
- 数据结构: 按 `../cms_v2/docs/mysql/home.md` 中 RBAC 相关表结构迁移，至少包含 `action`、`department`、`role`、`role_action`、`staff`、`staff_role`。
- 后端能力: 同步并适配 `common/models/rbac/*` ActiveRecord 与 `common/services/rbac/RbacService` 的核心能力，适配当前 Yii2 Basic 项目命名空间和配置。
- 页面能力: 同步并适配 `modules/home/controllers/rbac/*`、`modules/home/views/rbac/*` 与 `web/static/home/js/rbac/*`，保证 RBAC 管理页可访问、可维护基础数据。
- 入口方式: `home` 不作为独立可见应用入口；RBAC 管理入口注入当前后台侧边栏。
- 权限拦截: 本版本先完成 RBAC 管理页和授权数据维护，不强制拦截 `icp`、`beian` 业务页面；预留后续菜单过滤和按钮权限判断接入点。
- 非目标: 不同步完整登录闭环、验证码、OAuth/企微绑定、商户切换、旧系统无关 home/system/wechat 功能；登录和用户会话闭环由 issue #5 或后续版本承接。
- 验收: RBAC 相关表可迁移，部门/员工/角色/授权页面可渲染并完成基础增删改/启停/绑定操作，现有 `/`、`/icp`、`/beian`、`/api` 路由不回退。
