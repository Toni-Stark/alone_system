# Tasks - v0.2

## task-01 · 增加静态资源配置与 URL 服务
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - services/GlobalUrlService.php (新建)
- 关键约束:
  - 不能引入旧系统 BaseService、商户、模板、CDN、七牛或旧 helper 依赖。
  - 必须兼容 static 配置缺失、domain 为空、basePath/path 带或不带斜杠的情况。
- 任务目的: 对应 PRD/design 中“静态资源配置”和“轻量版 GlobalUrlService”的目标，集中生成静态资源 URL。
- 实现入口: services/GlobalUrlService.php 新建；config/params.php:3
- 期望行为: 项目存在 app\services\GlobalUrlService，能从 Yii::$app->params['static'] 读取 domain/basePath 并生成无重复斜杠的静态资源基础 URL 和完整 URL，buildStaticUrl 支持标准 query string 编码。
- 范围边界:
  - 必须: 在 config/params.php 增加 static.domain 与 static.basePath，basePath 默认对应 /component。
  - 不能: 不能把 AdminLTE、Bootstrap、jQuery、Font Awesome 版本清单写入 config/params.php。
  - 不做: 不下载、不生成、不写入 web/component/adminlte/3.2.0/ 静态资源。
- 验收标准:
  1. `php -l services/GlobalUrlService.php && php -l config/params.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "'static'" config/params.php && grep -n "'basePath' => '/component'" config/params.php` -> 能命中 static 配置和默认 /component
  3. `grep -n "function buildStaticBaseUrl\\|function buildStaticUrl" services/GlobalUrlService.php` -> 两个静态方法均能命中

## task-02 · 改造 AdminLTE AssetBundle 为本地静态目录引用
- 状态: pending
- 依赖: task-01
- 文件范围:
  - assets/AdminLteAsset.php
  - assets/AppAsset.php
  - services/GlobalUrlService.php
- 关键约束:
  - 不能继续使用 @npm/admin-lte/dist、@npm/bootstrap/dist、@npm/jquery/dist、@npm/@fortawesome/fontawesome-free 作为 sourcePath。
  - 必须保持 AppAsset 作为应用级资源入口并继续依赖 AdminLteAsset::class。
- 任务目的: 对应 PRD/design 中“AdminLTE AssetBundle 改造”的目标，使 AdminLTE 及其依赖从 web/component/adminlte/3.2.0/ 目录加载。
- 实现入口: assets/AdminLteAsset.php:37；assets/AppAsset.php:10
- 期望行为: AdminLteAsset 声明 public const VERSION = '3.2.0'，AdminLTE、jQuery、Bootstrap、Font Awesome 相关 AssetBundle 均使用 GlobalUrlService::buildStaticBaseUrl('/adminlte/' . AdminLteAsset::VERSION) 生成 baseUrl，并声明相对 CSS/JS 文件路径。
- 范围边界:
  - 必须: 保持依赖链 AdminLteAsset -> LocalBootstrapAsset -> LocalJqueryAsset 以及 AdminLteAsset -> LocalFontAwesomeAsset。
  - 不能: 不能在页面、布局或 AssetBundle 外散落拼接 /component/... 静态资源路径。
  - 不做: 不调整 ICP、beian 或首页的业务文案、卡片内容和路由边界。
- 验收标准:
  1. `php -l assets/AdminLteAsset.php && php -l assets/AppAsset.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "const VERSION = '3.2.0'" assets/AdminLteAsset.php && grep -n "GlobalUrlService::buildStaticBaseUrl('/adminlte/' . .*VERSION" assets/AdminLteAsset.php` -> 能命中版本常量和 baseUrl 构建调用
  3. `! grep -n "@npm/admin-lte\\|@npm/bootstrap\\|@npm/jquery\\|@npm/@fortawesome" assets/AdminLteAsset.php` -> 无命中

## task-03 · 清理 Composer 前端 asset 运行时依赖与 web 配置引用
- 状态: pending
- 依赖: task-02
- 文件范围:
  - composer.json
  - config/web.php
  - assets/AdminLteAsset.php
- 关键约束:
  - 不能删除 yiisoft/yii2、yiisoft/yii2-bootstrap5、yiisoft/yii2-symfonymailer 等后端运行依赖。
  - 必须保留 assetManager 的 basePath/baseUrl 配置供其它普通 asset 发布使用。
- 任务目的: 对应 PRD/design 中“Composer/NPM asset 依赖边界”和“config/web.php 不再要求 AdminLTE 通过 assetManager 发布”的目标。
- 实现入口: composer.json:8；config/web.php:12；assets/AdminLteAsset.php:39
- 期望行为: composer.json 不再声明 AdminLTE、Font Awesome、Bootstrap、jQuery、Popper 的 npm-asset 运行时依赖；config/web.php 中 @npm alias 若无引用则清理或仅作为历史兼容保留，AdminLTE 相关代码不再依赖该 alias。
- 范围边界:
  - 必须: 当前仓库无 composer.lock 时不新增 composer.lock。
  - 不能: 不能移除或改写 modules、urlManager、request、log、cache 等与本需求无关的 web 配置。
  - 不做: 不执行远程下载、前端包安装或静态资源复制。
