# PRD — v3.4

## 功能概述

本版本围绕 `/company` 模块展开，将 `designer` 目录下 9 个已设计完成的静态 HTML 页面接入 Yii2 路由并数据库化，同时在后台新增留言工单管理、系统设置管理、产品管理（含三级分类）、首页内容管理四大业务模块，并对现有员工管理进行最后登录时间记录和密码重置扩展。P0 模块本版优先完成，P1（首页管理）待 P0 验收后推进。

---

## 用户故事

1. **访客浏览前台**：访客打开公司官网，可访问首页、产品列表、产品详情、工厂介绍、客户案例及三个家具分类落地页，页面视觉效果与 designer 原稿一致，数据由后台驱动。
2. **管理员处理询盘**：客户通过前台表单提交询盘，管理员在后台工单列表中查看、搜索、筛选工单，进入详情后添加跟进备注，通过一键链接发送 WhatsApp 或邮件，并将工单流转为「跟进中」「已成交」「已关闭」。
3. **管理员配置全站信息**：管理员在系统设置中更新公司联系方式、社交媒体链接、页脚描述及通知邮箱，更改后前台页面即时反映，无需发布流程。
4. **管理员维护产品**：管理员在后台维护三级产品分类树，并在指定叶子分类下新增/编辑产品，上传封面图和多张相册图（七牛），配置规格标签和置顶状态，前台产品页自动展示最新数据。
5. **超级管理员管理员工**：超级管理员在员工列表中查看每位员工的最后登录时间，并为忘记密码的员工一键重置密码，无需员工自助操作。
6. **管理员管理首页内容**（P1）：管理员在首页管理后台维护轮播横幅、统计数字、合作流程、优势卡片、客户案例和工厂信息，前台首页实时更新。

---

## 功能详细说明

### 1. designer 页面迁移 — 9 个 HTML 页面接入 Yii2 路由（P0）

**来源**：Gitea #1

#### 1.1 路由映射

| 静态 HTML | Yii2 路由 | Controller Action |
|---|---|---|
| index.html | `/` 或 `/site/index` | SiteController::actionIndex |
| products.html | `/products` | ProductController::actionIndex |
| product-detail.html | `/products/detail/<id>` | ProductController::actionDetail |
| factory.html | `/factory` | FactoryController::actionIndex |
| cases.html | `/cases` | CaseController::actionIndex |
| kitchen-cabinet.html | `/category/kitchen-cabinet` | CategoryController::actionPage |
| furniture-bedroom.html | `/category/furniture-bedroom` | CategoryController::actionPage |
| furniture-dining.html | `/category/furniture-dining` | CategoryController::actionPage |
| furniture-living.html | `/category/furniture-living` | CategoryController::actionPage |

#### 1.2 资源处理

- 图片资源保持引用 `designer/assets/` 下的原始文件（开发阶段软链接或配置 alias 即可），不做迁移。
- CSS/JS 同样保持原始引用路径，Yii2 layout 中以 `asset bundle` 或直接 `<link>/<script>` 方式引入。

#### 1.3 数据库化

- 原静态数据（产品列表、案例列表、工厂信息、分类页数据）需从数据库读取，数据表由其他模块（产品管理、首页管理）定义。
- 前台 View 层使用 Yii2 模板替换硬编码 HTML；布局结构（class/id/结构层级）与 designer 稿保持一致，仅替换数据绑定部分。

#### 1.4 边界条件

- 静态 HTML 中的联系表单提交目标须指向 Inquiry 模块创建工单的 API endpoint。
- SEO：各页面需设置正确的 `<title>` 和 `<meta description>`，可从 site_settings 读取或硬编码兜底。

---

### 2. 留言工单管理（Inquiry）（P0）

**来源**：Gitea #1

#### 2.1 数据表 `inquiry`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| name | varchar(100) | 客户姓名 |
| email | varchar(200) | 客户邮箱 |
| whatsapp | varchar(50) | WhatsApp 号码 |
| country | varchar(100) | 国家/地区 |
| message | text | 咨询内容 |
| product_id | int nullable | 关联产品（可为空） |
| status | tinyint | 0=待处理 1=跟进中 2=已成交 3=已关闭 |
| notes | text nullable | 跟进备注（后台填写） |
| created_at | int | Unix 时间戳 |
| updated_at | int | Unix 时间戳 |
| merchant_id | int default 0 | 多租户 |
| app_id | int default 1 | 多租户 |

