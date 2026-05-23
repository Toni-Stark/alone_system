# ICP Platform v0.6 PRD

## 功能概述

v0.6 聚焦再次优化当前 Yii2 Basic 项目的静态资源引入方式：AdminLTE、Bootstrap、jQuery、FontAwesome 等基础前端资源不再依赖配置中的统一 `static.basePath` 参与拼接，而是由 AssetBundle 直接声明符合真实静态服务器目录的固定资源路径；全局静态资源配置只保留 `static.domain`，`GlobalUrlService` 仅负责将静态资源域名与传入路径进行稳定拼接。默认配置保持干净，静态域名可由本地配置或环境模板提供，最终 URL 应支持有域名和无域名两种部署形态。本版本来源于 Gitea #17。

## 用户故事

1. 作为部署人员，我希望静态资源配置只需要维护资源域名，不再额外维护 `static.basePath`，从而减少环境配置项和路径理解成本。
2. 作为后端维护人员，我希望 AdminLTE、Bootstrap、jQuery、FontAwesome 的实际资源路径由 AssetBundle 按真实静态服务器目录声明，从而避免配置和代码共同拼接路径导致目录语义不一致。
3. 作为验收人员，我希望静态资源 URL 在配置了 `https://cms.static.jia10000.cn` 时能生成真实域名路径，在未配置域名时能生成站点相对路径，从而覆盖本地和静态域名部署场景。
4. 作为代码审查人员，我希望代码和文档中不再要求配置 `static.basePath`，从而确认静态资源路径职责已经从配置层收敛到资源声明层。

## 功能详细说明

### 1. 静态资源配置简化

- `config/params.php`、`config/params-local.php` 以及 `environments/*/config/params-local.php` 中的 `static.basePath` 配置不再需要，应从当前版本涉及的配置和模板中移除。
- 静态资源配置只保留 `static.domain`，用于表达静态资源域名或 CDN 域名。
- 默认 `config/params.php` 需要保持干净，`static.domain` 默认为空字符串，表示使用无域名的站点相对资源路径。
- 本地配置或环境模板可以配置实际静态域名，例如 `https://cms.static.jia10000.cn`。
- 本需求不要求在仓库中补齐真实静态资源文件；真实静态服务器上的资源文件由用户后续补全。
- 配置文件不应维护 AdminLTE、Bootstrap、jQuery、FontAwesome 的版本号、基础目录或组件路径清单。

### 2. GlobalUrlService 职责收缩

- `GlobalUrlService` 继续作为静态资源 URL 的统一拼接入口，但职责收缩为读取 `static.domain` 并拼接调用方传入的资源路径。
- `GlobalUrlService` 不再读取、设置默认值或拼接 `static.basePath`。
- 当 `static.domain` 为空且传入路径为 `/AdminLTE/v3.2.0/js/adminlte.min.js` 时，应返回 `/AdminLTE/v3.2.0/js/adminlte.min.js`。
- 当 `static.domain` 为 `https://cms.static.jia10000.cn` 且传入路径为 `/AdminLTE/v3.2.0/js/adminlte.min.js` 时，应返回 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js`。
- URL 拼接需要继续处理域名尾部斜杠和资源路径头部斜杠，避免生成重复斜杠。
- `buildStaticUrl($path, $params = [])` 如保留查询参数能力，应继续在最终 URL 后稳定追加 query string。
- `GlobalUrlService` 在缺少 `static` 配置或 `static.domain` 配置时应使用空域名兜底，避免 Web、console 或测试场景下产生 notice 或 fatal。

### 3. AdminLTE 及依赖资源声明调整

- `AdminLteAsset`、`LocalJqueryAsset`、`LocalBootstrapAsset`、`LocalFontAwesomeAsset` 需要使用固定真实静态路径声明资源。
- AdminLTE 实际路径按静态服务器真实目录组织，例如 `/AdminLTE/v3.2.0/js/adminlte.min.js`，不再使用 `/component/adminlte/3.2.0/...`。
- `AdminLteAsset::VERSION` 可以保留为当前依赖版本说明，例如 `3.2.0`，但不应继续参与实际 URL 拼接。
- AssetBundle 中的资源版本号和文件名语义不应被本次优化改变，仍对应当前 AdminLTE 3.2.0 及其依赖资源。
- 资源声明应覆盖 AdminLTE CSS/JS、jQuery、Bootstrap CSS/JS、FontAwesome CSS 等当前布局运行所需基础资源。
- 页面和布局继续通过现有 AssetBundle 注册入口加载静态资源，不应在视图中直接手写 AdminLTE、Bootstrap、jQuery、FontAwesome 的完整 URL。
- 本需求不改变现有布局、导航、页面业务逻辑或 AssetBundle 依赖顺序，除非实现中为适配固定真实路径确有必要。

### 4. 文档与验收口径同步

- 当前版本设计、任务和验收说明中不应继续要求配置 `static.basePath`。
- 涉及静态资源 URL 的示例应更新为真实静态服务器目录形式。
- 有静态域名时，示例 URL 应形如 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js`。
- 无静态域名时，示例 URL 应形如 `/AdminLTE/v3.2.0/js/adminlte.min.js`。
- 历史文档可以保留历史版本事实，但当前 v0.6 的新增设计、任务和验收标准不得继续把 `/component/adminlte/3.2.0/...` 作为目标路径。
- 验收时应能通过代码搜索确认当前运行代码和 v0.6 文档不再要求 `static.basePath`。

## 非功能需求

### 1. 可维护性

- 静态资源域名和静态资源路径职责需要清晰分离：配置只描述域名，AssetBundle 或调用方描述真实资源路径。
- `GlobalUrlService` 的公开方法语义应保持简单稳定，后续新增静态资源时只需传入真实资源路径即可复用。
- AdminLTE 版本说明可保留在资源声明类中，避免全局配置退化为前端组件版本清单。

### 2. 兼容性

- `static.domain` 为空的默认场景必须可用，生成以 `/AdminLTE/...` 开头的站点相对路径。
- `static.domain` 有值的部署场景必须可用，生成域名加真实静态路径的完整 URL。
- 当前页面布局仍应通过现有 AssetBundle 体系加载资源，不应重新引入 Composer/NPM asset 路径或 `assetManager` 发布路径作为 AdminLTE 资源来源。
- 除静态资源 URL 生成口径外，本版本不应改变现有业务页面、路由、权限或模块边界。

### 3. 安全与配置卫生

- 默认配置不应提交真实生产域名、密钥或环境专属信息。
- 本地或环境模板中的示例静态域名仅作为部署配置入口，不代表仓库需要包含真实静态资源文件。
- 移除 `static.basePath` 后，应避免残留无效配置造成维护人员误以为该字段仍生效。

### 4. 可验收性

- `config/params.php`、`config/params-local.php` 以及 `environments/*/config/params-local.php` 中不再要求配置 `static.basePath`。
- `GlobalUrlService` 不再读取或拼接 `static.basePath`。
- `AdminLteAsset` 及其本地 jQuery、Bootstrap、FontAwesome bundle 使用 `/AdminLTE/v3.2.0/...` 形式的真实静态路径。
- 配置 `static.domain = 'https://cms.static.jia10000.cn'` 时，AdminLTE JS 可生成 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js`。
- `static.domain` 为空时，AdminLTE JS 可生成 `/AdminLTE/v3.2.0/js/adminlte.min.js`。
- 当前运行代码不再把 `/component/adminlte/3.2.0/...` 作为 AdminLTE 目标资源路径。
