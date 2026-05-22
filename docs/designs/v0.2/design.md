# ICP Platform v0.2 设计文档

## 1. 整体方案概述

v0.2 采用“配置描述静态资源入口、服务集中生成 URL、AssetBundle 统一注册页面依赖”的方案：在 `config/params.php` 中只保留静态资源域名和基础路径，新增轻量版 `app\services\GlobalUrlService` 负责去重斜杠、拼接域名与基础路径、追加查询参数；`AdminLteAsset` 及其 jQuery、Bootstrap、Font Awesome 依赖不再使用 `sourcePath = @npm/...`，改为 Yii2 AssetBundle 支持的外部 `baseUrl` + 相对资源文件声明，让浏览器直接加载 `web/component/adminlte/3.2.0/` 下由部署提供的静态文件。这样保留现有 `AppAsset::register($this)` 和布局注册入口，同时把资源路径生成逻辑收敛到一个服务中，避免页面、布局、配置多处硬编码 `/component/...` 或维护前端组件版本清单。

## 2. 涉及模块与改动范围

- 新建 `services/GlobalUrlService.php`
  - 新增命名空间 `app\services` 下的轻量 URL 服务。
  - 提供 `buildStaticBaseUrl($path = '')` 与 `buildStaticUrl($path, $params = [])` 两个静态方法。
  - 从 `Yii::$app->params['static']` 读取 `domain` 与 `basePath`，对缺省配置做容错。
  - 统一处理域名尾斜杠、基础路径首尾斜杠、资源路径首斜杠，避免生成重复斜杠。
  - `buildStaticUrl()` 使用标准 query string 编码追加 `$params`，不依赖旧系统 `Url::toRoute()`、商户、模板、CDN、七牛或 helper。

- 修改 `config/params.php`
  - 新增 `static` 配置段。
  - 配置结构为 `static.domain` 与 `static.basePath`。
  - `static.domain` 默认空字符串，表示使用当前站点相对路径。
  - `static.basePath` 默认 `/component`，对应 Web 根目录下的 `web/component/`。
  - 不在该文件维护 AdminLTE、Bootstrap、jQuery、Font Awesome 等组件版本清单。

- 修改 `assets/AdminLteAsset.php`
  - 引入 `app\services\GlobalUrlService`。
  - `AdminLteAsset` 内声明 `public const VERSION = '3.2.0'`。
  - `AdminLteAsset` 使用 `baseUrl = GlobalUrlService::buildStaticBaseUrl('/adminlte/' . self::VERSION)`，不再声明 `sourcePath = '@npm/admin-lte/dist'`。
  - AdminLTE CSS/JS 继续声明为相对路径 `css/adminlte.min.css`、`js/adminlte.min.js`，最终 URL 由 `baseUrl` 拼出。
  - 同文件内的本地依赖 AssetBundle 同步改造：
    - `LocalJqueryAsset` 使用同一 AdminLTE 版本目录下的 jQuery 文件路径。
    - `LocalBootstrapAsset` 使用同一 AdminLTE 版本目录下的 Bootstrap CSS/JS 文件路径。
    - `LocalFontAwesomeAsset` 使用同一 AdminLTE 版本目录下的 Font Awesome CSS/字体引用入口。
  - 依赖声明仍保持 `AdminLteAsset -> LocalBootstrapAsset -> LocalJqueryAsset` 以及 `AdminLteAsset -> LocalFontAwesomeAsset`，保证页面注册方式不变。

- 修改 `assets/AppAsset.php`
  - 保持作为应用级资源入口，继续依赖 `AdminLteAsset::class`。
  - 仅在实现需要时补充注释或整理依赖，不引入页面级静态路径。

- 修改 `composer.json`
  - 评估并移除运行时不再需要的 `npm-asset/admin-lte`、`npm-asset/@fortawesome/fontawesome-free`、`npm-asset/bootstrap`、`npm-asset/jquery`、`npm-asset/popper.js` 依赖。
  - 保留 Yii2 后端运行所需依赖，例如 `yiisoft/yii2`、`yiisoft/yii2-bootstrap5`、`yiisoft/yii2-symfonymailer`。
  - 若项目后续生成 `composer.lock`，同步更新锁文件；当前仓库未发现锁文件时无需新增锁文件。

- 修改 `config/web.php`
  - 不再要求 AdminLTE 资源通过 `assetManager` 发布。
  - `@npm` alias 若已无引用，可以清理；如为了兼容历史配置保留，也不得被 `AdminLteAsset` 或其依赖继续使用。
  - 保持 `assetManager` 的 `basePath` / `baseUrl` 配置，用于项目其它可能的普通 asset 发布，不作为 AdminLTE 资源路径来源。

- 检查但原则上不修改 `views/layouts/main.php`
  - 保持 `AppAsset::register($this)` 作为布局资源入口。
  - 不新增 `/component/...` 直接拼接路径。
  - 如只为验证无需改动，则保持现状。

