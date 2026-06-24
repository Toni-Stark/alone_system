# Tasks - v3.4

<!-- 研究阶段确认的入口信息 -->
<!-- StaffBaseController: common/components/StaffBaseController.php:55 (shouldCheckActionPermission) -->
<!-- DefaultController: modules/company/controllers/DefaultController.php:14 (actionIndex) -->
<!-- StaffAuthService: common/services/auth/StaffAuthService.php:76 (loginResolvedStaff) -->
<!-- Staff 模型: common/models/rbac/Staff.php:14 (@property 起始行) -->
<!-- StaffController: modules/home/controllers/rbac/StaffController.php:30 (actionIndex) -->
<!-- action 表字段: level1_name, level2_name, title, url, level1_weight, level2_weight, weight, status, merchant_id, app_id, created_time, updated_time -->

---

## task-01 · 创建 web 目录结构与 designer 资源复制

- 状态: pending
- 依赖: 无
- 文件范围:
  - `web/uploads/products/covers/.gitkeep` (新建)
  - `web/uploads/products/gallery/.gitkeep` (新建)
  - `web/assets/designer/` (新建目录，从 `F:/反编译/国外网站/designer/assets/` 复制内容)
- 关键约束:
  - 不能修改 `web/` 目录下任何现有文件（index.php、css/、js/ 等）
  - 复制 designer assets 时不能修改原始 `F:/反编译/国外网站/designer/` 目录内容
  - `.gitkeep` 文件内容必须为空
- 任务目的: 为 F1 designer 页面迁移和 F4 产品图片上传准备 web 目录基础结构
- 实现入口: 新建
- 期望行为: `web/uploads/products/covers/` 和 `web/uploads/products/gallery/` 目录存在并含 `.gitkeep`；`web/assets/designer/` 目录存在且包含从 designer 源目录复制的 CSS/JS/images 资源
- 范围边界:
  - 必须: 创建 `web/uploads/homepage/` 目录（P1 提前建好）并写 `.gitkeep`
  - 不能: 改动现有 `web/css/` 或 `web/js/` 下的文件
  - 不做: 配置 Nginx/Apache 虚拟目录，不做符号链接（Windows 兼容性问题）
- 验收标准:
  1. `ls web/uploads/products/covers/.gitkeep` → 文件存在
  2. `ls web/uploads/products/gallery/.gitkeep` → 文件存在
  3. `ls web/assets/designer/` → 目录非空（含 designer 原始 css/js 子目录或文件）

---

## task-02 · 创建 inquiry 表迁移文件

- 状态: pending
- 依赖: 无
- 文件范围:
  - `migrations/m260624_001000_create_company_inquiry_table.php` (新建)
- 关键约束:
  - 不能修改已有 migrations/ 下任何现有迁移文件
  - `safeDown()` 仅执行 `$this->dropTable('{{%inquiry}}')`，不做其他操作
  - 表名必须使用 `{{%inquiry}}` 格式（带前缀占位符）
- 任务目的: 为 F2 留言工单管理创建数据库表（PRD design.md §3.1 inquiry 表 DDL）
- 实现入口: 新建
- 期望行为: 迁移文件实现 `safeUp()` 创建 inquiry 表，字段包括 id/name/email/whatsapp/country/message/product_id/status/notes/created_at/updated_at，索引 idx_status(status) 和 idx_created_at(created_at)；`safeDown()` DROP TABLE
- 范围边界:
  - 必须: status 字段 DEFAULT 0，COMMENT 写明 0=待处理 1=跟进中 2=已成交 3=已关闭
  - 不能: 添加外键约束（product_id 不加 FK，只做逻辑关联）
  - 不做: 插入种子数据，不做 ALTER 操作
- 验收标准:
  1. `grep -n "create_table\|inquiry" migrations/m260624_001000_create_company_inquiry_table.php` → 命中 inquiry 表创建语句
  2. `grep -n "safeDown" migrations/m260624_001000_create_company_inquiry_table.php` → 命中 safeDown 方法
  3. `grep -c "idx_status\|idx_created_at" migrations/m260624_001000_create_company_inquiry_table.php` → 输出 2

---

## task-03 · 创建 site_settings 迁移文件与默认数据 Seed

- 状态: pending
- 依赖: 无
- 文件范围:
  - `migrations/m260624_001100_create_site_settings_table.php` (新建)
  - `migrations/m260624_001500_seed_site_settings_defaults.php` (新建)
- 关键约束:
  - 不能修改已有迁移文件
  - `key` 字段必须有 UNIQUE 约束（uk_key），`group` 字段须加普通索引 idx_group
  - Seed 文件中 `safeDown()` 需 DELETE 所有 key 而不 DROP TABLE
- 任务目的: 为 F3 系统设置管理创建数据库表并初始化默认配置 key（PRD design.md §3.1 site_settings 表）
- 实现入口: 新建
- 期望行为: 
  - `m260624_001100` 创建 site_settings 表；
  - `m260624_001500` 向 site_settings 插入所有默认 key（group=contact 的 whatsapp/email/social_facebook/social_instagram/social_youtube/social_linkedin；group=footer 的 brand_description/footer_links/copyright；group=notification 的 notify_emails/email_subject_template/email_body_template），value 为空字符串或合理默认值
- 范围边界:
  - 必须: footer_links 默认值为 JSON 字符串 `"[]"`
  - 不能: 在 Seed 文件中 DROP TABLE
  - 不做: 创建 PHP 模型类（在 task-09 中做）
- 验收标准:
  1. `grep -c "uk_key\|idx_group" migrations/m260624_001100_create_site_settings_table.php` → 输出 2
  2. `grep -c "notify_emails\|footer_links\|social_facebook" migrations/m260624_001500_seed_site_settings_defaults.php` → 输出 3
  3. `grep -n "safeDown" migrations/m260624_001500_seed_site_settings_defaults.php` → 命中 safeDown 且包含 delete 操作

---

## task-04 · 创建产品相关三张表迁移文件

- 状态: pending
- 依赖: 无
- 文件范围:
  - `migrations/m260624_001200_create_product_tables.php` (新建)
- 关键约束:
  - 不能修改已有迁移文件
  - 必须在同一个迁移文件中创建 product_category、product、product_image 三张表
  - `safeDown()` 按依赖逆序 DROP：先 product_image，再 product，再 product_category
- 任务目的: 为 F4 产品管理创建三张核心数据表（PRD design.md §3.1 product_category/product/product_image DDL）
- 实现入口: 新建
- 期望行为: 迁移创建三张表，含所有字段和索引（product_category 的 idx_parent_id/idx_sort；product 的 idx_category_id/idx_status/idx_is_top/idx_sort；product_image 的 idx_product_id）
- 范围边界:
  - 必须: product 表 spec_tags 字段 VARCHAR(1000)，description 字段 MEDIUMTEXT
  - 不能: 添加跨表外键约束
  - 不做: 插入种子数据
