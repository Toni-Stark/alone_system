# PRD — v3.4：官网前台接入 & 后台管理系统扩展

## 功能概述

v3.4 版本分两条主线推进：**前台接入**将 designer 目录下 9 个已完成的静态 HTML 页面正式接入 Yii2 `/company` 模块路由，将静态数据改由数据库驱动，图片资源保留原始文件；**后台扩展**在 `/company` 模块后台新增留言工单（Inquiry）、系统设置（Settings）、产品管理（Products）、首页管理（Homepage）四个功能模块，同时对员工管理（Staff）进行轻量扩展，并为所有新模块完成 RBAC 权限注册。

**交付顺序：** P0 优先（designer页面迁移 + 工单 + 系统设置 + 产品管理 + 员工扩展 + RBAC接入）→ P1（首页管理，P0 验收通过后启动）。

---

## 用户故事

| # | 角色 | 场景 | 期望结果 |
|---|------|------|---------|
| 1 | 前台访客 | 访问公司官网各页面 | 页面样式与 designer 原稿 100% 一致，内容由数据库实时驱动 |
| 2 | 后台管理员 | 收到客户询盘后处理工单 | 在工单列表筛选工单，进入详情添加备注并通过一键链接跟进，流转工单状态至成交/关闭 |
| 3 | 后台管理员 | 更新公司联系方式和页脚信息 | 在系统设置保存后，前台页面即时生效，无需走发布流程 |
| 4 | 后台管理员 | 维护产品目录 | 在三级分类树下新增/编辑产品，上传封面图和相册图（本地存储），设置置顶和上下架，前台产品页自动更新 |
| 5 | 超级管理员 | 管理员工账号 | 查看员工最后登录时间，为忘记密码的员工一键重置并通知新密码 |
| 6 | 受限员工 | 访问无权限的后台页面 | 跳转系统禁止页面，明确提示权限不足 |
| 7 | 超级管理员 | 分配新模块权限给岗位 | 在岗位授权页面（home/rbac/auth）看到所有新模块的细粒度权限并勾选 |
| 8 | 后台管理员 | 更新首页展示内容（P1） | 在首页管理后台维护轮播图、数字统计、案例图，前台首页实时更新 |

---

## 功能详细说明

### F1 — Designer 页面迁移（P0）

**来源：** Gitea #1

将 `F:\反编译\国外网站\designer` 下 9 个已设计完成的静态 HTML 页面接入 Yii2 `/company` 模块路由，视觉 100% 还原 designer 原稿，内容改为数据库驱动。

#### 路由映射

| 静态 HTML | Yii2 路由 | 说明 |
|-----------|-----------|------|
| index.html | `/company/default/index` | 网站首页 |
| products.html | `/company/default/products` | 产品列表页 |
| product-detail.html | `/company/default/product-detail?id=<id>` | 产品详情页 |
| factory.html | `/company/default/factory` | 工厂介绍页 |
| cases.html | `/company/default/cases` | 客户案例页 |
| kitchen-cabinet.html | `/company/default/kitchen-cabinet` | 橱柜分类落地页 |
| furniture-bedroom.html | `/company/default/furniture-bedroom` | 卧室家具落地页 |
| furniture-dining.html | `/company/default/furniture-dining` | 餐厅家具落地页 |
| furniture-living.html | `/company/default/furniture-living` | 客厅家具落地页 |

#### 资源处理

- 图片资源使用 designer 目录原始文件，通过 `web/assets/designer/` 符号链接或直接复制至 web 目录提供访问。
- CSS/JS 保持 designer 原始引用路径，Yii2 layout 以 `<link>`/`<script>` 方式直接引入。
- HTML 文件转为 Yii2 视图 `.php`，保留全部 HTML 结构（class/id/层级），仅替换动态数据区域为 PHP 模板变量。

#### 数据驱动规则

