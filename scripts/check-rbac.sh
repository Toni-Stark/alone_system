#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

normalize_php_path() {
  local candidate="$1"
  if [[ "$candidate" =~ ^([A-Za-z]):\\ ]]; then
    local drive="${BASH_REMATCH[1],,}"
    local rest="${candidate:2}"
    rest="${rest//\\//}"
    candidate="/mnt/${drive}${rest}"
  fi
  printf '%s\n' "$candidate"
}

resolve_php_bin() {
  local candidates=()
  local candidate
  [[ -n "${PHP_BIN:-}" ]] && candidates+=("$PHP_BIN")
  if command -v php >/dev/null 2>&1; then
    candidates+=("$(command -v php)")
  fi
  if command -v where.exe >/dev/null 2>&1; then
    while IFS= read -r candidate; do
      [[ -n "$candidate" ]] && candidates+=("$candidate")
    done < <(where.exe php 2>/dev/null | tr -d '\r')
  fi
  for candidate in /mnt/[a-z]/phpstudy_pro/Extensions/php/php*/php.exe; do
    [[ -x "$candidate" ]] && candidates+=("$candidate")
  done

  for candidate in "${candidates[@]}"; do
    candidate="$(normalize_php_path "$candidate")"
    if [[ -x "$candidate" || "$candidate" == "php" ]] && "$candidate" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' >/dev/null 2>&1; then
      printf '%s\n' "$candidate"
      return 0
    fi
  done

  return 1
}

PHP_BIN="$(resolve_php_bin || true)"
if [[ -z "$PHP_BIN" ]]; then
  echo "PHP >= 8.2 command not found; set PHP_BIN to a compatible PHP executable." >&2
  exit 1
fi

required_files=(
  config/web.php
  config/web-router.php
  config/console.php
  config/params.php
  common/services/menu/AppMenuService.php
  common/services/applog/AppLogService.php
  common/models/applog/AppAccessLog.php
  common/models/applog/AppErrLogs.php
  assets/ModuleAdminAsset.php
  migrations/m260522_000300_create_rbac_tables.php
  migrations/m260529_000600_create_app_log_tables.php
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
  modules/company/Module.php
  modules/company/controllers/DefaultController.php
  modules/company/views/default/index.php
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
  views/layouts/module-admin.php
  views/layouts/module-admin/_navbar.php
  views/layouts/module-admin/_sidebar.php
  views/layouts/module-admin/_footer.php
  web/js/rbac/role.js
  web/js/rbac/staff.js
  web/js/rbac/action.js
  web/js/rbac/auth.js
  web/css/module-admin.css
  tests/auth/RbacPermissionSmoke.php
  tests/menu/AppMenuServiceSmoke.php
  tests/rbac/ModuleMenuResolverSmoke.php
  tests/applog/AppLogServiceSmoke.php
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
  "$PHP_BIN" -l "$file" >/dev/null
done

scan_paths=(config migrations common modules/company modules/home views/layouts web/js/rbac)
forbidden_patterns=(
  'cms_db|CommonConstant|BaseService'
  'AccessControl|ForbiddenHttpException|denyCallback|throw new Forbidden'
)

for pattern in "${forbidden_patterns[@]}"; do
  if grep -R --exclude='AppMenuService.php' --exclude='m260527_000500_create_staff_oauth_bind.php' -n -E "$pattern" "${scan_paths[@]}"; then
    echo "forbidden RBAC dependency or default-deny guard found: $pattern" >&2
    exit 1
  fi
done

if grep -R -n -E '/home/rbac|home/rbac' web/js/rbac/*.js; then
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

if grep -R -n -E "\\['/home/rbac/|Url::to\\(\\['/home/rbac/|href=[\"'][^\"']*/home/rbac|action=[\"'][^\"']*/home/rbac" modules/home/views/rbac views/layouts/module-admin.php views/layouts/module-admin; then
  echo "old clickable RBAC entry or hardcoded context path found in RBAC views/sidebar." >&2
  exit 1
fi

if grep -R -n "rbacModuleContexts" config/params.php views/layouts/module-admin.php views/layouts/module-admin common/helpers/rbac/RouteContextHelper.php; then
  echo "RBAC module contexts must be resolved by path/menu conventions, not params or templates." >&2
  exit 1
fi

menu_service_file="common/services/menu/AppMenuService.php"

if grep -n -E "['\"]home/rbac/" "$menu_service_file"; then
  echo "AppMenuService active rules must use module-context RBAC paths." >&2
  exit 1
fi

"$PHP_BIN" <<'PHP'
<?php
require_once 'common/services/AppService.php';
require_once 'common/services/menu/AppMenuService.php';

use app\common\services\menu\AppMenuService;

$items = AppMenuService::moduleItems('company');
$expectedLabels = ['系统管理'];
$expectedRbacLabels = ['部门管理', '员工管理', '岗位管理', '权限管理', '岗位授权'];

if (!is_array($items)) {
    fwrite(STDERR, "AppMenuService company.items must be an array.\n");
    exit(1);
}

$labels = array_map(static function (array $item): string {
    return (string)($item['label'] ?? '');
}, $items);

if ($labels !== $expectedLabels) {
    fwrite(STDERR, "AppMenuService company.items must contain exactly: " . implode(', ', $expectedLabels) . "\n");
    fwrite(STDERR, "Actual company.items labels: " . implode(', ', $labels) . "\n");
    exit(1);
}

$systemGroup = $items[0] ?? null;
if (!is_array($systemGroup) || ($systemGroup['group'] ?? null) !== 'rbac') {
    fwrite(STDERR, "AppMenuService Company system menu must use the RBAC group.\n");
    exit(1);
}

$rbacGroup = AppMenuService::group('rbac');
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

$company = AppMenuService::module('company');
if (($company['defaultRoute'] ?? null) !== ['/company/inquiry/index']) {
    fwrite(STDERR, "Company default route must be /company/inquiry/index.\n");
    exit(1);
}
PHP

if grep -R -n "config/menu.php" common modules views; then
  echo "admin menus must be maintained in AppMenuService instead of module-level menu files." >&2
  exit 1
fi

if grep -R -n -E "['\"]label['\"][[:space:]]*=>[[:space:]]*['\"](系统管理|部门管理|员工管理|岗位管理|权限管理|岗位授权)['\"]" common modules config --exclude='AppMenuService.php'; then
  echo "direct admin menu labels found outside AppMenuService; do not duplicate menu maintenance." >&2
  exit 1
fi

"$PHP_BIN" tests/menu/AppMenuServiceSmoke.php
"$PHP_BIN" tests/rbac/ModuleMenuResolverSmoke.php
"$PHP_BIN" tests/auth/RbacPermissionSmoke.php
"$PHP_BIN" tests/applog/AppLogServiceSmoke.php

echo "RBAC, menu, and app log smoke tests passed."
