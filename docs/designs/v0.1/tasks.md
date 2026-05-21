# Tasks - v0.1

## task-01 · 初始化 Yii2 Basic 依赖与入口
- 状态: pending
- 依赖: 无
- 文件范围:
  - composer.json (新建)
  - yii (新建)
  - web/index.php (新建)
  - .gitignore
- 关键约束:
  - 不能把 `cms_v2/` 加入 Composer autoload、include_path 或运行入口。
  - 必须以当前仓库根目录作为 Yii2 Basic 项目根目录。
- 任务目的: 建立 PRD/design 要求的可安装、可启动 Yii2 Basic 新项目基线。
- 实现入口: 新建
- 期望行为: 当前目录具备 Yii2 Basic 最小依赖声明、Web 入口和 Console 入口，入口只加载新项目配置。
- 范围边界:
  - 必须: `composer.json` 声明 Yii2 Basic 所需依赖，并包含 AdminLTE 3.2 本地资源相关依赖。
  - 不能: 复用旧 advanced 模板入口、旧环境初始化脚本或旧业务依赖。
  - 不做: 不创建数据库连接配置、不执行旧业务 migration、不迁移旧模块代码。
- 验收标准:
  1. `test -f composer.json && test -f yii && test -f web/index.php` -> 退出码为 0
  2. `grep -R "cms_v2" composer.json yii web/index.php` -> 无匹配
  3. `grep -n "config/web.php" web/index.php` -> 至少输出 1 行

## task-02 · 建立最小应用配置与模块注册
- 状态: pending
- 依赖: task-01
- 文件范围:
  - config/web.php (新建)
  - config/console.php (新建)
  - config/params.php (新建)
- 关键约束:
  - 不能注册 `admin`、`cms`、`company`、`oauth`、`wechat` 或其他旧模块。
  - 必须只注册 `home`、`icp`、`beian`、`api` 四个 v0.1 边界模块。
- 任务目的: 对应设计文档的配置与入口设计，确定 v0.1 模块白名单和基础参数。
- 实现入口: 新建
- 期望行为: Web 配置可以加载四个新模块、基础组件和占位路由，参数记录系统名称、版本、可见应用和默认商户上下文。
- 范围边界:
  - 必须: `params.php` 包含系统名称、`v0.1`、可见应用 `icp`/`beian` 和默认 `defaultMerchantId` 占位值。
  - 不能: 配置旧业务通配路由、旧数据库组件或旧模块命名空间。
  - 不做: 不实现真实 RBAC、菜单权限过滤、商户切换或接口签名鉴权。
- 验收标准:
  1. `php -l config/web.php && php -l config/console.php && php -l config/params.php` -> 均输出 `No syntax errors detected`
  2. `grep -E "'(home|icp|beian|api)'" config/web.php | wc -l` -> 输出不少于 4
  3. `grep -E "'(admin|cms|company|oauth|wechat)'" config/web.php` -> 无匹配

## task-03 · 实现基础首页与错误页
- 状态: pending
- 依赖: task-02
- 文件范围:
  - controllers/SiteController.php (新建)
  - views/site/index.php (新建)
  - views/site/error.php (新建)
  - views/site/_app-card.php (新建)
- 关键约束:
  - 不能在首页展示 `home`、`api`、`admin` 或任何旧业务功能入口。
  - 必须只展示 v0.1 初始化完成状态和 `icp`、`beian` 两个可见应用入口。
- 任务目的: 对应 PRD 的基础入口和后台可见应用边界验收目标。
- 实现入口: 新建
- 期望行为: 访问首页时显示 CMS v2 v0.1 初始化状态，并提供 ICP、备案两个占位入口链接。
- 范围边界:
  - 必须: 首页内容说明当前版本只完成初始化和占位，不包含真实业务流程。
  - 不能: 从旧系统读取菜单、权限、商户或业务数据。
  - 不做: 不实现登录、用户会话、权限校验或应用开通流程。
- 验收标准:
  1. `php -l controllers/SiteController.php && php -l views/site/index.php && php -l views/site/error.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "CMS v2 v0.1" views/site/index.php` -> 至少输出 1 行
  3. `grep -E "admin|home|api" views/site/index.php` -> 无匹配

## task-04 · 接入 AdminLTE 3.2 基础布局
- 状态: pending
- 依赖: task-03
- 文件范围:
  - assets/AppAsset.php (新建)
  - assets/AdminLteAsset.php (新建)
  - views/layouts/main.php (新建)
  - views/layouts/sidebar.php (新建)
  - views/layouts/footer.php (新建)
- 关键约束:
  - 不能通过 CDN 加载 AdminLTE、Bootstrap、jQuery、Font Awesome 或图标字体。
  - 必须由 AssetBundle 统一管理 AdminLTE 3.2 基础资源。
- 任务目的: 对应设计文档的 AdminLTE 3.2 基础布局和本地资源加载要求。
- 实现入口: 新建
- 期望行为: 所有页面使用统一后台布局，包含顶部栏、侧边栏、内容区和页脚，侧边栏只含首页、ICP 占位、备案占位。
- 范围边界:
  - 必须: 侧边栏链接只覆盖 `/`、`/icp`、`/beian` 或等价占位路由。
  - 不能: 复制旧 `cms_v2/assets/*Asset.php` 或引用旧静态资源构建服务。
  - 不做: 不实现业务表格、筛选表单、弹窗、按钮权限或动态菜单。
- 验收标准:
  1. `php -l assets/AppAsset.php && php -l assets/AdminLteAsset.php && php -l views/layouts/main.php` -> 均输出 `No syntax errors detected`
  2. `grep -R "cdn\\|http://\\|https://" assets views/layouts` -> 无匹配
  3. `grep -E "home|api|admin" views/layouts/sidebar.php` -> 无匹配

