# CMS v2 v0.1 设计文档

## 1. 整体方案概述

v0.1 是 `cms_v2` 重构项目的“全新重建代码”版本，不是在旧 `cms_v2` 目录代码上做原地改造。实施时应以旧系统代码、入口、表结构和业务逻辑作为参考资料，但新代码基线必须按 `yii2-app-basic` 在当前仓库工作目录下重新初始化和组织。旧 advanced 模板结构、旧模块、旧控制器、旧服务、旧接口、旧静态资源和旧业务依赖不直接接入 v0.1。

v0.1 的交付目标是在当前目录得到一个干净、可安装、可启动、可继续扩展的 Yii2 Basic 项目骨架：接入 AdminLTE 3.2 基础布局，注册 `home / icp / beian / api` 四个后续边界模块，展示基础首页、`icp` 占位页和 `beian` 占位页。`home` 只作为后续公共菜单与权限体系边界，不展示独立入口；`api` 只作为后续外部接口边界，不进入后台导航；`admin` 平台应用不创建。

## 2. 重建原则

- 新项目基线来自 `yii2-app-basic`，项目根目录就是当前仓库工作目录，不是 `cms_v2/` 子目录，也不是从旧 advanced 项目裁剪而来。
- 旧 `cms_v2` 代码只作参考，不作为 v0.1 运行时依赖。
- v0.1 不做旧业务迁移，不接入旧业务控制器、服务、模型、命令和接口。
- v0.1 不保留能访问旧业务逻辑的路由、导航、菜单或自动执行入口。
- 实施位置使用当前仓库工作目录，需要在当前目录建立新的 basic 项目骨架，而不是把新项目放到 `cms_v2/` 子目录，也不是在旧 `cms_v2/` 目录结构上逐个断开旧模块。
- 后续恢复旧逻辑时，再按模块从旧系统参考实现迁移，不在 v0.1 半接入。

## 3. 项目结构设计

项目根目录为当前仓库工作目录 `/data/adolph/project/icp_platform`。后续 `assets/`、`config/`、`controllers/`、`modules/`、`views/`、`web/`、`yii`、`composer.json` 等 Yii2 Basic 文件和目录都直接位于当前目录下。

新建后的当前目录采用 Yii2 Basic 风格目录：

```text
./
  assets/
  commands/
  config/
  controllers/
  modules/
    home/
    icp/
    beian/
    api/
  runtime/
  tests/
  views/
  web/
  composer.json
  yii
```

目录职责：

- `assets/`：新项目 AssetBundle，只注册 v0.1 需要的基础资源和 AdminLTE 3.2。
- `commands/`：只保留 basic 项目基础 Console 能力，不接入旧业务命令。
- `config/`：使用 Yii2 Basic 的 `web.php`、`console.php`、`params.php` 等配置。
- `controllers/`：只提供首页、错误页等基础控制器。
- `modules/home`：后续公共菜单与权限体系边界，v0.1 不提供真实页面。
- `modules/icp`：ICP 应用占位模块，v0.1 只提供占位首页。
- `modules/beian`：备案应用占位模块，v0.1 只提供占位首页。
- `modules/api`：外部接口占位模块，v0.1 不提供真实同步接口。
- `views/`：基础布局、首页和错误页。
- `web/`：Web 入口和新静态资源目录。

## 4. 配置与入口设计

### Web 入口

- `web/index.php` 使用 Yii2 Basic 标准入口加载 `config/web.php`。
- 不加载旧 advanced 的环境初始化、别名链路或多应用入口。

### Console 入口

- `yii` 使用 Yii2 Basic 标准 Console 入口加载 `config/console.php`。
- Console 只验证基础命令可执行，不注册旧同步、队列、备案、ICP 批处理等命令。

### Web 配置

`config/web.php` 只注册 v0.1 必需内容：

- `id`、`basePath`、`bootstrap`、`components`、`params`。
- `modules` 只包含 `home`、`icp`、`beian`、`api` 四个边界模块。
- 不注册 `admin`、`cms`、`company`、`oauth`、`wechat` 或其他旧模块。
- `urlManager` 只配置首页、错误页、`icp/default/index`、`beian/default/index` 等占位路由。
- `assetManager`、`request`、`errorHandler`、`log`、`cache` 使用 basic 项目最小配置。

### 参数配置

`config/params.php` 只保留 v0.1 基础参数：

- 系统名称。
- 当前版本号 `v0.1`。
- 可见应用占位列表：`icp`、`beian`。
- 默认商户上下文占位值，例如 `defaultMerchantId`。

这些参数仅用于占位与后续边界说明，不驱动真实业务逻辑。

## 5. 页面与模块设计

### 基础首页

