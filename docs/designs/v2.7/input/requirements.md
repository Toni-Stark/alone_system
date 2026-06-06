## 配置项规整与代码优化

- 来源: Gitea #57
- 描述: 对当前项目配置项和代码结构进行直接优化，解决配置项混杂、业务逻辑散落、控制器职责过重、公共上下文逻辑重复等问题。
- issue整理:
  - 做什么: 排查并优化 `config/params.php`、`config/web.php`、认证公共路由、应用/菜单配置、信安漏覆盖控制器与公共上下文逻辑，使配置职责更清晰、业务逻辑更集中、代码复用更稳定。
  - 边界: 本版需要直接产出代码优化；不做大规模业务重写，不改变已有登录、应用选择、ICP/ISP 模块访问、信安漏覆盖 API 与插件接口的既有行为。
  - 最终决策: 先基于现有代码完成配置和代码排查，再按可控范围做 v2.7 优化。

## 排查结论

- `config/params.php` 同时承载系统基础信息、应用入口、外部 API、信安漏覆盖、夹具、认证、公共路由等多类内容，职责过宽。
- `params.php` 中 `applications` 仍由 `AppMenuService::applications()` 读取，应用元数据和菜单元数据分别在 `params.php` 与 `AppMenuService` 维护，维护入口不够统一。
- `params.php` 中仍保留 `infosecApi.clients` 环境配置入口，而实际已引入 `isp_merchant` 表作为商户凭证来源，旧 env client 与新表逻辑并存，容易误导维护。
- `params.php` 当前通过自定义 `$envInt`、`$envBool`、`$envJsonArray` 和 `getenv()` 读取运行配置，这和 Yii 已有配置体系重复。
- `infosecDnsFixture` 属于数据生成/测试夹具配置，不属于全局稳定配置，不应该放在 `params.php`。
- `infosecDns`、`infosecApi`、`wccOpenApi` 属于会按环境调整的运行配置，应移动到 `params-local.php` 维护。
- `auth.publicRoutes` 在 `params.php` 维护，`GlobalLoginGuard` 内还有 `jsonPublicRoutes`，公共路由来源分散。
- `config/web.php` 中 URL 规则较多，API、ICP 兼容路由、插件路由、home/rbac 路由全部内联，后续继续增加模块时可读性会变差。
- `modules/icp/controllers/InfosecDnsController.php` 约 897 行，混合列表、导出、批量状态、audit-helper、插件 iframe、插件任务、插件结果、token/nonce、商户上下文等职责，控制器过重。
- `modules/icp/controllers/SystemController.php` 与 `InfosecDnsController.php` 重复 `requestParams`、`merchantContext`、`staffIdentity`、`pageSize`、`positiveInteger` 等逻辑。
- 多个服务重复 `trimScalar` 等基础清洗逻辑，短期可接受，但后续可以统一为 helper 或基础服务。

## 用户补充边界

- 清理 `infosecApi.clients`，商户接口凭证统一走 `isp_merchant` 表。
- `infosecDnsFixture` 不放在 `params.php`，它只是数据生成配置。
- `params.php` 只负责全局配置和不会改动的配置信息。
- 需要改动、按环境调整的配置放到 `params-local.php`。
- `infosecDns`、`infosecApi`、`wccOpenApi` 全部从 `params.php` 移到 `params-local.php`。
- 移除 `getenv()` 这种自定义环境变量配置方式，使用 Yii 原有配置文件机制。
