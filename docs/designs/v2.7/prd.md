# v2.7 PRD

## 功能概述

本版本围绕项目配置项规整与代码结构优化展开，目标是在不改变现有登录、应用选择、ICP/ISP 模块访问、信安漏覆盖 API、后台列表、导出、插件任务和插件结果行为的前提下，收敛配置职责、清理已过时的环境变量配置入口、统一公共路由与 URL 规则维护方式，并拆分信安漏覆盖控制器中过重的业务和上下文逻辑。实现后，`config/params.php` 只保留全局稳定配置和不会频繁按环境变化的基础信息；`infosecDns`、`infosecApi`、`wccOpenApi` 等运行配置通过 Yii 原有 `params-local.php` 机制覆盖；信安漏覆盖接口凭证统一来自 `isp_merchant` 表；公共上下文、请求参数、分页、商户身份等重复逻辑沉淀到可复用入口。

## 用户故事

1. 作为项目维护人员，我希望全局配置和环境配置边界清晰，以便新增运行参数时不再把环境差异、测试夹具和稳定系统信息混在同一个文件中。
2. 作为业务模块开发人员，我希望应用配置、菜单配置、公共路由和 URL 规则有统一维护入口，以便继续新增模块或路由时能快速定位并降低漏改风险。
3. 作为信安漏覆盖模块开发人员，我希望控制器只负责请求编排和响应输出，以便列表、导出、批量状态、插件任务、插件结果和公共上下文逻辑可以分别维护和测试。
4. 作为运维或安全维护人员，我希望外部信安 API 的可信商户凭证统一来自 `isp_merchant` 表，以便避免旧环境变量 client 与商户表凭证并存造成误配置或越权风险。

## 功能详细说明

### 1. 配置文件职责规整

#### 前端行为

- 本项不新增页面、不改变后台视觉样式、不改变 ICP/ISP 应用入口展示。
- 登录页、应用选择页、ICP/ISP 后台、信安漏覆盖列表、导出和插件相关入口在配置规整前后应保持相同访问结果。

#### 业务规则

- `config/params.php` 只保留全局稳定配置和不会随部署环境频繁变化的基础参数，例如系统名称默认值、版本默认值、静态结构、可见应用默认集合、应用基础元数据和认证公共结构。
- 从 `params.php` 移出 `infosecDns`、`infosecApi`、`wccOpenApi` 这类按环境调整的运行配置，并通过 `config/params-local.php` 或对应环境目录下的 `params-local.php` 覆盖。
- 移除 `params.php` 中自定义 `$envInt`、`$envBool`、`$envJsonArray`、`getenv()` 读取运行配置的模式，优先使用 Yii 已有配置文件合并机制。
- `infosecDnsFixture` 不再放入全局稳定配置；夹具发送端所需的 `baseUrl`、`receivePath`、`timeout`、`batchLimit`、`clients` 等仅作为本地或测试环境配置存在。
- `config/web.php` 当前已经支持 `params-local.php` 覆盖，规整后应继续使用该机制，不引入新的环境变量解析层或配置中心依赖。

#### 边界条件

- 默认配置必须保留安全可启动结构，缺少本地覆盖时应用不应因数组 key 缺失直接报错。
- 环境相关配置迁移后，读取方应继续通过 `Yii::$app->params[...]` 获取最终合并结果，不要求业务代码直接 require 本地配置文件。
- 迁移不得提交真实生产密钥、真实外部 API 地址或生产商户 secret。
- 夹具配置迁出后，console 夹具命令缺少本地配置时应继续给出明确错误，而不是静默使用生产或空凭证。

### 2. 应用与菜单配置维护入口统一

#### 前端行为

- 应用选择页仍展示当前员工可访问应用，不展示未授权应用。
- ICP/ISP 后台品牌、菜单层级、默认入口、系统管理分组、访问日志和错误日志应用筛选展示不因配置入口调整而变化。

#### 业务规则

- 应用元数据和菜单元数据应统一到清晰的维护入口，避免 `params.php` 维护应用基础信息而 `AppMenuService` 维护菜单与部分模块元数据的长期双入口状态。
- `AppMenuService::applications()` 当前仍从 `Yii::$app->params['applications']` 标准化应用配置；本版本应明确应用配置最终来源，保证应用 ID、module、label、brand、homeUrl、description 等字段只需在一个业务配置入口维护或通过一个服务输出。
- 调用方继续通过公共服务获取标准化应用定义，不回退到直接读取 `Yii::$app->params['applications']` 的散落模式。
- 应用定义只描述应用本身，不承担当前员工授权判断；授权应用过滤仍由现有身份、员工状态、授权 app_id 和模块注册状态共同决定。