- 验收标准:
  1. `grep -c "product_category\|product_image\|{{%product}}" migrations/m260624_001200_create_product_tables.php` → 输出 ≥ 3
  2. `grep -c "idx_category_id\|idx_is_top\|idx_sort" migrations/m260624_001200_create_product_tables.php` → 输出 ≥ 3
  3. `grep -n "safeDown" migrations/m260624_001200_create_product_tables.php` → 命中且含三次 dropTable

---

## task-05 · 创建 staff 表扩展迁移文件

- 状态: pending
- 依赖: 无
- 文件范围:
  - `migrations/m260624_001300_alter_staff_add_last_login.php` (新建)
- 关键约束:
  - 不能修改现有 staff 表结构的其他字段
  - `safeDown()` 必须执行 `$this->dropColumn('{{%staff}}', 'last_login_at')` 回滚 ALTER
  - 新列必须允许 NULL（不影响现有记录）
- 任务目的: 为 F5 员工管理扩展添加 last_login_at 字段（PRD design.md §3.2 ALTER TABLE staff）
- 实现入口: 新建
- 期望行为: `safeUp()` 执行 `ALTER TABLE staff ADD COLUMN last_login_at INT NULL DEFAULT NULL` 并添加 COMMENT '最后登录时间 Unix 时间戳'；`safeDown()` DROP COLUMN
- 范围边界:
  - 必须: 新列 AFTER `superior_id_str`（与 design.md §3.2 一致）
  - 不能: 修改 staff 表其他任何字段
  - 不做: 为已有数据回填 last_login_at 值
- 验收标准:
  1. `grep -n "last_login_at" migrations/m260624_001300_alter_staff_add_last_login.php` → 至少命中 2 行（safeUp 和 safeDown）
  2. `grep -n "dropColumn\|addColumn" migrations/m260624_001300_alter_staff_add_last_login.php` → 各命中 1 次

---

## task-06 · 创建 P0 范围 RBAC actions Seed 迁移文件

- 状态: pending
- 依赖: 无
- 文件范围:
  - `migrations/m260624_001400_seed_company_rbac_actions.php` (新建)
- 关键约束:
  - 不能修改已有迁移文件
  - INSERT 字段必须与现有 action 表字段完全对应（level1_name, level2_name, title, url, level1_weight, level2_weight, weight, status, merchant_id, app_id, created_time, updated_time）
  - `safeDown()` 按 url 字段 DELETE 所有本文件 INSERT 的记录
  - `InquiryController::actionCreate` 的 url 不纳入本 Seed（前台公开接口不注册 RBAC）
- 任务目的: 将 F6 P0 范围所有新模块 Action 路由注册到 action 表（PRD §F6 权限注册清单 P0 范围）
- 实现入口: 参考 `migrations/m260529_000800_seed_infosec_dns_rbac_actions.php`（INSERT 格式）；新建
- 期望行为: Seed 文件批量 INSERT 以下 17 条权限记录（url 列）：
  `/company/inquiry/index`、`/company/inquiry/view`、`/company/inquiry/update-status`、`/company/inquiry/delete`、
  `/company/settings/contact`、`/company/settings/footer`、`/company/settings/notification`、
  `/company/product-category/index`、`/company/product-category/create`、`/company/product-category/update`、`/company/product-category/delete`、
  `/company/product/index`、`/company/product/create`、`/company/product/update`、`/company/product/delete`、`/company/product/batch`、
  `/company/upload/image`、`/home/rbac/staff/reset-password`
- 范围边界:
  - 必须: level1_name 按模块填中文名（留言工单/系统设置/产品分类/产品管理/员工管理）
  - 不能: 插入 `/company/inquiry/create`（前台公开接口）
  - 不做: 创建 P1 权限记录（P1 在 task-25 处理）
- 验收标准:
  1. `grep -c "company/inquiry\|company/settings\|company/product\|company/upload\|rbac/staff/reset" migrations/m260624_001400_seed_company_rbac_actions.php` → 输出 ≥ 17
  2. `grep -n "inquiry/create" migrations/m260624_001400_seed_company_rbac_actions.php` → 无匹配（0 行）
  3. `grep -n "safeDown" migrations/m260624_001400_seed_company_rbac_actions.php` → 命中且含 delete 操作

---

## task-07 · 创建前台 frontend layout

- 状态: pending
- 依赖: task-01
- 文件范围:
  - `modules/company/views/layouts/frontend.php` (新建)
- 关键约束:
  - 不能引入任何后台框架 CSS/JS（Bootstrap admin、后台主题等）
  - 不能使用 Yii2 AssetBundle 自动注入机制管理 designer CSS/JS（直接用 `<link>/<script>` 硬编码路径 `/assets/designer/...`）
  - layout 中不能有 RBAC 鉴权逻辑
- 任务目的: 为 F1 前台页面提供独立的 HTML 骨架 layout，视觉与 designer 原稿 100% 隔离于后台
- 实现入口: 新建（参考 `F:/反编译/国外网站/designer/index.html` 的 `<head>` 结构）
- 期望行为: frontend.php 是标准 Yii2 layout 文件，包含 `<?= $content ?>` 内容注入点，`<head>` 中通过绝对路径引入 designer 的 CSS 文件，`<body>` 底部引入 designer JS 文件；无后台框架依赖
- 范围边界:
  - 必须: 文件中包含 `$content` 变量的输出（Yii2 layout 约定）
  - 不能: 在 layout 中输出任何后台导航栏或侧边栏 HTML
  - 不做: 在此 task 中创建任何视图页面
- 验收标准:
  1. `grep -n "content" modules/company/views/layouts/frontend.php` → 命中 `$content` 输出行
  2. `grep -n "assets/designer" modules/company/views/layouts/frontend.php` → 命中 CSS/JS 引用路径
  3. `php -l modules/company/views/layouts/frontend.php` → 输出 "No syntax errors detected"

---

## task-08 · 改写 DefaultController 添加前台 action 方法

- 状态: pending
- 依赖: task-07
- 文件范围:
  - `modules/company/controllers/DefaultController.php` (修改，当前 actionIndex 在第14行)
- 关键约束:
  - 不能删除或重命名现有 `actionIndex()` 方法
  - 新增的前台 action 方法必须全部加入权限白名单（通过 `shouldCheckActionPermission` 返回 false 或等价机制，与现有 actionIndex 处理方式保持一致）
  - 不能引入任何数据库查询到此 task（数据读取在各视图对应 task 中实现）
