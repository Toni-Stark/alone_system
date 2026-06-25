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
  config/params.php
  config/web.php
  config/web-router.php
  assets/LoginAsset.php
  common/components/GlobalLoginGuard.php
  common/components/StaffAuthComponent.php
  common/components/StaffBaseController.php
  common/helpers/rbac/RouteContextHelper.php
  common/models/auth/StaffOauthBind.php
  common/services/AppService.php
  common/services/auth/ApplicationAccessService.php
  common/services/auth/CaptchaService.php
  common/services/auth/StaffAuthService.php
  common/services/auth/StaffIdentity.php
  common/services/auth/StaffOauthBindService.php
  common/services/auth/StaffPasswordService.php
  common/services/auth/WechatOpenClient.php
  common/services/auth/WechatOpenLoginConfig.php
  common/services/auth/WechatOpenStateService.php
  common/services/menu/AppMenuService.php
  common/services/rbac/RbacService.php
  modules/company/Module.php
  modules/company/controllers/DefaultController.php
  modules/company/views/default/index.php
  modules/home/controllers/DefaultController.php
  modules/home/controllers/UserController.php
  modules/home/views/default/application.php
  modules/home/views/default/forbidden.php
  modules/home/views/user/login.php
  views/layouts/module-admin/_navbar.php
  web/js/auth/login.js
  tests/auth/LoginStaticCheck.php
  tests/auth/WechatOpenLoginStaticCheck.php
  tests/auth/GlobalLoginGuardStaticCheck.php
  tests/auth/StaffOauthBindServiceSmoke.php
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
  "$PHP_BIN" -l "$file" >/dev/null
done

application_view="modules/home/views/default/application.php"
module_admin_navbar="views/layouts/module-admin/_navbar.php"
default_controller="modules/home/controllers/DefaultController.php"
web_config="config/web.php"
web_router="config/web-router.php"
application_access_service="common/services/auth/ApplicationAccessService.php"

fail_if_grep() {
  local message="$1"
  local pattern="$2"
  shift 2

  local matches
  matches="$(grep -RInE -- "$pattern" "$@" || true)"
  if [[ -n "$matches" ]]; then
    echo "$message" >&2
    echo "$matches" >&2
    exit 1
  fi
}

fail_if_grep \
  "Application selection page must not use the removed switch interface, POST/fetch flow, or old card partial." \
  "switch-application|data-app-switch|\\bfetch[[:space:]]*\\(|method=[\"']?(post|POST)|\\bPOST\\b|_app-card\\.php" \
  "$application_view"

fail_if_grep \
  "Module admin navbar must not use the removed switch interface, POST/fetch/form flow, old data hook, or global application source." \
  "switch-application|data-app-switch|\\bfetch[[:space:]]*\\(|method=[\"']?(post|POST)|\\bPOST\\b|<form\\b|staffAuth->switchApplication[[:space:]]*\\(|params[[:space:]]*\\[[[:space:]]*[\"']applications[\"'][[:space:]]*\\]" \
  "$module_admin_navbar"

fail_if_grep \
  "Removed application switch route/action must not reappear." \
  "switch-application|actionSwitchApplication|staffAuth->switchApplication" \
  "$default_controller" "$web_config" "$web_router"

fail_if_grep \
  "ApplicationAccessService must not depend on StaffRole for application authorization." \
  "StaffRole" \
  "$application_access_service"

if ! grep -Eq 'homeUrl' "$application_view"; then
  echo "Application selection page must render server-side filtered homeUrl links." >&2
  exit 1
fi

if ! grep -Eq 'available_apps|getApps[[:space:]]*\(' "$module_admin_navbar"; then
  echo "Module admin navbar must decide whether to show the application switch from authorized apps." >&2
  exit 1
fi

if ! grep -Eq "[\"']/?home/default/application[\"']" "$module_admin_navbar"; then
  echo "Module admin navbar must link application switching to /home/default/application." >&2
  exit 1
fi

