#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

php_candidates=()
for candidate in /mnt/f/phpstudy_pro/Extensions/php/php*/php.exe; do
  [[ -x "$candidate" ]] && php_candidates+=("$candidate")
done
command -v php >/dev/null 2>&1 && php_candidates+=("php")
command -v php.exe >/dev/null 2>&1 && php_candidates+=("php.exe")

PHP_BIN=""
PHP_ARGS=()
for candidate in "${php_candidates[@]}"; do
  version_id="$("$candidate" -r 'echo PHP_VERSION_ID;' 2>/dev/null || true)"
  candidate_args=()
  if ! [[ "$version_id" =~ ^[0-9]+$ ]]; then
    version_id="$("$candidate" -n -r 'echo PHP_VERSION_ID;' 2>/dev/null || true)"
    candidate_args=(-n)
  fi
  if [[ "$version_id" =~ ^[0-9]+$ ]] && (( version_id >= 80200 )); then
    PHP_BIN="$candidate"
    PHP_ARGS=("${candidate_args[@]}")
    break
  fi
done

if [[ -z "$PHP_BIN" ]]; then
  echo "php executable >= 8.2 not found." >&2
  exit 1
fi

required_files=(
  config/web.php
  config/console.php
  config/params.php
  common/services/menu/AppMenuService.php
  assets/ModuleAdminAsset.php
  assets/IcpAsset.php
  migrations/m260522_000300_create_rbac_tables.php
  common/helpers/rbac/RouteContextHelper.php
  common/services/rbac/ModuleAdminContextResolver.php
  common/services/rbac/ModuleMenuResolver.php
  common/services/rbac/RbacDefaults.php
  common/helpers/rbac/TreeHelper.php
  common/models/rbac/Action.php
  common/models/rbac/Department.php
  common/models/rbac/Role.php
  common/models/rbac/RoleAction.php
  common/models/rbac/Staff.php
  common/models/rbac/StaffRole.php
  common/services/rbac/RbacService.php
  modules/home/Module.php
  modules/home/controllers/DefaultController.php
  modules/home/controllers/rbac/BaseController.php
  modules/home/controllers/rbac/DepartmentController.php
  modules/home/controllers/rbac/RoleController.php
  modules/home/controllers/rbac/StaffController.php
  modules/home/controllers/rbac/ActionController.php
  modules/home/controllers/rbac/AuthController.php
  modules/home/views/default/index.php
  modules/home/views/default/error.php
  modules/home/views/rbac/_status.php
  modules/home/views/rbac/_tree.php
  modules/home/views/rbac/department/index.php
  modules/home/views/rbac/department/form.php
  modules/home/views/rbac/role/index.php
  modules/home/views/rbac/role/form.php
  modules/home/views/rbac/staff/index.php
  modules/home/views/rbac/staff/form.php
  modules/home/views/rbac/action/index.php
  modules/home/views/rbac/action/form.php
  modules/home/views/rbac/auth/index.php
  modules/icp/components/MenuHelper.php
  modules/icp/controllers/ToolController.php
  modules/icp/views/tool/ip-query.php
  views/layouts/module-admin.php
  views/layouts/module-admin/_navbar.php
  views/layouts/module-admin/_sidebar.php
  views/layouts/module-admin/_breadcrumbs.php
  views/layouts/module-admin/_footer.php
  web/js/icp/tools/ip-query.js
  web/js/rbac/role.js
  web/js/rbac/staff.js
  web/js/rbac/action.js
  web/js/rbac/auth.js
  web/css/module-admin.css
  tests/auth/RbacPermissionSmoke.php
  tests/icp/IpQueryStaticCheck.php
  tests/icp/IcpQueryStaticCheck.php
  tests/icp/IcpAdminUiStaticCheck.php
  tests/rbac/ModuleAdminLayoutSmoke.php
)

for file in "${required_files[@]}"; do
  test -f "$file" || { echo "missing required file: $file" >&2; exit 1; }
done

legacy_admin_menu_file="config/admin-menu"".php"
if [[ -e "$legacy_admin_menu_file" ]]; then
  echo "legacy admin menu config file must not exist; menus must be maintained in AppMenuService." >&2
  exit 1
fi

legacy_admin_menu_pattern='config/admin-menu[.]php|@app/config/admin-menu[.]php|admin-menu[.]php'
legacy_admin_menu_helper='adminMenu''Config'
if grep -R -n -E "$legacy_admin_menu_pattern" config common modules views tests scripts --exclude-dir=vendor --exclude-dir=runtime --exclude-dir=web/assets; then
  echo "legacy admin menu config reference found in current runtime code, tests, or scripts." >&2
  exit 1
fi
if grep -R -n -F "$legacy_admin_menu_helper" config common modules views tests scripts --exclude-dir=vendor --exclude-dir=runtime --exclude-dir=web/assets; then
  echo "legacy admin menu helper reference found in current runtime code, tests, or scripts." >&2
  exit 1
fi