- 任务目的: 为 F1 designer 页面迁移注册 Yii2 路由 action（PRD §F1 路由映射表中的 9 个前台路由）
- 实现入口: `modules/company/controllers/DefaultController.php:14`（扩展现有 actionIndex 所在类）
- 期望行为: DefaultController 新增 8 个 action 方法：`actionProducts`、`actionProductDetail`（接受 $id 参数，id 不存在时抛 NotFoundHttpException）、`actionFactory`、`actionCases`、`actionKitchenCabinet`、`actionFurnitureBedroom`、`actionFurnitureDining`、`actionFurnitureLiving`；同时设置 `$this->layout = '@app/modules/company/views/layouts/frontend'` 在每个 action 中或 beforeAction 中；所有前台 action 均跳过 RBAC 鉴权
- 范围边界:
  - 必须: 通过 `$this->layout` 切换到 frontend layout
  - 不能: 修改 `StaffBaseController.php`
  - 不做: 在此 task 中渲染任何真实视图内容（return $this->render('...') 即可，视图文件在后续 task 创建）
- 验收标准:
  1. `grep -c "actionProducts\|actionFactory\|actionCases\|actionFurniture" modules/company/controllers/DefaultController.php` → 输出 ≥ 4
  2. `grep -n "actionProductDetail" modules/company/controllers/DefaultController.php` → 命中且含 `$id` 参数
  3. `grep -n "frontend" modules/company/controllers/DefaultController.php` → 命中 layout 设置

---

## task-09 · 创建 Inquiry / SiteSettings AR 模型和全局 SiteSettings 组件

- 状态: pending
- 依赖: task-02, task-03
- 文件范围:
  - `modules/company/models/Inquiry.php` (新建)
  - `modules/company/models/SiteSettings.php` (新建)
  - `common/components/SiteSettings.php` (新建)
- 关键约束:
  - 不能将模型放到 `common/models/` 目录（设计文档明确：AR 模型放 `modules/company/models/`）
  - `common/components/SiteSettings::get()` 必须先查 Yii cache 再查库，cache key 格式为 `site_settings_{group}`
  - 不能在模型中直接读取 $_SESSION 或 $_COOKIE
- 任务目的: 为 F2 工单和 F3 系统设置提供 ActiveRecord 模型与全局静态读取组件（design.md §2 模型清单）
- 实现入口: 新建；参考现有 `common/models/rbac/Staff.php:33`（AR 模型结构）
- 期望行为:
  - `Inquiry.php`：AR 继承 `\yii\db\ActiveRecord`，tableName 返回 'inquiry'，rules() 包含 name/email/message 必填规则，email 格式校验；
  - `SiteSettings.php`（modules）：AR 模型，tableName 返回 'site_settings'；
  - `common/components/SiteSettings.php`：静态类，`get($key, $default=null)` 方法先读 `Yii::$app->cache`，miss 时按 group 查库并缓存；`clearGroup($group)` 方法删除对应缓存 key；写操作后调用 clearGroup
- 范围边界:
  - 必须: `common/components/SiteSettings.php` 命名空间为 `common\components`
  - 不能: 在模型文件中包含视图渲染逻辑
  - 不做: 频率限制逻辑（在 task-11 InquiryController 中实现）
- 验收标准:
  1. `grep -n "tableName\|inquiry" modules/company/models/Inquiry.php` → 命中 tableName 返回 'inquiry'
  2. `grep -n "getOrSet\|cache" common/components/SiteSettings.php` → 命中 cache 读取逻辑
  3. `php -l modules/company/models/Inquiry.php && php -l common/components/SiteSettings.php` → 无语法错误

---

## task-10 · 创建 ProductCategory / Product / ProductImage AR 模型

- 状态: pending
- 依赖: task-04
- 文件范围:
  - `modules/company/models/ProductCategory.php` (新建)
  - `modules/company/models/Product.php` (新建)
  - `modules/company/models/ProductImage.php` (新建)
- 关键约束:
  - 不能添加跨表 ActiveRecord 外键关联（hasMany/hasOne）中的级联删除行为（deletion 在 Controller 中事务处理）
  - `ProductCategory.php` 必须包含静态方法 `buildTree()` 用于将平铺查询结果构建为嵌套树结构（PHP 递归，不做额外 SQL）
  - 不能修改现有 `common/models/` 目录下任何文件
- 任务目的: 为 F4 产品管理提供三张表的 ActiveRecord 模型（design.md §2 模型清单）
- 实现入口: 新建
- 期望行为:
  - `ProductCategory.php`：tableName='product_category'；静态 `buildTree(array $flat): array` 方法按 parent_id 递归构建树；`isLeaf()` 实例方法查询是否存在子分类；
  - `Product.php`：tableName='product'，rules() 含 category_id/name/cover_image 必填；
  - `ProductImage.php`：tableName='product_image'，tableName 正确；
  - 三个模型均包含 `beforeSave()` 更新 created_at/updated_at（Product.php）
- 范围边界:
  - 必须: Product.php 的 description 字段在 afterFind 时不做任何 HTML 转义（原样返回，XSS 过滤在 Controller 存库前完成）
  - 不能: 在模型中调用 `\yii\helpers\HtmlPurifier`（Controller 负责过滤）
  - 不做: 视图和控制器逻辑
- 验收标准:
  1. `grep -n "product_category\|product_image\|tableName" modules/company/models/ProductCategory.php` → 命中 'product_category'
  2. `grep -n "buildTree" modules/company/models/ProductCategory.php` → 命中函数定义
  3. `php -l modules/company/models/Product.php && php -l modules/company/models/ProductImage.php` → 无语法错误

---

## task-11 · 创建 InquiryController

- 状态: pending
- 依赖: task-09
- 文件范围:
  - `modules/company/controllers/InquiryController.php` (新建)
- 关键约束:
  - `actionCreate` 必须是公开接口，不走 RBAC（通过 `shouldCheckActionPermission` 或 `behaviors()` 中 verbs 配置排除）
  - `actionCreate` 必须实现基于 Yii cache 的 IP 频率限制：同一 IP 60 秒内 ≤5 次，超出返回 JSON 429
  - 状态流转只允许正向：0→1、1→2、1→3，其他组合返回 JSON 400
  - 不能绕过 CSRF 校验（除 actionCreate 前台接口外，POST 操作必须验证 CSRF）
- 任务目的: 实现 F2 留言工单管理全部后台 action 和前台询盘提交接口（PRD §F2）
- 实现入口: 新建；继承 `common/components/StaffBaseController.php`（第14行 StaffBaseController 类）
- 期望行为:
  - `actionIndex`：分页 20 条，支持按 name/email/whatsapp 模糊搜索、status 筛选、created_at 范围筛选，返回 HTML 视图；
  - `actionView($id)`：展示询盘全部信息，含 notes 追加保存（时间戳前缀追加，不覆盖历史）；
  - `actionUpdateStatus`：POST JSON，只允许正向流转，成功返回 `{"success":true}`；
  - `actionDelete`：POST，删除工单，重定向列表页；
  - `actionCreate`：公开 POST，IP 频率限制，写 inquiry 表，异步发邮件（失败只写 app_err_logs，不影响响应），返回 JSON `{"success":true,"message":"Your inquiry has been submitted."}`
