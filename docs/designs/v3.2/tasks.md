# Tasks - v3.2

## task-01 · 更新认证配置节（params.php 删废弃项 + params-local.php 新增项）

- 状态: done
- 依赖: 无
- 文件范围:
  - config/params.php
  - config/params-local.php
- 关键约束:
  - 不能删除 params.php 中 captchaCookieName、applicationCookieName、tokenExpire、rememberExpire、captchaExpire 等其他 auth 配置项
  - 敏感盐值与环境相关配置全部写入 params-local.php，不进 params.php
- 任务目的: 为 MD5 legacy SSO 方案新增所需配置项，废弃 HMAC-SHA256 的 authTokenSalt；敏感/环境相关值走 params-local.php（gitignored）
- 实现入口:
  - config/params.php:34（authTokenSalt 行，删除）
  - config/params-local.php（auth 节，新增四个键）
- 期望行为:
  - `params.php`：删除 `authTokenSalt` 键
  - `params-local.php`：在 auth 节新增 `authCookieName`（值 `'staff_auth'`）、`cookieDomain`（值 `''`）、`cookieHardcodedSalt`（值 `'dm3HsNYz3Uy46Rjg'`）、`loginSaltLength`（值整数 `32`）；若 auth 节不存在则新建
- 范围边界:
  - 必须: params-local.php 的 auth 节通过 array_replace_recursive 覆盖 params.php 对应键（现有合并逻辑已支持，无需改动 web.php 合并代码）
  - 不能: 在 params.php 中写入 cookieHardcodedSalt、cookieDomain、loginSaltLength 等新键
  - 不做: 不修改 web.php、StaffAuthComponent.php 等其他文件
- 验收标准:
  1. `grep -n "authTokenSalt" config/params.php` → 无输出
  2. `grep -n "cookieHardcodedSalt" config/params-local.php` → 输出包含 `dm3HsNYz3Uy46Rjg` 的行
  3. `grep -n "loginSaltLength" config/params-local.php` → 输出包含 `32` 的行
  4. `grep -n "authCookieName" config/params-local.php` → 输出包含 `staff_auth` 的行

---

## task-02 · 更新 StaffAuthComponent 属性声明与 web.php 组件配置

- 状态: done
- 依赖: task-01
- 文件范围:
  - common/components/StaffAuthComponent.php
  - config/web.php
- 关键约束:
  - 不能删除 loginUrl、forbiddenUrl、applicationUrl、captchaCookieName、applicationCookieName、tokenExpire、rememberExpire、captchaExpire 等已有属性
  - 不能修改 StaffAuthService.php 或其他 Service 文件
- 任务目的: 使组件层能透传新增的 cookieDomain、cookieHardcodedSalt、loginSaltLength 属性至 StaffAuthService，同时移除已废弃的 authTokenSalt 属性
- 实现入口: common/components/StaffAuthComponent.php:18（authTokenSalt 属性，行 18）；config/web.php:34-46（staffAuth 组件配置块）
- 期望行为: StaffAuthComponent 新增 `public string $cookieDomain`、`public string $cookieHardcodedSalt`、`public int $loginSaltLength` 三个公共属性，删除 `public string $authTokenSalt` 属性；web.php 的 staffAuth 配置块对应新增三个键的传参，删除 authTokenSalt 的传参
- 范围边界:
  - 必须: StaffAuthComponent.php 的属性变更与 web.php 的 staffAuth 配置键保持一一对应
  - 不能: 在 StaffAuthComponent 中实现任何业务逻辑（该组件仅做属性声明与透传）
  - 不做: 不修改 StaffAuthService.php 内部对这些属性的使用逻辑（属于 task-05）
- 验收标准:
  1. `grep -n "cookieHardcodedSalt" common/components/StaffAuthComponent.php` → 输出含属性声明的行
  2. `grep -n "authTokenSalt" common/components/StaffAuthComponent.php` → 无输出
  3. `grep -n "cookieHardcodedSalt" config/web.php` → 输出含 params['auth']['cookieHardcodedSalt'] 的行
  4. `grep -n "authTokenSalt" config/web.php` → 无输出

