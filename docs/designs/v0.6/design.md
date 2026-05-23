# ICP Platform v0.6 设计文档

## 1. 整体方案概述

v0.6 采用“配置只表达静态域名、URL 服务只做稳定拼接、AssetBundle 直接声明真实资源路径”的方案：`config/params*.php` 仅保留 `static.domain`，`common\services\GlobalUrlService` 从配置中读取域名并与调用方传入的绝对资源路径拼接，`AdminLteAsset` 及其本地 jQuery、Bootstrap、FontAwesome 依赖 bundle 则直接把资源基准路径指向静态服务器真实目录 `/AdminLTE/v3.2.0`。这样可以保留现有 Yii2 AssetBundle 注册入口和依赖顺序，同时把“资源部署域名”和“具体资源目录”两个职责分离，避免配置层和代码层共同参与路径语义。

## 2. 涉及模块与改动范围

- 修改 `config/params.php`
  - 删除 `static.basePath` 配置项。
  - 保留 `static.domain`，默认值为空字符串，表示生成站点相对静态资源 URL。
  - 不新增 AdminLTE、Bootstrap、jQuery、FontAwesome 的版本号、基础目录或文件清单配置。

- 修改 `config/params-local.php`
  - 删除 `static.basePath` 配置项。
  - 保留 `static.domain` 作为本地部署静态域名入口；如需要示例域名，可由本地文件配置，不影响默认配置卫生。

- 修改 `environments/dev/config/params-local.php`
  - 删除 `static.basePath` 配置项。
  - 保留 `static.domain`，用于 init 后生成开发环境本地配置。

- 修改 `environments/test/config/params-local.php`
  - 删除 `static.basePath` 配置项。
  - 保留 `static.domain`，用于 init 后生成测试环境本地配置。

- 修改 `common/services/GlobalUrlService.php`
  - `buildStaticBaseUrl($path = '')` 保持公开签名不变，但内部只读取 `static.domain`。
  - 删除对 `static.basePath` 的默认值、读取、归一化和拼接逻辑。
  - 传入路径由调用方提供完整静态路径，例如 `/AdminLTE/v3.2.0/js/adminlte.min.js`。
  - 域名为空时返回规范化后的站点相对路径；域名非空时返回域名加路径。
  - 保留斜杠归一化能力，继续避免域名尾部斜杠和资源路径头部斜杠产生重复斜杠。
  - `buildStaticUrl($path, $params = [])` 保持公开签名和 query string 追加能力不变。
  - 缺少 `static` 配置或缺少 `static.domain` 时按空域名兜底，避免 Web、console、测试环境 notice 或 fatal。

- 修改 `assets/AdminLteAsset.php`
  - `LocalJqueryAsset`、`LocalBootstrapAsset`、`LocalFontAwesomeAsset`、`AdminLteAsset` 的 `baseUrl` 改为固定真实资源基准路径 `/AdminLTE/v3.2.0` 经 `GlobalUrlService::buildStaticBaseUrl()` 生成。
  - 各 bundle 的 `$css`、`$js` 文件名保持现有资源语义，例如 AdminLTE 的 `css/adminlte.min.css`、`js/adminlte.min.js`，jQuery 的 `jquery/jquery.min.js`，Bootstrap 的 `bootstrap/css/bootstrap.min.css` 与 `bootstrap/js/bootstrap.bundle.min.js`，FontAwesome 的 `fontawesome-free/css/all.min.css`。
  - `AdminLteAsset::VERSION = '3.2.0'` 可以保留为依赖版本说明，但不再参与实际 URL 拼接。
  - 保持依赖顺序：`AdminLteAsset` 依赖 `LocalBootstrapAsset` 和 `LocalFontAwesomeAsset`，`LocalBootstrapAsset` 依赖 `LocalJqueryAsset`。
  - 不引入 Composer/NPM asset 路径、`sourcePath` 或 assetManager 发布路径作为这些基础资源来源。

- 修改或生成当前版本后续文档 `docs/designs/v0.6/tasks.md`
  - 后续 plan worker 拆任务和验收命令时，应使用 `/AdminLTE/v3.2.0/...` 示例。
  - 验收口径应覆盖默认空域名和 `https://cms.static.jia10000.cn` 静态域名两种输出。
  - 不把已删除的配置项作为实现前提或部署要求。

- 新建 `docs/designs/v0.6/design.md`
  - 记录本设计方案、改动范围、关键决策和风险约束，作为后续任务拆解依据。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 由 AssetBundle 声明真实静态路径，而不是由全局配置维护基础目录
  - 资源目录属于前端资源声明语义，和具体 bundle 强相关；放在 `AdminLteAsset` 及依赖 bundle 内，可以让新增或调整资源时只修改对应资源声明。
  - 全局配置继续维护目录前缀会让部署配置理解具体组件目录，后续容易再次出现配置目录和真实静态服务器目录不一致的问题。

- 保留 `GlobalUrlService` 作为统一 URL 入口，而不是在 AssetBundle 中直接拼接域名
  - 服务继续集中处理 `static.domain`、斜杠归一化和 query string 追加，避免多个 AssetBundle 重复写拼接细节。
  - 调用方传入完整资源路径，服务不再理解组件目录、版本号或基础目录，职责边界更窄。

- 保持公开方法签名不变，而不是新增替代方法
  - 当前运行代码已经使用 `buildStaticBaseUrl($path = '')` 和 `buildStaticUrl($path, $params = [])`，保持签名能降低改动范围。
  - 行为变化集中在路径来源：以前服务组合配置基础目录和调用方相对路径，现在服务只组合域名和调用方完整路径。

- 保留 `AdminLteAsset::VERSION` 作为版本说明，而不是用它拼接实际 URL
  - 版本常量仍有助于维护人员识别当前 AdminLTE 依赖版本。
  - 实际静态服务器路径需要按 `/AdminLTE/v3.2.0` 固定声明，避免版本常量、大小写目录和真实部署目录之间出现隐式耦合。

- 不修改布局、页面注册入口和 AssetBundle 依赖顺序
  - 当前页面通过 `AppAsset::register($this)` 间接加载 AdminLTE 基础资源，本版本只调整 URL 生成口径。
  - 业务页面、导航、模块路由、权限和布局结构不属于本版本目标，避免静态资源优化扩大到无关行为。

## 6. 风险与注意事项

- 静态服务器必须实际提供 `/AdminLTE/v3.2.0/...` 下的 CSS、JS、字体等文件；本版本只调整 URL 生成，不补齐真实静态文件。
- 目录大小写需要和静态服务器保持一致，`/AdminLTE/v3.2.0` 不能在实现中写成其他大小写或目录层级。
- `GlobalUrlService` 删除基础目录逻辑后，所有调用方都必须传入以 `/` 开头或可被归一化为绝对静态路径的完整资源路径；否则会生成语义不完整的 URL。
- `static.domain` 可能为空、带尾部斜杠或缺失配置，服务实现必须统一兜底和归一化。
- `buildStaticUrl()` 追加 query string 时需要保持现有兼容行为，不能因为基础目录移除而丢失参数拼接能力。
- `config/params-local.php` 是本地配置文件，当前仓库可能通过环境模板生成；实现时需要同时处理当前文件和 `environments/*/config/params-local.php` 模板，避免 init 后重新带回已删除配置。
- 搜索验收应区分历史文档和当前运行代码：历史版本文档可保留当时事实，v0.6 新增文档、任务和当前运行代码不得继续把历史资源目录作为目标路径。
- 默认配置不得提交真实生产域名；示例域名只应出现在本地配置、环境模板或验收说明中，不应污染 `config/params.php` 的默认值。
