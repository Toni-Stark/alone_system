# Tasks - v0.5

## task-01 · 精确忽略根目录本地生成物
- 状态: done
- 依赖: 无
- 文件范围:
  - .gitignore
  - yii
  - web/index.php
- 关键约束:
  - 不能使用 `yii`、`index.php` 或 `web/index.php` 这类非根目录锚定的宽泛忽略规则。
  - 必须只让根目录 `yii` 和根目录 `web/index.php` 作为 init 生成的本地文件被忽略。
  - 必须补齐 `.idea`，并保留已有 `.vscode` 忽略规则。
- 任务目的: 对应 PRD/design 中“本地生成入口文件与 IDE 配置忽略策略”的目标，避免 init 生成物和本地 IDE 配置被误提交。
- 实现入口: .gitignore:1；yii:1；web/index.php:1
- 期望行为: `.gitignore` 使用 `/yii`、`/web/index.php`、`.vscode`、`.idea` 管理本地生成入口和 IDE 配置，根目录已跟踪的 `yii` 与 `web/index.php` 从索引移除但本地文件可继续存在。
- 范围边界:
  - 必须: 根目录本地入口文件和 IDE 目录能被 Git 忽略规则命中。
  - 不能: 改动 `init` 生成逻辑、入口文件模板内容或扩大忽略范围到环境模板目录。
  - 不做: 不新增生产环境模板，不调整 `runtime`、`web/assets`、`vendor` 等既有忽略规则语义。
- 验收标准:
  1. `grep -nE '^/yii$|^/web/index\.php$|^\.vscode$|^\.idea$' .gitignore` -> 四类忽略规则均能命中
  2. `git check-ignore --no-index yii web/index.php .vscode .idea` -> 输出包含 `yii`、`web/index.php`、`.vscode`、`.idea`
  3. `test -z "$(git ls-files yii web/index.php)"` -> 根目录生成入口不再被 Git 跟踪

## task-02 · 保留环境初始化模板跟踪边界
- 状态: done
- 依赖: task-01
- 文件范围:
  - .gitignore
  - environments/dev/yii
  - environments/test/yii
  - environments/dev/web/index.php
  - environments/test/web/index.php
- 关键约束:
  - 不能让新增忽略规则命中 `environments/dev` 或 `environments/test` 下的初始化模板。
  - 必须保持 dev、test 环境的 console 与 Web 入口模板仍由 Git 跟踪。
  - 必须用同时覆盖命中和不命中的命令验证忽略边界。
- 任务目的: 对应 PRD/design 中“初始化模板保留与忽略边界”的目标，确保本地生成物忽略策略不会误伤环境模板。
- 实现入口: .gitignore:1；environments/dev/yii:1；environments/test/yii:1；environments/dev/web/index.php:1；environments/test/web/index.php:1
- 期望行为: 根目录入口文件被忽略，但 `environments/dev/yii`、`environments/test/yii`、`environments/dev/web/index.php`、`environments/test/web/index.php` 不被忽略并继续作为初始化模板保留在仓库中。
- 范围边界:
  - 必须: 四个环境模板文件继续处于 Git 跟踪状态。
  - 不能: 修改环境模板文件内容或将 `environments/` 加入忽略规则。
  - 不做: 不新增、删除或重命名任何环境目录。
- 验收标准:
  1. `test -z "$(git check-ignore --no-index environments/dev/yii environments/test/yii environments/dev/web/index.php environments/test/web/index.php || true)"` -> 四个环境模板均不被忽略
  2. `git ls-files environments/dev/yii environments/test/yii environments/dev/web/index.php environments/test/web/index.php | wc -l` -> 输出 `4`
  3. `grep -nE '^/yii$|^/web/index\.php$' .gitignore` -> 仅命中根目录锚定入口规则

## task-03 · 补齐 common 命名空间 Yii alias
- 状态: done
- 依赖: 无
- 文件范围:
  - config/web.php
  - config/console.php
