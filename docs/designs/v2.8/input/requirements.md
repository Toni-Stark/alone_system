## 增加违规图片上传接口

- 来源: Gitea #59
- 描述：迁移 cms_v2 中信安漏覆盖违规截图上传相关能力，在当前项目提供截图保存接口和七牛云上传令牌接口，用于上传并记录违规研判图片。
- issue整理:
  - 做什么：新增 `/icp/infosec/dns/screenshot` 截图保存接口，接收 `id` 与 `upload_img` 并更新 `infosec_dns.audit_image_url`、`image_status`；新增 `/home/icp/upload/token` 接口，返回七牛云上传令牌 `uptoken`；在 infosec 数据提交接口中支持提交截图信息。
  - 边界：接口规则参考 cms_v2 保持不变；七牛上传令牌获取接口是公共路由；截图保存仍以 `InfosecDns` 记录为目标；`bucket=violation` 时按 cms_v2 切换到专用商户并改用 default bucket，`bucket=not-record` 时使用专用商户；七牛可变配置不能写入 `params.php`，应延续当前配置边界放入 `params-local.php` 或现有本地配置体系；infosec 提交接口支持截图时，直接保存上传后的 `upload_img` 到 `audit_image_url`，不做 URL 转换，并同步维护 `image_status`。
  - 最终决策：按 cms_v2 `/icp/infosec/dns/screenshot` 的数据保存规则与 `/home/icp/upload/token` 迁移两个接口；`screenshot` 不需要 GET 返回上传弹窗；路由语义、bucket 规则、返回结构和截图状态更新规则保持不变；infosec 提交接口也要支持上传截图，直接将上传后的 `upload_img` 保存到当前记录。

## infosec 提交接口支持截图

- 来源: Gitea #59
- 描述：在当前 infosec 数据提交入口中支持上传/提交违规截图，使外部提交数据时可以一并带上截图并写入对应信安漏覆盖记录。
- issue整理:
  - 做什么：扩展 `/api/infosec/received` 与 `/api/icp/infosec/received` 这类 infosec 提交入口，支持接收截图字段；当前已有 `audit_image_url`、`image_url`、`screenshot_url` 等别名，应补充支持七牛上传后的 `upload_img`，并直接写入 `audit_image_url`。
  - 边界：提交接口不负责返回上传页面；上传令牌仍由 `/home/icp/upload/token` 获取；提交接口不做七牛 object key 到访问 URL 的转换；有 `upload_img` 时直接保存到 `audit_image_url` 并设置 `image_status=1`。
  - 最终决策：infosec 提交接口要能随业务数据一起提交截图，直接保存上传后的 `upload_img`，避免只能通过单独的截图保存接口补录图片。
