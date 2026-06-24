# v3.4 技术设计文档

## 1. 整体方案概述

在现有 Yii2 `/company` 模块基础上，通过以下四条并行路径完成本版本交付：
**静态页迁移**将 designer 目录中的 9 个 HTML 文件转为 Yii2 视图，复用原有 CSS/JS 资源，仅替换动态数据区域为 PHP 模板变量，内容来源来自新建的产品/设置/案例等数据库表；
**后台新模块**（Inquiry、Settings、Products、Homepage）每个模块独立一个控制器，全部继承现有 `StaffBaseController`，统一走已有 RBAC 权限校验流程；
**员工扩展**通过 ALTER 迁移在现有 `staff` 表追加 `last_login_at` 字段，并在 `StaffAuthService` 认证成功后写入时间戳，重置密码功能作为新的 Action 挂在已有 `StaffController` 下；
**RBAC 注册**通过 Seed 迁移文件批量将所有新 Action 路由插入 `action` 表，无需改动现有权限框架即可在岗位授权页面显示新细粒度权限。
选型理由：零引入外部依赖、与现有代码风格一致、RBAC 框架无需改动。

---

## 2. 涉及模块与改动范围

### 新建文件

#### company 模块 — 控制器

| 文件路径 | 说明 |
|----------|------|
| `modules/company/controllers/InquiryController.php` | 工单列表、详情、状态变更、删除；`create` 为公开接口 |
| `modules/company/controllers/SettingsController.php` | 联系方式/页脚/通知设置三个 Tab |
| `modules/company/controllers/ProductCategoryController.php` | 分类树 CRUD |
| `modules/company/controllers/ProductController.php` | 产品列表、创建、编辑、删除、批量操作 |
| `modules/company/controllers/UploadController.php` | 图片上传接口（后台鉴权） |
| `modules/company/controllers/HomepageController.php` | P1：首页内容管理（Banner/Stats/Process/Advantage/Factory） |
| `modules/company/controllers/CaseController.php` | P1：客户案例 CRUD |

#### company 模块 — 视图（`modules/company/views/`）

| 目录/文件 | 说明 |
|-----------|------|
| `default/index.php` | 改写为前台首页视图（原有文件，改动） |
| `default/products.php` | 新建，产品列表前台页 |
| `default/product-detail.php` | 新建，产品详情前台页 |
| `default/factory.php` | 新建，工厂介绍前台页 |
| `default/cases.php` | 新建，客户案例前台页 |
| `default/kitchen-cabinet.php` | 新建，橱柜分类落地页 |
| `default/furniture-bedroom.php` | 新建，卧室家具落地页 |
| `default/furniture-dining.php` | 新建，餐厅家具落地页 |
| `default/furniture-living.php` | 新建，客厅家具落地页 |
| `default/forbidden.php` | 新建，权限不足提示页 |
| `inquiry/index.php` | 工单列表 |
| `inquiry/view.php` | 工单详情 |
| `settings/contact.php` | 联系方式 Tab |
| `settings/footer.php` | 页脚配置 Tab |
| `settings/notification.php` | 通知设置 Tab |
| `product-category/index.php` | 分类树列表 |
| `product-category/_form.php` | 分类创建/编辑表单 |
| `product/index.php` | 产品列表（含筛选/批量操作） |
| `product/create.php` | 产品新建 |
| `product/update.php` | 产品编辑 |
| `homepage/` | P1：Banner/Stats/Process/Advantage/Factory 视图 |
| `case/` | P1：案例列表/编辑视图 |

#### company 模块 — 模型（`modules/company/models/` 或 `common/models/company/`）

> 所有 AR 模型放在 `modules/company/models/` 命名空间下，不污染 `common/models`。

