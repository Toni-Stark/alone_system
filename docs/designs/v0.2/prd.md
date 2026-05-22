# ICP Platform v0.2 PRD

## 功能概述

v0.2 聚焦修复当前项目的静态资源引用体系：AdminLTE 3.2 及其页面依赖资源不再通过 Composer/NPM asset 包发布和引用，而是由外部提供后放入当前项目本地静态目录 `web/component/adminlte/3.2.0/`。项目配置只声明静态资源域名和基础路径，页面资源 URL 统一通过轻量版 `GlobalUrlService` 与 AssetBundle 生成，避免页面、布局和配置文件分散维护 `/component/...` 路径或组件版本清单。本版本仍只处理静态资源引用方式，不接入旧系统业务逻辑。

## 用户故事

1. 作为开发人员，我希望 AdminLTE 静态资源使用项目本地 `web/component` 目录，从而摆脱 Composer/NPM asset 包对前端资源发布路径的依赖。
2. 作为部署维护人员，我希望只通过配置声明静态资源域名和基础路径，从而在本地相对路径和独立静态域名之间切换时不需要修改页面代码。
3. 作为后续功能开发人员，我希望页面和布局统一通过 AssetBundle 与 URL 服务引用资源，从而避免后续代码直接拼接静态资源路径。
4. 作为验收人员，我希望首页、`icp` 占位页、`beian` 占位页加载的 CSS/JS 都能体现统一配置生成的资源地址，并确认项目不再依赖 Composer/NPM asset 包提供 AdminLTE 相关资源。

## 功能详细说明

### 1. 静态资源配置

- 在 `config/params.php` 中新增简洁静态资源配置。
- 配置项至少包含：
  - `static.domain`：静态资源域名，可为空。
  - `static.basePath`：静态资源基础路径，默认对应 `/component`。
- 配置只负责描述静态资源域名和基础路径，不维护 AdminLTE、Bootstrap、jQuery、Font Awesome 等组件的版本清单。
- 当 `static.domain` 为空时，静态资源 URL 使用当前站点相对路径。
- 当 `static.domain` 有值时，静态资源 URL 使用该域名拼接基础路径和资源路径。
- 配置值需要允许带或不带首尾斜杠，实际 URL 生成结果应去除重复斜杠。

### 2. 轻量版 GlobalUrlService

- 新增当前项目内的轻量版 `GlobalUrlService`，参考旧 `cms_v2/common/services/GlobalUrlService.php` 的统一 URL 构建思想。
- 新服务只实现本版本需要的静态资源 URL 能力，不引入旧系统的 `BaseService`、商户、模板、CDN、七牛、旧 helper 或其他业务依赖。
- 服务需要提供静态方法：
  - `buildStaticBaseUrl($path = '')`：生成静态资源基础 URL，可附加子目录。
  - `buildStaticUrl($path, $params = [])`：生成完整静态资源 URL，并支持追加查询参数。
- `buildStaticBaseUrl($path = '')` 的结果规则：
  - `static.domain` 为空、`static.basePath` 为 `/component`、`$path` 为 `/adminlte/3.2.0` 时，返回 `/component/adminlte/3.2.0`。
  - `static.domain` 为 `https://static.example.com`、`static.basePath` 为 `/component`、`$path` 为 `/adminlte/3.2.0` 时，返回 `https://static.example.com/component/adminlte/3.2.0`。
- `buildStaticUrl($path, $params = [])` 的结果规则：
  - `static.domain` 为空、`$path` 为 `/adminlte/3.2.0/css/adminlte.min.css` 时，返回 `/component/adminlte/3.2.0/css/adminlte.min.css`。
  - `static.domain` 为 `https://static.example.com`、`$path` 为 `/adminlte/3.2.0/css/adminlte.min.css` 时，返回 `https://static.example.com/component/adminlte/3.2.0/css/adminlte.min.css`。
  - `$params` 非空时按标准 URL query string 追加，例如 `?v=20260521`。
- `$path` 为空时不得生成多余的尾部双斜杠；`$path` 非空时需要兼容传入带首斜杠或不带首斜杠的写法。

### 3. AdminLTE AssetBundle 改造

- `AdminLteAsset` 内部声明 AdminLTE 版本号，例如 `VERSION = '3.2.0'`。
- `AdminLteAsset` 的资源基础路径通过 `GlobalUrlService::buildStaticBaseUrl('/adminlte/' . self::VERSION)` 生成。
- `AdminLteAsset` 不再使用以下 Composer/NPM asset 路径：
  - `@npm/admin-lte/dist`
  - `@npm/bootstrap/dist`
  - `@npm/jquery/dist`
  - `@npm/@fortawesome/fontawesome-free`
