# ICP Platform v0.5 设计文档

## 1. 整体方案概述

本版本采用“精确忽略本地生成物 + 保留环境模板 + 公共服务命名空间收敛”的方案：通过根目录锚定的 `.gitignore` 规则只屏蔽 `init` 在项目根目录生成的 `yii`、`web/index.php` 以及本地 IDE 配置，避免影响 `environments/dev`、`environments/test` 下的初始化模板；同时将 `GlobalUrlService` 移动到既有 `common/services` 目录，改用 `common\services` 命名空间，并在 Yii 配置中补齐 `@common` alias，使服务类可以按目录结构稳定自动加载。这样既不改变 `init` 的模板生成职责，也不改变静态资源 URL 的业务行为，只收紧版本控制边界并统一公共服务归属。

## 2. 涉及模块与改动范围

- 修改 `.gitignore`
  - 新增根目录锚定规则 `/yii`，只忽略项目根目录由 `init` 生成的 console 入口文件。
  - 新增根目录锚定规则 `/web/index.php`，只忽略项目根目录由 `init` 生成的 Web 入口文件。
  - 保留已有 `.vscode` 忽略规则，并补充 `.idea` 忽略规则。
  - 不使用 `yii`、`index.php`、`web/index.php` 这类非根目录锚定或过宽规则，避免误伤环境模板。

- 修改 `config/web.php`
  - 在现有 `aliases` 配置中补充 `@common => @app/common`。
  - 保留现有 `@bower` alias 和 Web 应用配置结构不变。
  - 该 alias 用于支持 Web 运行期加载 `common\services\GlobalUrlService`。

- 修改 `config/console.php`
  - 补充 `aliases` 配置，设置 `@common => @app/common`。
  - 保持 console 应用入口、组件、参数加载方式不变。
  - 该 alias 用于保证公共服务命名空间在 console 场景也具备一致的自动加载能力。

- 新建 `common/services/GlobalUrlService.php`
  - 从 `services/GlobalUrlService.php` 移动现有类文件。
  - 命名空间由 `app\services` 调整为 `common\services`。
  - 保持 `buildStaticBaseUrl($path = '')`、`buildStaticUrl($path, $params = [])` 的方法签名、默认配置、路径归一化和 query string 拼接行为不变。

- 修改 `assets/AdminLteAsset.php`
  - 将 `use app\services\GlobalUrlService;` 调整为 `use common\services\GlobalUrlService;`。
  - 保持各 AssetBundle 的 `baseUrl` 生成方式和资源相对路径不变。
  - 不调整 AdminLTE 版本号、依赖顺序或 AssetBundle 注册入口。

- 删除 `services/GlobalUrlService.php`
  - 迁移完成后删除旧路径文件，避免同一服务存在两个命名空间来源。
  - 如果根目录 `services/` 不再包含其他有效文件，则删除空目录或让其不再作为运行服务目录存在。

- 修改设计/任务相关文档或检查命令中仍指向旧路径的内容
  - 将 v0.5 任务、验收命令中的运行检查路径统一改为 `common/services/GlobalUrlService.php`。
  - 将旧类名检查从 `app\services\GlobalUrlService` 调整为确认该字符串不再出现。
  - 历史版本文档作为历史记录可不回写，但新任务和验收说明不能继续要求开发者操作旧路径。

## 3. 数据设计

不涉及，跳过

## 4. 接口设计

不涉及，跳过

## 5. 关键技术决策

- 使用根目录锚定忽略规则，而不是宽泛忽略规则
  - 选择 `/yii` 和 `/web/index.php`，因为本次只要屏蔽 `init` 生成在项目根目录的本地入口文件。
  - 不选择 `yii` 或 `web/index.php`，因为宽泛规则可能影响 `environments/*/yii` 或 `environments/*/web/index.php` 这类模板路径的可跟踪性。
  - `.idea` 使用目录名忽略即可覆盖 JetBrains 本地配置；`.vscode` 保持现有规则，不扩大为更宽泛的编辑器文件匹配。

- 将服务迁移到 `common/services`，而不是继续保留根目录 `services`
  - 当前项目已有 `common/services/rbac` 目录，公共服务继续放在 `common/services` 可以形成稳定约定。
  - 根目录 `services` 容易与 Yii Basic 默认 `app` 命名空间混杂，后续搜索和引用成本更高。
  - 迁移后只保留一个服务位置，避免旧路径和新路径并存导致维护人员引用不一致。

- 补齐 `@common` alias，而不是依赖 Composer PSR-4 配置
  - 当前 `composer.json` 未声明 `common\\` 的 PSR-4 autoload，直接改 Composer 会引入额外的 autoload dump 要求。
  - Yii2 可通过 alias 将 `common\services\GlobalUrlService` 映射到 `@common/services/GlobalUrlService.php`，更符合当前项目配置风格。
  - Web 和 console 配置都设置 `@common`，保证公共服务目录在不同入口下的加载规则一致。

- 只迁移命名空间和路径，不重写业务逻辑
  - `GlobalUrlService` 的职责仍是读取 `Yii::$app->params['static']`，拼接静态资源域名、基础路径和资源路径。
  - 不改变默认 `basePath`、空 domain 行为、重复斜杠归一化和 query string 编码方式。
  - AssetBundle 只更新 `use` 语句，不改变资源文件清单和依赖关系。

- 明确验收边界
  - 根目录 `yii`、`web/index.php`、`.vscode`、`.idea` 应能被 `git check-ignore` 命中。
  - `environments/dev/yii`、`environments/test/yii`、`environments/dev/web/index.php`、`environments/test/web/index.php` 不应被新增规则命中。
  - 项目当前运行代码中不应再出现 `app\services\GlobalUrlService` 或旧路径 `services/GlobalUrlService.php`。

## 6. 风险与注意事项

- `@common` alias 必须在使用 `common\services\GlobalUrlService` 前可用。Web 场景下 AssetBundle 通常在应用配置加载后注册，`config/web.php` 中的 alias 可以满足该时序；console 场景也应同步配置，避免后续复用公共服务时报自动加载错误。
- `.gitignore` 新增规则后，已经被 Git 跟踪的根目录 `yii` 或 `web/index.php` 不会仅因忽略规则自动停止跟踪；实现任务需要检查当前索引状态，并在需要时通过版本控制操作移除跟踪但保留本地文件。
- 忽略规则验证要同时覆盖命中和不命中两类检查，避免只验证本地生成文件被忽略却漏掉环境模板被误忽略的问题。
- 删除旧 `services/GlobalUrlService.php` 前需要确认没有其他代码、脚本、任务文档或新验收命令继续依赖旧路径；迁移后的搜索应覆盖 PHP 文件和当前版本文档。
- 历史版本文档中可能保留旧路径作为历史事实，不应为了本次迁移改写历史记录；但新生成的 v0.5 任务、验收说明和后续实现代码必须使用新路径。
- `GlobalUrlService` 行为必须保持兼容。实现时只允许调整 namespace 和文件路径，不应改动 URL 拼接算法、默认配置或公开静态方法签名。
