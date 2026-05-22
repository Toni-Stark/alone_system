# Requirements

## 修复静态资源引用方式

- 来源: Gitea #4

- 修复当前项目静态资源引用方式，AdminLTE 静态资源不再通过 Composer/NPM asset 包引入。
- AdminLTE 3.2 静态资源由外部提供并放入当前项目本地静态目录，约定路径为 `web/component/adminlte/3.2.0/`。
- 配置只负责声明静态资源域名和基础路径，不在配置中维护每个组件的版本清单。
- 在 `config/params.php` 中增加简洁静态资源配置，例如 `static.domain` 和 `static.basePath`；`static.basePath` 默认对应 `/component`。
- 新增轻量版 `GlobalUrlService`，参考旧 `cms_v2/common/services/GlobalUrlService.php` 的统一 URL 构建思想，但不引入旧系统依赖。
- `GlobalUrlService` 需要支持构建静态资源基础 URL 和完整静态资源 URL，例如 `buildStaticBaseUrl($path = '')`、`buildStaticUrl($path, $params = [])`。
- 当 `static.domain` 为空时，生成当前站点相对路径，例如 `/component/adminlte/3.2.0/css/adminlte.min.css`。
- 当 `static.domain` 有值时，生成带域名的完整静态资源 URL，例如 `https://static.example.com/component/adminlte/3.2.0/css/adminlte.min.css`。
- `AdminLteAsset` 内部声明 AdminLTE 版本号，例如 `VERSION = '3.2.0'`，通过 `GlobalUrlService::buildStaticBaseUrl('/adminlte/' . self::VERSION)` 生成资源基础路径。
- `AdminLteAsset` 不再使用 `@npm/admin-lte/dist`、`@npm/bootstrap/dist`、`@npm/jquery/dist`、`@npm/@fortawesome/fontawesome-free` 等 Composer/NPM 资源路径。
- 页面和布局不直接拼接 `/component/...` 静态路径，统一通过 AssetBundle 和 `GlobalUrlService` 生成。
- 保持 v0.2 仍只处理静态资源引用体系，不接入旧业务逻辑。
- 验收需确认首页、`icp` 占位页、`beian` 占位页的 CSS/JS 引用使用配置生成路径，且不依赖 Composer/NPM asset 包。
