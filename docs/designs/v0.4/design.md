# ICP Platform v0.4 设计文档

## 1. 整体方案概述

本版本采用“公共默认配置 + 本地覆盖配置 + 初始化模板生成”的方案：仓库内 `config/db.php`、`config/params.php` 只保留可安全提交的基础结构和空值，运行环境差异统一落在被 `.gitignore` 忽略的 `config/db-local.php`、`config/params-local.php`；`config/web.php` 与 `config/console.php` 在加载默认配置后用 `array_replace_recursive()` 合并 local 配置，使 Web 和 console 使用同一套覆盖规则。初始化工具从 `cms_v2/init` 的文件复制、覆盖确认、权限设置能力迁移而来，但模板内容按当前 Yii2 Basic 项目的入口路径、配置路径和组件结构重写，避免复制旧系统模块、真实数据库、域名、密钥和运行时路径。

## 2. 涉及模块与改动范围

- 修改 `config/db.php`
  - 清理真实数据库连接信息。
  - 保留 Yii `db` 组件结构，默认值使用空字符串或环境变量兜底，保证文件可被 `require` 且不会携带可用真实环境配置。
  - 不在该文件写入 `db-local.php` 的加载逻辑，避免默认配置和运行配置职责混杂。

- 修改 `config/params.php`
  - 清理真实业务参数、密钥、域名和第三方服务配置。
  - 仅保留当前项目运行所需的非敏感默认结构，例如系统名称、版本号、静态资源默认空域名、可见应用标识等。
  - 对可能按环境变化的值使用空值、示例结构或安全默认值，不放入旧系统真实值。

- 修改 `config/web.php`
  - 在读取 `params.php` 后检测 `config/params-local.php`，存在时用 `array_replace_recursive()` 覆盖默认参数。
  - 在读取 `db.php` 后检测 `config/db-local.php`，存在时合并本地数据库组件配置。
  - 继续保留当前 Web 应用的 `id`、`defaultRoute`、模块声明、URL 规则、asset 配置和 Gii 开发环境逻辑。
  - local 文件不存在时保持基础加载稳定，不直接报错；数据库不可用的风险延后到实际使用数据库组件时暴露。

- 修改 `config/console.php`
  - 采用与 Web 一致的 `params-local.php`、`db-local.php` 合并规则。
  - 保留当前 console 应用的 `id`、`controllerNamespace`、日志和缓存配置。
  - 确保 `yii` 入口加载 `config/console.php` 后可以读取 local 参数和数据库配置。

- 新建 `init`
  - 从 `cms_v2/init` 复制初始化工具的主体能力，包括环境选择、非交互参数、复制文件、覆盖确认、设置可执行权限等。
  - 删除或不迁移与当前项目无关的旧系统逻辑，例如旧业务运行目录、旧静态资源目录、旧模块依赖和 release 版本文件读取。
  - 支持交互模式和非交互模式，例如 `php init --env=Development --overwrite=n`、`php init --env=Test --overwrite=n`。
  - 默认不覆盖已有本地文件；只有用户确认覆盖或传入明确覆盖参数时才改写已存在文件。

- 新建 `environments/index.php`
  - 定义当前项目支持的初始化环境清单，包含 `Development` 与 `Test` 模板；如后续声明 `Production`，必须同步提供安全模板目录。
  - 每个环境只声明当前项目真实存在或计划生成的路径：`web/index.php`、`yii`、`config/db-local.php`、`config/params-local.php`、`runtime`、`web/assets`。
  - `setExecutable` 仅包含 `yii`；`setWritable` 仅包含当前项目需要写入的目录。

- 新建 `environments/dev/web/index.php`
  - 作为 Web 入口模板，引用 `../vendor/autoload.php`、`../vendor/yiisoft/yii2/Yii.php` 和 `../config/web.php`。
  - 定义开发环境默认 `YII_DEBUG=true`、`YII_ENV=dev`。
  - 不包含 `cms_v2` 的 release 版本路径、旧常量、旧业务模块或硬编码部署目录。

- 新建 `environments/dev/yii`
  - 作为 console 入口模板，引用 `vendor/autoload.php`、`vendor/yiisoft/yii2/Yii.php` 和 `config/console.php`。
  - 定义开发环境默认 `YII_DEBUG=true`、`YII_ENV=dev`。
  - 保持 shebang 和可执行权限设置，便于直接运行 `./yii`。

- 新建 `environments/dev/config/db-local.php`
  - 提供本地数据库配置模板。
  - 结构与 `config/db.php` 保持一致，示例值使用空值、注释或本地占位符，不复制 `cms_v2` 的数据库名、用户名、密码、Redis 密码或业务组件名。
  - 生成后由本地维护，仓库根目录的 `config/db-local.php` 继续被忽略。