- 产品列表/详情、分类页产品数据从数据库读取（F4 产品管理模块表）。
- 客户案例数据从数据库读取（F7 首页管理模块表，P0 阶段可用种子数据）。
- 首页轮播横幅、统计数字、工厂信息（F7 定义，P0 阶段可用种子数据填充静态结构）。
- 联系方式、社交媒体链接、页脚内容从 `site_settings` 表读取（F3 系统设置）。
- 前台联系/询盘表单提交目标指向 `POST /company/inquiry/create`（F2 工单模块实现）。

#### 边界条件

- 首次上线通过 Seed 脚本将 designer 静态内容写入数据库，确保前台渲染不报空。
- `<title>` 和 `<meta description>` 从 `site_settings` 读取，读取失败时使用硬编码兜底值。
- 访问不存在的产品 ID 时返回 Yii2 标准 404。

---

### F2 — 留言工单管理 Inquiry（P0）

**来源：** Gitea #1

在 `/company` 后台新增工单管理模块，覆盖询盘从接收到成交/关闭的全生命周期。

#### 数据表 `inquiry`

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | 自增主键 |
| name | VARCHAR(100) NOT NULL | 联系人姓名 |
| email | VARCHAR(200) NOT NULL | 客户邮箱 |
| whatsapp | VARCHAR(50) NULL | WhatsApp 号码 |
| country | VARCHAR(100) NULL | 国家/地区 |
| message | TEXT NOT NULL | 询盘内容 |
| product_id | INT NULL | 关联产品（可为空） |
| status | TINYINT DEFAULT 0 | 0=待处理 1=跟进中 2=已成交 3=已关闭 |
| notes | TEXT NULL | 跟进备注（后台追加，带时间戳） |
| created_at | INT | Unix 时间戳 |
| updated_at | INT | Unix 时间戳 |

#### 工单列表页（`/company/inquiry/index`）

- 分页：默认 20 条/页。
- 搜索：按联系人姓名、邮箱、WhatsApp 关键词模糊搜索。
- 状态筛选：下拉（全部 / 待处理 / 跟进中 / 已成交 / 已关闭）。
- 时间筛选：创建时间范围（日期区间选择器）。
- 列表字段：ID、姓名、邮箱、WhatsApp、国家、状态标签、创建时间、操作（查看）。
- 后台菜单：**无二级子菜单**，侧边栏「留言工单」直接跳转工单列表。

#### 工单详情页（`/company/inquiry/view?id=`）

- 展示全部询盘信息（姓名/邮箱/WhatsApp/国家/内容/关联产品/创建时间）。
- 跟进备注：文本域输入，保存时将新内容附带时间戳追加到 `notes` 字段末尾（不覆盖历史记录）。
- 一键邮件：生成 `mailto:<email>` 链接，新标签打开本机邮件客户端。
- 一键 WhatsApp：生成 `https://wa.me/<号码>` 链接，新标签打开。
- 状态流转按钮（根据当前状态动态显示）：
  - 待处理 → 「开始跟进」（status=1）
  - 跟进中 → 「标记成交」（status=2）；「关闭工单」（status=3）
  - 已成交 / 已关闭：终态，不显示流转按钮

#### 前台询盘提交接口（`POST /company/inquiry/create`）

- 无需登录鉴权（前台公开接口）。
- 校验：name / email / message 必填，email 格式校验。
- 写入 `inquiry` 表 status=0（待处理）。
- 写入成功后异步向 `site_settings.notify_emails` 所配地址发送邮件通知；发送失败记录 error log，不影响前台用户响应。

#### 状态机规则

- 仅允许正向流转：0→1、1→2、1→3；不支持回退。
- 状态变更同时更新 `updated_at`。

---

### F3 — 系统设置管理 Settings（P0）

**来源：** Gitea #1

在 `/company` 后台新增系统设置模块，以 key-value 结构统一管理全站配置，影响前台所有页面展示。

#### 数据表 `site_settings`

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | 自增主键 |
| `key` | VARCHAR(100) UNIQUE NOT NULL | 配置项键名 |
| value | TEXT NULL | 配置值（支持 JSON 字符串） |
| `group` | VARCHAR(50) NOT NULL | 分组：contact / footer / notification |
| updated_at | INT | 最后更新时间 |