- 关键约束:
  - 不能修改 Composer autoload 或要求额外执行 `composer dump-autoload`。
  - 必须保留 Web 配置中已有的 `@bower` alias 和现有应用配置结构。
  - 必须让 Web 与 console 入口都具备 `@common => @app/common` alias。
- 任务目的: 对应 PRD/design 中“补齐 `@common` alias”的目标，为 `common\services\GlobalUrlService` 提供稳定加载路径。
- 实现入口: config/web.php:23；config/console.php:16
- 期望行为: `config/web.php` 和 `config/console.php` 都定义 `aliases` 配置，其中 `@common` 指向 `@app/common`，且 Web 中原有 `@bower` 配置保持不变。
- 范围边界:
  - 必须: Web、console 两个入口都能解析 `common\services` 对应文件路径。
  - 不能: 改动数据库、模块、路由、日志、缓存、params 加载或 `@bower` 配置。
  - 不做: 不引入 PSR-4 配置，不调整应用 `basePath`。
- 验收标准:
  1. `php -l config/web.php && php -l config/console.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "'@common' => '@app/common'" config/web.php config/console.php` -> 两个配置文件均能命中
  3. `grep -n "'@bower' => '@vendor/yidas/yii2-bower-asset/bower'" config/web.php` -> Web 既有 bower alias 仍能命中

## task-04 · 迁移 GlobalUrlService 到 common/services
- 状态: done
- 依赖: task-03
- 文件范围:
  - services/GlobalUrlService.php
  - common/services/GlobalUrlService.php (新建)
- 关键约束:
  - 不能改动 `buildStaticBaseUrl($path = '')`、`buildStaticUrl($path, $params = [])` 的签名和 URL 拼接行为。
  - 必须将命名空间从 `app\services` 调整为 `common\services`。
  - 必须删除旧服务文件，避免同一服务存在两个命名空间来源。
- 任务目的: 对应 PRD/design 中“GlobalUrlService 服务目录统一迁移”的目标，将公共服务归入既有 `common/services` 目录。
- 实现入口: services/GlobalUrlService.php:3；services/GlobalUrlService.php:5
- 期望行为: `common/services/GlobalUrlService.php` 存在并声明 `common\services` 命名空间，保留原有静态 URL 构建逻辑；旧的 `services/GlobalUrlService.php` 不再存在。
- 范围边界:
  - 必须: 保留默认 `domain`、`basePath`、路径归一化、空 domain 返回相对路径和 query string 拼接语义。
  - 不能: 引入新依赖、修改静态资源配置字段或重写 URL 算法。
  - 不做: 不迁移 `common/services/rbac`，不改动历史版本文档。
- 验收标准:
  1. `php -l common/services/GlobalUrlService.php` -> 输出 `No syntax errors detected`
  2. `grep -n "namespace common\\\\services;" common/services/GlobalUrlService.php && grep -n "function buildStaticBaseUrl\\|function buildStaticUrl" common/services/GlobalUrlService.php` -> 命名空间和两个公开静态方法均能命中
  3. `test ! -e services/GlobalUrlService.php` -> 旧服务文件不存在

## task-05 · 更新 AdminLTE 资源服务引用
- 状态: done
- 依赖: task-04
- 文件范围:
  - assets/AdminLteAsset.php
  - common/services/GlobalUrlService.php
- 关键约束:
  - 不能调整 AdminLTE 版本号、资源相对路径、AssetBundle 依赖顺序或注册入口。
  - 必须将 `GlobalUrlService` 引用切换到 `common\services\GlobalUrlService`。
  - 必须确认运行代码中不再残留旧的 GlobalUrlService 命名空间引用。