#### 2.2 工单列表页

- **分页**：默认 20 条/页，支持每页数量切换。
- **搜索**：按客户姓名、邮箱、WhatsApp 模糊搜索。
- **状态筛选**：下拉选择全部/待处理/跟进中/已成交/已关闭。
- **时间筛选**：创建时间范围选择（日期区间）。
- **列表字段**：ID、姓名、邮箱、WhatsApp、国家、状态、创建时间、操作（查看/关闭）。
- **批量操作**：批量关闭（可选）。

#### 2.3 工单详情页

- 展示全部字段信息（姓名/邮箱/WhatsApp/国家/内容/关联产品/创建时间）。
- **跟进备注**：文本域，保存后更新 `notes` 字段，保留历史追加逻辑（可在备注前插入时间戳）。
- **一键邮件**：生成 `mailto:` 链接，预填客户邮箱。
- **一键 WhatsApp**：生成 `https://wa.me/<号码>` 链接在新标签打开。
- **状态流转按钮**：根据当前状态显示允许的下一步操作按钮（待处理→跟进中、跟进中→已成交/已关闭、任意状态→已关闭）。

#### 2.4 前台提交接口

- `POST /inquiry/create`，接收表单字段，校验非空（name/email/message），写入数据库，返回成功提示。
- 提交成功后向 site_settings 中配置的通知邮箱发送邮件通知。

#### 2.5 后台菜单

- 后台导航新增「留言工单」入口，无二级子菜单，直接跳转工单列表。

---

### 3. 系统设置管理（Settings）（P0）

**来源**：Gitea #1

#### 3.1 数据表 `site_settings`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| key | varchar(100) UNIQUE | 配置键 |
| value | text | 配置值 |
| group | varchar(50) | 分组（contact/footer/notification） |
| label | varchar(200) | 前端展示名称 |
| updated_at | int | |

#### 3.2 联系方式配置（group=contact）

| Key | 说明 |
|---|---|
| whatsapp | WhatsApp 号码 |
| email | 公司邮箱 |
| social_facebook | Facebook URL |
| social_instagram | Instagram URL |
| social_youtube | YouTube URL |
| social_linkedin | LinkedIn URL |

#### 3.3 页脚配置（group=footer）

| Key | 说明 |
|---|---|
| brand_description | 品牌简介文字 |
| footer_links | JSON 数组，[{label, url}] 快速链接 |
| copyright | 版权文字 |

#### 3.4 通知设置（group=notification）

| Key | 说明 |
|---|---|
| notify_emails | 逗号分隔的通知邮箱列表 |
| email_subject_template | 邮件主题模板（支持 {name} 等占位符） |
| email_body_template | 邮件正文模板（HTML，支持占位符） |

#### 3.5 后台交互

- 三个 Tab/子页（联系方式 / 页脚 / 通知），每个子页独立表单，点击「保存」提交对应 group 的所有 key。
- 保存时循环 upsert（按 key）。
- 全局提供 `SiteSettings::get($key, $default)` 静态方法供其他模块读取配置。

#### 3.6 边界条件

- 修改后无缓存失效等待，直接生效（可加简单 PHP 运行时缓存，key 失效策略为保存时清除）。
- 页脚快速链接最多 10 条，超出不保存并提示。

---

### 4. 产品管理（Products）（P0）

**来源**：Gitea #1

#### 4.1 数据表

**`product_category`**

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| parent_id | int default 0 | 0=一级 |
| level | tinyint | 1/2/3 |
| name | varchar(200) | 分类名称 |
| image | varchar(500) nullable | 分类封面图（二三级必填） |
| panel_columns | tinyint default 3 | 面板列数（二三级） |
| full_width | tinyint default 0 | 是否全宽显示 |
| sort | int default 0 | 排序权重 |
| status | tinyint default 1 | 1=启用 0=禁用 |
| merchant_id | int default 0 | |
| app_id | int default 1 | |

**`product`**

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| category_id | int | 必须为叶子节点分类 ID |
| name | varchar(500) | 产品名称 |
| cover_image | varchar(500) | 封面图（七牛 URL） |
| spec_tags | varchar(1000) | 规格标签，逗号分隔 |
| description | mediumtext | 富文本描述 |
| layout_flag | varchar(50) nullable | 布局标记（前台展示控制） |
| is_top | tinyint default 0 | 是否置顶 |
| status | tinyint default 1 | 1=上架 0=下架 |
| sort | int default 0 | 排序权重 |
| created_at | int | |
| updated_at | int | |
| merchant_id | int default 0 | |
| app_id | int default 1 | |