- 范围边界:
  - 必须: `actionCreate` 中 MIME 响应头为 `application/json`（使用 `Yii::$app->response->format = \yii\web\Response::FORMAT_JSON`）
  - 不能: 在 `actionCreate` 中同步发送邮件（必须异步或 try-catch 后记录错误日志）
  - 不做: 工单导出 CSV 功能
- 验收标准:
  1. `grep -n "actionCreate\|shouldCheckActionPermission\|rate_limit_inquiry" modules/company/controllers/InquiryController.php` → 各命中 ≥1 行
  2. `grep -n "FORMAT_JSON\|429" modules/company/controllers/InquiryController.php` → 命中频率限制返回逻辑
  3. `php -l modules/company/controllers/InquiryController.php` → 无语法错误

---

## task-12 · 创建 SettingsController

- 状态: pending
- 依赖: task-09
- 文件范围:
  - `modules/company/controllers/SettingsController.php` (新建)
- 关键约束:
  - 不能直接查 `site_settings` 表，必须通过 `common\components\SiteSettings` 读取配置
  - 写操作保存后必须调用 `SiteSettings::clearGroup($group)` 清除缓存
  - `footer_links` 字段保存前必须服务端校验：json_decode 成功、结果为数组、长度 ≤10、每项含非空 label 和 url
- 任务目的: 实现 F3 系统设置的三个 Tab 配置（联系方式/页脚配置/通知设置）后台管理（PRD §F3）
- 实现入口: 新建；继承 `common/components/StaffBaseController.php`
- 期望行为:
  - `actionContact`：GET 渲染联系方式表单；POST 批量 upsert group=contact 的所有 key，保存后清缓存，Flash 成功提示；
  - `actionFooter`：GET/POST 同上，group=footer，含 footer_links JSON 校验；
  - `actionNotification`：GET/POST 同上，group=notification；
  - Upsert 逻辑使用 `SiteSettings` AR 模型的 `ON DUPLICATE KEY UPDATE` 或逐条 findOne+save
- 范围边界:
  - 必须: footer_links 超 10 条时返回表单错误提示，不写库
  - 不能: 修改 `modules/company/models/SiteSettings.php` 之外的模型
  - 不做: Tab 切换前端 JS（在视图中实现）
- 验收标准:
  1. `grep -n "actionContact\|actionFooter\|actionNotification" modules/company/controllers/SettingsController.php` → 各命中 1 次
  2. `grep -n "clearGroup\|footer_links" modules/company/controllers/SettingsController.php` → 各命中 ≥1 次
  3. `php -l modules/company/controllers/SettingsController.php` → 无语法错误

---

## task-13 · 创建 ProductCategoryController

- 状态: pending
- 依赖: task-10
- 文件范围:
  - `modules/company/controllers/ProductCategoryController.php` (新建)
- 关键约束:
  - 删除操作必须在同一事务中先检查子分类（`product_category.parent_id = id`）和挂载产品（`product.category_id = id`），两项都无才执行 DELETE
  - 不能使用乐观锁或多阶段查询（须用 `SELECT ... FOR UPDATE` 锁行后再 DELETE，避免 TOCTOU）
  - 不能删除有子分类或有挂载产品的分类，须返回明确错误信息
- 任务目的: 实现 F4 产品分类树 CRUD（PRD §F4 分类树管理）
- 实现入口: 新建；继承 `common/components/StaffBaseController.php`
- 期望行为:
  - `actionIndex`：一次性查全量分类，调用 `ProductCategory::buildTree()` 构建树结构，渲染树形列表视图；
  - `actionCreate`：GET 渲染创建表单；POST 保存新分类（二三级必须有图片），重定向 index；
  - `actionUpdate($id)`：GET 渲染编辑表单；POST 保存修改；
  - `actionDelete`：POST，事务中检查约束后 DELETE，失败返回错误 flash 提示
- 范围边界:
  - 必须: level 字段根据 parent_id 自动推导（parent_id=0 则 level=1，否则查父分类 level+1）
  - 不能: 在 actionDelete 中使用多个独立 SELECT（须在同一事务 SELECT FOR UPDATE + DELETE）
  - 不做: 拖拽排序（PRD 只要求输入 sort 值）
- 验收标准:
  1. `grep -n "actionIndex\|actionCreate\|actionUpdate\|actionDelete" modules/company/controllers/ProductCategoryController.php` → 各命中 1 次
  2. `grep -n "FOR UPDATE\|transaction\|beginTransaction" modules/company/controllers/ProductCategoryController.php` → 命中事务/锁行逻辑
  3. `php -l modules/company/controllers/ProductCategoryController.php` → 无语法错误

---

## task-14 · 创建 ProductController 和 UploadController

- 状态: pending
- 依赖: task-10
- 文件范围:
  - `modules/company/controllers/ProductController.php` (新建)
  - `modules/company/controllers/UploadController.php` (新建)
- 关键约束:
  - `UploadController` 必须同时校验 HTTP Content-Type 和 `finfo_file()` 魔数（Magic Bytes），两者均须通过才接受文件
  - 产品只能挂最末级分类（无子分类的节点），服务端须调用 `ProductCategory::isLeaf()` 二次校验
  - 富文本 description 存库前必须通过 `\yii\helpers\HtmlPurifier::process()` 过滤
  - 图片文件名必须随机化（`uniqid()` + 原扩展名），不保留原始文件名
- 任务目的: 实现 F4 产品 CRUD、批量操作和图片上传（PRD §F4 产品列表、产品新建/编辑、图片上传接口）
- 实现入口: 新建；继承 `common/components/StaffBaseController.php`
- 期望行为:
  - `ProductController::actionIndex`：分页 20，支持分类/状态/关键词筛选；批量操作按钮触发 actionBatch；
  - `ProductController::actionCreate`：GET 表单含三级联动分类选择（AJAX 加载子分类），POST 保存含 HtmlPurifier 过滤；
  - `ProductController::actionUpdate($id)`：同 create；
  - `ProductController::actionDelete`：POST，级联删除 product_image 记录（文件不删）；
  - `ProductController::actionBatch`：POST JSON `{ids,action}`，action 枚举 on_shelf/off_shelf/delete，返回 `{"success":true,"affected":N}`；
  - `UploadController::actionImage`：POST multipart，MIME 双重校验，文件存 web/uploads/products/covers/ 或 gallery/（by type 参数），返回 `{"success":true,"url":"..."}`
- 范围边界:
  - 必须: UploadController 单文件 ≤5MB，多图 ≤10 张
  - 不能: 在 UploadController 中删除已上传的旧文件（运维清理）
  - 不做: 产品详情前台页数据查询（在 task-20 DefaultController 视图中实现）
