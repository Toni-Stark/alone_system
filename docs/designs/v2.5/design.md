# 构建信安漏覆盖测试数据设计

## 1. 整体方案概述

本版本在现有信安漏覆盖链路上增加一套可重复执行的测试数据夹具能力：由 Yii console 命令负责生成确定性的覆盖矩阵，按商户拆分并通过 HTTP POST 调用现有 `/api/infosec/received` 或兼容路径 `/api/icp/infosec/received`，请求仍走 HMAC 鉴权、payload 解析、字段归一化、模型校验、唯一约束和入库服务；为满足状态、导出标记等列表验证场景，在接收链路中新增受配置保护的测试夹具状态字段白名单，仅对明确允许的测试 app key 生效。这样既能复用当前项目真实接收链路，又避免 console 命令默认直接写 `infosec_dns` 或依赖 `cms_v2` 运行时。

## 2. 涉及模块与改动范围

- 新建 `commands/InfosecDnsFixtureController.php`
  - 增加 `preview`、`send`、`duplicate`、`cleanup-plan` 命令。
  - `preview` 输出本次将发送的商户、批次、状态、地域、域名和验证目的摘要，不发请求。
  - `send` 按商户和批次将测试数据切分成不超过接收上限的请求，逐批签名后调用接收接口，并汇总 `OK`、`DUPLICATE`、失败项和返回 ID。
  - `duplicate` 只重放少量固定 `third_id` 样例，用于验证幂等重复接收返回，不生成新增记录。
  - `cleanup-plan` 只根据测试 `third_id` 区间、批次前缀和商户输出待清理条件与 SQL 建议，不默认执行删除。

- 新建 `common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php`
  - 生成固定基础数据集，默认控制在几十条，覆盖两个商户、多个运营商、省市、批次、空批次、IPv4、IPv6、未知 IP 类型、空端口、单端口、多端口、单域名、多域名、无域名、无协议域名、`http`、`https`、危险协议、无效 URL、导出状态、业务状态和处理状态。
  - 为每条样例保留 `purpose` 说明，用于 `preview`、命令输出和后续维护，不作为接收 payload 的业务字段。
  - `third_id` 使用固定区间，例如商户 A 为 `25000001` 起、商户 B 为 `25010001` 起；批次号统一使用 `V25-LC-*` 前缀，便于识别和清理。

- 新建 `common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php`
  - 封装 POST、HMAC 签名头、超时、响应 JSON 解析和错误归类。
  - 签名算法复用 `InfosecDnsApiAuthService::baseString()` 的语义：`METHOD`、路径、timestamp、nonce、raw body sha256 后再用 secret 做 HMAC-SHA256。
  - 每次请求使用新的 nonce，避免被重放保护拦截；兼容当前路径和旧路径开关。

- 新建 `common/services/infosec/fixture/InfosecDnsFixtureReportService.php`
  - 汇总发送结果、失败明细、重复项、每个商户影响条数、覆盖矩阵命中情况。
  - 对失败项输出 index、third_id、code、message，便于定位字段非法或签名失败。

- 修改 `common/services/infosec/InfosecDnsPayloadService.php`
  - 在默认字段白名单外增加测试夹具字段解析能力：`is_export`、`filter_status`、`status`。
  - 该能力必须由调用方显式传入 fixture mode；默认生产接收仍忽略这些字段。
  - 对状态字段使用 `InfosecDnsStatus::*Options()` 校验，非法值返回 `PARAM_INVALID`。

- 修改 `common/services/infosec/InfosecDnsReceiveService.php`
  - `receiveWithAuth()` 根据鉴权上下文判断当前 app key 是否允许夹具状态字段。
  - 保存字段白名单拆成普通字段和夹具状态字段；未授权时只保存普通字段。
  - 重复 `merchant_id + third_id` 仍返回 `DUPLICATE`，不更新已有记录，保持重复执行不会静默改写已被页面导出或处理过的数据。

- 修改 `common/services/infosec/InfosecDnsApiAuthService.php`
  - 支持从 client 配置读取 `allow_fixture_state_fields`，鉴权通过后回填到 auth context。
  - 该字段只描述当前 client 权限，不改变签名、商户白名单和 nonce 校验。

- 修改 `config/params.php`
  - 保留现有单 client 环境变量兼容。
  - 增加多 client 配置入口，例如 `ICP_PLATFORM_INFOSEC_API_CLIENTS_JSON`，用于同时配置两个测试商户 app key、secret、merchant_id、status 和 `allow_fixture_state_fields`。
  - 增加 `infosecDnsFixture` 配置：`enabled`、`baseUrl`、`receivePath`、`timeout`、`batchLimit`、`clients`，供 console 造数命令读取。