#### 联系方式（group=contact）

| key | 说明 |
|-----|------|
| whatsapp | WhatsApp 号码 |
| email | 公司邮箱 |
| social_facebook | Facebook 主页 URL |
| social_instagram | Instagram 主页 URL |
| social_youtube | YouTube 频道 URL |
| social_linkedin | LinkedIn 主页 URL |

#### 页脚配置（group=footer）

| key | 说明 |
|-----|------|
| brand_description | 品牌简介文字 |
| footer_links | JSON 数组 `[{"label":"...","url":"..."}]`，最多 10 条 |
| copyright | 版权声明文字 |

#### 通知设置（group=notification）

| key | 说明 |
|-----|------|
| notify_emails | 逗号分隔的通知邮箱列表（多个） |
| email_subject_template | 邮件主题模板，支持 `{name}` 等占位符 |
| email_body_template | 邮件正文模板（HTML），支持占位符 |

#### 后台交互

- 三个 Tab 子页（联系方式 / 页脚配置 / 通知设置），各独立表单，点击「保存」后批量 upsert 对应 group 的所有 key。
- 全局提供 `SiteSettings::get($key, $default = null)` 静态方法，其他模块和前台视图通过此方法读取配置，不直接查库。
- 修改保存后主动清除 PHP 运行时配置缓存，确保下次请求即时生效。

#### 边界条件

- `footer_links` 超过 10 条时，保存前校验并返回错误提示，不写库。
- 配置缺失时 `SiteSettings::get()` 返回 `$default`，前台有兜底文案，不报错。

---

### F4 — 产品管理 Products（P0）

**来源：** Gitea #1

在 `/company` 后台新增产品管理模块，支持三级分类树管理和完整的产品 CRUD。

> **图片存储：** 统一使用**本地文件系统**，上传至 `web/uploads/` 目录，**不使用七牛云**。

#### 数据表

**`product_category`**

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| parent_id | INT DEFAULT 0 | 0=一级分类 |
| level | TINYINT | 1 / 2 / 3 |
| name | VARCHAR(200) NOT NULL | 分类名称 |
| image | VARCHAR(500) NULL | 封面图路径（二三级必填，存 web/uploads 相对路径） |
| panel_columns | TINYINT DEFAULT 3 | 面板列数（1~4，二三级生效） |
| full_width | TINYINT DEFAULT 0 | 是否全宽显示（0/1） |
| sort | INT DEFAULT 0 | 排序权重，越大越靠前 |
| status | TINYINT DEFAULT 1 | 1=启用 0=禁用 |

**`product`**

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| category_id | INT NOT NULL | 所属叶子分类 ID（必须为三级分类） |
| name | VARCHAR(500) NOT NULL | 产品名称 |
| cover_image | VARCHAR(500) NOT NULL | 封面图路径（web/uploads 相对路径） |
| spec_tags | VARCHAR(1000) NULL | 规格标签，逗号分隔 |
| description | MEDIUMTEXT NULL | 富文本描述（HTML） |
| layout_flag | VARCHAR(50) NULL | 布局标记（前台展示控制） |
| is_top | TINYINT DEFAULT 0 | 1=置顶 |
| status | TINYINT DEFAULT 1 | 1=上架 0=下架 |
| sort | INT DEFAULT 0 | 排序权重 |
| created_at | INT | Unix 时间戳 |
| updated_at | INT | Unix 时间戳 |

**`product_image`**（产品相册）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| product_id | INT NOT NULL | 关联产品 |
| url | VARCHAR(500) NOT NULL | 图片路径（web/uploads 相对路径） |
| sort | INT DEFAULT 0 | 相册排序 |

#### 分类树管理（`/company/product-category/index`）

- 树形列表展示三级分类，支持折叠/展开。
- 一级分类：仅填写名称，无图片/列数字段。
- 二、三级分类：必填图片（本地上传）、面板列数（1~4）、是否全宽。
- 支持输入 sort 值手动排序；支持禁用（前台不展示，已挂产品数据保留）。
- **删除约束：** 有子分类或有产品挂载时禁止删除，返回提示「请先移走子分类/产品」。