---

## task-03 · 修改 Staff::setPassword() 为 MD5 legacy 算法

- 状态: pending
- 依赖: task-01
- 文件范围:
  - common/models/rbac/Staff.php
- 关键约束:
  - 不能修改 Staff 模型的其他方法（如 validatePassword、findByUsername 等）
  - 不能移除 login_salt 字段的属性声明（行 25），只能改变其赋值行为
  - 不能依赖外部 Service 层方法，setPassword 自包含实现
- 任务目的: 将密码写入端从 bcrypt（generatePasswordHash）切换为 MD5 legacy 公式 `md5(plainPassword + md5(login_salt))`，与 cms_v2 对齐
- 实现入口: common/models/rbac/Staff.php:133-137（setPassword 函数体）
- 期望行为: `setPassword($password)` 执行后：若 `$this->login_salt` 为空则先调用 `Yii::$app->security->generateRandomString(Yii::$app->params['auth']['loginSaltLength'])` 生成并赋值；然后计算 `$this->login_pwd = md5($password . md5($this->login_salt))`；**不再**调用 `generatePasswordHash()`，**不再**将 login_salt 置空
- 范围边界:
  - 必须: login_salt 长度通过 `params['auth']['loginSaltLength']` 读取（值为 32），与 cookie 验证端保持一致
  - 不能: 修改 validatePassword() 或其他方法；不能在 setPassword 中调用任何 Service 类
  - 不做: 不做存量 bcrypt 账号兼容（存量账号失效属预期，由运营操作）
- 验收标准:
  1. `grep -n "generatePasswordHash" common/models/rbac/Staff.php` → 无输出（该调用已删除）
  2. `grep -n "login_salt = ''" common/models/rbac/Staff.php` → 无输出（不再置空）
  3. `grep -n "md5(" common/models/rbac/Staff.php` → 输出包含双层 md5 调用的行
  4. `grep -n "loginSaltLength" common/models/rbac/Staff.php` → 输出含 params 读取的行

---

## task-04 · 简化 StaffPasswordService 为仅 MD5 legacy 验证

- 状态: pending
- 依赖: task-03
- 文件范围:
  - common/services/auth/StaffPasswordService.php
- 关键约束:
  - 不能修改 validateStaffPassword() 方法签名（调用方不变）
  - 不能删除 validateLegacyHash() 方法（保留其实现逻辑）
  - 不能引入任何新的 Yii 密码哈希方法调用
- 任务目的: 移除双验证链中的 bcrypt 分支，使密码验证只走 MD5 legacy 路径，消除过渡期混存状态
- 实现入口: common/services/auth/StaffPasswordService.php:19-30（validateHash 函数体，行 25 的 validateYiiHash 调用和行 29 的 validateLegacyHash 调用）
- 期望行为: `validateHash()` 方法体只保留 `validateLegacyHash()` 调用并直接返回其结果；`validateYiiHash()` 方法可删除或保留但不被调用；`validateStaffPassword()` 行为不变（仍调用 validateHash）
- 范围边界:
  - 必须: validateStaffPassword() 方法签名和对 validateHash() 的调用保持不变
  - 不能: 引入 bcrypt 回落兼容逻辑（哪怕作为注释代码保留调用路径）
  - 不做: 不修改 Staff 模型或其他 Service 文件
- 验收标准:
  1. `grep -n "validateYiiHash" common/services/auth/StaffPasswordService.php` → 无输出（调用已删除）或仅含方法定义行（若保留定义但不调用，则 validateHash 体内无该调用）
  2. `grep -n "validateLegacyHash" common/services/auth/StaffPasswordService.php` → 输出含调用的行（存在于 validateHash 中）
  3. `grep -n "validateStaffPassword" common/services/auth/StaffPasswordService.php` → 方法定义行存在且签名未变