- 验收标准:
  1. `php -r "json_decode(file_get_contents('composer.json'), true, 512, JSON_THROW_ON_ERROR); echo 'ok';"` -> 输出 `ok`
  2. `! grep -n "npm-asset/admin-lte\\|npm-asset/@fortawesome/fontawesome-free\\|npm-asset/bootstrap\\|npm-asset/jquery\\|npm-asset/popper.js" composer.json` -> 无命中
  3. `grep -n "'assetManager'" -A4 config/web.php | grep -n "basePath\\|baseUrl"` -> 仍能命中 assetManager 的 basePath/baseUrl

## task-04 · 验证页面与布局只通过统一资源入口加载
- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - views/layouts/main.php
  - controllers/SiteController.php
  - views/site/index.php
  - modules/icp/views/default/index.php
  - modules/beian/views/default/index.php
- 关键约束:
  - 不能在页面或布局中新增 /component/... 直接拼接资源路径。
  - 必须保持 ICP、beian 占位页和首页现有业务内容边界，不接入旧系统真实业务逻辑。
- 任务目的: 对应 PRD/design 中“页面与布局引用规则”的目标，确认首页、ICP 占位页、beian 占位页的资源注册链来自 AppAsset 与 AssetBundle。
- 实现入口: views/layouts/main.php:6；controllers/SiteController.php:12；views/site/index.php:23；modules/icp/views/default/index.php:17；modules/beian/views/default/index.php:29
- 期望行为: 布局继续以 AppAsset::register($this) 作为资源入口；ICP 和 beian 占位页不直接声明静态资源路径；首页若需要纳入统一资源链，应通过布局或 AssetBundle 注册，不手写 AdminLTE、Bootstrap、jQuery、Font Awesome URL。
- 范围边界:
  - 必须: 检查首页、ICP、beian 三类页面均不存在新增 /component/... 或 @npm 资源引用。
  - 不能: 不能把旧 cms_v2 业务入口、旧 helper、旧服务或真实后台业务页面迁入当前项目。
  - 不做: 不强制迁移首页既有内联样式，除非它阻断统一资源入口验收。
- 验收标准:
  1. `php -l views/layouts/main.php && php -l controllers/SiteController.php && php -l views/site/index.php && php -l modules/icp/views/default/index.php && php -l modules/beian/views/default/index.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "AppAsset::register" views/layouts/main.php` -> 能命中统一布局资源入口
  3. `! grep -R "/component/\\|@npm" views/layouts/main.php views/site/index.php modules/icp/views/default/index.php modules/beian/views/default/index.php` -> 无命中

## task-05 · 增加资源 URL 生成与 AssetBundle 配置回归验证
- 状态: pending
- 依赖: task-01, task-02, task-03, task-04
- 文件范围:
  - services/GlobalUrlService.php
  - config/params.php
  - assets/AdminLteAsset.php
  - config/web.php
  - composer.json
- 关键约束:
  - 不能通过 vendor/npm-asset 目录或 assetManager 发布结果来验证 AdminLTE 资源。
  - 必须覆盖 static.domain 为空和有值两种 URL 生成场景。
- 任务目的: 对应 PRD/design 的验收标准，给静态资源 URL 服务和 AdminLTE AssetBundle 改造提供机械回归检查。
- 实现入口: services/GlobalUrlService.php 新建；assets/AdminLteAsset.php:37；config/params.php:3
- 期望行为: 可通过轻量命令验证 buildStaticUrl('/adminlte/3.2.0/css/adminlte.min.css') 在默认配置下返回 /component/adminlte/3.2.0/css/adminlte.min.css，在静态域名配置下返回 https://static.example.com/component/adminlte/3.2.0/css/adminlte.min.css，并确认 AdminLteAsset 不含 sourcePath。
- 范围边界:
  - 必须: 验证查询参数追加使用标准编码，例如 v=20260521 能追加为 ?v=20260521。
  - 不能: 不能要求 web/component/adminlte/3.2.0/ 目录实际存在或包含真实静态文件作为本 task 的通过条件。
  - 不做: 不新增端到端浏览器自动化，不启动外部服务。
- 验收标准:
  1. `php -l services/GlobalUrlService.php && php -l assets/AdminLteAsset.php && php -l config/web.php` -> 均输出 `No syntax errors detected`
  2. `! grep -n "sourcePath" assets/AdminLteAsset.php` -> 无命中
  3. `grep -n "buildStaticUrl" services/GlobalUrlService.php && grep -n "adminlte.min.css\\|bootstrap.bundle.min.js\\|jquery.min.js\\|fontawesome-free/css/all.min.css" assets/AdminLteAsset.php` -> 能命中 URL 方法和四类资源声明
