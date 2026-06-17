# 设计文档 · v3.2 · SSO 单点登录统一（MD5 Legacy 方案）

## 1. 整体方案概述

将 icp_platform 的密码哈希与 Cookie 生成逻辑，从现有的 bcrypt + HMAC-SHA256 体系，切换为与 cms_v2 完全一致的 MD5 legacy 方案。具体做法是：在密码写入端（`Staff::setPassword`）和验证端（`StaffPasswordService`）统一公式为 `md5(plainPassword + md5(login_salt))`，在 Cookie 生成端（`StaffAuthService::generateAuthToken`）将 payload+HMAC 格式替换为 `md5(HARDCODED_SALT-login_name-login_pwd-login_salt-status) + login_salt` 的拼接字符串，Cookie 名称和 domain 与 cms_v2 对齐；Cookie 验证端通过截取末尾 `login_salt`（固定32位）反查数据库，重算 token 后做等值比对。选择该方案的唯一理由是 SSO 兼容性——cms_v2 已确定沿用 MD5 legacy，本版本以零改动 cms_v2 侧为约束，在 icp_platform 单侧完成切换。

---

## 2. 涉及模块与改动范围

| 文件路径 | 操作 | 改动方向 |
|---|---|---|
| `common/models/rbac/Staff.php` | **修改** | `setPassword()` 中删除 `generatePasswordHash()` 调用，改为生成/复用 `login_salt` 并写入 MD5 legacy hash；`login_salt` 不再被置空 |
| `common/services/auth/StaffPasswordService.php` | **修改** | `validateHash()` 删除 bcrypt 分支（`validateYiiHash()`），只保留 `validateLegacyHash()`；`validateStaffPassword()` 不变 |
| `common/services/auth/StaffAuthService.php` | **修改** | `generateAuthToken()` 替换为 MD5 legacy 公式；`issueAuthCookie()` 新增 `domain` 字段写入；`resolveCurrentIdentity()`（Cookie 验证）改为按 `login_salt` 查 Staff + 重算 token 比对；删除 `COOKIE_VERSION`、`TOKEN_ALGO`、`authTokenSalt` 常量及 `encodeCookieValue`/`decodeCookieValue` 方法 |
| `config/params.php` | **修改** | `auth` 节新增 `authCookieName`（改值）、`cookieDomain`、`cookieHardcodedSalt`、`loginSaltLength`；废弃 `authTokenSalt` |
| `config/web.php` | **修改** | `staffAuth` 组件配置删除 `authTokenSalt` 传参，新增 `cookieDomain`、`cookieHardcodedSalt`、`loginSaltLength` 传参 |
| `common/components/StaffAuthComponent.php` | **修改** | 新增对应属性的声明与透传，删除 `authTokenSalt` 属性 |

---

## 3. 数据设计

不涉及，跳过。

数据库 `staff` 表结构不变（`login_pwd`、`login_salt`、`status` 字段均已存在）。存量 bcrypt 密码在切换后失效，账号需通过重置密码写入 MD5 hash，属运营操作，不需要 DDL 变更。

---

## 4. 接口设计

不涉及，跳过。

本次变更均为内部认证逻辑，不新增/修改任何对外 HTTP API 路由或请求/响应格式。

---

## 5. 关键技术决策

### 5.1 Cookie value 格式：拼接字符串 vs 结构化 payload

**选 md5+login_salt 拼接，不选 base64(json)+HMAC**

cms_v2 的 Cookie 格式是固定的 `md5(...) + login_salt`，要实现 SSO 直通，icp_platform 读到的 Cookie 必须能按 cms_v2 算法验证，写出的 Cookie 也必须能被 cms_v2 识别。唯一的办法是完全对齐格式，没有中间方案。

### 5.2 Cookie 验证时如何定位 Staff：按 login_salt 查询

**选按 login_salt 查 Staff，不选按 uid 或 login_name**

新格式的 Cookie value 中不再携带结构化 payload（uid/login_name 等），只有 `32位md5 + login_salt`。`login_salt` 在数据库中是唯一索引（或业务上唯一），可作为查找 Staff 的 key。`staff` 表需要在 `login_salt` 列上有索引（若无，需在实现时评估是否补建；但因存量 bcrypt 账号的 `login_salt` 为空，索引选择性良好）。

