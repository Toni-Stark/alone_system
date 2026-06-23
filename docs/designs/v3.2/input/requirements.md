## 员工登录体系嫁接（cms_v2 → icp_platform SSO）

- 描述：当员工在 cms_v2 中已登录并命中 infosec 入口时，携带同一 cookie 直接跳转到 icp_platform 并自动完成身份验证，无需二次登录；两套系统共用同一套员工登录体系，cookie 名、domain、格式、token 算法完全一致。
- issue整理:
  - 做什么：统一两系统密码加密方式为 cms_v2 的 MD5 legacy（`md5(pwd + md5(salt))`），统一 cookie 格式为 cms_v2 现有格式（`md5(hardcoded_salt-login_name-login_pwd-login_salt-status)` 拼接 `login_salt`），icp_platform 按 `login_salt` 查 staff 并验 token；不处理存量 bcrypt 密码兼容，直接切换
  - 边界：仅改 icp_platform 侧（`Staff::setPassword`、`StaffAuthService` 的 cookie 生成与验证逻辑、`StaffPasswordService`）；cms_v2 不动；cookie name 与 domain 由配置对齐，hardcoded salt 与 cms_v2 保持一致（`dm3HsNYz3Uy46Rjg`，可提取到 params 配置）
  - 最终决策：退回 MD5 legacy，不保留 bcrypt 回落，新设密码全用 `md5(pwd + md5(salt))`
- 来源: Gitea #69