- 任务目的: 对应 PRD/design 中“所有引用同步改为新命名空间”的目标，让 AssetBundle 继续通过迁移后的服务生成静态资源 URL。
- 实现入口: assets/AdminLteAsset.php:5；assets/AdminLteAsset.php:18；assets/AdminLteAsset.php:38；assets/AdminLteAsset.php:52；assets/AdminLteAsset.php:75
- 期望行为: `assets/AdminLteAsset.php` 使用 `common\services\GlobalUrlService`，四个 AssetBundle 仍通过 `GlobalUrlService::buildStaticBaseUrl('/adminlte/' . VERSION)` 生成 `baseUrl`，资源清单保持不变。
- 范围边界:
  - 必须: `LocalJqueryAsset`、`LocalBootstrapAsset`、`LocalFontAwesomeAsset`、`AdminLteAsset` 的 baseUrl 调用继续存在。
  - 不能: 修改 `VERSION = '3.2.0'`、CSS/JS 文件名或 `$depends` 声明。
  - 不做: 不调整页面布局、视图文件或静态资源目录内容。
- 验收标准:
  1. `php -l assets/AdminLteAsset.php && php -l common/services/GlobalUrlService.php` -> 均输出 `No syntax errors detected`
  2. `grep -n "use common\\\\services\\\\GlobalUrlService;" assets/AdminLteAsset.php && grep -n "const VERSION = '3.2.0'" assets/AdminLteAsset.php` -> 新 use 和版本常量均能命中
  3. `old_ns="$(printf '%s\\%s\\%s' app services GlobalUrlService)" && test -z "$(rg -n -F "$old_ns" assets config common modules commands controllers views web || true)"` -> 运行代码中无旧命名空间引用

## task-06 · 收口旧路径与验收命令
- 状态: done
- 依赖: task-01, task-02, task-03, task-04, task-05
- 文件范围:
  - docs/designs/v0.5/tasks.md
  - .gitignore
  - config/web.php
  - config/console.php
  - assets/AdminLteAsset.php
- 关键约束:
  - 不能在 v0.5 任务验收命令中继续使用旧服务文件作为运行检查目标。
  - 必须确认当前运行代码与 v0.5 任务说明围绕 `common/services/GlobalUrlService.php` 收口。
  - 必须保留历史版本文档作为历史记录，不为了本版本迁移改写 v0.2 等历史目录。
- 任务目的: 对应 PRD/design 中“新任务和验收说明不能继续要求开发者操作旧路径”的目标，确保实现与验收材料一致闭环。
- 实现入口: docs/designs/v0.5/tasks.md:1；.gitignore:1；config/web.php:23；config/console.php:16；assets/AdminLteAsset.php:5
- 期望行为: v0.5 任务文档的运行检查指向 `common/services/GlobalUrlService.php`，运行代码没有旧命名空间引用，忽略规则、alias、服务迁移和 AssetBundle 引用可被一次性机械验证。
- 范围边界:
  - 必须: 最终验收覆盖忽略命中、模板不忽略、PHP 语法、common 命名空间和旧引用缺失。
  - 不能: 修改 `docs/designs/v0.2` 或其他历史版本文档来消除历史事实中的旧路径文本。
  - 不做: 不创建 PR、不合并分支、不执行版本清理。
- 验收标准:
  1. `php -l config/web.php && php -l config/console.php && php -l common/services/GlobalUrlService.php && php -l assets/AdminLteAsset.php` -> 均输出 `No syntax errors detected`
  2. `git check-ignore --no-index yii web/index.php .vscode .idea && test -z "$(git check-ignore --no-index environments/dev/yii environments/test/yii environments/dev/web/index.php environments/test/web/index.php || true)"` -> 本地生成物被忽略且环境模板不被忽略
  3. `old_ns="$(printf '%s\\%s\\%s' app services GlobalUrlService)" && test -z "$(rg -n -F "$old_ns" assets config common modules commands controllers views web docs/designs/v0.5/tasks.md || true)" && test -f common/services/GlobalUrlService.php && test ! -e services/GlobalUrlService.php` -> 新服务文件存在，旧命名空间和旧服务文件不存在
