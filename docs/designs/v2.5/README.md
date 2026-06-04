# v2.5

- **分支**：`v2.5`
- **阶段**：`executing`
- **最近更新**：2026-06-04 08:45

## 输入

| 类别 | 状态 | 文件 |
|---|---|---|
| 新功能需求 | ✓ | [requirements.md](input/requirements.md) |
| Bug 修复 | ✗ | - |
| Review 遗留 | ✗ | - |
| 优化点 | ✗ | - |

## 结构化文档

| 文档 | 状态 | 文件 |
|---|---|---|
| PRD | ✓ | [prd.md](prd.md) |

## 任务

总数：9 · 完成：9 · 失败：0 · 文件：[tasks.md](tasks.md)

## ISP 商户凭证测试 SQL

`/api/infosec/received` 的可信商户来源是 `isp_merchant` 表中的启用凭证；请求体中的 `merchant_id` 不作为可信商户来源。

```sql
INSERT INTO `isp_merchant` (
  `merchant_id`,
  `merchant_name`,
  `app_key`,
  `secret`,
  `status`,
  `allow_fixture_state_fields`,
  `note`,
  `created_time`,
  `updated_time`
) VALUES
  (
    25001,
    '信安漏覆盖测试商户A',
    'CHANGE_ME_ISP_APP_KEY_A',
    'CHANGE_ME_ISP_APP_SECRET_A',
    1,
    1,
    'v2.5 fixture test merchant A',
    NOW(),
    NOW()
  ),
  (
    25002,
    '信安漏覆盖测试商户B',
    'CHANGE_ME_ISP_APP_KEY_B',
    'CHANGE_ME_ISP_APP_SECRET_B',
    1,
    1,
    'v2.5 fixture test merchant B',
    NOW(),
    NOW()
  )
ON DUPLICATE KEY UPDATE
  `merchant_id` = VALUES(`merchant_id`),
  `merchant_name` = VALUES(`merchant_name`),
  `secret` = VALUES(`secret`),
  `status` = VALUES(`status`),
  `allow_fixture_state_fields` = VALUES(`allow_fixture_state_fields`),
  `note` = VALUES(`note`),
  `updated_time` = NOW();
```

生产环境不应配置 `allow_fixture_state_fields=true`；该字段只用于 fixture 测试数据预置导出状态、处理状态和业务状态。