**`product_image`**

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| product_id | int | |
| url | varchar(500) | 图片 URL |
| sort | int default 0 | 顺序 |

#### 4.2 分类树管理

- 支持三级分类树展示（树形列表或嵌套表格）。
- 一级分类：仅名称，无图片字段。
- 二、三级分类：需配置图片（封面）、面板列数（1~4）、是否全宽。
- 支持拖拽或输入 sort 值排序；支持禁用（不影响已挂产品，仅前台不展示）。
- **删除约束**：有子分类或有产品的分类不允许删除，需先移走子节点/产品。

#### 4.3 产品列表

- 分页（20 条/页）。
- 列：封面缩略图、名称、所属分类（全路径）、置顶标志、状态、排序值、创建时间、操作（编辑/删除）。
- 筛选：按分类筛选（支持选择任意层级，自动包含子分类产品）、按状态筛选、关键词搜索（名称）。
- 批量操作：批量上架/下架、批量删除。

#### 4.4 产品编辑表单

- 基本信息：名称（必填）、所属分类（只能选叶子节点，必填）、规格标签（多值输入，逗号分隔）、布局标记（单行文本，可选）、置顶开关、状态开关。
- 主图：单图上传（七牛），展示预览缩略图。
- 相册：多图上传（七牛），支持拖拽排序，最多 20 张。
- 描述：富文本编辑器（建议 TinyMCE 或 Quill）。
- 保存时校验：分类 ID 必须为叶子节点；name 非空；cover_image 非空。

#### 4.5 七牛上传集成

- 前端上传流程：先请求 `/upload/token` 获取七牛上传 token（调用现有 `QiniuUploadTokenService`），再直传七牛，回填 URL 到表单隐藏域。
- 不在服务端中转图片数据流。

#### 4.6 边界条件

- 产品只能挂最末级（level=3 或无子分类）分类。
- 删除产品同时软删除或级联删除 product_image 记录。
- sort 值越大排越靠前；is_top=1 的产品始终在前台列表最前展示（不受 sort 影响，top 内部再按 sort 排）。

---

### 5. 员工管理扩展（Staff）（P0）

**来源**：Gitea #1

#### 5.1 数据库变更

- `staff` 表新增字段 `last_login_at INT NULL COMMENT '最后登录时间 Unix 时间戳'`。
- Migration 文件新增对应 `ALTER TABLE staff ADD COLUMN last_login_at ...`。
- 登录成功时（认证服务 `auth/` 中）更新该字段为当前时间戳。

#### 5.2 员工列表扩展

- 列表新增「最后登录时间」列，格式 `Y-m-d H:i`，从未登录显示「从未登录」。
- 列表其余字段、权限结构保持不变。

#### 5.3 重置密码

- 员工列表操作列新增「重置密码」按钮（仅超级管理员或具有相应权限的角色可见）。
- 点击弹出确认对话框，确认后后端生成随机密码（8位，含字母数字），以 bcrypt/MD5-salt 存储，并将新密码通过提示框展示给管理员（一次性显示）或发送至员工邮箱。
- 不改动现有角色/权限/部门结构。

#### 5.4 边界条件

- 管理员不能重置自己的密码（由「修改密码」功能完成）。
- 重置密码操作记录写入 `app_access_log`。

---

### 6. 首页管理（Homepage）（P1，P0 完成后推进）

**来源**：Gitea #1

#### 6.1 子模块概览

| 子模块 | 说明 |
|---|---|
| 首页内容 | 轮播横幅、统计数字（4项）、合作流程步骤、优势卡片 |
| 客户案例 | CRUD、布局类型、置顶控制 |
| 工厂信息 | 基础信息、图片管理、Photo Gallery 滑块、视频配置 |

#### 6.2 数据表

**`homepage_banner`**（轮播横幅）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| image | varchar(500) | 横幅图片 URL |
| title | varchar(300) nullable | 标题文字 |
| subtitle | varchar(500) nullable | 副标题 |
| link | varchar(500) nullable | 点击链接 |
| sort | int default 0 | |
| status | tinyint default 1 | |

**`homepage_stats`**（统计数字，固定 4 条，按 id 或 sort 排序）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| label | varchar(200) | 名称（如「年生产经验」） |
| value | varchar(100) | 数值展示文本（如「20+」） |
| sort | int default 0 | |

