# 优化点

## 优化配置默认值与环境初始化流程

- 来源: Gitea #9
- 目标: 优化当前项目配置和初始化配置，降低新环境初始化成本，避免默认配置携带实际环境值。
- 配置默认值: `config/db.php` 和 `config/params.php` 保持默认空配置或空值，不直接写入具体数据库、系统参数等环境相关内容。
- 本地配置来源: 运行环境配置由 `config/db-local.php` 和 `config/params-local.php` 决定，并覆盖默认配置。
- 初始化工具: 从 `cms_v2` 中复制并适配环境初始化工具，用于生成或初始化 `web/index.php`、`yii`、`config/params-local.php`、`config/db-local.php` 等本地环境文件。
- 兼容要求: 初始化工具需要适配当前 Yii2 Basic 项目目录结构和命名，不直接依赖旧系统业务模块。
- 验收: 新环境可通过初始化工具生成本地配置和入口文件；未初始化时默认 `db.php`、`params.php` 不包含真实环境配置；初始化后 Web 入口和 console 入口可正常读取 local 配置。
