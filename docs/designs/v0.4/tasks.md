# Tasks - v0.4

## task-01 · 清理公共默认配置
- 状态: done
- 依赖: 无
- 文件范围:
  - config/db.php
  - config/params.php
- 关键约束:
  - 不能写入真实数据库主机、库名、用户名、密码、业务域名、密钥或第三方服务凭据
  - 必须保持两个文件可被 PHP `require` 正常加载
- 任务目的: 对应 PRD/design 的默认配置清理目标，让仓库公共配置安全可提交。
- 实现入口: config/db.php:3, config/params.php:3
- 期望行为: `config/db.php` 只保留 Yii `db` 组件的安全空值或环境变量兜底，`config/params.php` 只保留当前项目需要的非敏感默认结构。
- 范围边界:
  - 必须: 保留 `components.db.class`、`dsn`、`username`、`password`、`charset` 基础结构和 `systemName`、`version`、`static`、`visibleApps` 等安全默认参数
  - 不能: 复制或保留 `cms_v2` 的数据库名、Redis 密码、域名、企业微信、微信、机器人、SFTP 或第三方 API 配置
  - 不做: 不在默认配置文件里加载 `db-local.php` 或 `params-local.php`
- 验收标准:
  1. `php -l config/db.php && php -l config/params.php` → 两个文件均输出 `No syntax errors detected`
  2. `php -r "require 'config/db.php'; require 'config/params.php'; echo 'ok';"` → 输出 `ok`
  3. `grep -RInE "(cms_db|icp_app_db|hsh568|corp_id|app_secret|robot_key|111111|password' => 'root)" config/db.php config/params.php` → 无输出

## task-02 · 统一 Web 和 Console 的 local 覆盖
- 状态: done
- 依赖: task-01
- 文件范围:
  - config/web.php
  - config/console.php
- 关键约束:
  - 不能重写或删除现有 `id`、`defaultRoute`、模块声明、URL 规则、asset 配置、Gii 开发环境逻辑、console 命名空间、日志或缓存配置
  - 必须使用 `array_replace_recursive()` 覆盖同名配置值
- 任务目的: 对应 PRD/design 的本地配置覆盖机制目标，让 Web 和 console 共用相同 local 合并规则。
- 实现入口: config/web.php:3, config/console.php:3
- 期望行为: 两个应用配置在加载默认 `params.php`、`db.php` 后，存在 local 文件时分别合并 `params-local.php`、`db-local.php`，local 文件不存在时配置加载阶段不报错。
- 范围边界:
  - 必须: Web 与 console 都检测 `config/params-local.php` 和 `config/db-local.php`
  - 不能: 使用 `array_merge_recursive()` 合并 Yii 配置
  - 不做: 不在入口脚本 `web/index.php` 或 `yii` 中处理配置合并
- 验收标准:
  1. `grep -n "params-local.php" config/web.php config/console.php` → 两个文件均有匹配
  2. `grep -n "db-local.php" config/web.php config/console.php` → 两个文件均有匹配
  3. `grep -n "array_replace_recursive" config/web.php config/console.php` → 两个文件均有匹配

## task-03 · 新增初始化环境清单
- 状态: done
- 依赖: task-01
- 文件范围:
  - environments/index.php (新建)
  - cms_v2/environments/index.php
- 关键约束:
  - 不能沿用 `cms_v2` 的 `web/static/assets`、旧环境路径或旧系统专属目录
  - 必须只声明当前项目真实需要生成或设置权限的路径
- 任务目的: 对应 PRD/design 的环境初始化工具目标，为当前 Yii2 Basic 项目定义可初始化环境。
- 实现入口: cms_v2/environments/index.php:31
- 期望行为: 根目录 `environments/index.php` 返回包含 `Development` 与 `Test` 的环境数组，分别指向 `dev`、`test` 模板，并声明 `runtime`、`web/assets` 可写和 `yii` 可执行。
- 范围边界:
  - 必须: 让 `Development` 与 `Test` 环境覆盖 `web/index.php`、`yii`、`config/db-local.php`、`config/params-local.php`
  - 不能: 修改 `cms_v2/environments/index.php`，该文件只能作为参考
  - 不做: 不新增依赖旧业务模块的 Production 模板内容；Test 模板必须按当前项目安全占位配置实现