### 5.3 login_salt 长度固定为 32 字节

cookie value 末尾截取 `login_salt` 依赖长度固定。`generateRandomString(32)` 生成的 Base64 字符集字符串长度固定，截取时无需分隔符。该长度写入 `params.auth.loginSaltLength = 32`，`setPassword()` 与 cookie 验证两处均从同一配置读取，保持一致。

### 5.4 HARDCODED_SALT 提取至环境变量

`dm3HsNYz3Uy46Rjg` 为 cms_v2 沿用的既有值，直接硬编码会在代码库中留下可被搜索的密钥。通过 `env('AUTH_COOKIE_SALT', 'dm3HsNYz3Uy46Rjg')` 读取，生产环境通过环境变量注入，代码中的默认值仅用于开发/测试环境的初始启动，上线前须通过配置管理系统覆盖。

### 5.5 不做 bcrypt 回落兼容

`StaffPasswordService::validateHash()` 当前有 bcrypt → MD5 legacy 双验证链。切换后删除 bcrypt 分支（`validateYiiHash()`），只保留 `validateLegacyHash()`。选择不兼容的原因：保留 bcrypt 分支会造成"部分账号用旧密码仍可登录，但 Cookie 格式已是新格式"的过渡状态，SSO 场景下新旧格式混存难以排查；配套运营提供批量重置入口，风险可控。

### 5.6 Token 比对仍使用 hash_equals

虽然 MD5 legacy 方案本身使用明文比较也不会加剧安全问题（MD5 已弱），但保持 `hash_equals()` 是防御性编程习惯，防止未来算法升级时遗漏改动。

---

## 6. 风险与注意事项

### 6.1 存量账号密码全部失效

切换上线瞬间，所有 `login_pwd` 为 bcrypt 格式的员工账号均无法登录。**必须**在上线前协调以下事项：
- 后台"强制重置密码"入口或批量更新脚本就绪。
- 通知所有员工账号需重置（或由管理员批量赋予临时密码）。
- 上线时间窗口选择业务低峰期。

### 6.2 login_salt 为空的存量账号

现有 bcrypt 账号的 `login_salt` 字段为空字符串（`setPassword()` 会置空）。在 Cookie 验证时，按空 `login_salt` 查 Staff 会命中多条记录或无法唯一定位，引发逻辑错误。这些账号在重置密码后会生成非空 `login_salt`，恢复正常；但需确认 `staff` 表 `login_salt` 列无"空字符串唯一约束"（否则重置密码时批量操作会冲突）。

### 6.3 Cookie 名称变更导致现有登录态失效

`authCookieName` 从 `icp_staff_auth` 改为与 cms_v2 一致的值（如 `staff_auth`）。上线后所有在线用户的旧 Cookie 立即失效，需重新登录。这是预期行为，但需在发布说明中告知。

### 6.4 cookie domain 配置风险

`cookieDomain` 设为共享父域（如 `.example.com`）后，Cookie 对该域下所有子域可见，增大泄露面。确保 `httpOnly=true` 始终有效，且共享域下的其他服务不存在 XSS 漏洞可读取 Cookie。

### 6.5 login_salt 索引

Cookie 验证时需按 `login_salt` 查询 `staff` 表。若该列无索引，高并发下会产生全表扫描。实现前须确认索引状态，必要时补建（空值行可以排除在索引外，MySQL 默认行为）。

### 6.6 环境变量同步

生产、预发布、开发三个环境的 `AUTH_COOKIE_SALT` 和 `CMS_AUTH_COOKIE_NAME` 必须与 cms_v2 侧对应值完全一致，否则 SSO 验证失败。上线前通过配置管理系统核对并同步。

### 6.7 日志脱敏

登录失败日志记录 `login_salt` 或 `login_name` 时，`login_salt` 可直接记录（非明文密码），`login_name` 建议部分遮掩（如 `ab***@example.com`），与现有日志脱敏规范一致。