#### 产品列表（`/company/product/index`）

- 分页（20 条/页）。
- 列：封面缩略图、名称、所属分类（全路径）、置顶标志、状态、排序值、创建时间、操作（编辑/删除）。
- 筛选：按分类（任意层级，含子分类递归）、状态（上架/下架）、关键词（产品名称模糊）。
- 批量操作：批量上架 / 批量下架 / 批量删除。

#### 产品新建/编辑（`/company/product/create` & `/company/product/update?id=`）

- **基本信息：** 名称（必填）、所属分类（三级联动，只能选叶子节点，必填）、规格标签（tag 输入框，多值）、布局标记（文本，可选）、置顶开关、上下架状态、排序值。
- **主图：** 单图本地上传，存至 `web/uploads/products/covers/`，展示预览缩略图，必填。
- **相册：** 多图本地上传，最多 20 张，支持拖拽排序，可删除单张，存至 `web/uploads/products/gallery/`。
- **描述：** 富文本编辑器（TinyMCE 或 Summernote，支持图片插入，图片同样走本地上传接口）。
- **保存校验：** category_id 必须为叶子节点（无子分类的节点），name 和 cover_image 非空。

#### 图片上传接口（`POST /company/upload/image`）

- 需登录鉴权（后台 action）。
- 校验 MIME 类型为图片（image/jpeg / image/png / image/webp / image/gif），拒绝其他类型。
- 文件名随机化（`uniqid` + 原扩展名），不保留原始文件名。
- 单次上传限制 5MB，相册多图单次提交不超过 10 张。
- 返回格式：`{"url": "/uploads/products/covers/xxxxx.jpg"}`。

#### 边界条件

- 产品只能挂最末级（无子分类的节点）分类，前端联动控制不可选非叶子节点，服务端再次校验。
- 删除产品时级联删除 `product_image` 关联记录，本地图片文件由运维定期清理（不在代码内强制删除文件，避免误操作）。
- `is_top=1` 产品在前台列表最前展示（top 内部按 sort 排序），普通产品在 top 后按 sort 排序。

---

### F5 — 员工管理扩展 Staff（P0）

**来源：** Gitea #1

在现有员工管理基础上扩展两项功能，不改动现有权限/部门/岗位结构。

#### 数据库变更

```sql
ALTER TABLE staff ADD COLUMN last_login_at INT NULL COMMENT '最后登录时间 Unix 时间戳';
```

Migration 文件新增对应 ALTER 语句；员工登录成功时（在 `StaffAuthService` 认证通过后）更新 `last_login_at` 为当前时间戳；已有记录默认 NULL，列表显示「从未登录」。

#### 员工列表扩展

- 新增「最后登录时间」列，格式 `Y-m-d H:i`；若为 NULL 显示「从未登录」。
- 其余字段、排序、权限结构保持不变。

#### 重置密码功能（`/home/rbac/staff/reset-password?id=`）

- 员工列表操作列新增「重置密码」按钮（需对应 RBAC 权限，默认仅超级管理员岗位分配）。
- 点击后弹出确认对话框；确认后：
  1. 后端随机生成 8 位密码（含字母+数字）。
  2. 以现有密码加密方式存储至 `staff` 表。
  3. 弹窗一次性展示新密码给管理员（不发邮件，不存明文）。
- 操作写入 `app_access_log`（操作人 uid、动作=reset_password、目标员工 id、时间戳）。

#### 边界条件

- 管理员不能重置自己的密码：前端隐藏按钮，后端再次校验拒绝。
- 重置后员工下次登录使用新密码，无需其他额外操作。

---

### F6 — 新模块 RBAC 权限接入（P0）

**来源：** Gitea #1

所有新模块的增删改查 Action 须在 `action` 表中注册对应权限路由，通过现有岗位授权页面（`home/rbac/auth`）分配给员工岗位，未授权员工访问相关页面时跳转禁止页面。