- 验收标准:
  1. `grep -n "HtmlPurifier\|finfo_file\|uniqid" modules/company/controllers/ProductController.php modules/company/controllers/UploadController.php` → 各命中 ≥1 次
  2. `grep -n "isLeaf\|category_id" modules/company/controllers/ProductController.php` → 命中叶子节点校验
  3. `php -l modules/company/controllers/ProductController.php && php -l modules/company/controllers/UploadController.php` → 无语法错误

---

## task-15 · 创建工单管理视图

- 状态: pending
- 依赖: task-11
- 文件范围:
  - `modules/company/views/inquiry/index.php` (新建)
  - `modules/company/views/inquiry/view.php` (新建)
- 关键约束:
  - 不能在视图中直接查询数据库
  - 状态流转按钮必须根据当前 status 动态显示（待处理显示"开始跟进"，跟进中显示"标记成交"和"关闭工单"，终态不显示）
  - 一键 WhatsApp 链接格式：`https://wa.me/<号码>`，一键邮件：`mailto:<email>`
- 任务目的: 为 F2 工单管理提供列表页和详情页视图（PRD §F2 工单列表页和详情页）
- 实现入口: 新建
- 期望行为:
  - `index.php`：表格显示 ID/姓名/邮箱/WhatsApp/国家/状态标签/创建时间/操作（查看）列；含状态下拉筛选、关键词搜索输入框、时间范围选择器；分页组件；
  - `view.php`：展示全部询盘信息；跟进备注文本域（POST 到 InquiryController::actionView）；一键邮件/WhatsApp 链接；状态流转按钮（AJAX POST 到 actionUpdateStatus）
- 范围边界:
  - 必须: 状态流转按钮 click 后调用 AJAX POST `/company/inquiry/update-status`，成功后刷新页面
  - 不能: 在视图中使用 eval() 或 innerHTML 拼接未转义的 HTML
  - 不做: 工单打印功能
- 验收标准:
  1. `grep -n "wa.me\|mailto:" modules/company/views/inquiry/view.php` → 各命中 ≥1 次
  2. `grep -n "update-status\|ajax\|Ajax" modules/company/views/inquiry/view.php` → 命中 AJAX 调用
  3. `php -l modules/company/views/inquiry/index.php && php -l modules/company/views/inquiry/view.php` → 无语法错误

---

## task-16 · 创建系统设置视图

- 状态: pending
- 依赖: task-12
- 文件范围:
  - `modules/company/views/settings/contact.php` (新建)
  - `modules/company/views/settings/footer.php` (新建)
  - `modules/company/views/settings/notification.php` (新建)
- 关键约束:
  - 不能在视图中直接调用 `SiteSettings` 读取数据（数据由 Controller 传入 $model 或 $data 变量）
  - 所有 POST 表单必须包含 CSRF token（Yii2 ActiveForm 自动生成，或手动 `Html::hiddenInput(Yii::$app->request->csrfParam, ...)`）
  - `footer_links` 编辑 UI 须支持动态增删（纯前端 JS，不调用后端接口）
- 任务目的: 为 F3 系统设置提供三个 Tab 配置表单视图（PRD §F3 后台交互）
- 实现入口: 新建
- 期望行为:
  - `contact.php`：表单含 whatsapp/email/social_facebook/social_instagram/social_youtube/social_linkedin 输入框；
  - `footer.php`：brand_description 文本域，footer_links 动态增删行（label+url），copyright 输入框；
  - `notification.php`：notify_emails 文本域，email_subject_template/email_body_template 输入框/文本域；
  - 三个视图均有「保存」按钮，提交到对应 POST action
- 范围边界:
  - 必须: footer.php 中 footer_links 的前端增删由纯 JS 实现，不依赖外部组件库
  - 不能: 在视图中硬编码任何 site_settings 的 value 值
  - 不做: Tab 组件样式还原 designer（后台视图使用已有后台框架样式）
- 验收标准:
  1. `grep -n "csrfParam\|ActiveForm\|hiddenInput" modules/company/views/settings/contact.php` → 命中 CSRF 相关
  2. `grep -n "footer_links" modules/company/views/settings/footer.php` → 命中动态增删 UI
  3. `php -l modules/company/views/settings/notification.php` → 无语法错误

---

## task-17 · 创建产品分类管理视图

- 状态: pending
- 依赖: task-13
- 文件范围:
  - `modules/company/views/product-category/index.php` (新建)
  - `modules/company/views/product-category/_form.php` (新建)
- 关键约束:
  - 不能在视图中直接查数据库
  - 树形列表必须以嵌套 `<ul>` 结构渲染，支持折叠/展开（纯 CSS class 或简单 JS）
  - 删除按钮必须有前端二次确认对话框
- 任务目的: 为 F4 产品分类树管理提供视图（PRD §F4 分类树管理）
- 实现入口: 新建
- 期望行为:
  - `index.php`：递归渲染 Controller 传入的 $tree 数组为嵌套树列表，每行显示分类名称/level/状态/排序值/操作（编辑/删除）；删除时 POST 到 actionDelete；
  - `_form.php`：通用表单含 parent_id 下拉（从 $categories 变量选择）、name、image（文件上传，二三级必填）、panel_columns（1-4 数字）、full_width（checkbox）、sort、status
- 范围边界:
  - 必须: `_form.php` 中 parent_id 下拉选项根据传入 $categories 变量动态生成
  - 不能: 在视图中实现子分类 AJAX 懒加载（不需要）
  - 不做: 拖拽排序 UI
- 验收标准:
  1. `grep -n "<ul\|<li" modules/company/views/product-category/index.php` → 命中树形结构标签
  2. `grep -n "panel_columns\|full_width\|parent_id" modules/company/views/product-category/_form.php` → 各命中 ≥1 次
  3. `php -l modules/company/views/product-category/index.php && php -l modules/company/views/product-category/_form.php` → 无语法错误

---

## task-18 · 创建产品管理视图

- 状态: pending
- 依赖: task-14
- 文件范围:
  - `modules/company/views/product/index.php` (新建)
  - `modules/company/views/product/create.php` (新建)
  - `modules/company/views/product/update.php` (新建)
- 关键约束:
  - 不能在视图中直接查数据库
  - 相册多图上传须通过 JS 调用 `/company/upload/image` 接口，最多 10 张，支持单张删除
  - 富文本编辑器使用 Summernote（Bootstrap 4 兼容），图片插入通过自定义按钮调用上传接口
  - 批量操作须有前端 checkbox 全选/反选