- 新建 `environments/dev/config/params-local.php`
  - 提供本地系统参数覆盖模板。
  - 仅包含当前项目需要覆盖的参数结构，不复制旧系统域名、微信、企业微信、第三方 API、SFTP、机器人 key 等真实配置。
  - 生成后由本地维护，仓库根目录的 `config/params-local.php` 继续被忽略。

- 修改 `.gitignore`
  - 确认忽略 `config/db-local.php`、`config/params-local.php`。
  - 如新增环境模板目录，模板文件本身需要提交；只忽略根目录生成出的 local 配置。

- 可选修改 `README.md`
  - 补充初始化步骤、非交互执行示例、本地配置文件说明和敏感配置不要提交的注意事项。
  - 该修改不影响运行逻辑，但有助于新环境部署和验收。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用 `config/*-local.php` 而不是把真实值写入默认配置。
  - 默认配置属于可提交公共配置，必须保持安全、可共享。
  - local 配置属于环境私有配置，适合承载数据库账号、密码、域名、密钥等差异。

- 使用 `array_replace_recursive()` 而不是 `array_merge_recursive()`。
  - Yii 配置中同名键需要后者覆盖前者，例如 `components.db.dsn`、`params.static.domain`。
  - `array_merge_recursive()` 会把同名字符串合并成数组，容易破坏 Yii 对配置值类型的预期。

- 在 `web.php`、`console.php` 中集中合并 local 配置，而不是在入口文件里处理。
  - 入口文件只负责 bootstrap 和加载应用配置，配置合并留在 `config` 层更清晰。
  - Web 与 console 可以复用同一套合并方式，减少后续维护分叉。

- 初始化工具迁移能力，不迁移旧系统数据。
  - 可以复用 `cms_v2/init` 的命令参数解析、文件复制、覆盖确认和权限设置机制。
  - 不能复用 `cms_v2` 的环境模板内容，因为其中包含旧业务组件名、真实域名、密钥、数据库名、Redis 密码和部署路径。

- local 文件不存在时不让配置加载阶段硬失败。
  - 新拉取代码未初始化时仍应能完成 PHP 配置加载，便于执行基础命令、查看帮助或运行不依赖数据库的检查。
  - 需要数据库的业务请求或命令仍必须依赖有效的 `db-local.php`，这是部署和本地初始化的责任边界。

- 初始化工具默认保护已有本地配置。
  - 已存在且内容不同的本地配置不自动覆盖，防止误删开发者或环境维护人员已经维护的账号、密码和域名。
  - 覆盖行为必须来自交互确认或明确参数。

## 6. 风险与注意事项

- 当前仓库已有 `config/web.php`、`config/console.php` local 合并逻辑，后续实现时应保留现有模块、路由和 Gii 配置，不要为了接入初始化工具重写应用配置。

- `config/params.php` 中某些字段虽然不是密钥，但可能影响页面展示或模块逻辑，例如 `visibleApps`、`defaultMerchantId`、`static.basePath`。清理时需要区分“真实环境值”和“项目安全默认值”，避免把运行必需结构全部删空。

- `config/db.php` 默认空 DSN 可以保证配置加载安全，但访问数据库时会失败。验收 Web/console local 覆盖时，应使用初始化生成的 `config/db-local.php` 填入有效连接后再验证数据库相关功能。

- 初始化模板目录中的 `config/db-local.php`、`config/params-local.php` 是可提交模板，必须再次检查不能包含 `cms_v2` 的真实账号、密码、域名、企业微信、微信、机器人、SFTP 或第三方 API 配置。

- `.gitignore` 需要同时满足两个目标：根目录生成出的 local 配置不能提交，`environments/dev/config/*-local.php` 与 `environments/test/config/*-local.php` 模板必须能提交。不要使用会误伤模板目录的宽泛规则。

- `init` 脚本需要保持可执行权限；`yii` 生成后也需要可执行权限。跨平台环境中权限设置失败时应输出可理解错误，但不能静默生成不可运行的 console 入口。

- 已新增的 `Test` 环境模板必须按同一安全规则提供空值或占位符；如果后续新增 `Production` 环境模板，也必须同步提供安全模板目录，不允许把生产、测试或旧系统真实配置作为模板默认值。

- Web 入口模板和 console 入口模板必须引用当前项目根目录下的 Composer autoload、Yii 引导文件和配置文件，不能出现 `cms_v2` 路径、旧 release 文件路径或旧应用名。
