# PRD · v3.2

## 功能概述

本版本将 icp_platform 的员工登录体系与 cms_v2 统一：放弃现有 bcrypt 密码哈希与自有 HMAC-SHA256 cookie token，改为与 cms_v2 完全一致的 MD5 legacy 方案，使员工在 cms_v2 中登录后，携带同一 cookie 跳转至 icp_platform 时无需二次登录，实现单点登录（SSO）直通。

---

## 用户故事

**场景：内部员工从 cms_v2 跳转至 icp_platform**

> 作为一名已在 cms_v2 完成登录的内部员工，当我点击 infosec 入口链接跳转到 icp_platform 时，页面应直接进入已登录状态，无需再输入账号密码；两套系统共用同一条 cookie，体验与使用同一系统无异。

**场景：在 icp_platform 中直接登录**

> 作为一名员工，我在 icp_platform 登录页输入账号密码后，系统按 MD5 legacy 规则验证身份并写入与 cms_v2 格式一致的 cookie，登录成功后 cms_v2 侧也可识别该 cookie，无需额外操作。

---

## 功能详细说明

### 1. 统一密码加密算法（MD5 Legacy）

**现状**：`Staff::setPassword()` 调用 `Yii::$app->security->generatePasswordHash()`，使用 bcrypt。

**目标**：切换为 cms_v2 的 MD5 legacy 公式：

```
login_pwd = md5(plainPassword + md5(login_salt))
```

**变更点**：

- `Staff::setPassword(string $password)` — 生成随机 `login_salt`（若为空），然后计算 `md5($password . md5($this->login_salt))` 并写入 `login_pwd`。
- `StaffPasswordService::validateStaffPassword()` — 移除 bcrypt 分支与 legacy 回落逻辑，只保留 MD5 legacy 验证。
- **不做存量兼容**：现有 bcrypt 密码在本次切换后将全部失效；存量账号须通过重置密码流程重新写入 MD5 hash。

**边界条件**：

- `login_salt` 为空时须先自动生成（`Yii::$app->security->generateRandomString()`），再计算 hash。
- 密码长度、复杂度校验保持现有规则不变。

---

### 2. 统一 Cookie 格式（cms_v2 规范）

**现状**：`StaffAuthService` 使用 `hash_hmac('sha256', ...)` 生成 token，cookie 名为 `icp_staff_auth`，与 cms_v2 cookie 完全不兼容。

**目标**：cookie value 格式与 cms_v2 一致：

```
cookieValue = md5(HARDCODED_SALT . "-" . login_name . "-" . login_pwd . "-" . login_salt . "-" . status) . login_salt
```

其中：
- `HARDCODED_SALT`：`dm3HsNYz3Uy46Rjg`，提取至 `params.php` 的 `auth.cookieHardcodedSalt` 配置项，方便多环境覆盖。
- `login_pwd`：数据库中存储的已哈希值（MD5 legacy 结果）。
- `status`：staff 记录的 `status` 字段值。
- 最终 value = token（32位 md5）拼接 `login_salt`（直接追加，无分隔符），共 32 + len(login_salt) 字节。

**Cookie 元数据对齐**：

| 属性 | 目标值 | 配置位置 |
|---|---|---|
| `name` | 与 cms_v2 一致（如 `staff_auth`） | `params.auth.authCookieName` |
| `domain` | 与 cms_v2 共享（如 `.example.com`） | `params.auth.cookieDomain` 或环境变量 |
| `httpOnly` | `true` | 保持不变 |
| `secure` | 视连接自动判断 | 保持不变 |
| `sameSite` | `LAX` | 保持不变 |

**变更点**：

- `StaffAuthService::generateAuthToken()` — 改为上述 MD5 公式。
- `StaffAuthService` 中写 cookie 时追加 `domain` 配置。
- 移除 `COOKIE_VERSION`、`TOKEN_ALGO`、`authTokenSalt` 等 HMAC-SHA256 相关常量与属性。

---

### 3. Cookie 验证逻辑（按 login_salt 查 Staff）

**现状**：cookie 解析方式与新格式不兼容。

**目标**：

1. 读取 cookie value，截取末 `len(login_salt)` 字节为 `login_salt`（约定 `login_salt` 长度固定，或通过尝试数据库查询确认）。
2. 按 `login_salt` 查询 `staff` 表，取出 `login_name`、`login_pwd`、`status`。
3. 重新计算期望 token：`md5(HARDCODED_SALT . "-" . login_name . "-" . login_pwd . "-" . login_salt . "-" . status)`。
4. 比较计算结果与 cookie value 前 32 位，一致则认证通过。
5. 任一步骤失败（staff 不存在、状态非正常、token 不匹配）均视为未认证。

**变更点**：

- `StaffAuthService::validateAuthCookie()` / `getUserFromCookie()`（或现有等价方法）改为上述流程。
- `login_salt` 长度：与 `Staff::setPassword()` 中生成的随机串长度一致（建议固定为 32 字节），写入 params 或常量。

---

### 4. 配置项整理

在 `config/params.php` 的 `auth` 节新增/修改以下字段：

```php
'auth' => [
    'authCookieName'      => env('CMS_AUTH_COOKIE_NAME', 'staff_auth'),  // 与 cms_v2 对齐
    'cookieDomain'        => env('AUTH_COOKIE_DOMAIN', ''),              // 共享域
    'cookieHardcodedSalt' => env('AUTH_COOKIE_SALT', 'dm3HsNYz3Uy46Rjg'), // MD5 拼接用固定盐
    'loginSaltLength'     => 32,                                         // login_salt 生成长度
    // 以下废弃，可保留注释或直接删除
    // 'authTokenSalt'    => '',  // 已废弃，原 HMAC-SHA256 用
],
```

---

## 非功能需求

### 安全

- MD5 为弱哈希算法，本次引入仅为与 cms_v2 保持 SSO 兼容，属已知技术债务；中长期应推动 cms_v2 一并升级至更强算法（不在本版本范围内）。
- `cookieHardcodedSalt` 应通过环境变量注入，不得硬编码在版本库中（现有 `dm3HsNYz3Uy46Rjg` 在切换至环境变量后须从代码中移除）。
- cookie 写入仍保持 `httpOnly=true`，防止 XSS 读取。

### 兼容性

- **存量 bcrypt 密码**：本版本不做回落兼容，存量账号密码全部失效；需配套运营/后台提供"强制重置密码"入口或批量脚本。
- **cms_v2 侧**：不改动，零风险。

### 可观测性

- 登录失败（token 不匹配、staff 不存在）须在现有日志体系中记录 `login_name` 或 `login_salt`（脱敏）及失败原因，便于排查 SSO 问题。

### 可维护性

- `HARDCODED_SALT` 提取至配置后，未来若两套系统协商更换盐值，只需改环境变量，无需改代码。