- 首页展示 CMS v2 v0.1 初始化完成状态。
- 页面展示两个可见应用入口：`icp`、`beian`。
- 不展示 `home`、`api`、`admin` 入口。
- 不展示旧业务菜单或不可操作的旧功能列表。

### AdminLTE 3.2 基础布局

- 新建基础布局，包含顶部栏、侧边栏、内容区、页脚。
- 侧边栏只包含首页、ICP 占位、备案占位。
- AssetBundle 统一注册 AdminLTE 3.2、Bootstrap、jQuery、Font Awesome 等基础资源。
- 页面只验证资源加载和基础布局，不实现业务表格、表单、筛选和弹窗。

### home 模块

- v0.1 只创建模块边界和必要的 `Module.php`。
- 不创建部门、员工、角色、权限、菜单管理等真实页面。
- 不实现 RBAC 鉴权、菜单过滤、按钮权限判断。
- 不作为独立应用入口展示。

### icp 模块

- v0.1 只创建 `icp` 模块和默认占位页。
- 占位页说明 ICP 工具集合、信安漏覆盖等旧逻辑会在后续版本恢复。
- 不实现备案查询、IP 查询、机构查询、漏覆盖列表、筛选、详情、城市统计、状态操作。

### beian 模块

- v0.1 只创建 `beian` 模块和默认占位页。
- 占位页说明真实备案业务会在后续版本恢复。
- 不实现备案主体、备案网站、地区管理、导入任务、备案用户等业务。

### api 模块

- v0.1 只创建 `api` 模块边界。
- 不在后台展示入口。
- 不实现漏覆盖同步接口真实签名鉴权、入库、请求日志、错误日志。
- 如保留占位控制器，只能返回明确的占位响应，不能写库或调用旧接口逻辑。

## 6. 数据与旧逻辑边界

v0.1 不做数据库迁移、不建业务表、不连接旧业务数据源、不执行旧 ActiveRecord 查询。

后续设计约定仅记录在文档或配置占位中：

- CMS v2 后续采用单商户模式。
- 后续可保留 `saas_merchant` / `merchant_id` 作为默认商户上下文。
- 后续 `staff.app_id` 为逗号分隔字符串，例如 `icp,beian`。
- 后续 RBAC 仍参考旧关系：`staff -> staff_role -> role -> role_action -> action`。
- 后续权限判断仍以 `action.url` 为核心。
- 后续 `infosec_dns.third_id` 不设置唯一约束。
- 后续信安漏覆盖第一批业务恢复时暂不考虑状态操作。

这些约定不是 v0.1 实现项。

## 7. 关键技术决策

- 选择 Yii2 Basic：降低第一版复杂度，避免把旧 advanced 多应用结构继续带入新项目。
- 选择全新重建：旧项目代码体量大、耦合多，原地改造容易误接入旧业务；v0.1 需要干净基线。
- 选择 Yii2 Module 表达应用边界：`home / icp / beian / api` 可在单一 Basic 应用内按模块逐步扩展。
- 不创建 `admin`：单商户 v0.1 不需要平台侧租户和应用开通能力。
- 不接入数据库：v0.1 只验收项目可运行和页面占位，数据库和旧表逻辑留到后续功能恢复版本。
- AdminLTE 使用本地资源：避免 CDN 影响验收，统一由 AssetBundle 管理。
- 路由白名单：只开放 v0.1 占位路由，避免旧控制器被意外访问。

## 8. 实施注意事项

- 不要在旧 advanced 目录上做“断开旧功能”的补丁式改造；应以 Yii2 Basic 新骨架替换/重建项目代码。
- 不要把旧 `modules/admin`、旧 `modules/icp`、旧 `modules/api` 等代码直接迁入新运行路径。
- 不要为了占位而复制旧控制器或旧服务；占位控制器应是新写的最小控制器。
- 不要新增真实业务 migration、ActiveRecord、接口签名服务、RBAC 服务或菜单服务。
- 不要保留旧业务通配路由。
- 旧 `cms_v2/` 目录代码只作为参考来源；v0.1 新项目根目录不得通过 autoload、路由、模块注册或运行入口依赖旧目录代码。
- README 需要写清楚 v0.1 是初始化版本，不包含旧业务逻辑。

## 9. 验收方案

- 运行依赖安装，确认 Yii2 Basic 项目依赖可安装。
- 启动 Web 服务，访问首页成功。
- 访问 `icp` 占位页成功。
- 访问 `beian` 占位页成功。
- 确认 AdminLTE 3.2 CSS/JS/字体/图标资源加载正常。
- 执行基础 Console 命令成功。
- 确认后台入口只展示 `icp`、`beian`。
- 确认没有 `admin` 入口。
- 确认 `home` 不作为独立应用入口展示。
- 确认 `api` 不出现在后台导航。
- 确认没有旧业务真实流程可访问。
