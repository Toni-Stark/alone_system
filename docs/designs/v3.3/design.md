# 设计文档 · v3.3

## 1. 整体方案概述

本版本采用“配置收敛 + Company 模块替换 + 删除旧运行面”的方式完成单应用化：以 `AppService::applications()` 和 `AppMenuService` 作为后台应用与菜单的运行时来源，把稳定的 `app_id=1` 从 ICP 语义收敛为 Company，新增轻量 `company` 后台模块承载默认入口页，并继续复用现有 `home/<module_name>/rbac/...` 上下文路由、`ModuleAdminContextResolver`、`ModuleMenuResolver`、`StaffBaseController` 和 RBAC 权限归一化能力。登录、Cookie、验证码、微信登录、员工身份解析不重做；因为可用应用只剩 Company，现有 `StaffAuthService` 和 `DefaultController::actionApplication()` 的单应用自动跳转逻辑可以直接复用。ICP、ISP、API、上传、信安漏覆盖、工具查询、日志 UI 等非 RBAC 运行模块从模块注册、URL 规则、菜单配置、Controller/View/Service/Model/Asset/Test 中同步移除，让旧 URL 落到 Yii 404 或统一错误页，而不是保留隐藏入口。

## 2. 涉及模块与改动范围

### 新建

- `modules/company/Module.php`
  - 新建 Company 后台模块，`controllerNamespace` 指向 `app\modules\company\controllers`。
- `modules/company/controllers/DefaultController.php`
  - 新建 Company 默认入口控制器，继承 `app\common\components\StaffBaseController`。
  - `actionIndex()` 只渲染 Company 占位页，依赖 `StaffBaseController` 完成登录态、应用授权、当前 action 权限或超级管理员规则校验。
  - 如 Company 默认页不希望新增权限点，可覆盖 `shouldCheckActionPermission()` 返回 `false`，但仍必须保留应用授权校验。
- `modules/company/views/default/index.php`
  - 新建空白或轻量占位页，使用 `module-admin` 布局上下文展示 Company 标题、面包屑和基础内容，不展示 ICP/ISP 数据。

### 修改

- `config/web.php`
  - `modules` 只保留 `home`、新增 `company`，删除 `icp`、`isp`、`api` 模块注册。
  - `defaultRoute` 可继续指向 `home/default/application`，由单应用跳转规则进入 `/company`；也可改成 `company/default/index`，但根路径仍应通过登录守卫和应用授权。
- `config/web-router.php`
  - 保留登录、验证码、微信登录、个人资料、退出、错误页、无权限页、`home/default/application`。
  - 保留 `home/<module_name>/rbac/<controller>/<action>` 到 `home/rbac/<controller>/<action>` 的上下文 RBAC 规则。
  - 新增 `company`、`company/default/index` 到 `company/default/index` 的路由规则。
  - 删除 `icp`、`isp`、`api`、`home/icp/upload/token`、`icp/infosec-dns/plugin-*`、`api/icp/*`、`api/infosec/*` 等非 RBAC 规则和 JSON public route 配置。
- `config/params.php`
  - `systemName` 调整为 Company 语义。
  - `visibleApps` 只保留 `company`。
  - `applications` 只保留 `app_id=1`，配置为 `module=company`、`label=Company`、`brand=Company`、`homeUrl=/company`。
  - 认证 Cookie 名称可暂不改，避免现有登录态兼容风险；如后续要改名，应作为单独迁移处理。
- `common/services/AppService.php`
  - `applications()` 默认返回 Company 单应用，固定 `app_id=1`。
  - 保留 `setApplicationsForTest()`，供 smoke test 覆盖应用清单。
- `common/services/menu/AppMenuService.php`
  - 删除 `IcpAsset` 依赖。
  - `groups.rbac` 保留部门管理、员工管理、岗位管理、权限管理、岗位授权五项，路由继续使用 `/home/rbac/...` 并由 `ModuleMenuResolver` 注入 `module_name=company`。
  - `modules` 删除 `icp`、`isp`，新增 `company`：
    - `moduleName=company`
    - `label=Company`
    - `defaultRoute=['/company/default/index']`
    - `layout='@app/views/layouts/module-admin'`
    - `assetClass=ModuleAdminAsset::class`
    - `bodyClass='module-admin-company'`
    - `brand` 的 `label`、`shortLabel`、`url`、`footer` 统一为 Company 语义
    - `items` 只挂载 RBAC group，不保留仪表盘、工具集合、日志、占位业务菜单。