- 验收标准:
  1. `php -l environments/index.php` → 输出 `No syntax errors detected`
  2. `php -r '$envs=require "environments/index.php"; echo ($envs["Development"]["path"] ?? "missing") . ":" . ($envs["Test"]["path"] ?? "missing");'` → 输出 `dev:test`
  3. `grep -RInE "(web/static/assets|cms_v2|version_cms)" environments/index.php` → 无输出

## task-04 · 新增开发环境入口模板
- 状态: done
- 依赖: task-03
- 文件范围:
  - environments/dev/web/index.php (新建)
  - environments/dev/yii (新建)
  - web/index.php
  - yii
- 关键约束:
  - 不能出现 `cms_v2` 路径、旧 release 版本文件路径、旧常量或旧应用名
  - 必须引用当前项目根目录下的 Composer autoload、Yii 引导文件和配置文件
- 任务目的: 对应 PRD/design 的初始化后 Web 入口和 console 入口生成目标。
- 实现入口: web/index.php:3, yii:1
- 期望行为: `environments/dev/web/index.php` 和 `environments/dev/yii` 作为开发环境模板，默认定义 `YII_DEBUG=true`、`YII_ENV=dev`，并分别加载当前项目 `config/web.php` 和 `config/console.php`。
- 范围边界:
  - 必须: 保留 console 模板 shebang，Web 模板从 `web/` 下相对引用 `../vendor` 和 `../config/web.php`
  - 不能: 复制 `cms_v2/environments/dev/web/index.php` 中的 `RELEASE_VERSION` 或 `/data/www/release_version/version_cms`
  - 不做: 不修改当前根目录已存在的 `web/index.php` 和 `yii` 运行行为，除非模板需要对齐安全入口写法
- 验收标准:
  1. `php -l environments/dev/web/index.php && php -l environments/dev/yii` → 两个文件均输出 `No syntax errors detected`
  2. `grep -n "../config/web.php" environments/dev/web/index.php` → 有匹配
  3. `grep -RInE "(cms_v2|version_cms|release_version)" environments/dev/web/index.php environments/dev/yii` → 无输出

## task-05 · 新增开发环境 local 配置模板
- 状态: done
- 依赖: task-01, task-03
- 文件范围:
  - environments/dev/config/db-local.php (新建)
  - environments/dev/config/params-local.php (新建)
  - config/db.php
  - config/params.php
- 关键约束:
  - 不能复制 `cms_v2` 的真实数据库、Redis、域名、微信、企业微信、机器人、SFTP 或第三方 API 配置
  - 必须与当前 `config/db.php`、`config/params.php` 的结构兼容
- 任务目的: 对应 PRD/design 的本地配置模板目标，让初始化工具生成可本地维护的覆盖配置。
- 实现入口: config/db.php:3, config/params.php:3
- 期望行为: 开发环境模板提供 `db-local.php` 和 `params-local.php`，生成后能覆盖默认空值，但模板自身只包含空值、占位符或安全示例结构。
- 范围边界:
  - 必须: `db-local.php` 返回 `components.db` 覆盖结构，`params-local.php` 返回当前项目参数覆盖结构
  - 不能: 新增 `cms_db`、`icp_app_db`、`list_001` 等旧组件名
  - 不做: 不把生成后的根目录 `config/*-local.php` 加入版本控制
- 验收标准:
  1. `php -l environments/dev/config/db-local.php && php -l environments/dev/config/params-local.php` → 两个文件均输出 `No syntax errors detected`
  2. `php -r '$db=require "environments/dev/config/db-local.php"; echo $db["components"]["db"]["class"] ?? "missing";'` → 输出 `yii\db\Connection`
  3. `grep -RInE "(cms_db|icp_app_db|hsh568|corp_id|app_secret|robot_key|111111|list_001)" environments/dev/config/db-local.php environments/dev/config/params-local.php` → 无输出

## task-06 · 新增根目录初始化脚本
- 状态: done
- 依赖: task-03, task-04, task-05
- 文件范围:
  - init (新建)
  - cms_v2/init
  - environments/index.php
