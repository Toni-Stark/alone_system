## 信安漏覆盖给插件的接口实现

- 来源: Gitea #55
- 描述: 为信安漏覆盖数据提供 Chrome 插件联动接口：后台打开指定研判地址后，插件识别地址参数，在 background 中拉取待研判数据，并在研判完成后把结果提交回平台。
- issue整理:
  - 做什么: 参考 `cms_v2` 的 `/icp/verify/iframe?id=3658859&data_type=40&msg=FIND_IP_183.196.1.169&t=...` 和 `/icp/verification/data` 链路，在当前项目为 `InfosecDns` 增加插件研判打开地址、background 拉取接口和研判结果提交接口。
  - 边界: `data_type=40` 在旧系统中表示漏覆盖核查；当前项目只实现信安漏覆盖场景，不迁移旧 ICP 全量核查类型；接口必须设计签名验证，不沿用旧系统登录 token 作为唯一可信凭证；服务端不能信任请求体里的商户信息。
  - 最终决策: 插件需要两个服务端能力：一是通过打开地址参数拉取待研判数据，二是提交插件研判结果回平台，回传后更新漏覆盖记录的处理状态、业务状态、备注/实际检测信息，并返回稳定 JSON。
- 参考事实:
  - `cms_v2/modules/icp/controllers/infosec/DnsController.php` 会为漏覆盖数据生成 `/verify/iframe` 地址，参数包含 `id`、`data_type=40`、`msg=FIND_IP_<ip>`、`t=<token>`。
  - `cms_v2/modules/icp/controllers/VerifyController.php::actionIframe()` 根据 `data_type=40` 查询 `InfosecDns`，取 `domain_list` 第一项作为 `home_url/domain`，再渲染 iframe 页面。
  - `cms_v2/modules/icp/controllers/VerificationController.php::actionData()` 通过 `t` 恢复登录态后，根据 `id/data_type/msg` 返回插件需要的数据：`jxjm_id`、`jxjm_source`、`domain`、`home_url`、`msg`、`ip` 等。
  - `cms_v2/web/static/icp/js/verify/iframe.js` iframe 页面会通过 `postMessage` 与插件交互，插件回传页面信息或网络错误；旧系统的网络错误提交走 `/icp/verify/task-net-error` 或 audit-helper 类接口。
