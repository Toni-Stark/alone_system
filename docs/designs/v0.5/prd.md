# ICP Platform v0.5 PRD

## 功能概述

v0.5 聚焦优化当前 Yii2 Basic 项目的代码结构与本地生成文件管理：将运行入口文件纳入初始化生成后的本地文件管理，避免 `yii`、`web/index.php` 等环境入口被误提交；补齐 IDE 目录忽略规则并确保环境模板继续可被版本控制；同时将 `GlobalUrlService` 从根目录 `services/` 迁移到 `common/services/`，统一服务类目录、命名空间和引用路径，降低后续维护成本。本版本来源于 Gitea #15。

## 用户故事

1. 作为本地开发人员，我希望 `init` 生成的 `yii`、`web/index.php` 和 IDE 配置不会被误提交，从而保持仓库只包含稳定源代码和初始化模板。
2. 作为部署或验收人员，我希望 `environments/dev`、`environments/test` 下的入口模板仍被仓库跟踪，从而可以用模板稳定生成不同环境的本地入口文件。
3. 作为维护人员，我希望服务类统一放在 `common/services` 下，从而避免根目录 `services/` 与 Yii 应用命名空间混杂带来的引用和搜索成本。
4. 作为代码审查人员，我希望迁移后项目内不再残留 `app\services\GlobalUrlService` 或 `services/GlobalUrlService.php` 引用，从而确认目录结构调整完整闭环。

## 功能详细说明

### 1. 本地生成入口文件与 IDE 配置忽略策略

- `.gitignore` 需要新增或确认忽略根目录 `/yii`，该文件作为 `init` 根据环境模板生成的本地 console 入口文件管理。
- `.gitignore` 需要新增或确认忽略根目录 `/web/index.php`，该文件作为 `init` 根据环境模板生成的本地 Web 入口文件管理。
- `.gitignore` 需要确认 `.vscode` 已被忽略，并补充 `.idea` 忽略规则，避免 VS Code、JetBrains 系列 IDE 的本地配置进入版本控制。
- 忽略规则应使用能够表达根目录语义的写法，避免宽泛规则误伤环境模板目录、源码目录或其他同名文件。
- 已经由本地环境生成的入口文件和 IDE 配置应被 `git check-ignore yii web/index.php .vscode .idea` 识别为被忽略。
- 本需求不改变 `init` 的核心交互方式和模板生成职责，只调整生成产物的版本控制边界。

### 2. 初始化模板保留与忽略边界

- `environments/dev/yii` 和 `environments/test/yii` 必须继续作为初始化模板保留在仓库中，不应被新增的 `/yii` 忽略规则误伤。
- `environments/dev/web/index.php` 和 `environments/test/web/index.php` 必须继续作为初始化模板保留在仓库中，不应被新增的 `/web/index.php` 忽略规则误伤。
- 忽略规则调整后，需要能区分根目录本地生成文件与 `environments/*` 下的模板文件。
- 环境模板仍是生成本地入口文件的来源，模板内容、路径和可跟踪性需要保持稳定。
- 验收时应确认模板文件未被忽略，例如环境模板文件不应出现在 `git check-ignore` 的命中结果中。
- 本需求不要求新增生产环境模板；只保护现有 dev、test 模板的版本控制状态。

### 3. GlobalUrlService 服务目录统一迁移

- 将根目录 `services/GlobalUrlService.php` 移动到 `common/services/GlobalUrlService.php`。
- `GlobalUrlService` 的命名空间需要从 `app\services` 调整为与新目录匹配的 `common\services`。
- 所有引用 `GlobalUrlService` 的代码需要同步改为新命名空间，包括 AssetBundle、静态调用、检查脚本、文档或测试命令中仍指向旧路径或旧类名的内容。
- 迁移后根目录 `services/` 不再作为运行服务目录存在；如果目录内无其他有效文件，应清理该目录或确保项目不再依赖该目录。
- 项目内不应再引用 `app\services\GlobalUrlService` 或 `services/GlobalUrlService.php`。
- `GlobalUrlService` 原有对静态资源基础 URL 和完整静态 URL 的业务行为需要保持不变，迁移只改变目录归属、命名空间和引用路径。
- 相关 PHP 文件迁移后必须保持语法正确，并通过项目现有静态检查或与本服务相关的 PHP 语法检查。

## 非功能需求

### 1. 可维护性

- 仓库结构应清晰区分稳定源码、初始化模板和本地生成文件。
- 服务类目录统一到 `common/services` 后，后续新增公共服务应优先沿用同一目录和命名空间。
- 文档、检查命令和测试命令中的路径描述需要与实际代码结构一致，避免维护人员继续按旧路径定位服务类。

### 2. 兼容性

- `init` 生成本地 `yii` 和 `web/index.php` 的能力不应因忽略规则调整而受影响。
- dev、test 环境模板的版本控制状态不应因忽略规则调整而改变。
- `GlobalUrlService` 的公开静态方法和现有调用语义保持兼容，页面静态资源 URL 生成行为不应发生业务层面的变化。

### 3. 安全与仓库卫生

- 本地 IDE 配置和本地入口文件不应进入版本控制，降低环境差异、绝对路径或个人配置被提交的风险。
- 忽略规则应尽量精确，避免隐藏需要审查的源码、模板或配置变更。

### 4. 可验收性

- `git check-ignore yii web/index.php .vscode .idea` 能确认根目录本地入口文件和 IDE 目录被忽略。
- `environments/dev/yii`、`environments/test/yii`、`environments/dev/web/index.php`、`environments/test/web/index.php` 不被新增忽略规则命中。
- 项目内不再存在 `app\services\GlobalUrlService` 或 `services/GlobalUrlService.php` 的运行引用。
- `common/services/GlobalUrlService.php` 存在并使用 `common\services` 命名空间。
- 与 `GlobalUrlService` 相关的 PHP 语法检查和项目静态检查通过。