- 任务目的: 为 F4 产品管理提供列表和新建/编辑视图（PRD §F4 产品列表、产品新建/编辑）
- 实现入口: 新建
- 期望行为:
  - `index.php`：封面缩略图/名称/所属分类全路径/置顶标志/状态/排序/创建时间/操作列；分类/状态/关键词筛选；批量操作下拉（上架/下架/删除）；checkbox 全选；
  - `create.php/update.php`：分类三级联动下拉（父分类变更时 AJAX 加载子分类），主图单图上传预览，相册多图上传，Summernote 富文本编辑器，置顶开关，上下架状态，排序值
- 范围边界:
  - 必须: 在 `create.php/update.php` 引入 Summernote CSS/JS（CDN 或本地，与后台现有 Bootstrap 4 版本兼容）
  - 不能: 直接在视图 HTML 中输出未经转义的 description 字段（使用 `Html::encode()` 或富文本渲染区域加 XSS 说明注释）
  - 不做: 产品前台预览链接（不在此 task 范围）
- 验收标准:
  1. `grep -n "summernote\|Summernote" modules/company/views/product/create.php` → 命中 Summernote 引入
  2. `grep -n "upload/image\|company/upload" modules/company/views/product/create.php` → 命中上传接口调用
  3. `grep -n "checkbox\|batch\|全选" modules/company/views/product/index.php` → 命中批量操作相关

---

## task-19 · 改写前台首页视图 default/index.php

- 状态: pending
- 依赖: task-07, task-08, task-09
- 文件范围:
  - `modules/company/views/default/index.php` (修改，已存在)
- 关键约束:
  - 不能改变 HTML 结构（class/id/层级）与 designer/index.html 的差异（只替换动态数据区域为 PHP 变量）
  - 所有动态文本输出必须使用 `Html::encode()` 防 XSS（SVG/图标 class 除外）
  - `<title>` 和 `<meta description>` 从 `SiteSettings::get()` 读取，读取失败时使用硬编码兜底值
- 任务目的: 将 designer/index.html 转为 Yii2 视图，联系方式和页脚数据改为数据库驱动（PRD §F1 数据驱动规则）
- 实现入口: `modules/company/views/default/index.php`（现有文件，改写内容）；数据来源 `common/components/SiteSettings.php`（task-09 新建）
- 期望行为: 视图保留 designer/index.html 全部 HTML 结构，替换以下动态区域：导航中的 whatsapp/email 链接来自 SiteSettings；页脚品牌描述/链接/版权来自 SiteSettings；首页询盘表单 action 指向 `/company/inquiry/create`；轮播/统计/流程等 P0 阶段可用硬编码占位内容（待 P1 后切换）
- 范围边界:
  - 必须: `<form>` 的 action 属性写 `/company/inquiry/create`，method="POST"
  - 不能: 引入 Yii2 AssetBundle 或 `$this->registerCssFile` 调用（CSS/JS 在 frontend layout 中管理）
  - 不做: 数据库读取轮播 banner/统计数字（P1 范围）
- 验收标准:
  1. `grep -n "SiteSettings::get\|inquiry/create" modules/company/views/default/index.php` → 各命中 ≥1 次
  2. `grep -n "Html::encode\|htmlspecialchars" modules/company/views/default/index.php` → 命中动态数据输出转义
  3. `php -l modules/company/views/default/index.php` → 无语法错误

---

## task-20 · 创建前台产品页视图（products.php / product-detail.php）

- 状态: pending
- 依赖: task-08, task-10
- 文件范围:
  - `modules/company/views/default/products.php` (新建)
  - `modules/company/views/default/product-detail.php` (新建)
- 关键约束:
  - 不能在视图中直接调用 ActiveRecord 查询（数据由 DefaultController action 传入）
  - 访问不存在产品 ID 时 Controller 必须抛 NotFoundHttpException（视图不处理此逻辑）
  - HTML 结构必须与 designer/products.html 和 designer/product-detail.html 保持一致
- 任务目的: 将 designer 产品相关页面转为数据库驱动 Yii2 视图（PRD §F1 路由映射中 products 和 product-detail）
- 实现入口: 新建；DefaultController 中对应 action 在 task-08 已创建
- 期望行为:
  - `products.php`：从 $products 变量循环渲染产品卡片（封面图/名称/所属分类），询盘表单链接到 inquiry/create；
  - `product-detail.php`：展示 $product 变量的名称/描述（富文本 HTML，需用 `HtmlPurifier` 或直接 echo 已净化内容）/封面图/$images 相册列表，询盘表单含 product_id 隐藏字段
- 范围边界:
  - 必须: product-detail.php 中输出 description 使用 `echo $product->description`（已在存库时净化，视图层信任已净化内容）
  - 不能: 在视图中 `Product::find()` 或任何数据库查询
  - 不做: 产品评论/收藏功能
- 验收标准:
  1. `grep -n "product_id\|inquiry/create" modules/company/views/default/product-detail.php` → 各命中 ≥1 次
  2. `grep -n "\$products\|\$product" modules/company/views/default/products.php` → 命中变量使用
  3. `php -l modules/company/views/default/products.php && php -l modules/company/views/default/product-detail.php` → 无语法错误

---

## task-21 · 创建前台工厂/案例/禁止页视图

- 状态: pending
- 依赖: task-08
- 文件范围:
  - `modules/company/views/default/factory.php` (新建)
  - `modules/company/views/default/cases.php` (新建)
  - `modules/company/views/default/forbidden.php` (新建)
- 关键约束:
  - 不能在视图中直接查数据库
  - `forbidden.php` 必须返回 HTTP 403 状态码（在 DefaultController::actionForbidden 中设置，或通过 `Yii::$app->response->statusCode = 403`）
  - `factory.php` 和 `cases.php` P0 阶段允许使用硬编码内容（P1 后切换数据库）
- 任务目的: 完成 F1 剩余前台页面迁移：工厂介绍、客户案例、权限禁止提示页（PRD §F1 路由映射）
- 实现入口: 新建
- 期望行为:
  - `factory.php`：保留 designer/factory.html 全部 HTML 结构，P0 阶段使用硬编码静态内容；
  - `cases.php`：渲染 $cases 变量的案例列表（P0 用硬编码或 $cases=[]），询盘表单链接到 inquiry/create；
  - `forbidden.php`：简洁的权限提示页，提示"您没有权限访问该页面"，含返回首页链接
- 范围边界:
  - 必须: `forbidden.php` 中包含跳转首页的 `<a>` 链接
  - 不能: 在 `forbidden.php` 中输出任何敏感系统信息（路径、错误堆栈等）
  - 不做: 首页内容数据库化（P1 范围）
- 验收标准:
  1. `grep -n "forbidden\|403\|权限" modules/company/views/default/forbidden.php` → 命中权限提示文字
  2. `grep -n "cases\|inquiry/create" modules/company/views/default/cases.php` → 命中变量或询盘链接
  3. `php -l modules/company/views/default/factory.php && php -l modules/company/views/default/forbidden.php` → 无语法错误

---