- 修改 `tests/infosec/InfosecDnsPayloadSmoke.php`
  - 增加默认模式忽略 `is_export`、`filter_status`、`status` 的静态/单元校验。
  - 增加 fixture mode 下状态字段可解析且非法枚举会失败的校验。

- 新建 `tests/infosec/InfosecDnsFixtureSmoke.php`
  - 校验基础数据集覆盖矩阵：商户数、运营商、省市、空批次、IP 类型、端口组合、域名组合、导出状态、业务状态、处理状态和默认日期窗口内外样例。
  - 校验命令切批数量不超过 `receiveBatchLimit`，并且每条样例同商户内 `third_id` 唯一。

- 修改 `docs/designs/v2.5/README.md`
  - 补充测试数据命令示例、必要环境变量、重复执行语义和清理建议。

## 3. 数据设计

不涉及，跳过。

## 4. 接口设计

### 接收测试数据

- 路径：`POST /api/infosec/received`
- 兼容路径：`POST /api/icp/infosec/received`
- 方法：`POST`
- 请求体：继续支持单条对象或数组批量；批量数量仍不得超过 `infosecApi.receiveBatchLimit`，缺省为 100。
- 鉴权：沿用现有 HMAC。请求必须携带 `X-App-Key`、`X-Timestamp`、`X-Nonce`、`X-Sign`，且 app key 必须在 `infosecApi.clients` 中启用。
- 夹具状态字段鉴权：只有全局 `infosecDnsFixture.enabled=true` 且当前 client 配置 `allow_fixture_state_fields=true` 时，接收链路才接受 `is_export`、`filter_status`、`status`；否则这些字段按普通未知字段处理并被忽略。

请求示例：

```json
[
  {
    "third_id": 25000001,
    "dns_index": "V25-LC-A-001",
    "batch_no": "V25-LC-202606-A",
    "check_date": "2026-06-04",
    "ip": "203.0.113.10",
    "ip_type": 4,
    "province_name": "浙江省",
    "city_name": "杭州市",
    "isp": "电信",
    "port_active_list": "80|443",
    "domain_list": "https://safe-v25.example.test|plain-v25.example.test",
    "is_export": 0,
    "filter_status": -20,
    "status": 1,
    "note": "v2.5 fixture: list/filter/batch-open"
  },
  {
    "third_id": 25000002,
    "dns_index": "V25-LC-A-002",
    "batch_no": "",
    "check_date": null,
    "ip": "",
    "ip_type": 0,
    "province_name": "江苏省",
    "city_name": "苏州市",
    "isp": "联通",
    "domain_list": "javascript:alert(1)|file:///tmp/a|invalid url",
    "is_export": 1,
    "filter_status": -10,
    "status": 0,
    "note": "v2.5 fixture: unsafe-url-empty-batch"
  }
]
```

成功响应沿用现有批量响应格式：

```json
{
  "success": true,
  "code": "OK",
  "message": "批量接收成功。",
  "data": {
    "total": 2,
    "success_count": 2,
    "failed_count": 0,
    "items": [
      {
        "success": true,
        "code": "OK",
        "message": "接收成功。",
        "data": {
          "index": 0,
          "id": 101,
          "third_id": 25000001
        }
      }
    ]
  }
}
```

重复响应沿用现有幂等语义：

```json
{
  "success": true,
  "code": "DUPLICATE",
  "message": "当前记录已经入库，无需再次入库。",
  "data": {
    "index": 0,
    "id": 101,
    "third_id": 25000001
  }
}
```

错误码：

- `AUTH_FAILED`：缺少鉴权参数、client 不存在、client 禁用、签名不匹配或 client 配置不完整。
- `SIGN_EXPIRED`：timestamp 格式非法或超出签名窗口。
- `REPLAY_REJECTED`：nonce 非法或重复。
- `REQUEST_INVALID`：请求体为空或 JSON 格式非法。
- `PARAM_INVALID`：数据主体缺失、批量超过上限、`third_id` 缺失、IP 非法、IP 和域名均为空、状态枚举非法等。
- `PARTIAL_FAILED`：批量中部分样例失败。
- `SERVER_ERROR`：服务端写入或处理异常。

### Console 使用方式

Console 不是 HTTP API，但本版本需要提供稳定调用入口：

