# 优化点

## 再次优化静态资源引入方式

- 来源: Gitea #17
- 目标: 收敛 AdminLTE、Bootstrap、jQuery、FontAwesome 等静态资源引入方式，配置中只保留静态资源域名，具体路径由后端代码按真实静态服务器目录拼接。
- 配置简化: `params.php`、`params-local.php`、`environments/*/config/params-local.php` 中的 `static.basePath` 不再需要，静态资源配置只保留 `static.domain`。
- 默认配置: 默认 `config/params.php` 保持干净，`static.domain` 默认为空；实际域名由 local 配置或环境模板提供。
- 实际域名: 可在本地配置中使用 `https://cms.static.jia10000.cn`，但真实静态资源文件由用户后续补全。
- 路径规则: AdminLTE 实际路径按静态服务器真实目录组织，例如 `/AdminLTE/v3.2.0/js/adminlte.min.js`，不再使用 `/component/adminlte/3.2.0/...`。
- 版本常量: `AdminLteAsset::VERSION` 可以保留用于说明当前依赖版本，但不参与实际 URL 拼接。
- 服务职责: `GlobalUrlService` 只负责拼接 `static.domain` 与传入资源路径，不再读取或拼接 `static.basePath`。
- 资源声明: `AdminLteAsset` 及其本地 jQuery、Bootstrap、FontAwesome bundle 使用固定真实静态路径，例如 `/AdminLTE/v3.2.0/...`，但不改资源版本号和文件名语义。
- 验收: 代码和文档中不再要求配置 `static.basePath`；静态 URL 示例应形如 `https://cms.static.jia10000.cn/AdminLTE/v3.2.0/js/adminlte.min.js` 或无域名时 `/AdminLTE/v3.2.0/js/adminlte.min.js`。