- 检查但原则上不修改 `modules/icp/views/default/index.php`、`modules/beian/views/default/index.php`、首页相关视图
  - 继续通过布局和 AssetBundle 获得 AdminLTE 资源。
  - 不改变占位页面业务内容和模块边界。
  - 首页当前存在独立内联样式时，本版本不强制迁移；验收重点是 AdminLTE 相关资源不再来自 Composer/NPM asset 包。

- 不修改或不写入 `web/component/adminlte/3.2.0/` 静态资源内容
  - 该目录及其中 CSS、JS、字体文件由外部提供。
  - 实现阶段只按目录约定引用，不下载、不生成、不运行时写入静态资源。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 `AssetBundle::$baseUrl`，不使用 `AssetBundle::$sourcePath`
  - `sourcePath` 会触发 Yii assetManager 将本地包目录发布到 `web/assets`，当前目标是直接引用部署在 `web/component/adminlte/3.2.0/` 的静态文件。
  - `baseUrl` 可以是相对 URL 或完整静态域名 URL，符合本版本在本地路径和静态域名之间切换的需求。

- 使用轻量版 `GlobalUrlService`，不复用旧 `cms_v2/common/services/GlobalUrlService.php`
  - 旧服务继承 `BaseService`，并依赖商户、模板、CDN、七牛、旧 helper、请求 Host 和旧域名配置。
  - v0.2 只需要静态资源 URL 构建能力，服务边界应限制在 `Yii::$app->params['static']` 与标准字符串/查询参数处理。

- `static` 配置只描述入口，不维护组件版本
  - `static.domain` 与 `static.basePath` 是部署维度配置。
  - AdminLTE 版本是资源声明维度信息，放在 `AdminLteAsset::VERSION`，避免全局配置退化成组件版本清单。

- 依赖资源跟随 AdminLTE 本地目录管理
  - jQuery、Bootstrap、Font Awesome 都是当前 AdminLTE 页面运行依赖，统一从 `web/component/adminlte/3.2.0/` 下引用。
  - 实现时需要根据外部提供目录的实际结构声明相对文件路径；若目录结构与常见包结构不同，应只调整 AssetBundle 内部相对路径，不把路径散落到页面或布局。

- Composer/NPM asset 包不再作为运行时资源来源
  - 删除相关 `npm-asset/*` 依赖后，页面渲染不能再依赖 `vendor/npm-asset`。
  - `@npm` alias 即使保留，也只作为历史兼容配置存在，不得出现在 AdminLTE 相关 AssetBundle 中。

- URL 拼接规则集中且可预测
  - `domain` 为空时返回以 `/component/...` 开头的站点相对 URL。
  - `domain` 有值时返回 `https://static.example.com/component/...` 形式的完整 URL。
  - `basePath` 和 `$path` 允许传入带或不带首尾斜杠，服务内部统一规范化。
  - `$path` 为空时返回静态资源基础入口，不产生尾部双斜杠。

## 6. 风险与注意事项

- 外部静态资源目录是硬前提：`web/component/adminlte/3.2.0/` 必须由部署或人工提供，并包含 AssetBundle 声明的 CSS、JS、字体文件；本版本不负责下载或生成这些文件。

- Font Awesome 字体路径依赖 CSS 内部相对引用：如果 `all.min.css` 中引用 `../webfonts/...`，静态目录必须保留对应结构，否则图标字体会 404。

- Bootstrap 与 jQuery 文件位置需要以实际交付目录为准：如果外部目录不是标准 `plugins/jquery/jquery.min.js`、`plugins/bootstrap/js/bootstrap.bundle.min.js`、`plugins/fontawesome-free/css/all.min.css` 这类结构，任务实现时应在 AssetBundle 内调整路径，并同步验收资源 URL。

- `baseUrl` 返回完整静态域名时，不应再交给 `assetManager` 发布；实现后应检查生成 HTML 中 AdminLTE、Bootstrap、jQuery、Font Awesome 的 URL 是否直接指向 `static.domain + static.basePath + /adminlte/3.2.0/...`。

- `GlobalUrlService` 读取配置要有默认值，避免测试、console 或早期启动场景下 `Yii::$app->params['static']` 缺失导致 notice 或 fatal。

- 查询参数追加必须正确编码，且不能破坏已有路径；如未来传入的 `$path` 自带 query，本版本应优先约束调用方不要传入自带 query，或在实现中明确合并策略。

- 移除 Composer asset 依赖后需要验证 autoload/install 不受影响；若某个后端依赖间接仍需要 asset-packagist，不能为了本需求删除无关后端依赖。

- 首页、`icp`、`beian` 页面业务内容不在本版本变更范围内。实现阶段不要借资源改造引入旧系统真实业务入口、旧 helper、旧服务或新业务路由。