---

## task-05 · 重写 StaffAuthService 的 Token 生成、Cookie 写入与 Cookie 验证逻辑

- 状态: pending
- 依赖: task-01, task-02, task-03, task-04
- 文件范围:
  - common/services/auth/StaffAuthService.php
- 关键约束:
  - 不能修改该文件中与认证 Cookie 无关的其他方法（如登录流程的 login()、logout()、captcha 相关方法等）
  - 不能保留任何 HMAC-SHA256 或 hash_hmac 计算逻辑
  - token 比对必须使用 hash_equals() 而非 == 或 ===
- 任务目的: 将 Cookie value 的生成与验证从 HMAC-SHA256+base64 payload 方案完整切换为 MD5 legacy 方案，使 icp_platform 与 cms_v2 共享同一 Cookie 实现 SSO
- 实现入口:
  - generateAuthToken(): common/services/auth/StaffAuthService.php:318-333
  - issueAuthCookie(): common/services/auth/StaffAuthService.php:221-243
  - resolveCurrentIdentity(): common/services/auth/StaffAuthService.php:258-316
  - encodeCookieValue(): common/services/auth/StaffAuthService.php:478-481
  - decodeCookieValue(): common/services/auth/StaffAuthService.php:483-501
  - 常量 COOKIE_VERSION: 行 19；TOKEN_ALGO: 行 20；属性 authTokenSalt: 行 28
- 期望行为:
  - `generateAuthToken(Staff $staff)`: 返回 `md5($this->cookieHardcodedSalt . '-' . $staff->login_name . '-' . $staff->login_pwd . '-' . $staff->login_salt . '-' . $staff->status) . $staff->login_salt`（32位md5 + login_salt 直接拼接，无分隔符）
  - `issueAuthCookie()`: 写 Cookie 时增加 `domain` 字段，值取 `$this->cookieDomain`
  - `resolveCurrentIdentity()`（或等价 Cookie 验证方法）：读取 Cookie value，截取末尾 `$this->loginSaltLength`（32）位为 login_salt，按 login_salt 查 Staff，重算 token 后用 hash_equals 比对前32位；任一步骤失败则返回 null/未认证
  - `encodeCookieValue()`、`decodeCookieValue()` 方法：删除（新格式无需 base64 编解码）
  - `COOKIE_VERSION`、`TOKEN_ALGO` 常量、`authTokenSalt` 属性：删除
- 范围边界:
  - 必须: 按 login_salt 查 Staff 的数据库查询仅命中唯一记录（login_salt 为空时不得用于查询，需防御性检查）；Cookie domain 从 `$this->cookieDomain` 读取
  - 不能: 保留任何 hash_hmac、base64UrlEncode/Decode 调用；不能在 Cookie value 中携带结构化 payload（uid、json等）
  - 不做: 不修改 staff 表结构或添加 login_salt 索引（索引属运维操作，超出本 task 范围）；不修改 login()、logout() 等业务流程方法
- 验收标准:
  1. `grep -n "hash_hmac" common/services/auth/StaffAuthService.php` → 无输出
  2. `grep -n "encodeCookieValue\|decodeCookieValue" common/services/auth/StaffAuthService.php` → 无输出（方法已删除）
  3. `grep -n "COOKIE_VERSION\|TOKEN_ALGO\|authTokenSalt" common/services/auth/StaffAuthService.php` → 无输出
  4. `grep -n "hash_equals" common/services/auth/StaffAuthService.php` → 输出至少一行（token 比对处）
  5. `grep -n "cookieHardcodedSalt\|login_salt\|loginSaltLength" common/services/auth/StaffAuthService.php` → 输出三个字段均被引用的行
  6. `grep -n "'domain'" common/services/auth/StaffAuthService.php` → 输出含 cookieDomain 赋值的行
