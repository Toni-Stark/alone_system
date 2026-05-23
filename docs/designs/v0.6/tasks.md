# Tasks - v0.6

## task-01 · 简化静态资源配置
- 状态: pending
- 依赖: 无
- 文件范围:
  - config/params.php
  - config/params-local.php
  - environments/dev/config/params-local.php
  - environments/test/config/params-local.php
- 关键约束:
  - 不能在配置文件中继续保留 `static.basePath`、AdminLTE 版本号、组件目录或资源文件清单。
  - 必须保留 `static.domain` 作为唯一静态资源配置入口。
  - 必须保持 `config/params.php` 的 `static.domain` 默认值为空字符串。
- 任务目的: 对应 PRD/design 的“静态资源配置简化”，让配置层只表达静态资源域名。
- 实现入口: config/params.php:6；config/params-local.php:6；environments/dev/config/params-local.php:6；environments/test/config/params-local.php:6
- 期望行为: 当前配置和环境模板中的 `static` 配置只包含 `domain`，默认配置不提交真实静态域名，本地和环境模板仍可通过 `domain` 表达部署入口。
- 范围边界:
  - 必须: 删除四个文件里 `static` 数组下的 `basePath` 配置，并保留现有数组结构可被 Yii 正常加载。
  - 不能: 修改数据库配置、Web/console 入口、业务参数或 `visibleApps` 等无关配置。
  - 不做: 不补齐真实静态服务器文件，不新增 AdminLTE、Bootstrap、jQuery、FontAwesome 的配置项。
- 验收标准:
  1. `php -l config/params.php && php -l config/params-local.php && php -l environments/dev/config/params-local.php && php -l environments/test/config/params-local.php` → 均输出 `No syntax errors detected`
  2. `test "$(rg -n "'basePath'\\s*=>" config/params.php config/params-local.php environments/dev/config/params-local.php environments/test/config/params-local.php | wc -l)" -eq 0` → 命令退出码为 0
  3. `php -r "$p=require 'config/params.php'; echo $p['static']['domain'] === '' && !array_key_exists('basePath', $p['static']) ? 'ok' : 'fail';"` → 输出 `ok`

## task-02 · 收缩 GlobalUrlService 静态 URL 拼接职责
- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/services/GlobalUrlService.php
- 关键约束:
  - 不能修改 `buildStaticBaseUrl($path = '')` 和 `buildStaticUrl($path, $params = [])` 的公开方法签名。
  - 不能读取、默认填充或拼接 `static.basePath`。
  - 必须在缺少 `static` 配置或缺少 `static.domain` 时按空域名兜底。
- 任务目的: 对应 PRD/design 的“GlobalUrlService 职责收缩”，让服务只负责拼接域名与调用方传入的完整静态路径。
- 实现入口: common/services/GlobalUrlService.php:7；common/services/GlobalUrlService.php:25；common/services/GlobalUrlService.php:37；common/services/GlobalUrlService.php:52
- 期望行为: `buildStaticBaseUrl('/AdminLTE/v3.2.0/js/adminlte.min.js')` 在空域名下返回站点相对路径，在配置 `https://cms.static.jia10000.cn` 时返回域名加真实资源路径，并继续支持 query string 追加和斜杠归一化。
- 范围边界:
  - 必须: 保留路径归一化能力，避免域名尾部斜杠和资源路径头部斜杠产生重复斜杠。
  - 不能: 引入对组件目录、AdminLTE 版本号、`/component` 或 AssetBundle 的理解。
  - 不做: 不修改调用方注册方式，不调整 Yii 应用配置加载流程。