- `common/services/rbac/RbacDefaults.php`
  - 保持 `DEFAULT_APP_ID=1`，语义改为 Company 默认应用范围。
  - 如需要提高可读性，可新增 `DEFAULT_APP_MODULE = 'company'` 常量，但不要改变现有 RBAC 表结构。
- `common/services/auth/ApplicationAccessService.php`
  - 保持授权算法不变：仅从 `AppMenuService::applications()` 遍历 Company，并继续校验员工状态、员工授权应用、模块存在性。
  - 删除旧应用后，授权到 ICP/ISP 但未授权 `app_id=1` 的员工自然得到空 `available_apps`，沿用 403 无可用应用逻辑。
- `common/services/auth/StaffAuthService.php`
  - 保持登录流程不变；确认 `loginResolvedStaff()` 在单应用下写入 Company 应用 Cookie，并返回 Company `redirect_url`。
  - 不再出现 `NEED_APP_SELECT`，除非测试覆盖临时注入多个应用。
- `modules/home/controllers/DefaultController.php`
  - 保持 `actionApplication()` 单应用自动跳转。
  - 确认无可用应用仍返回 403，不为旧 ICP/ISP 授权做兼容跳转。
- `views/layouts/module-admin/_navbar.php`
  - 当 `available_apps` 数量小于等于 1 时，不展示“切换应用”入口，或将入口指向 Company 默认页且不回到多应用选择体验。
  - 顶部品牌、当前模块名称和用户菜单继续读取 `moduleAdmin` 上下文。
- `views/layouts/module-admin/_sidebar.php`
  - 继续读取 `moduleAdminMenu`，不增加 Company 特判。
  - 过滤后如果普通员工没有 RBAC 菜单权限，应保持侧边栏空态稳定，不渲染旧业务入口。
- `views/layouts/module-admin/_footer.php`
  - 确认 footer 使用 Company 上下文，不再显示 ICP/ISP 文案。
- `modules/home/views/default/application.php`
  - 保留作为多应用兜底视图，但默认运行时不再展示；测试可以保留多应用覆盖。
  - 如保留页面文案，应去除 ICP/ISP 示例性文字。
- `modules/home/views/user/login.php`
  - 如页面标题、系统名、隐藏字段或脚本中有 ICP 文案，调整为 Company 或读取 `Yii::$app->name`。
- `README.md`
  - 更新运行说明、默认入口和后台模块描述，删除 ICP/ISP/API 示例入口。
- `tests/auth/ApplicationAccessSmoke.php`
  - 更新默认应用断言为 Company 单应用。
- `tests/auth/AuthServiceSmoke.php`
  - 更新登录后 `redirect_url`、`available_apps`、单应用选择逻辑断言。
- `tests/auth/RbacPermissionSmoke.php`、`tests/auth/SuperAdminPermissionSmoke.php`
  - 将上下文路由从 `home/icp/rbac/...`、`home/isp/rbac/...` 调整为 `home/company/rbac/...`，权限归一化仍断言为 `home/rbac/...`。
- `tests/rbac/ModuleAdminContextResolverSmoke.php`
  - 删除 ICP/ISP 上下文断言，新增 Company 上下文断言。
- `tests/rbac/ModuleMenuResolverSmoke.php`
  - 删除 ICP/ISP、工具集合、备案查询、IP 查询、日志等菜单断言。
  - 新增 Company 只含 RBAC 管理菜单、RBAC active state 和权限过滤断言。
- `tests/menu/AppMenuServiceSmoke.php`
  - 默认应用断言更新为仅 Company。
  - 模块配置断言更新为 `company`，并确认不存在 ICP/ISP 模块配置。
- `tests/rbac/RouteContextHelperSmoke.php`、`tests/rbac/ModuleAdminLayoutSmoke.php`
  - 将示例上下文改为 Company，保留旧 legacy internal RBAC path 404 的断言。
- `tests/auth/GlobalLoginGuardStaticCheck.php`、`tests/auth/LoginStaticCheck.php`、`tests/auth/WechatOpenLoginStaticCheck.php`
  - 同步删除 API/ICP 上传 public route 预期，保留认证相关 public route。

### 删除

- `modules/icp/`
  - 删除 ICP Module、Controller、View、layout partial、ICP 专属 `MenuHelper`。
- `modules/isp/`
  - 删除 ISP Module、Controller、View。
- `modules/api/`
  - 删除非 RBAC API Module、Controller、View。
- `modules/home/controllers/icp/`
  - 删除 ICP 上传 token Controller。