## task-22 · 创建前台家具分类落地页视图（4 个）

- 状态: pending
- 依赖: task-08, task-10
- 文件范围:
  - `modules/company/views/default/kitchen-cabinet.php` (新建)
  - `modules/company/views/default/furniture-bedroom.php` (新建)
  - `modules/company/views/default/furniture-dining.php` (新建)
  - `modules/company/views/default/furniture-living.php` (新建)
- 关键约束:
  - 不能在视图中直接查数据库
  - 4 个页面需从 DefaultController 对应 action 获取该分类的产品列表数据（$products 变量）
  - HTML 结构必须与 designer 对应 HTML 文件保持一致（仅替换产品列表循环区域）
- 任务目的: 完成 F1 中 4 个家具分类落地页迁移（PRD §F1 路由映射 kitchen-cabinet/furniture-bedroom/dining/living）
- 实现入口: 新建；DefaultController action 已在 task-08 创建
- 期望行为: 每个视图保留 designer 对应 HTML 结构，产品列表区域使用 `foreach ($products as $p)` 循环渲染产品卡片；询盘表单链接到 `/company/inquiry/create`
- 范围边界:
  - 必须: 每个视图中 foreach 循环正确使用 $products 变量渲染产品卡片
  - 不能: 在视图中硬编码产品数据（必须从变量读取，即使变量为空数组）
  - 不做: 分页（落地页展示全部该分类产品，数量可控）
- 验收标准:
  1. `grep -rn "foreach.*products\|inquiry/create" modules/company/views/default/kitchen-cabinet.php` → 各命中 ≥1 次
  2. `php -l modules/company/views/default/furniture-bedroom.php && php -l modules/company/views/default/furniture-dining.php` → 无语法错误
  3. `php -l modules/company/views/default/furniture-living.php && php -l modules/company/views/default/kitchen-cabinet.php` → 无语法错误

---

## task-23 · 员工扩展：Staff 模型注释 + StaffAuthService 更新 last_login_at

- 状态: pending
- 依赖: task-05
- 文件范围:
  - `common/models/rbac/Staff.php` (修改，@property 起始行约第14行)
  - `common/services/auth/StaffAuthService.php` (修改，loginResolvedStaff 方法约第76行)
- 关键约束:
  - 不能修改 Staff 模型除 @property 注释之外的任何逻辑
  - `last_login_at` 更新必须在 `loginResolvedStaff()` 方法中认证成功后执行，不能在 beforeSave 或其他生命周期钩子中
  - 不能使用 `Staff::save()` 更新（须用 `Staff::updateAll(['last_login_at' => time()], ['uid' => $uid])` 避免触发 beforeSave/validation）
- 任务目的: 实现 F5 员工最后登录时间记录（PRD §F5 数据库变更和 StaffAuthService 修改）
- 实现入口:
  - `common/models/rbac/Staff.php:14`（@property 注释块末尾追加 `$last_login_at`）
  - `common/services/auth/StaffAuthService.php:76`（loginResolvedStaff 方法内认证成功后）
- 期望行为:
  - Staff.php 在 PHPDoc 注释块中新增 `@property int|null $last_login_at 最后登录时间 Unix 时间戳`；
  - StaffAuthService::loginResolvedStaff() 在认证成功并写入 cookie 前/后，执行 `Staff::updateAll(['last_login_at' => time()], ['uid' => $uid])` 更新时间戳
- 范围边界:
  - 必须: 更新语句使用 `updateAll` 而非 `$staff->save()`
  - 不能: 修改 loginResolvedStaff 方法的入参或返回值签名
  - 不做: 员工列表「最后登录时间」列的展示（在 task-24 视图中处理）
- 验收标准:
  1. `grep -n "last_login_at" common/models/rbac/Staff.php` → 命中 @property 注释行
  2. `grep -n "last_login_at\|updateAll" common/services/auth/StaffAuthService.php` → 命中 updateAll 调用行
  3. `php -l common/services/auth/StaffAuthService.php` → 无语法错误

---

## task-24 · 员工重置密码功能（StaffController 扩展）

- 状态: pending
- 依赖: task-23
- 文件范围:
  - `modules/home/controllers/rbac/StaffController.php` (修改，现有 actionStatus 在第114行)
- 关键约束:
  - 不能删除或修改现有 actionIndex/actionCreate/actionUpdate/actionStatus 方法
  - 操作人不能重置自己的密码：服务端须校验 `Yii::$app->user->id != $id`，校验失败返回 422/错误 Flash
  - 新生成的明文密码不能写入任何日志（仅在响应 JSON 中一次性返回）
  - 必须向 `app_access_log` 写入审计记录：操作人 uid、目标员工 id、动作=reset_password、时间戳
- 任务目的: 实现 F5 重置密码功能（PRD §F5 重置密码功能）
- 实现入口: `modules/home/controllers/rbac/StaffController.php:114`（actionStatus 后追加 actionResetPassword）
- 期望行为:
  - 新增 `actionResetPassword($id)`：POST only，校验自身不能重置自己密码，随机生成 8 位密码（字母+数字混合），使用现有密码加密方式存储（调用 `Staff::setPassword()` 或等价方法），写 app_access_log，返回 JSON `{"success":true,"password":"XXXXXXXX"}`
- 范围边界:
  - 必须: 响应 Content-Type 为 `application/json`，密码字段名为 `password`
  - 不能: 通过邮件发送新密码
  - 不做: 前端员工列表视图中「最后登录时间」列和「重置密码」按钮 UI（属于 home 模块视图，本 task 仅做 Controller action）
- 验收标准:
  1. `grep -n "actionResetPassword\|reset_password\|app_access_log" modules/home/controllers/rbac/StaffController.php` → 各命中 ≥1 次
  2. `grep -n "setPassword\|login_pwd\|login_salt" modules/home/controllers/rbac/StaffController.php` → 命中密码加密调用
  3. `grep -n "user->id\|自己" modules/home/controllers/rbac/StaffController.php` → 命中自身校验逻辑
  4. `php -l modules/home/controllers/rbac/StaffController.php` → 无语法错误

---

## task-25 · 创建 P1 迁移文件：首页管理表 + P1 RBAC seed（P1）

- 状态: pending
- 依赖: task-06
- 文件范围:
  - `migrations/m260624_001600_create_homepage_tables.php` (新建)
  - `migrations/m260624_001700_seed_homepage_rbac_actions.php` (新建)
- 关键约束:
  - 不能修改任何已有迁移文件
  - `m260624_001600` 在同一文件创建 6 张表：homepage_banner/homepage_stats/homepage_process/homepage_advantage/client_case/factory_info/factory_image（共 7 张）
  - `safeDown()` 按依赖逆序 DROP 所有 7 张表
  - `m260624_001700` Seed 只插入 P1 范围（9 条）RBAC 权限