| 文件 | 说明 |
|------|------|
| `Inquiry.php` | 工单 ActiveRecord |
| `SiteSettings.php` | 系统设置 ActiveRecord + 静态 `get()` 方法 |
| `ProductCategory.php` | 分类 ActiveRecord |
| `Product.php` | 产品 ActiveRecord |
| `ProductImage.php` | 产品相册 ActiveRecord |
| `HomepageBanner.php` | P1 |
| `HomepageStats.php` | P1 |
| `HomepageProcess.php` | P1 |
| `HomepageAdvantage.php` | P1 |
| `ClientCase.php` | P1 |
| `FactoryInfo.php` | P1 |
| `FactoryImage.php` | P1 |

#### 公共组件

| 文件 | 说明 |
|------|------|
| `common/components/SiteSettings.php` | 全局静态读取方法，包含运行时缓存 |

#### 迁移文件（`migrations/`）

| 文件 | 内容 |
|------|------|
| `m260624_001000_create_company_inquiry_table.php` | `inquiry` 表 + 索引 |
| `m260624_001100_create_site_settings_table.php` | `site_settings` 表 + 索引 |
| `m260624_001200_create_product_tables.php` | `product_category`、`product`、`product_image` 三张表 + 索引 |
| `m260624_001300_alter_staff_add_last_login.php` | `ALTER TABLE staff ADD COLUMN last_login_at INT NULL` |
| `m260624_001400_seed_company_rbac_actions.php` | P0 范围所有 Action 路由 INSERT |
| `m260624_001500_seed_site_settings_defaults.php` | `site_settings` 默认 key 初始化 |
| `m260624_001600_create_homepage_tables.php` | P1：6 张首页管理表 |
| `m260624_001700_seed_homepage_rbac_actions.php` | P1：首页/案例 Action 路由 INSERT |

#### Web 资源

| 路径 | 说明 |
|------|------|
| `web/uploads/products/covers/` | 产品封面图存储目录（新建，写入 .gitkeep） |
| `web/uploads/products/gallery/` | 产品相册图存储目录 |
| `web/uploads/homepage/` | P1：首页图片存储目录 |
| `web/assets/designer/` | 指向 `F:/反编译/国外网站/designer/assets/` 的符号链接或复制目录 |

### 修改文件

| 文件 | 改动方向 |
|------|---------|
| `modules/company/controllers/DefaultController.php` | 新增前台 9 个页面的 action 方法（`actionProducts`、`actionProductDetail`、`actionFactory`、`actionCases`、`actionKitchenCabinet`、`actionFurnitureBedroom`、`actionFurnitureDining`、`actionFurnitureLiving`）；`shouldCheckActionPermission` 扩大免检 action 白名单（前台页面均公开） |
| `modules/company/views/default/index.php` | 改写为 designer index.html 对应的 Yii2 视图，动态区域替换为 PHP 变量 |
| `common/models/rbac/Staff.php` | 添加 `$last_login_at` 属性注释 |
| `common/services/auth/StaffAuthService.php`（假设）或对应登录 Service | 登录成功后更新 `last_login_at = time()` |
| `modules/home/controllers/rbac/StaffController.php` | 新增 `actionResetPassword` 方法 |

---

## 3. 数据设计

### 3.1 新增表 DDL

#### `inquiry`