```bash
php yii infosec-dns-fixture/preview --profile=base
php yii infosec-dns-fixture/send --profile=base --path=/api/infosec/received
php yii infosec-dns-fixture/duplicate --profile=base
php yii infosec-dns-fixture/cleanup-plan --profile=base
```

`send` 的输出至少包含：请求批次数、每批路径、商户 ID、发送条数、成功数、重复数、失败数、失败明细和覆盖矩阵摘要。命令退出码为 `0` 表示全部成功或全部为预期重复；存在参数错误、鉴权错误、HTTP 错误或非预期失败项时返回非 0。

## 5. 关键技术决策

- 使用 HTTP 接收链路，而不是 console 直接写表。
  - PRD 要验证鉴权、签名、payload 解析和保存链路；直接 ActiveRecord 保存会绕过这些关键路径，也无法验证批量上限、重复接收和接口错误码。

- 状态字段采用受控接收扩展，而不是让造数命令在入库后补写表。
  - `is_export`、`filter_status`、`status` 是列表、筛选、导出和状态处理验证的核心组合，现有 receive 默认不接收这些字段。
  - 通过测试 app key 和全局开关双重保护，可以让测试数据仍由接收接口生成，同时避免生产调用方随意写业务状态。

- 重复执行不更新已有记录。
  - 同商户 `third_id` 唯一约束已经定义了幂等语义；重复执行返回 `DUPLICATE` 更适合验证接收幂等。
  - 如果执行导出或批量状态处理后需要恢复初始状态，应使用独立清理动作或新测试 `third_id` 区间，不能由 `send` 默默覆盖线上业务状态。

- 数据集采用固定矩阵而不是随机生成。
  - 筛选、批量打开和导出验证依赖可预期的商户、批次、日期、状态和域名组合；随机数据会导致验收步骤不稳定。
  - 固定 `third_id` 区间和批次前缀便于重复执行、定位记录和生成清理建议。

- 两个商户通过两个签名 client 生成。
  - 接收接口的商户上下文来自 app key 配置，而不是 payload 中的 `merchant_id`；测试多商户隔离必须使用不同 client/app key。
  - 超级管理员切换商户时看到的数据差异来自真实 merchant_id 隔离，不由前端伪造。

- 基础数据集不做导出上限压测。
  - 常规验证数据控制在几十到数百条；导出超限属于独立数据集，避免基础造数拖慢后台列表或污染常规筛选。

## 6. 风险与注意事项

- 夹具状态字段必须默认关闭。
  - `infosecDnsFixture.enabled` 缺省为 false，生产环境不应配置 `allow_fixture_state_fields=true`。
  - 静态检查和 smoke 测试要覆盖默认模式下状态字段不入库。

- `is_export=1` 样例只表示预置导出状态，不代表真实导出流程已经跑过。
  - 验证“导出后被标记”时仍要使用后台导出接口，并用未导出样例确认只标记当前筛选命中的记录。

- 重复执行不会重置已被导出或处理的记录。
  - 如果测试人员在页面上改变了状态，再次运行 `send` 只会得到 `DUPLICATE`，不会恢复初始矩阵。
  - 文档和命令输出必须提示使用 `cleanup-plan` 或新 `third_id` 区间重新准备。

- 日期窗口要同时覆盖当前默认范围内和范围外。
  - 默认查询窗口由 `infosecDns.backendDefaultDateRangeDays` 控制；数据集生成时应以运行当天为基准生成最近样例，并生成至少一批窗口外样例。
  - `check_date=null` 的样例依赖接收时写入的 `created_time` 作为列表兜底，因此它天然落在当前创建时间窗口内。

- 危险协议样例只作为字符串保存。
  - 数据集可包含 `javascript:`、`file:` 和非法 URL，但前端必须继续按现有安全渲染规则展示为普通文本或跳过，不能为了测试数据放宽 URL 判断。

- 多 client 配置要注意向后兼容。
  - 现有单 client 环境变量不能失效；新增 JSON 配置只在存在时合并或覆盖同名 app key。
  - 命令侧 client 配置必须和服务端 `infosecApi.clients` 中的 app key、secret、merchant_id 对齐，否则签名或商户隔离验证会失败。

- 清理建议不能默认执行。
  - `cleanup-plan` 可以输出按 `merchant_id`、`third_id` 区间和 `batch_no` 前缀匹配的 SQL，但不应在构建命令中直接删除业务表数据。
  - 如果后续要增加执行型清理命令，必须单独设计显式确认、影响行数预览和测试商户/批次前缀限制。
