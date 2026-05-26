#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

required_files=(
  assets/LoginAsset.php
  common/components/GlobalLoginGuard.php
  common/components/StaffAuthComponent.php
  common/components/StaffBaseController.php
  common/helpers/rbac/RouteContextHelper.php
  common/services/auth/ApplicationAccessService.php
  common/services/auth/CaptchaService.php
  common/services/auth/StaffAuthService.php
  common/services/auth/StaffIdentity.php
  common/services/auth/StaffPasswordService.php
  common/services/rbac/RbacService.php
  modules/home/controllers/DefaultController.php
  modules/home/controllers/UserController.php
  modules/home/views/default/application.php
  modules/home/views/default/forbidden.php
  modules/home/views/user/login.php
  web/js/auth/login.js
  tests/auth/LoginStaticCheck.php
  tests/auth/GlobalLoginGuardStaticCheck.php
  tests/auth/AuthServiceSmoke.php
  tests/auth/ApplicationAccessSmoke.php
  tests/auth/RbacPermissionSmoke.php
)

for file in "${required_files[@]}"; do
  test -f "$file" || { echo "missing required auth file: $file" >&2; exit 1; }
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

php tests/auth/LoginStaticCheck.php
php tests/auth/GlobalLoginGuardStaticCheck.php
php tests/auth/AuthServiceSmoke.php
php tests/auth/ApplicationAccessSmoke.php
php tests/auth/RbacPermissionSmoke.php

echo "Auth static checks and smoke tests passed."