```sql
CREATE TABLE `inquiry` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(200) NOT NULL,
  `whatsapp`   VARCHAR(50)  DEFAULT NULL,
  `country`    VARCHAR(100) DEFAULT NULL,
  `message`    TEXT         NOT NULL,
  `product_id` INT          DEFAULT NULL,
  `status`     TINYINT      NOT NULL DEFAULT 0 COMMENT '0=待处理 1=跟进中 2=已成交 3=已关闭',
  `notes`      TEXT         DEFAULT NULL,
  `created_at` INT          NOT NULL,
  `updated_at` INT          NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status`     (`status`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `site_settings`

```sql
CREATE TABLE `site_settings` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `key`        VARCHAR(100) NOT NULL,
  `value`      TEXT         DEFAULT NULL,
  `group`      VARCHAR(50)  NOT NULL COMMENT 'contact / footer / notification',
  `updated_at` INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`key`),
  KEY `idx_group` (`group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `product_category`

```sql
CREATE TABLE `product_category` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `parent_id`     INT          NOT NULL DEFAULT 0,
  `level`         TINYINT      NOT NULL COMMENT '1/2/3',
  `name`          VARCHAR(200) NOT NULL,
  `image`         VARCHAR(500) DEFAULT NULL,
  `panel_columns` TINYINT      NOT NULL DEFAULT 3 COMMENT '1~4',
  `full_width`    TINYINT      NOT NULL DEFAULT 0,
  `sort`          INT          NOT NULL DEFAULT 0,
  `status`        TINYINT      NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_parent_id` (`parent_id`),
  KEY `idx_sort`      (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `product`

```sql
CREATE TABLE `product` (
  `id`          INT           NOT NULL AUTO_INCREMENT,
  `category_id` INT           NOT NULL,
  `name`        VARCHAR(500)  NOT NULL,
  `cover_image` VARCHAR(500)  NOT NULL,
  `spec_tags`   VARCHAR(1000) DEFAULT NULL,
  `description` MEDIUMTEXT    DEFAULT NULL,
  `layout_flag` VARCHAR(50)   DEFAULT NULL,
  `is_top`      TINYINT       NOT NULL DEFAULT 0,
  `status`      TINYINT       NOT NULL DEFAULT 1,
  `sort`        INT           NOT NULL DEFAULT 0,
  `created_at`  INT           NOT NULL,
  `updated_at`  INT           NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_status`      (`status`),
  KEY `idx_is_top`      (`is_top`),
  KEY `idx_sort`        (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `product_image`

```sql
CREATE TABLE `product_image` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `product_id` INT          NOT NULL,
  `url`        VARCHAR(500) NOT NULL,
  `sort`       INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### P1 表（首页管理）

```sql
CREATE TABLE `homepage_banner` (
  `id`       INT          NOT NULL AUTO_INCREMENT,
  `image`    VARCHAR(500) NOT NULL,
  `title`    VARCHAR(300) DEFAULT NULL,
  `subtitle` VARCHAR(500) DEFAULT NULL,
  `link`     VARCHAR(500) DEFAULT NULL,
  `sort`     INT          NOT NULL DEFAULT 0,
  `status`   TINYINT      NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `homepage_stats` (
  `id`    INT          NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(200) NOT NULL,
  `value` VARCHAR(100) NOT NULL,
  `sort`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `homepage_process` (
  `id`          INT          NOT NULL AUTO_INCREMENT,
  `step`        INT          NOT NULL,
  `title`       VARCHAR(200) NOT NULL,
  `description` TEXT,
  `icon`        VARCHAR(200) DEFAULT NULL,
  `sort`        INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `homepage_advantage` (
  `id`          INT          NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(200) NOT NULL,
  `description` TEXT,
  `icon`        VARCHAR(200) DEFAULT NULL,
  `sort`        INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `client_case` (
  `id`          INT          NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(300) NOT NULL,
  `image`       VARCHAR(500) NOT NULL,
  `layout_type` VARCHAR(20)  NOT NULL DEFAULT '1x1',
  `is_top`      TINYINT      NOT NULL DEFAULT 0,
  `sort`        INT          NOT NULL DEFAULT 0,
  `status`      TINYINT      NOT NULL DEFAULT 1,
  `created_at`  INT          NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_is_top`  (`is_top`),
  KEY `idx_status`  (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `factory_info` (
  `id`               INT          NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(200) NOT NULL DEFAULT '',
  `description`      TEXT,
  `established_year` INT          DEFAULT NULL,
  `area`             VARCHAR(100) DEFAULT NULL,
  `employees`        VARCHAR(100) DEFAULT NULL,
  `video_url`        VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `factory_image` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `url`        VARCHAR(500) NOT NULL,
  `caption`    VARCHAR(300) DEFAULT NULL,
  `is_gallery` TINYINT      NOT NULL DEFAULT 1,
  `sort`       INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3.2 修改表

```sql
ALTER TABLE `staff`
  ADD COLUMN `last_login_at` INT NULL DEFAULT NULL COMMENT '最后登录时间 Unix 时间戳'
  AFTER `superior_id_str`;
```

### 3.3 索引策略

- `inquiry`：`status`、`created_at` 支持列表筛选/排序。
- `product`：`category_id`、`status`、`is_top`、`sort` 支持前台列表按分类+状态+排序查询。
- `site_settings`：`key` UNIQUE 保证 upsert 正确性，`group` 支持按组批量读取。
- `client_case`：`is_top` + `status` 支持首页置顶案例查询。

### 3.4 迁移方案

- 每个功能模块对应独立迁移文件，按 `m[YYMMDD]_[4位序号]_[描述]` 命名，序号从 `001000` 起以便与已有迁移不冲突。
- `safeUp()` / `safeDown()` 均实现，`safeDown` 仅 DROP 表，不回退 ALTER（ALTER 回退用单独迁移文件）。
- P0 阶段上线后执行一次 Seed 脚本，将 designer 静态内容写入 `product`/`client_case`/`factory_info` 等表，确保前台渲染不为空。

---

## 4. 接口设计

### 4.1 前台公开接口

#### `POST /company/inquiry/create` — 提交询盘

**鉴权：** 无需登录（前台公开）

**频率限制：** 同一 IP 60 秒内不超过 5 次，超出返回 HTTP 429

**请求：** `application/x-www-form-urlencoded` 或 `application/json`

```json
{
  "name":       "John",
  "email":      "john@example.com",
  "whatsapp":   "+8613800000000",
  "country":    "USA",
  "message":    "I want to order 100 cabinets.",
  "product_id": 12
}
```

**校验规则：**
- `name`：必填，最长 100
- `email`：必填，格式校验
- `message`：必填
- `product_id`：可选，若填写则校验产品存在

**成功响应（200）：**
```json
{ "success": true, "message": "Your inquiry has been submitted." }
```

**失败响应（422）：**
```json
{ "success": false, "errors": { "email": ["Invalid email format."] } }
```

**429 响应：**
```json
{ "success": false, "message": "Too many requests, please try again later." }
```

**副作用：** 写入 `inquiry` 表（status=0），异步向 `site_settings.notify_emails` 发送邮件通知（失败写 `app_err_logs`，不影响响应）。

---

### 4.2 后台图片上传接口

#### `POST /company/upload/image` — 图片上传

**鉴权：** 必须登录（`StaffBaseController` beforeAction）

**请求：** `multipart/form-data`

| 参数 | 说明 |
|------|------|
| `file` | 图片文件，MIME 仅接受 `image/jpeg / image/png / image/webp / image/gif` |
| `type` | 上传类型：`product_cover` / `product_gallery` / `homepage`（控制存储子目录） |

**限制：** 单文件 ≤ 5MB；多图一次提交 ≤ 10 张

**成功响应（200）：**
```json
{ "success": true, "url": "/uploads/products/covers/abc123.jpg" }
```

**失败响应（400）：**
```json
{ "success": false, "message": "只允许上传图片文件（jpeg/png/webp/gif）" }
```

---

### 4.3 后台 AJAX 接口

#### `POST /company/inquiry/update-status` — 工单状态流转

**鉴权：** 登录 + RBAC

**请求 JSON：**
```json
{ "id": 5, "status": 1 }
```

**约束：** 仅允许正向流转 0→1、1→2、1→3；否则返回 400。

**成功响应（200）：**
```json
{ "success": true }
```

#### `POST /company/product/batch` — 批量操作

**请求 JSON：**
```json
{ "ids": [1, 2, 3], "action": "on_shelf" }
```

`action` 枚举：`on_shelf`（上架）、`off_shelf`（下架）、`delete`

**成功响应（200）：**
```json
{ "success": true, "affected": 3 }
```

---

### 4.4 后台页面接口（GET，返回 HTML）

以下接口均为标准 Yii2 Controller Action，返回 HTML 页面，仅列出路径和鉴权要求：

| 方法 | 路径 | 鉴权 |
|------|------|------|
| GET | `/company/inquiry/index` | 登录 + RBAC |
| GET | `/company/inquiry/view?id=` | 登录 + RBAC |
| GET | `/company/settings/contact` | 登录 + RBAC |
| POST | `/company/settings/contact` | 登录 + RBAC + CSRF |
| GET | `/company/settings/footer` | 登录 + RBAC |
| POST | `/company/settings/footer` | 登录 + RBAC + CSRF |
| GET | `/company/settings/notification` | 登录 + RBAC |
| POST | `/company/settings/notification` | 登录 + RBAC + CSRF |
| GET | `/company/product-category/index` | 登录 + RBAC |
| POST | `/company/product-category/create` | 登录 + RBAC + CSRF |
| POST | `/company/product-category/update` | 登录 + RBAC + CSRF |
| POST | `/company/product-category/delete` | 登录 + RBAC + CSRF |
| GET | `/company/product/index` | 登录 + RBAC |
| GET | `/company/product/create` | 登录 + RBAC |
| POST | `/company/product/create` | 登录 + RBAC + CSRF |
| GET | `/company/product/update?id=` | 登录 + RBAC |
| POST | `/company/product/update?id=` | 登录 + RBAC + CSRF |
| POST | `/company/product/delete` | 登录 + RBAC + CSRF |
| POST | `/home/rbac/staff/reset-password?id=` | 登录 + RBAC + CSRF |

---

## 5. 关键技术决策

### 5.1 图片存储：本地文件系统 vs 七牛云

**选择：本地文件系统（`web/uploads/`）**

PRD 明确要求不使用七牛云。现有 `common/services/upload/QiniuUploadTokenService.php` 仅用于其他模块，本版本新增图片上传全部写 `web/uploads/` 目录，文件名使用 `uniqid()` + 原扩展名随机化，避免文件名冲突和路径遍历攻击。

### 5.2 前台页面：Yii2 Layout vs 独立 HTML 结构

**选择：不使用 Yii2 主 layout，前台页面使用 designer 专属 layout**

designer 原稿有独立的 head/CSS/JS 结构与后台 layout 完全不同。在 company/DefaultController 中通过 `$this->layout = '@app/modules/company/views/layouts/frontend'` 切换到专属 layout，该 layout 仅引入 designer 原始 CSS/JS，不引入后台框架资源，确保视觉 100% 还原。

### 5.3 SiteSettings 缓存策略

**选择：Yii2 内置 `Yii::$app->cache` + `cache->getOrSet()` 运行时缓存**

`SiteSettings::get($key)` 内部先检查 Yii cache，miss 时查库并写入缓存。写操作（POST 保存）完成后调用 `Yii::$app->cache->delete('site_settings')` 清除整组缓存。缓存 Key 格式 `site_settings_{group}` 按组缓存，避免全量失效影响性能。

### 5.4 产品分类树渲染

**选择：一次性全量查询 + PHP 递归构建树**

分类总量有限（三级树，通常 < 200 条），一次性 `SELECT *` 后在内存中递归构建嵌套数组，比多次 JOIN/子查询更简洁。前端使用折叠/展开的 `<ul>` 树，不引入外部树形组件。

### 5.5 富文本编辑器

**选择：Summernote**

项目现有后台已有 Bootstrap 4 依赖，Summernote 与其天然兼容，集成成本最低。图片插入通过自定义上传按钮调用 `/company/upload/image` 接口。TinyMCE 需额外引入较重的 SDK，放弃。

### 5.6 RBAC 权限注册方式

**选择：Migration Seed 文件直接 INSERT `action` 表**

与已有 `m260529_000800_seed_infosec_dns_rbac_actions.php` 等迁移文件策略一致，不新建工具类。`level1_name` 字段填模块中文名（如「留言工单」），`level2_name` 填操作类型（如「列表」「新建」）。

### 5.7 前台询盘频率限制

**选择：基于 Yii2 Cache 实现滑动窗口计数**

Cache key `rate_limit_inquiry_{ip}`，值为 `[count, window_start_timestamp]`，TTL 设为 60 秒。不引入 Redis 专项依赖，使用现有 cache 组件即可满足 5次/60秒 的限制要求。

### 5.8 设计页资源处理

**选择：复制 designer/assets 至 web/assets/designer/**

符号链接在 Windows 开发环境和部分 Linux 部署环境下需要特殊权限，为降低环境差异风险，使用文件复制方式。CI/CD 或 Makefile 中增加 `sync-designer-assets` 步骤，保持与 designer 源目录同步。

---

## 6. 风险与注意事项

### 6.1 员工登录 Service 修改点定位

PRD 要求在认证成功后更新 `last_login_at`，需在代码中找到 `StaffAuthService`（或等价类）的认证成功返回位置插入 `Staff::updateAll(['last_login_at' => time()], ['uid' => $uid])`。如果认证逻辑分散在多处，需全部覆盖，否则字段值不准确。

### 6.2 前台公开接口绕过 RBAC

`InquiryController::actionCreate` 是前台公开接口，必须在 `shouldCheckActionPermission()` 中将 `create` 排除于权限校验之外（类似 `DefaultController` 对 `index` 的处理）。同时该 action 不应被 `action` 表中的 RBAC 路由拦截。

### 6.3 product_category 删除约束的事务安全

删除分类前需在同一事务中检查 `product_category.parent_id = id`（有子分类）和 `product.category_id = id`（有产品挂载），两项检查通过后方可执行 DELETE。需避免 TOCTOU 竞争，建议用 `SELECT ... FOR UPDATE` 锁行。

### 6.4 图片上传 MIME 类型伪造

仅校验 HTTP `Content-Type` 不足以防止 MIME 伪造，需同时使用 `finfo_file()` 读取文件魔数（Magic Bytes）验证真实 MIME，与允许列表比对后再存储。

### 6.5 富文本 XSS 过滤

产品描述字段允许富文本 HTML，存库前必须通过 `yii\helpers\HtmlPurifier::process()` 过滤，不能依赖前端过滤。

### 6.6 `footer_links` JSON 校验

写库前需验证：`json_decode` 成功、结果为数组、数组长度 ≤ 10、每项包含非空 `label` 和 `url`。服务端校验不能依赖前端限制。

### 6.7 P0 前台首页种子数据

P0 阶段首页轮播、统计数字等由种子数据静态填充，代码应使用 `SiteSettings::get()`（含兜底值）和 `HomepageBanner::find()` 等读取逻辑，但种子脚本写入后需验证前台渲染无空缺，避免上线后出现空白区域。

### 6.8 `client_case` 置顶上限

`is_top=1` 的案例最多 6 条，保存时后端需 `SELECT COUNT(*) FROM client_case WHERE is_top=1 AND id != :current_id`，超出返回 422 错误，不依赖前端禁用按钮。

### 6.9 重置密码的日志审计

`reset-password` 操作写入 `app_access_log` 时需记录操作人 uid、目标员工 id、动作类型 `reset_password`、当前时间戳。新生成的明文密码**不得写入日志**，仅在响应中一次性展示给管理员。

### 6.10 designer 资源与 Yii2 路由冲突

designer 的 `assets/` 目录下可能存在与 Yii2 AssetManager 管理的 `assets/` 目录同名，需检查 `web/` 下是否存在冲突，建议使用 `web/assets/designer/` 子目录隔离，并在 Nginx/Apache 配置中确保该路径可直接访问静态文件。

### 6.11 向后兼容

- 现有 `/company/default/index` 路由已在生产使用，改写视图文件时不改变路由和 Controller Action 签名，仅替换视图模板内容。
- `staff` 表新增 `last_login_at` 为 NULL 允许，不影响现有 Staff 模型的其他逻辑。