- `assets/IcpAsset.php`
  - 删除 ICP 专属 AssetBundle。
- `web/css/icp/`
  - 删除 ICP 专属样式。
- `common/services/icp/`
  - 删除 ICP 备案查询、开放 API 客户端等业务服务。
- `common/services/infosec/`
  - 删除信安漏覆盖接收、查询、导出、同步、fixture 等业务服务。
- `common/services/upload/QiniuUploadTokenService.php`
  - 删除 ICP 上传 token 服务。
- `common/services/plugin/ChromePlugService.php`
  - 删除信安插件任务/结果相关服务。
- `common/models/infosec/`
  - 删除信安漏覆盖运行模型。
- `common/models/isp/`
  - 删除 ISP 业务模型。
- `common/services/backend/BackendRequestContextService.php`
  - 如仅被 ICP/API/信安链路使用，删除；若仍被登录/RBAC/公共错误处理引用，则保留并收窄职责。
- `common/services/applog/AppLogQueryService.php`
  - 删除日志 UI 查询服务；保留 `AppLogService`、`AppAccessLog`、`AppErrLogs` 作为访问日志和错误日志写入链路。
- `commands/InfosecDnsFixtureController.php`
  - 删除信安 fixture 命令。
- 非 RBAC smoke/static tests
  - 删除 `tests/icp/`、`tests/infosec/`、`tests/upload/`、`tests/plugin/`。
  - 删除只覆盖日志 UI 查询的 `tests/applog/AppLogStaticCheck.php`；保留验证写入链路的 `AppLogServiceSmoke.php` 并改成 Company/RBAC 场景。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

本版本不新增对外 API，不修改登录、验证码、微信登录、个人资料、登出、RBAC 表单提交等保留接口的请求/响应格式；但会删除非 RBAC API 和插件回调运行入口。删除后，未登录请求仍先经过全局登录守卫，已登录请求由 Yii URL 解析进入 404 或统一错误页。

### 删除的 HTTP 入口

| 路径 | 方法 | 原用途 | 新行为 | 鉴权与错误 |
| --- | --- | --- | --- | --- |
| `/api/infosec/received` | `POST` | 信安漏覆盖数据接收 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/api/icp/infosec/received` | `POST` | ICP 兼容信安数据接收 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/api/infosec/result` | `GET,POST` | 信安结果查询 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/api/icp/infosec/result` | `GET,POST` | ICP 兼容信安结果查询 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/api/icp/violation/info-sec-dns-sync` | `GET,POST` | 信安 DNS 同步 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/icp/infosec-dns/plugin-task` | `GET,POST` | Chrome 插件任务 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/icp/infosec-dns/plugin-result` | `POST` | Chrome 插件结果回写 | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |
| `/home/icp/upload/token` | `GET,POST` | ICP 上传 token | 删除路由和 Controller | 未登录按全局守卫返回 401/登录跳转；已登录 404 |

### 保留的页面和表单入口

| 路径 | 方法 | 请求/响应 | 鉴权要求 |
| --- | --- | --- | --- |
| `/company`、`/company/default/index` | `GET` | 返回 Company 默认入口 HTML | 需登录、员工状态启用、授权 Company 应用；默认页 action 权限按实现选择是否豁免 |
| `/home/company/rbac/department/<action>` | `GET,POST` | 沿用现有部门管理页面/表单/AJAX 响应 | 需 Company 应用授权和对应 RBAC 权限；超级管理员在 Company 当前应用内可绕过 action 权限 |
| `/home/company/rbac/staff/<action>` | `GET,POST` | 沿用现有员工管理页面/表单/AJAX 响应 | 同上 |
| `/home/company/rbac/role/<action>` | `GET,POST` | 沿用现有岗位管理页面/表单/AJAX 响应 | 同上 |
| `/home/company/rbac/action/<action>` | `GET,POST` | 沿用现有权限管理页面/表单/AJAX 响应 | 同上 |
| `/home/company/rbac/auth/<action>` | `GET,POST` | 沿用现有岗位授权页面/表单/AJAX 响应 | 同上 |

## 5. 关键技术决策

- 选择新增 `company` 模块，而不是把 ICP 改名为 Company。
  - 原因：PRD 要求删除非 RBAC 业务运行代码。复用 ICP 模块会保留大量 ICP Controller/View/Asset/路由语义，容易形成“隐藏入口而非删除”的交付风险。
- 选择保留 `app_id=1`，只改变应用语义为 Company。
  - 原因：`RbacDefaults::DEFAULT_APP_ID`、员工授权、岗位权限和超级管理员判断当前都以 `app_id=1` 作为默认范围；保持 ID 稳定可以避免 DB 迁移和历史 RBAC 权限点整体失效。
