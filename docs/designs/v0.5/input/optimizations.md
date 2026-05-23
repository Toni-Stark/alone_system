# 优化点

## 优化代码结构与 Git 忽略策略

- 来源: Gitea #15
- 目标: 优化当前项目代码结构和本地生成文件管理，让仓库只保留稳定源代码与初始化模板。
- Git 忽略: 将根目录 `/yii`、`/web/index.php` 加入 `.gitignore`，作为由 `init` 根据环境模板生成的本地入口文件管理。
- IDE 忽略: 确认 `.vscode` 已忽略，并补充 `.idea` 忽略规则，避免本地 IDE 配置进入版本控制。
- 模板保留: 保留 `environments/dev/yii`、`environments/test/yii`、`environments/dev/web/index.php`、`environments/test/web/index.php` 等初始化模板，忽略规则不能误伤模板文件。
- 服务目录统一: 将根目录 `services/GlobalUrlService.php` 移动到 `common/services/GlobalUrlService.php`，统一服务类目录到 `common/services`。
- 引用调整: 同步调整 `GlobalUrlService` 命名空间、所有 use/静态调用、检查脚本、文档或测试命令中的旧路径与旧类名。
- 清理目标: 移动后根目录 `services/` 不再作为运行服务目录存在，项目内不再引用 `app\\services\\GlobalUrlService` 或 `services/GlobalUrlService.php`。
- 验收: `git check-ignore yii web/index.php .vscode .idea` 能确认本地文件/目录被忽略；环境模板文件不被忽略；项目静态检查和相关 PHP 语法检查通过。