- AdminLTE 相关 CSS/JS 引用必须指向本地静态目录下的版本化资源，例如 `adminlte/3.2.0/css/adminlte.min.css` 和 `adminlte/3.2.0/js/adminlte.min.js`。
- Bootstrap、jQuery、Font Awesome 等 AdminLTE 页面依赖资源也应由同一套本地静态目录和 AssetBundle 声明管理，不再通过 Composer/NPM asset 包提供。
- AssetBundle 仍作为页面资源注册入口，保持 `AppAsset` 或布局注册资源的调用方式稳定。
- 如 Yii AssetBundle 需要使用外部或绝对 URL，需采用 Yii 支持的配置方式，避免再触发 assetManager 对 `@npm` sourcePath 的发布流程。

### 4. 页面与布局引用规则

- 首页、`icp` 占位页、`beian` 占位页继续通过布局和 AssetBundle 获得 AdminLTE 样式与脚本。
- 页面和布局不得直接拼接 `/component/...` 静态资源路径。
- 新增或调整页面资源时，应优先在 AssetBundle 中声明，再由 `GlobalUrlService` 生成资源基础 URL。
- 本版本不改变现有首页、`icp` 占位页、`beian` 占位页的业务内容和模块边界，只修复资源引用方式。
- v0.2 不接入旧系统业务逻辑，不新增后台真实业务入口。

### 5. Composer/NPM asset 依赖边界

- AdminLTE 3.2 静态资源由外部提供并放入 `web/component/adminlte/3.2.0/`。
- 项目代码不再依赖 Composer/NPM asset 包来定位 AdminLTE、Bootstrap、jQuery、Font Awesome 的运行时资源。
- 如 `composer.json` 中仍存在 AdminLTE 相关 asset 包依赖，应在实现阶段评估并移除不再需要的运行时依赖，确保验收时项目资源加载不依赖 `vendor/npm-asset` 下的相关目录。
- `config/web.php` 中旧有 `@npm` alias 若不再被任何代码使用，可以保留为非阻塞历史配置，也可以在实现阶段清理；验收重点是 AdminLTE 相关资源引用不再使用该 alias。

## 非功能需求

### 1. 可部署性

- 静态资源目录约定为 `web/component/adminlte/3.2.0/`，部署时只需要保证该目录存在并包含本版本声明的 CSS、JS、字体等文件。
- `static.domain` 为空时应适配单站点部署；有值时应适配静态资源域名或 CDN 域名部署。
- URL 生成不得依赖请求 Host、旧系统域名配置或旧系统 CDN 开关。

### 2. 兼容性

- 保持 Yii2 Basic 当前项目结构和 AssetBundle 注册方式。
- 保持首页、`icp`、`beian` 当前占位页面可访问。
- 不引入旧 `cms_v2` 业务服务、helper、商户上下文、模板上下文或 CDN 逻辑。

### 3. 可维护性

- 静态资源域名、基础路径、AdminLTE 版本号分别由配置和 AssetBundle 管理，避免在页面代码中散落硬编码路径。
- URL 拼接逻辑集中在 `GlobalUrlService`，后续新增本地静态资源时复用同一服务。
- 版本号只在 AdminLTE 资源声明处维护，不在全局配置中维护组件版本清单。

### 4. 安全与稳定性

- `buildStaticUrl($path, $params = [])` 追加查询参数时需要正确编码参数值。
- URL 生成应避免重复斜杠、空路径异常、未定义配置报错等问题。
- 不在本版本中引入远程下载、动态写入静态资源目录或运行时安装前端依赖的逻辑。

## 验收标准

- `config/params.php` 中存在 `static.domain` 与 `static.basePath` 配置，且 `static.basePath` 默认对应 `/component`。
- 当前项目存在轻量版 `GlobalUrlService`，提供 `buildStaticBaseUrl($path = '')` 与 `buildStaticUrl($path, $params = [])`。
- `static.domain` 为空时，`GlobalUrlService` 能生成 `/component/adminlte/3.2.0/css/adminlte.min.css` 形式的相对路径。
- `static.domain` 有值时，`GlobalUrlService` 能生成 `https://static.example.com/component/adminlte/3.2.0/css/adminlte.min.css` 形式的完整 URL。
- `AdminLteAsset` 内部声明 `VERSION = '3.2.0'`，并通过 `GlobalUrlService::buildStaticBaseUrl('/adminlte/' . self::VERSION)` 获得资源基础路径。
- `AdminLteAsset` 及其依赖资源声明不再使用 `@npm/admin-lte/dist`、`@npm/bootstrap/dist`、`@npm/jquery/dist`、`@npm/@fortawesome/fontawesome-free`。
- 首页、`icp` 占位页、`beian` 占位页加载的 CSS/JS 引用由配置和 `GlobalUrlService` 生成。
- 页面和布局中不存在新增的 `/component/...` 直接拼接资源路径。
- v0.2 未新增旧系统真实业务逻辑或真实业务入口。