- 选择继续使用 `home/<module_name>/rbac/...` 上下文路由。
  - 原因：现有 `RouteContextHelper`、`ModuleMenuResolver`、`RbacService::normalizePermissionRoute()` 已能把 `home/company/rbac/staff/index` 归一为 `home/rbac/staff/index`，可在模块语义变化时保留历史 RBAC action 权限。
- 选择不删除 `home/default/application`。
  - 原因：它仍是登录成功后的统一入口和无可用应用 403 处理点。单应用时该 action 已自动跳转，保留可以降低登录链路改造风险。
- 选择删除 API/module 路由而不是兼容跳转。
  - 原因：旧业务页面和公开 API 不属于 Company/RBAC 依赖，兼容跳转会让旧 URL 继续成为可承诺入口；删除后由统一 404/错误页兜底更符合“运行代码删除”的边界。
- 选择保留日志写入模型和 `AppLogService`，删除日志管理页面。
  - 原因：可观测性要求访问 Company/RBAC 和错误场景继续写日志，但 PRD 明确访问日志、错误日志不再作为 Company 侧边栏入口。写入链路是基础设施，查询 UI 是非 RBAC 后台功能。
- 选择不做数据库迁移。
  - 原因：历史业务表和已执行迁移不在强制 DROP 范围；本版本只删除运行代码和入口，避免因 DROP 表影响审计、回滚或遗留数据排查。

不可逾越边界：

- 不保留 ICP、ISP、API、信安、工具查询、上传 token、插件回调的可运行 Controller 或 URL 规则。
- 不把非 RBAC 功能挂到 Company 隐藏菜单、占位菜单或快捷入口。
- 不改变登录认证本身的账号密码、验证码、Cookie token、微信登录规则。
- 不改变 RBAC 数据模型、权限点表达方式、岗位授权关系表结构。
- 不因为 Company 默认页需要落地而绕过应用授权校验。

## 6. 风险与注意事项

- 现有员工授权数据风险：如果存量员工没有 `app_id=1` 授权，登录后会进入无可用应用 403。实现前需要确认当前生产数据中 `app_id=1` 是否就是主要授权应用；如不是，应另行安排一次数据修正或初始化脚本，但不在本设计的 DB 变更范围内。
- 默认页权限风险：`Company DefaultController` 如果继承 `StaffBaseController` 且开启 action 权限校验，需要为 `company/default/index` 准备权限点；如果选择豁免 action 权限，必须只豁免默认页 action，不能影响 RBAC 页面。
- 菜单过滤风险：普通员工无 RBAC 权限时 Company 侧边栏可能为空，需要确认布局在空菜单下不报错、不展示旧菜单、不产生无意义分组。
- 测试断言风险：现有 smoke tests 大量硬编码 ICP/ISP、工具集合和 API public routes，必须同步更新或删除，否则会阻塞计划阶段后的验证。
- 类引用清理风险：删除 `modules/icp`、`modules/api`、`IcpAsset`、信安/ICP 服务后，要用 `rg` 扫描命名空间、类名、路由字符串和 asset 引用，避免留下 autoload 找不到类的运行时错误。
- 路由删除顺序风险：先删除 URL 规则和模块注册，再删除 Controller/View，可以尽早暴露遗漏引用；最终旧 URL 应由 Yii 404 或统一错误页处理，不应命中空白 Controller。
- 公共日志链路风险：删除日志 UI 时不要误删 `AppLogService::addStaffAccessLog()`、`AppLogService::addExceptionLog()` 依赖的模型和基础写入逻辑，否则会影响访问日志与错误日志可观测性。
- 品牌文案残留风险：`README`、登录页、Company 默认页、导航、页脚、测试 fixture 中可能仍有 ICP Platform/ISP Platform 文案，需要全局扫描并只保留历史文档中的版本记录。
- Cookie 命名兼容风险：认证 Cookie 名称仍包含 `icp_` 前缀。为了避免强制登出和跨环境兼容问题，本版本建议暂不改名；若产品要求彻底品牌清理，应拆为独立版本处理 Cookie 迁移。
- 未登录旧 URL 行为风险：全局登录守卫运行在 Yii request 前置阶段，未登录访问旧 API/页面时可能先得到登录跳转或 JSON 401，而不是 404；这属于认证优先的现有安全行为，已登录访问旧 URL 应验证为 404/统一错误页。