## task-05 · 创建 home 与 api 模块边界
- 状态: pending
- 依赖: task-02
- 文件范围:
  - modules/home/Module.php (新建)
  - modules/api/Module.php (新建)
  - modules/api/controllers/DefaultController.php (新建)
  - modules/api/views/default/index.php (新建)
- 关键约束:
  - 不能为 `home` 创建独立后台入口或真实公共管理页面。
  - 不能在 `api` 模块中实现真实签名鉴权、入库、请求日志或错误日志。
- 任务目的: 对应 PRD/design 的 `home` 公共能力边界和 `api` 外部接口边界。
- 实现入口: 新建
- 期望行为: `home` 仅存在模块类作为后续边界，`api` 如被访问只返回明确占位响应且不进入后台导航。
- 范围边界:
  - 必须: `api` 占位响应说明当前版本未接入真实同步接口。
  - 不能: 注册 `home` 控制器页面、后台菜单或旧 API 控制器。
  - 不做: 不实现部门、员工、角色、权限、菜单管理或外部同步流程。
- 验收标准:
  1. `php -l modules/home/Module.php && php -l modules/api/Module.php && php -l modules/api/controllers/DefaultController.php` -> 均输出 `No syntax errors detected`
  2. `find modules/home -type f | sort` -> 只包含 `modules/home/Module.php`
  3. `grep -R "save\\|insert\\|update\\|delete\\|ActiveRecord" modules/api` -> 无匹配

## task-06 · 创建 ICP 占位模块
- 状态: pending
- 依赖: task-02, task-04
- 文件范围:
  - modules/icp/Module.php (新建)
  - modules/icp/controllers/DefaultController.php (新建)
  - modules/icp/views/default/index.php (新建)
- 关键约束:
  - 不能迁入旧 `cms_v2/modules/icp` 控制器、服务、模型或视图。
  - 必须只提供 ICP 业务后续恢复说明和占位首页。
- 任务目的: 对应 PRD/design 的 ICP 可见应用占位入口验收目标。
- 实现入口: 新建
- 期望行为: 访问 ICP 占位页时使用统一 AdminLTE 布局，页面明确说明备案查询、IP 查询、机构查询、信安漏覆盖等旧逻辑后续版本恢复。
- 范围边界:
  - 必须: ICP 页面可从首页和侧边栏进入。
  - 不能: 实现备案查询、IP 查询、机构详情、漏覆盖列表、筛选、详情、城市统计或状态操作。
  - 不做: 不连接数据库、不调用旧 ICP 服务、不创建真实业务表单。
- 验收标准:
  1. `php -l modules/icp/Module.php && php -l modules/icp/controllers/DefaultController.php && php -l modules/icp/views/default/index.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "后续" modules/icp/views/default/index.php` -> 至少输出 1 行
  3. `grep -R "cms_v2\\|ICPTaskService\\|VerifyController" modules/icp` -> 无匹配

## task-07 · 创建备案占位模块
- 状态: pending
- 依赖: task-02, task-04
- 文件范围:
  - modules/beian/Module.php (新建)
  - modules/beian/controllers/DefaultController.php (新建)
  - modules/beian/views/default/index.php (新建)
- 关键约束:
  - 不能迁入旧 `cms_v2/modules/beian` 控制器、服务、模型或视图。
  - 必须只提供备案业务后续恢复说明和占位首页。
- 任务目的: 对应 PRD/design 的备案可见应用占位入口验收目标。
- 实现入口: 新建
- 期望行为: 访问备案占位页时使用统一 AdminLTE 布局，页面明确说明备案主体、备案网站、地区管理、导入任务等业务后续恢复。
- 范围边界:
  - 必须: 备案页面可从首页和侧边栏进入。
  - 不能: 实现备案主体、备案网站、地区管理、导入任务、备案用户或真实查询流程。
  - 不做: 不连接数据库、不调用旧备案服务、不创建真实业务表单。
- 验收标准:
  1. `php -l modules/beian/Module.php && php -l modules/beian/controllers/DefaultController.php && php -l modules/beian/views/default/index.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "后续" modules/beian/views/default/index.php` -> 至少输出 1 行
  3. `grep -R "cms_v2\\|ActiveRecord\\|save(" modules/beian` -> 无匹配

## task-08 · 补齐基础命令与项目说明
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04, task-05, task-06, task-07
- 文件范围:
  - commands/HelloController.php (新建)
  - README.md (新建)
  - requirements.php (新建)
- 关键约束:
  - 不能把 README 写成旧系统使用说明或承诺 v0.1 已恢复真实业务。
  - 必须说明 v0.1 是初始化版本，不包含旧业务逻辑。
- 任务目的: 对应设计文档的 Console 基础可执行和 README 边界说明要求。
- 实现入口: 新建
- 期望行为: 项目具备 Yii2 Basic 风格的基础 Console 命令和安装/启动说明，文档明确当前版本范围与排除项。
- 范围边界:
  - 必须: README 包含安装依赖、启动 Web 服务、访问首页/ICP/备案占位页、执行 Console 命令的说明。
  - 不能: 增加旧同步、队列、备案、ICP 批处理等 Console 命令。
  - 不做: 不编写完整测试框架、不配置 CI、不生成数据库 migration。
- 验收标准:
  1. `php -l commands/HelloController.php && php -l requirements.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "v0.1 是初始化版本" README.md` -> 至少输出 1 行
  3. `grep -R "Queue\\|Sync\\|Migration\\|Batch" commands` -> 无匹配