#### 权限注册清单（P0 范围）

| 模块 | Action URL | 权限说明 |
|------|-----------|---------|
| 留言工单 | `/company/inquiry/index` | 工单列表 |
| 留言工单 | `/company/inquiry/view` | 工单详情 |
| 留言工单 | `/company/inquiry/update-status` | 状态变更 |
| 留言工单 | `/company/inquiry/delete` | 删除工单 |
| 系统设置 | `/company/settings/contact` | 联系方式编辑 |
| 系统设置 | `/company/settings/footer` | 页脚配置编辑 |
| 系统设置 | `/company/settings/notification` | 通知设置编辑 |
| 产品分类 | `/company/product-category/index` | 分类列表 |
| 产品分类 | `/company/product-category/create` | 新增分类 |
| 产品分类 | `/company/product-category/update` | 编辑分类 |
| 产品分类 | `/company/product-category/delete` | 删除分类 |
| 产品管理 | `/company/product/index` | 产品列表 |
| 产品管理 | `/company/product/create` | 新增产品 |
| 产品管理 | `/company/product/update` | 编辑产品 |
| 产品管理 | `/company/product/delete` | 删除产品 |
| 产品管理 | `/company/product/batch` | 批量操作 |
| 产品管理 | `/company/upload/image` | 图片上传 |
| 员工管理 | `/home/rbac/staff/reset-password` | 重置员工密码 |

#### 权限注册清单（P1 范围，配合首页管理模块）

| 模块 | Action URL | 权限说明 |
|------|-----------|---------|
| 首页管理 | `/company/homepage/banner` | 轮播横幅编辑 |
| 首页管理 | `/company/homepage/stats` | 统计数字编辑 |
| 首页管理 | `/company/homepage/process` | 流程步骤编辑 |
| 首页管理 | `/company/homepage/advantage` | 优势卡片编辑 |
| 首页管理 | `/company/homepage/factory` | 工厂信息编辑 |
| 客户案例 | `/company/case/index` | 案例列表 |
| 客户案例 | `/company/case/create` | 新增案例 |
| 客户案例 | `/company/case/update` | 编辑案例 |
| 客户案例 | `/company/case/delete` | 删除案例 |

#### 实现要求

- 所有新模块控制器继承 `StaffBaseController`（`common/components/StaffBaseController.php`）。
- 通过 `shouldCheckActionPermission()` 返回需鉴权的 action 方法名数组。
- 未授权时跳转 `/company/default/forbidden`（若不存在则新建禁止页面视图）。
- 通过 Seed/Migration 批量将上述路由写入 `action` 表，`level1_name` 为模块名，`level2_name` 为操作类型。

---

### F7 — 首页管理 Homepage（P1，P0 完成后推进）

**来源：** Gitea #1

在 `/company` 后台新增首页内容管理模块，前台首页所有动态区域改为数据库驱动。

#### 子模块

| 子模块 | 管理内容 |
|--------|---------|
| 首页内容 | 轮播横幅、统计数字（固定4项）、合作流程步骤、优势卡片 |
| 客户案例 | CRUD、布局类型、置顶控制（同步到首页相册区） |
| 工厂信息 | 基础信息、图片管理、Photo Gallery 滑块、视频配置 |

#### 数据表

**`homepage_banner`**

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| image | VARCHAR(500) NOT NULL | 横幅图片路径 |
| title | VARCHAR(300) NULL | 标题文字 |
| subtitle | VARCHAR(500) NULL | 副标题 |
| link | VARCHAR(500) NULL | 点击跳转链接 |
| sort | INT DEFAULT 0 | |
| status | TINYINT DEFAULT 1 | |

**`homepage_stats`**（固定 4 条）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| label | VARCHAR(200) | 名称（如「年生产经验」） |
| value | VARCHAR(100) | 展示值（如「20+」） |
| sort | INT DEFAULT 0 | |

**`homepage_process`**（合作流程步骤）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| step | INT | 步骤序号 |
| title | VARCHAR(200) | 步骤标题 |
| description | TEXT | 步骤说明 |
| icon | VARCHAR(200) NULL | 图标 URL 或 class |
| sort | INT DEFAULT 0 | |