#### 边界条件

- 必须兼容当前应用 ID 1 对应 ICP、应用 ID 2 对应 ISP 的既有语义。
- 应用配置 key 是 app_id 或配置内包含 `app_id` 的历史形态应继续被标准化。
- 不能因为应用配置集中化而绕过 `ApplicationAccessService`、`staffAuth` 或 RBAC 相关授权逻辑。

### 3. 公共路由与 URL 规则拆分

#### 前端行为

- 登录、验证码、微信开放平台登录配置、微信登录回调、退出登录、错误页、信安漏覆盖外部 API、插件任务和插件结果接口的访问表现保持不变。
- 受保护后台页面在未登录时仍跳转登录页；JSON/API 请求未登录时仍返回 JSON 401 结构。

#### 业务规则

- `auth.publicRoutes` 与 `GlobalLoginGuard` 内部 `jsonPublicRoutes` 应收敛为单一公共路由来源，避免公开入口分散在配置和组件默认属性中。
- 公共路由需要区分普通公开页面、外部 API 公开入口和需要 JSON 响应的公开入口；如保留分类，也应由同一配置或同一服务输出给 `GlobalLoginGuard` 使用。
- `config/web.php` 中 URL 规则应按职责拆分，至少区分 home/rbac 路由、ICP 兼容路由、信安漏覆盖插件路由、外部 API 路由和默认模块入口，降低继续新增规则时的阅读成本。
- 拆分后的 URL 规则仍由 Yii `urlManager.rules` 消费，不能改变 pretty URL、HTTP method 限制、兼容路径或路由目标。

#### 边界条件

- `home/default/forbidden` 和 `home/default/application` 等受保护页面不得被误加入公开路由。
- `icp/infosec-dns/plugin-task`、`icp/infosec-dns/plugin-result` 仍需支持插件 JSON 访问语义和 CSRF 边界，未登录 JSON/API 请求响应格式不得退化成 HTML 跳转。
- `/api/infosec/received`、`/api/icp/infosec/received`、`/api/infosec/result`、`/api/icp/infosec/result`、`/api/icp/violation/info-sec-dns-sync` 等兼容入口必须保持可访问。

### 4. 信安 API 凭证来源清理

#### 前端行为

- 本项不直接影响前端页面。
- 外部系统调用信安漏覆盖接收与结果接口时，请求路径、签名字段、错误码和响应结构保持现有兼容。

#### 业务规则

- 清理 `params['infosecApi']['clients']` 旧环境配置入口，服务端接收鉴权的可信凭证统一来自 `isp_merchant` 表。
- `InfosecDnsApiAuthService` 不再在商户表未命中时回退读取 `Yii::$app->params['infosecApi']['clients']`。
- app key、secret、商户 ID、启用状态、是否允许夹具状态字段等鉴权上下文以 `isp_merchant` 表记录为准。
- 请求体中的 `merchant_id` 继续不得作为可信商户来源，认证成功后的可信商户 ID 只能来自商户凭证记录。
- `infosecApi.receiveBatchLimit` 这类运行限制可以继续作为环境配置存在，但不再与服务端可信 client 凭证混在同一配置段中。

#### 边界条件

- 已禁用、缺少 secret、缺少有效 merchant_id 或 app key 不存在的商户凭证必须继续鉴权失败。
- 签名时间窗口、nonce 防重放、签名 base string、错误日志敏感信息过滤和响应错误码不得因凭证来源调整而放宽。
- fixture console 发送端仍可在本地配置中维护发送用 client，但这只服务测试发送，不作为服务端接收鉴权的可信 client 配置。

### 5. 信安漏覆盖控制器职责拆分

#### 前端行为

- 信安漏覆盖列表、筛选、分页、商户选择、导出、批量状态处理、audit-helper、插件 iframe、插件任务和插件结果交互保持现有表现。
- 插件任务获取和插件结果提交仍返回现有 JSON 结构，包括 `success`、`code`、`message`、`data`。

#### 业务规则

- `modules/icp/controllers/InfosecDnsController.php` 当前约 897 行，混合列表、导出、批量状态、audit-helper、插件 iframe、插件任务、插件结果、token/nonce、商户上下文和基础参数清洗逻辑；本版本应按职责拆分到服务、trait、基类或专用 helper。
- 控制器保留请求入口、HTTP method 约束、响应格式和少量编排逻辑；复杂业务决策下沉到信安漏覆盖相关服务。
- 插件 token 签发、ticket 校验、submit nonce 防重放、任务 payload 构造、插件结果判定、插件事件日志记录等应从控制器私有方法中抽离为可测试的插件服务或 helper。
- 列表筛选、导出和批量状态处理继续复用现有 `InfosecDnsQueryService`、`InfosecDnsExportService`、`InfosecDnsAuditHelperService` 等服务，不新增重复查询逻辑。
- JSON 结果规范化、错误码、错误日志上下文和敏感信息过滤应保持现有约定。

