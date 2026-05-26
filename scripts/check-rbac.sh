#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

required_files=(
  config/web.php
  config/console.php
  config/params.php
  config/admin-menu.php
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
  views/layouts/module-admin.php
  views/layouts/module-admin/_navbar.php
  views/layouts/module-admin/_sidebar.php
  views/layouts/module-admin/_breadcrumbs.php
  views/layouts/module-admin/_footer.php
  web/js/rbac/role.js
  web/js/rbac/staff.js
  web/js/rbac/action.js
  web/js/rbac/auth.js
  web/css/module-admin.css
  tests/auth/RbacPermissionSmoke.php
  tests/rbac/ModuleAdminLayoutSmoke.php
)

for file in "${required_files[@]}"; do
  test -f "$file" || { echo "missing required file: $file" >&2; exit 1; }
done

php_files=()
for file in "${required_files[@]}"; do
  if [[ "$file" == *.php ]]; then
    php_files+=("$file")
  fi
done

for file in "${php_files[@]}"; do
  php -l "$file" >/dev/null
done

scan_paths=(config migrations common modules/home views/layouts web/js/rbac)
forbidden_patterns=(
  'cms_db|CommonConstant|BaseService'
  'OAuth|企微|WeCom'
  'AccessControl|ForbiddenHttpException|denyCallback|throw new Forbidden'
)

for pattern in "${forbidden_patterns[@]}"; do
  if grep -R --exclude='admin-menu.php' -n -E "$pattern" "${scan_paths[@]}"; then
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

if grep -n -E "(/home/icp/rbac|home/icp/rbac|['\"]?module_name['\"]?[[:space:]]*=>[[:space:]]*['\"]icp['\"])" config/admin-menu.php; then
  echo "admin menu must generate context RBAC paths from route arrays instead of hardcoding ICP RBAC paths." >&2
  exit 1
fi

if grep -n -E "['\"]home/rbac/" config/admin-menu.php; then
  echo "admin menu active rules must use module-context RBAC paths." >&2
  exit 1
fi

if grep -R -n "config/menu.php" common modules views; then
  echo "admin menus must be maintained in config/admin-menu.php instead of module-level menu files." >&2
  exit 1
fi

php tests/auth/RbacPermissionSmoke.php
php tests/rbac/ModuleAdminLayoutSmoke.php

echo "RBAC static checks passed."