**`homepage_advantage`**（优势卡片）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| title | VARCHAR(200) | 卡片标题 |
| description | TEXT | 描述 |
| icon | VARCHAR(200) NULL | 图标 |
| sort | INT DEFAULT 0 | |

**`client_case`**（客户案例）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| title | VARCHAR(300) NOT NULL | 案例标题 |
| image | VARCHAR(500) NOT NULL | 案例图片路径 |
| layout_type | VARCHAR(20) DEFAULT '1x1' | 布局：1x1 / 1x3 / 3x1 |
| is_top | TINYINT DEFAULT 0 | 置顶到首页相册区 |
| sort | INT DEFAULT 0 | |
| status | TINYINT DEFAULT 1 | |
| created_at | INT | |

**`factory_info`**（工厂基础信息，单条记录）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| name | VARCHAR(200) | 工厂名称 |
| description | TEXT | 工厂简介 |
| established_year | INT | 成立年份 |
| area | VARCHAR(100) | 占地面积 |
| employees | VARCHAR(100) | 员工数量 |
| video_url | VARCHAR(500) NULL | 宣传视频 URL |

**`factory_image`**（工厂图片/Photo Gallery）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INT PK AUTO_INCREMENT | |
| url | VARCHAR(500) NOT NULL | 图片路径 |
| caption | VARCHAR(300) NULL | 图片说明 |
| is_gallery | TINYINT DEFAULT 1 | 1=展示于 Photo Gallery 滑块 |
| sort | INT DEFAULT 0 | |

#### 功能说明

- **首页内容**：轮播横幅 CRUD（图片/标题/副标题/链接/排序/启用）；统计数字固定 4 条行内编辑；合作流程和优势卡片 CRUD + 排序。
- **客户案例**：列表（缩略图/标题/布局/置顶/状态/排序）；编辑（标题必填、图片必填、布局类型下拉、置顶开关、状态、排序）；`is_top=1` 案例同步展示在前台首页相册区，最多同时置顶 6 条（超出禁止保存）。
- **工厂信息**：基础信息单条表单；视频 URL 输入；多图上传（支持排序，`is_gallery` 开关控制是否进入 Photo Gallery 滑块）。

#### 边界条件

- P1 优先级，P0 全部交付并测试通过后方可开始。
- P0 阶段前台首页对应动态区域可用种子数据渲染，P1 后台上线后切换为数据库驱动。

---

## 非功能需求

| 类别 | 要求 |
|------|------|
| **性能** | 后台列表页响应 < 1s；前台页面首屏 < 2s；关键查询字段（status、category_id、created_at、is_top）加索引 |
| **分页** | 后台所有列表默认 20 条/页，最大不超过 100 条/页 |
| **图片存储** | 产品管理及首页管理图片统一使用**本地文件系统**（`web/uploads/` 目录），**不使用七牛云** |
| **安全** | 后台所有接口校验登录态；写操作校验 CSRF Token；图片上传校验 MIME 类型；富文本用 HtmlPurifier 过滤 XSS |
| **频率限制** | 前台询盘提交接口：同一 IP 60 秒内不超过 5 次，超出返回 429 |
| **RBAC** | 新模块所有后台 action 须在 `action` 表注册，未授权员工跳转禁止页面 |
| **兼容性** | 前台支持 Chrome 90+ / Edge 90+ / Firefox 90+ / Safari 14+；移动端响应式沿用 designer 原稿断点 |
| **可观测性** | 工单状态变更、重置密码等写操作记录到 `app_access_log`；前台询盘邮件通知失败记录到 `app_err_logs` |
| **数据迁移** | 所有新表通过 Yii2 Migration 文件管理（每个功能模块对应独立迁移文件，`./yii migrate`）；首次上线用 Seed 脚本写入静态初始数据 |
| **配置缓存** | `SiteSettings::get()` 可用 PHP 运行时缓存，写入后主动清除，确保即时生效 |