- 验收标准:
  1. `php -l common/services/GlobalUrlService.php` → 输出 `No syntax errors detected`
  2. `php -r "require 'common/services/GlobalUrlService.php'; echo common\\services\\GlobalUrlService::buildStaticBaseUrl('/AdminLTE/v3.2.0/js/adminlte.min.js');"` → 输出 `/AdminLTE/v3.2.0/js/adminlte.min.js`
  3. `php -r "class Yii { public static $app; } Yii::$app=(object)['params'=>['static'=>['domain'=>'https://cms.static.jia10000.cn/']]]; require 'common/services/GlobalUrlService.php'; echo common\\services\\GlobalUrlService::buildStaticUrl('/AdminLTE/v3.2.0/js/adminlte.min.js', ['v'=>'1']);"` → 输出 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js?v=1`

## task-03 · 调整 AdminLTE 及依赖资源真实路径声明
- 状态: pending
- 依赖: task-02
- 文件范围:
  - assets/AdminLteAsset.php
- 关键约束:
  - 不能继续用 `/adminlte/`、`/component/adminlte/3.2.0` 或 `AdminLteAsset::VERSION` 拼接实际 `baseUrl`。
  - 必须保留 `AdminLteAsset::VERSION = '3.2.0'` 作为依赖版本说明。
  - 必须保持依赖顺序：`AdminLteAsset` 依赖 `LocalBootstrapAsset` 和 `LocalFontAwesomeAsset`，`LocalBootstrapAsset` 依赖 `LocalJqueryAsset`。
- 任务目的: 对应 PRD/design 的“AdminLTE 及依赖资源声明调整”，由 AssetBundle 直接声明静态服务器真实资源基准路径。
- 实现入口: assets/AdminLteAsset.php:8；assets/AdminLteAsset.php:18；assets/AdminLteAsset.php:22；assets/AdminLteAsset.php:38；assets/AdminLteAsset.php:42；assets/AdminLteAsset.php:52；assets/AdminLteAsset.php:56；assets/AdminLteAsset.php:75
- 期望行为: `LocalJqueryAsset`、`LocalBootstrapAsset`、`LocalFontAwesomeAsset`、`AdminLteAsset` 的 `baseUrl` 均由 `GlobalUrlService::buildStaticBaseUrl('/AdminLTE/v3.2.0')` 生成，现有 CSS/JS 相对文件名和 AssetBundle 依赖链保持不变。
- 范围边界:
  - 必须: 保留 jQuery、Bootstrap、FontAwesome、AdminLTE 现有资源文件名语义。
  - 不能: 引入 Composer/NPM asset 路径、`sourcePath` 或 assetManager 发布路径作为这些基础资源来源。
  - 不做: 不修改布局、导航、页面业务逻辑、路由、权限或模块边界。
- 验收标准:
  1. `php -l assets/AdminLteAsset.php` → 输出 `No syntax errors detected`
  2. `test "$(rg -n "buildStaticBaseUrl\\('/AdminLTE/v3\\.2\\.0'\\)" assets/AdminLteAsset.php | wc -l)" -eq 4` → 命令退出码为 0
  3. `! rg -n "/component/adminlte|/adminlte/|sourcePath|buildStaticBaseUrl\\(.*VERSION" assets/AdminLteAsset.php` → 无命中且命令退出码为 0

## task-04 · 完成当前运行代码验收口径收敛
- 状态: pending
- 依赖: task-01, task-02, task-03
- 文件范围:
  - config/params.php
  - config/params-local.php
  - environments/dev/config/params-local.php
  - environments/test/config/params-local.php
  - common/services/GlobalUrlService.php
  - assets/AdminLteAsset.php
- 关键约束:
  - 不能把历史文档中的旧路径作为当前运行代码目标路径。
  - 必须只验收当前运行代码和 v0.6 任务口径，不要求修改历史版本文档。
  - 必须覆盖空域名和 `https://cms.static.jia10000.cn` 两种输出。
- 任务目的: 对应 PRD/design 的“文档与验收口径同步”和可验收性要求，确认实现后的运行代码不再依赖 `static.basePath` 或旧 AdminLTE 目录。
- 实现入口: common/services/GlobalUrlService.php:7；assets/AdminLteAsset.php:18；config/params.php:6
- 期望行为: 当前运行代码可通过搜索和轻量 PHP 命令证明配置只保留 `static.domain`，AdminLTE JS 在空域名下为 `/AdminLTE/v3.2.0/js/adminlte.min.js`，在静态域名下为 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js`。
- 范围边界:
  - 必须: 验收命令聚焦当前运行代码，不因历史 `docs/designs/v0.1` 至 `v0.5` 的事实记录失败。
  - 不能: 为通过验收删除历史文档、输入记录或 unrelated 代码。
  - 不做: 不启动 Web 服务，不依赖真实静态服务器资源存在。
- 验收标准:
  1. `! rg -n "basePath|/component/adminlte|/adminlte/" config/params.php config/params-local.php environments/dev/config/params-local.php environments/test/config/params-local.php common/services/GlobalUrlService.php assets/AdminLteAsset.php` → 无命中且命令退出码为 0
  2. `php -r "require 'common/services/GlobalUrlService.php'; echo common\\services\\GlobalUrlService::buildStaticUrl('/AdminLTE/v3.2.0/js/adminlte.min.js');"` → 输出 `/AdminLTE/v3.2.0/js/adminlte.min.js`
  3. `php -r "class Yii { public static $app; } Yii::$app=(object)['params'=>['static'=>['domain'=>'https://cms.static.jia10000.cn']]]; require 'common/services/GlobalUrlService.php'; echo common\\services\\GlobalUrlService::buildStaticUrl('/AdminLTE/v3.2.0/js/adminlte.min.js');"` → 输出 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js`
