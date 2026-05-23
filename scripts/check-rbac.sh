#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

required_files=(
  config/web.php
  config/console.php
  migrations/m260522_000300_create_rbac_tables.php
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
  web/js/rbac/role.js
  web/js/rbac/staff.js
  web/js/rbac/action.js
  web/js/rbac/auth.js
  views/layouts/sidebar.php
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
  if grep -R -n -E "$pattern" "${scan_paths[@]}"; then
    echo "forbidden RBAC dependency or default-deny guard found: $pattern" >&2
    exit 1
  fi
done

echo "RBAC static checks passed."