#### 边界条件

- 不做大规模业务重写，不改变信安漏覆盖现有状态枚举、插件状态流转、缓存 key 语义、token TTL、submit nonce TTL、默认 data_type 或 result 判定规则。
- 插件接口继续关闭 CSRF 并以 JSON 响应；非插件后台动作继续沿用后台控制器既有保护。
- 控制器拆分后，接口路径、action 名称、HTTP method、视图渲染参数和导出文件行为必须兼容。

### 6. 公共后台上下文与基础清洗逻辑复用

#### 前端行为

- 访问日志、错误日志和信安漏覆盖列表中的商户筛选、分页大小、当前身份上下文展示结果保持不变。

#### 业务规则

- `SystemController` 与 `InfosecDnsController` 重复的 `requestParams`、`merchantContext`、`staffIdentity`、`pageSize`、`positiveInteger` 等逻辑应沉淀到公共基类、trait 或上下文服务中。
- 公共上下文应能表达当前登录员工、当前员工商户 ID、是否超级管理员、请求选择的商户 ID、可选商户列表和操作人上下文。
- `requestParams` 应兼容 GET、POST 和 JSON body 合并场景；不同控制器对 JSON body 的需求可以通过公共方法参数或覆盖点表达。
- `pageSize` 继续保留默认 20、最大 100 的约束，并输出稳定分页参数。
- 多个服务中重复的 `trimScalar` 等基础清洗逻辑可短期按可控范围统一为 helper 或基础服务，避免新增重复实现。

#### 边界条件

- 普通员工不得通过请求参数选择其他商户；超级管理员选择不存在或无效商户时应保持现有安全语义。
- 商户列表查询异常时不得导致页面整体不可用，应保留现有兜底结果。
- 公共 helper 不能引入对 Web 请求上下文的强依赖，避免 console 或测试场景无法复用。

## 非功能需求

### 兼容性

- 不改变现有登录、应用选择、ICP/ISP 模块访问、信安漏覆盖 API 与插件接口的 URL、HTTP method、响应结构和核心业务语义。
- 配置迁移后，业务代码仍通过 `Yii::$app->params` 读取最终配置，不要求调用方感知本地覆盖文件位置。
- 旧的环境变量 client 配置不再作为服务端鉴权来源；如测试依赖旧入口，应同步调整为写入或模拟 `isp_merchant` 表凭证。

### 安全性

- 外部信安 API 鉴权必须以商户表可信凭证为准，不信任请求体商户 ID，不保留服务端环境变量 client 回退。
- 公共路由规整不得扩大匿名访问范围；插件和 API JSON 响应边界不得削弱登录守卫。
- 配置文件和文档不得提交真实 secret、真实生产 API 地址或生产商户凭证。

### 性能

- 配置和菜单读取应保持数组级处理和单请求内可缓存，不引入额外远程请求。
- 控制器拆分不得增加后台列表、导出、插件任务和插件结果接口的无意义数据库查询。
- 商户上下文和可选商户列表查询应保持现有筛选范围，避免普通员工请求加载全量商户数据。

### 可维护性

- 配置文件命名和结构应清晰表达全局默认、环境覆盖、夹具发送端配置、外部 API 限制和业务应用定义之间的区别。
- URL 规则、公共路由和菜单应用配置应有明确入口，避免长期双写或散落在控制器、组件默认属性和配置文件中。
- 信安漏覆盖控制器拆分应优先选择现有服务边界和公共基类能力，不为单个方法创建过度抽象。

### 可观测性与验收

- 验收需覆盖配置加载、`params-local.php` 覆盖、公开路由、受保护路由、API JSON 未登录响应、信安 API 鉴权、商户表凭证、夹具命令缺配置错误、信安漏覆盖列表、导出、批量状态、插件任务和插件结果。
- 静态检查应能发现 `config/params.php` 中残留 `getenv()` 运行配置解析、残留 `infosecApi.clients` 服务端凭证配置、残留 `infosecDnsFixture` 全局配置、业务代码绕过公共入口直接散落读取应用配置等问题。
- 拆分后的公共上下文和插件服务应具备 smoke 或静态检查覆盖，确保行为与拆分前一致。