module_menu_files="$(find common modules -path '*/config/menu.php' -print)"
if [[ -n "$module_menu_files" ]]; then
  printf '%s\n' "$module_menu_files"
  echo "module-level menu files are forbidden; admin menus must be maintained in AppMenuService." >&2
  exit 1
fi

php_files=()
for file in "${required_files[@]}"; do
  if [[ "$file" == *.php ]]; then
    php_files+=("$file")
  fi
done

for file in "${php_files[@]}"; do
  "$PHP_BIN" "${PHP_ARGS[@]}" -l "$file" >/dev/null
done

scan_paths=(config migrations common modules/home views/layouts web/js/rbac)
forbidden_patterns=(
  'cms_db|CommonConstant|BaseService'
  'OAuth|企微|WeCom'
  'AccessControl|ForbiddenHttpException|denyCallback|throw new Forbidden'
)

for pattern in "${forbidden_patterns[@]}"; do
  if grep -R --exclude='AppMenuService.php' --exclude='m260527_000500_create_staff_oauth_bind.php' -n -E "$pattern" "${scan_paths[@]}"; then
    echo "forbidden RBAC dependency or default-deny guard found: $pattern" >&2
    exit 1
  fi
done

if grep -R -n -E '/home/rbac|/home/icp/rbac|home/rbac' web/js/rbac/*.js; then
  echo "RBAC JS must consume PHP-injected data-* URLs instead of hardcoding RBAC paths." >&2
  exit 1
fi

required_js_context_patterns=(
  "web/js/rbac/auth.js:[.]data\\('role-url'\\)"
  "web/js/rbac/auth.js:[.]data\\('actions-url'\\)"
  "web/js/rbac/auth.js:[.]data\\('save-url'\\)"
  "web/js/rbac/role.js:[.]data\\('by-department-url'\\)"
)

for entry in "${required_js_context_patterns[@]}"; do
  file="${entry%%:*}"
  pattern="${entry#*:}"
  if ! grep -n -E "$pattern" "$file" >/dev/null; then
    echo "missing required context URL consumption in $file: $pattern" >&2
    exit 1
  fi
done

if grep -R -n -E "\\['/home/rbac/|Url::to\\(\\['/home/rbac/|href=[\"'][^\"']*/home/rbac|action=[\"'][^\"']*/home/rbac|/home/icp/rbac" modules/home/views/rbac views/layouts/module-admin.php views/layouts/module-admin; then
  echo "old clickable RBAC entry or hardcoded context path found in RBAC views/sidebar." >&2
  exit 1
fi

if grep -R -n "rbacModuleContexts" config/params.php views/layouts/module-admin.php views/layouts/module-admin common/helpers/rbac/RouteContextHelper.php; then
  echo "RBAC module contexts must be resolved by path/menu conventions, not params or templates." >&2
  exit 1
fi

menu_service_file="common/services/menu/AppMenuService.php"

if grep -n -E "(/home/icp/rbac|home/icp/rbac|['\"]?module_name['\"]?[[:space:]]*=>[[:space:]]*['\"]icp['\"])" "$menu_service_file"; then
  echo "AppMenuService must generate context RBAC paths from route arrays instead of hardcoding ICP RBAC paths." >&2
  exit 1
fi

if grep -n -E "href=[\"'][^\"']*/home/rbac|action=[\"'][^\"']*/home/rbac|Url::to\\(\\['/home/rbac/" "$menu_service_file"; then
  echo "AppMenuService must not contain directly clickable legacy RBAC URLs." >&2
  exit 1
fi

"$PHP_BIN" "${PHP_ARGS[@]}" <<'PHP'
<?php
require_once 'common/services/menu/AppMenuService.php';

$items = \app\common\services\menu\AppMenuService::moduleItems('icp');
$expectedLabels = ['仪表盘', '信安漏覆盖', '工具集合', '系统管理'];
$expectedRbacLabels = ['部门管理', '员工管理', '岗位管理', '权限管理', '岗位授权'];

if (!is_array($items)) {
    fwrite(STDERR, "AppMenuService icp.items must be an array.\n");
    exit(1);
}

$labels = array_map(static function (array $item): string {
    return (string)($item['label'] ?? '');
}, $items);

if ($labels !== $expectedLabels) {
    fwrite(STDERR, "AppMenuService icp.items must contain exactly: " . implode(', ', $expectedLabels) . "\n");
    fwrite(STDERR, "Actual icp.items labels: " . implode(', ', $labels) . "\n");
    exit(1);
}

$findByLabel = static function (array $menuItems, string $label) use (&$findByLabel): ?array {
    foreach ($menuItems as $item) {
        if (!is_array($item)) {
            continue;
        }
        if (($item['label'] ?? null) === $label) {
            return $item;
        }
        if (isset($item['items']) && is_array($item['items'])) {
            $found = $findByLabel($item['items'], $label);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
};

$assertRouteItem = static function (array $item, string $label, string $route, array $activeRoutes): void {
    if (($item['label'] ?? null) !== $label) {
        fwrite(STDERR, "menu item label mismatch for {$label}.\n");
        exit(1);
    }
    if (($item['route'][0] ?? null) !== $route) {
        fwrite(STDERR, "{$label} route must be {$route}.\n");
        exit(1);
    }
    if (!empty($item['placeholder'])) {
        fwrite(STDERR, "{$label} must not be placeholder.\n");
        exit(1);
    }
    if (($item['activeRoutes'] ?? null) !== $activeRoutes) {
        fwrite(STDERR, "{$label} activeRoutes mismatch.\n");
        exit(1);
    }
};

$systemGroup = $findByLabel($items, '系统管理');
if ($systemGroup === null || ($systemGroup['group'] ?? null) !== 'rbac') {
    fwrite(STDERR, "AppMenuService ICP 系统管理 must use the RBAC group.\n");
    exit(1);
}
$accessLog = $findByLabel($systemGroup['items'] ?? [], '访问日志');
$errorLog = $findByLabel($systemGroup['items'] ?? [], '错误日志');
if ($accessLog === null || $errorLog === null) {
    fwrite(STDERR, "AppMenuService ICP 系统管理 must contain access and error logs.\n");
    exit(1);
}
$assertRouteItem($accessLog, '访问日志', '/icp/system/access-log', ['icp/system/access-log']);
$assertRouteItem($errorLog, '错误日志', '/icp/system/error-log', ['icp/system/error-log']);

$rbacGroup = \app\common\services\menu\AppMenuService::group('rbac');
$rbacItems = $rbacGroup['items'] ?? null;
if (($rbacGroup['activeRoutes'] ?? null) !== ['home/{module}/rbac/*'] || !is_array($rbacItems)) {
    fwrite(STDERR, "AppMenuService RBAC group activeRoutes or items mismatch.\n");
    exit(1);
}
$rbacLabels = array_map(static function (array $item): string {
    return (string)($item['label'] ?? '');
}, $rbacItems);
if ($rbacLabels !== $expectedRbacLabels) {
    fwrite(STDERR, "AppMenuService RBAC group must contain exactly: " . implode(', ', $expectedRbacLabels) . "\n");
    fwrite(STDERR, "Actual RBAC labels: " . implode(', ', $rbacLabels) . "\n");
    exit(1);
}
PHP

if grep -R -n "config/menu.php" common modules views; then
  echo "admin menus must be maintained in AppMenuService instead of module-level menu files." >&2
  exit 1
fi

if grep -R -n -E "['\"]label['\"][[:space:]]*=>[[:space:]]*['\"](信安漏覆盖|工具集合|系统管理|访问日志|错误日志|备案查询|IP 查询)['\"]" common modules config --exclude='AppMenuService.php'; then
  echo "direct admin menu labels found outside AppMenuService; do not duplicate menu maintenance." >&2
  exit 1
fi

legacy_module="beian"
legacy_route="/${legacy_module}"
legacy_namespace_pattern="app\\\\modules\\\\${legacy_module}"
legacy_path_pattern="modules/${legacy_module}"
legacy_url_rule_pattern="'${legacy_route}'[[:space:]]*=>"
legacy_url_helper_pattern="Url::to\\(\\['${legacy_route}'\\]\\)"
legacy_href_pattern="href=\"${legacy_route}\""
legacy_placeholder_pattern="Beian[[:space:]]+placeholder"
old_beian_entry_pattern="${legacy_namespace_pattern}|${legacy_path_pattern}|${legacy_url_rule_pattern}|${legacy_url_helper_pattern}|${legacy_href_pattern}|${legacy_placeholder_pattern}"
old_beian_entry_paths=(config modules common tests scripts README.md)

if grep -R -n -E "$old_beian_entry_pattern" \
  --exclude-dir=vendor \
  --exclude-dir=runtime \
  --exclude-dir=web/assets \
  "${old_beian_entry_paths[@]}"; then
  echo "old Beian effective entry reference found in current code, config, tests, scripts, or user docs." >&2
  exit 1
fi

if grep -R -n -F "$legacy_route" README.md config/web.php config/params.php config/params-local.php environments/dev/config/params-local.php environments/test/config/params-local.php 2>/dev/null; then
  echo "old /beian user-facing or runtime entry found in active config or README." >&2
  exit 1
fi

"$PHP_BIN" "${PHP_ARGS[@]}" tests/auth/RbacPermissionSmoke.php
"$PHP_BIN" "${PHP_ARGS[@]}" tests/icp/IpQueryStaticCheck.php
"$PHP_BIN" "${PHP_ARGS[@]}" tests/icp/IcpQueryStaticCheck.php
"$PHP_BIN" "${PHP_ARGS[@]}" tests/icp/IcpAdminUiStaticCheck.php
"$PHP_BIN" "${PHP_ARGS[@]}" tests/rbac/ModuleAdminLayoutSmoke.php

echo "RBAC static checks passed."