**`homepage_process`**（合作流程步骤）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| step | int | 步骤序号 |
| title | varchar(200) | 步骤标题 |
| description | text | 步骤说明 |
| icon | varchar(200) nullable | 图标（URL 或 icon class） |
| sort | int default 0 | |

**`homepage_advantage`**（优势卡片）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| title | varchar(200) | 卡片标题 |
| description | text | 描述 |
| icon | varchar(200) nullable | 图标 |
| sort | int default 0 | |

**`client_case`**（客户案例）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| title | varchar(300) | 案例标题 |
| image | varchar(500) | 案例图片 |
| layout_type | varchar(20) | 布局：1x1/1x3/3x1 等 |
| is_top | tinyint default 0 | 是否置顶到首页展示 |
| sort | int default 0 | |
| status | tinyint default 1 | |
| created_at | int | |

**`factory_info`**（工厂基础信息，单行配置）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| name | varchar(200) | 工厂名称 |
| description | text | 工厂简介 |
| established_year | int | 成立年份 |
| area | varchar(100) | 占地面积 |
| employees | varchar(100) | 员工人数 |
| video_url | varchar(500) nullable | 宣传视频 URL |

**`factory_image`**（工厂图片 / Photo Gallery）

| 字段 | 类型 | 说明 |
|---|---|---|
| id | int PK AI | |
| url | varchar(500) | 图片 URL |
| caption | varchar(300) nullable | 图片说明 |
| is_gallery | tinyint default 1 | 1=Gallery 滑块展示 |
| sort | int default 0 | |

#### 6.3 首页内容编辑

- **轮播横幅**：列表管理（CRUD），支持图片上传（七牛）、标题/副标题/链接编辑、排序、启用禁用。
- **统计数字**：固定 4 条，直接编辑 label 和 value，无增删。
- **合作流程**：CRUD，支持步骤排序。
- **优势卡片**：CRUD，支持排序。

#### 6.4 客户案例管理

- 列表页：封面图缩略图、标题、布局类型、置顶标志、状态、排序、操作。
- 编辑页：标题（必填）、图片（七牛，必填）、布局类型（下拉：1x1/1x3/3x1/其他配置值）、置顶开关、状态开关、排序。
- **置顶同步**：is_top=1 的案例同时出现在首页「相册展示区」，前台读取时过滤置顶案例展示。
- 最多允许 N 条同时置顶（建议 6 条，可在 site_settings 配置）。

#### 6.5 工厂信息管理

- 基础信息：单条记录表单，编辑工厂名/简介/成立年份/面积/员工数。
- 视频配置：视频 URL 输入框（YouTube embed 或直链）。
- 图片管理：多图上传（七牛），支持排序，is_gallery 开关控制是否进入 Photo Gallery 滑块。

---

## 非功能需求

### 性能

- 前台产品列表/案例列表页接口响应时间 < 500ms（含数据库查询）；产品分类树使用缓存（Redis 或 PHP APCu），TTL 5 分钟。
- 后台列表页分页查询，不使用全表扫描，关键查询字段（status、category_id、created_at）需加索引。

### 兼容性

- 前台页面与 designer 原稿保持视觉一致，在 Chrome/Edge/Firefox/Safari 最新版本下正常渲染。
- 后台管理界面保持与现有 `/company` 后台风格一致（Bootstrap 或项目现用 UI 框架）。

### 安全

- 后台所有操作接口需经过 RBAC 鉴权，非授权用户返回 403。
- 表单输入使用 Yii2 模型验证规则（`rules()`），防止 XSS/SQL 注入（Yii2 默认 ActiveRecord 参数绑定）。
- 文件上传仅限图片类型（mime 白名单），七牛直传 token 需服务端签发并设置过期时间（≤1小时）。
- 重置密码操作需二次确认，生成密码仅单次展示，不存储明文。

### 可观测性

- 工单状态变更、重置密码操作写入 `app_access_log`（操作人 uid、动作、目标 ID、时间戳）。
- 前台工单提交失败（邮件通知失败）记录到 `app_err_logs`，不影响用户侧响应。

### 数据迁移

- 所有新表通过 Yii2 Migration 文件管理（`./yii migrate`），不手动改库。
- 员工表 `last_login_at` 字段通过 Migration 添加，已有记录默认为 NULL。