- 关键约束:
  - 不能修改 `cms_v2/init`，只能迁移其通用能力到根目录 `init`
  - 必须默认保护已有本地文件，只有交互确认或明确 `--overwrite` 参数允许覆盖
- 任务目的: 对应 PRD/design 的环境初始化工具目标，从旧工具迁移文件复制、覆盖确认、非交互参数和权限设置能力。
- 实现入口: cms_v2/init:getParams(), getFileList(), copyFile(), setWritable(), setExecutable()
- 期望行为: 根目录 `init` 支持交互选择环境，也支持 `php init --env=Development --overwrite=n`、`php init --env=Test --overwrite=n` 非交互执行，按 `environments/index.php` 复制模板并设置 `yii` 可执行、`runtime` 和 `web/assets` 可写。
- 范围边界:
  - 必须: 支持生成 `web/index.php`、`yii`、`config/db-local.php`、`config/params-local.php`
  - 不能: 迁移 `cms_v2` 的旧业务运行目录、旧静态资源目录、release 文件读取、旧模块依赖或真实配置值
  - 不做: 不新增数据库连接测试、Composer 安装或业务数据初始化流程
- 验收标准:
  1. `php -l init` → 输出 `No syntax errors detected`
  2. `test -x init` → 退出码为 0
  3. `php init --env=Development --overwrite=n` 与 `php init --env=Test --overwrite=n` → 均输出包含 `initialization completed`

## task-07 · 确认 local 文件忽略策略
- 状态: done
- 依赖: task-05, task-06
- 文件范围:
  - .gitignore
  - environments/dev/config/db-local.php
  - environments/dev/config/params-local.php
- 关键约束:
  - 不能使用会忽略 `environments/dev/config/*-local.php` 模板的宽泛规则
  - 必须忽略根目录生成出的 `config/db-local.php` 和 `config/params-local.php`
- 任务目的: 对应 PRD/design 的敏感配置本地化管理目标，防止真实 local 配置误提交。
- 实现入口: .gitignore:11
- 期望行为: `.gitignore` 精确忽略根目录 local 配置，环境模板目录中的 local 模板仍可被 Git 跟踪。
- 范围边界:
  - 必须: 保留 `config/db-local.php` 与 `config/params-local.php` 忽略规则
  - 不能: 添加 `*local.php` 或 `config/*-local.php` 这类会误伤模板的规则
  - 不做: 不调整 `.cc-drive-agent`、`.codex`、`.claude`、`vendor`、`runtime`、`web/assets` 等无关忽略规则
- 验收标准:
  1. `grep -nx "config/db-local.php" .gitignore && grep -nx "config/params-local.php" .gitignore` → 两条规则均有匹配
  2. `git check-ignore config/db-local.php config/params-local.php` → 输出两个根目录 local 配置路径
  3. `bash -lc "! git check-ignore environments/dev/config/db-local.php environments/dev/config/params-local.php"` → 退出码为 0

## task-08 · 补充初始化使用文档
- 状态: done
- 依赖: task-06, task-07
- 文件范围:
  - README.md
- 关键约束:
  - 不能把真实账号、密码、域名、密钥或旧系统配置写入文档示例
  - 必须说明已有 local 配置默认不会被覆盖
- 任务目的: 对应 PRD/design 的可维护性和可验收性目标，让部署、开发和验收人员知道如何初始化环境。
- 实现入口: README.md:25
- 期望行为: README 包含初始化步骤、非交互执行示例、本地配置文件说明、入口文件生成说明和敏感配置不要提交的注意事项。
- 范围边界:
  - 必须: 文档示例包含 `php init --env=Development --overwrite=n` 和 `php init --env=Test --overwrite=n`
  - 不能: 宣称初始化工具会配置真实数据库或完成业务数据迁移
  - 不做: 不改写与 v0.4 无关的业务功能说明或新增页面操作指南
- 验收标准:
  1. `grep -n "php init --env=Development --overwrite=n" README.md && grep -n "php init --env=Test --overwrite=n" README.md` → 均有匹配
  2. `grep -n "config/db-local.php" README.md && grep -n "config/params-local.php" README.md` → 两个 local 文件均有匹配
  3. `grep -nE "(不要提交|do not commit|Do not commit)" README.md` → 有敏感配置不要提交说明