required_company_access_patterns=(
  "config/params.php:'homeUrl'[[:space:]]*=>[[:space:]]*'/company/inquiry/index'"
  "config/web-router.php:'admin'[[:space:]]*=>[[:space:]]*'home/default/application'"
  "config/web-router.php:'company'[[:space:]]*=>[[:space:]]*'company/default/index'"
  "tests/auth/ApplicationAccessSmoke.php:app.*modules.*company.*Module"
  "tests/auth/ApplicationAccessSmoke.php:'homeUrl'[[:space:]]*=>[[:space:]]*'/company/inquiry/index'"
  "tests/auth/ApplicationAccessSmoke.php:Company 管理后台"
  "tests/auth/ApplicationAccessSmoke.php:companyBackendHref[[:space:]]*=[[:space:]]*Html::encode\\('/company/inquiry/index'\\)"
  "modules/company/views/default/index.php:Url::to\\(\\['/company/default/index'\\]\\)"
  "modules/company/controllers/InquiryController.php:class[[:space:]]+InquiryController[[:space:]]+extends[[:space:]]+StaffBaseController"
)

for entry in "${required_company_access_patterns[@]}"; do
  file="${entry%%:*}"
  pattern="${entry#*:}"
  if ! grep -n -E "$pattern" "$file" >/dev/null; then
    echo "missing required Company application access assertion in $file: $pattern" >&2
    exit 1
  fi
done

action_application_body="$(
  awk '
    /^[[:space:]]*public[[:space:]]+function[[:space:]]+actionApplication[[:space:]]*\(/ { in_method = 1 }
    in_method && /^[[:space:]]*public[[:space:]]+function[[:space:]]+/ && $0 !~ /actionApplication[[:space:]]*\(/ { exit }
    in_method { print }
  ' "$default_controller"
)"
if ! grep -Eq '\$this->layout[[:space:]]*=[[:space:]]*false' <<<"$action_application_body"; then
  echo 'DefaultController::actionApplication() must set $this->layout = false for independent rendering.' >&2
  exit 1
fi

super_admin_literal_matches="$(
  grep -RInE --include='*.php' \
    '((type|staff_type)[^=<>!]{0,24}(===|==)[^=]{0,8}99|99[^=]{0,8}(===|==)[^=<>!]{0,24}(type|staff_type))' \
    common modules views || true
)"
if [[ -n "$super_admin_literal_matches" ]]; then
  echo "Unsafe super admin literal checks found; use Staff::TYPE_ADMIN with app context:" >&2
  echo "$super_admin_literal_matches" >&2
  exit 1
fi

super_admin_bypass_matches=()
while IFS=: read -r file line _; do
  [[ -n "$file" && -n "$line" ]] || continue

  start=$((line > 4 ? line - 4 : 1))
  end=$((line + 4))
  window="$(sed -n "${start},${end}p" "$file")"

  if grep -Eq 'return[[:space:]]+true' <<<"$window" \
    && ! grep -Eq 'canAccessApp|requiredAppId|current_app_id|hasApp|app_id|available_apps|getApp' <<<"$window"; then
    super_admin_bypass_matches+=("${file}:${line}")
  fi
done < <(grep -RInE --include='*.php' 'TYPE_ADMIN|staff_type|isSuperAdmin\(\)' common modules views || true)

if ((${#super_admin_bypass_matches[@]} > 0)); then
  echo "Unsafe super admin bypass checks found without nearby app context:" >&2
  printf '%s\n' "${super_admin_bypass_matches[@]}" >&2
  exit 1
fi

"$PHP_BIN" tests/auth/LoginStaticCheck.php
"$PHP_BIN" tests/auth/WechatOpenLoginStaticCheck.php
"$PHP_BIN" tests/auth/GlobalLoginGuardStaticCheck.php
"$PHP_BIN" tests/auth/StaffOauthBindServiceSmoke.php
"$PHP_BIN" tests/auth/ApplicationAccessSmoke.php
"$PHP_BIN" tests/auth/RbacPermissionSmoke.php

echo "Auth static checks and smoke tests passed."