- 任务目的: 为 F7 首页管理（P1）提供数据库表和 RBAC 权限注册（design.md §2 P1 表和 PRD §F6 P1 权限清单）
- 实现入口: 新建
- 期望行为:
  - `m260624_001600` 创建 7 张表（含 client_case 的 is_top/layout_type 字段，factory_image 的 is_gallery 字段）；
  - `m260624_001700` INSERT 9 条权限记录：`/company/homepage/banner`、`stats`、`process`、`advantage`、`factory`；`/company/case/index`、`create`、`update`、`delete`
- 范围边界:
  - 必须: P1 task 严格在 P0 全部任务完成后才开始（task-25 依赖 task-06 而非所有 P0 task，但工程上应 P0 验收后启动）
  - 不能: 修改 P0 迁移文件
  - 不做: 在此 task 创建 PHP 模型或控制器
- 验收标准:
  1. `grep -c "homepage_banner\|homepage_stats\|client_case\|factory_image" migrations/m260624_001600_create_homepage_tables.php` → 输出 ≥ 4
  2. `grep -c "company/homepage\|company/case" migrations/m260624_001700_seed_homepage_rbac_actions.php` → 输出 ≥ 9
  3. `grep -n "safeDown" migrations/m260624_001600_create_homepage_tables.php` → 命中 7 次 dropTable

---

## task-26 · 创建 P1 Homepage AR 模型（P1）

- 状态: pending
- 依赖: task-25
- 文件范围:
  - `modules/company/models/HomepageBanner.php` (新建)
  - `modules/company/models/HomepageStats.php` (新建)
  - `modules/company/models/HomepageProcess.php` (新建)
  - `modules/company/models/HomepageAdvantage.php` (新建)
  - `modules/company/models/ClientCase.php` (新建)
- 关键约束:
  - 不能修改 P0 已有模型文件
  - `ClientCase.php` 必须包含保存前校验 `is_top=1` 的总数不超过 6 条（服务端，不含当前记录）
  - 不能将模型放到 `common/models/` 目录
- 任务目的: 为 F7 首页管理提供 AR 模型（design.md §2 P1 模型清单前 5 个）
- 实现入口: 新建
- 期望行为: 5 个 AR 模型，各自 tableName 映射对应表；ClientCase rules 含 title/image 必填；ClientCase `beforeSave()` 中若 is_top=1 则 COUNT 查库不超过 6 条（排除自身 id）
- 范围边界:
  - 必须: ClientCase 中 is_top 上限检查在 beforeSave 中实现，超出时 addError 并 return false
  - 不能: 在模型中执行 HTML 净化
  - 不做: 控制器和视图
- 验收标准:
  1. `grep -n "homepage_banner\|tableName" modules/company/models/HomepageBanner.php` → 命中 'homepage_banner'
  2. `grep -n "is_top\|6\|beforeSave" modules/company/models/ClientCase.php` → 命中 is_top 上限逻辑
  3. `php -l modules/company/models/ClientCase.php && php -l modules/company/models/HomepageBanner.php` → 无语法错误

---

## task-27 · 创建 P1 Factory AR 模型 + HomepageController + CaseController（P1）

- 状态: pending
- 依赖: task-26
- 文件范围:
  - `modules/company/models/FactoryInfo.php` (新建)
  - `modules/company/models/FactoryImage.php` (新建)
  - `modules/company/controllers/HomepageController.php` (新建)
  - `modules/company/controllers/CaseController.php` (新建)
- 关键约束:
  - 不能修改 P0 已有控制器文件
  - `HomepageController::actionBanner` 等 5 个 action 必须继承 StaffBaseController 的 RBAC 校验
  - `CaseController` 图片上传须调用现有 UploadController 接口，不重复实现上传逻辑
- 任务目的: 为 F7 首页管理提供工厂模型和后台控制器（design.md §2 P1 控制器和 HomepageController/CaseController）
- 实现入口: 新建
- 期望行为:
  - `FactoryInfo.php/FactoryImage.php`：AR 模型，对应 factory_info/factory_image 表；
  - `HomepageController`：5 个 action（banner/stats/process/advantage/factory），各支持 GET 展示和 POST 保存，RBAC 鉴权；
  - `CaseController`：CRUD（index/create/update/delete），is_top 写入时后端依赖 ClientCase::beforeSave 的上限校验
- 范围边界:
  - 必须: 5 个 Homepage action URL 与 RBAC seed 中注册的 URL 完全一致
  - 不能: 在控制器中重复实现图片上传逻辑
  - 不做: P1 前台视图数据库化（在 task-28 中完成）
- 验收标准:
  1. `grep -n "actionBanner\|actionStats\|actionProcess\|actionAdvantage\|actionFactory" modules/company/controllers/HomepageController.php` → 各命中 1 次
  2. `grep -n "actionIndex\|actionCreate\|actionUpdate\|actionDelete" modules/company/controllers/CaseController.php` → 各命中 1 次
  3. `php -l modules/company/controllers/HomepageController.php && php -l modules/company/controllers/CaseController.php` → 无语法错误

---

## task-28 · 创建 P1 后台视图（Homepage 和 Case）（P1）

- 状态: pending
- 依赖: task-27
- 文件范围:
  - `modules/company/views/homepage/banner.php` (新建)
  - `modules/company/views/homepage/stats.php` (新建)
  - `modules/company/views/homepage/process.php` (新建)
  - `modules/company/views/homepage/advantage.php` (新建)
  - `modules/company/views/homepage/factory.php` (新建)
- 关键约束:
  - 不能在视图中直接查数据库
  - `stats.php` 必须支持固定 4 条 inline 编辑（表格每行可编辑 label 和 value）
  - 图片上传交互须调用 `/company/upload/image` 接口
- 任务目的: 为 F7 首页管理提供所有后台管理视图（PRD §F7 功能说明）
- 实现入口: 新建
- 期望行为:
  - `banner.php`：轮播横幅列表（缩略图/标题/副标题/链接/排序/状态/操作），含新增和排序功能；
  - `stats.php`：固定 4 条 inline 编辑表格；
  - `process.php`/`advantage.php`：CRUD 列表+表单；
  - `factory.php`：基础信息单表单 + 多图上传（is_gallery 开关）
- 范围边界:
  - 必须: 所有 POST 表单含 CSRF token
  - 不能: 在视图中使用 eval()
  - 不做: 客户案例视图（CaseController 视图在此 task 中也创建，但分离为 case/ 子目录）
- 验收标准:
  1. `ls modules/company/views/homepage/` → 输出 banner.php stats.php process.php advantage.php factory.php
  2. `grep -n "upload/image\|company/upload" modules/company/views/homepage/banner.php` → 命中图片上传调用
  3. `php -l modules/company/views/homepage/stats.php && php -l modules/company/views/homepage/factory.php` → 无语法错误
