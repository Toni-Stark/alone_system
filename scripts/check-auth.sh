#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

required_files=(
  config/params.php
  config/web.php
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
  views/layouts/module-admin/_navbar.php
  web/js/auth/login.js
  tests/auth/LoginStaticCheck.php
  tests/auth/WechatOpenLoginStaticCheck.php
  tests/auth/GlobalLoginGuardStaticCheck.php
  tests/auth/AuthServiceSmoke.php
  tests/auth/SuperAdminPermissionSmoke.php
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

application_view="modules/home/views/default/application.php"
module_admin_navbar="views/layouts/module-admin/_navbar.php"
default_controller="modules/home/controllers/DefaultController.php"
web_config="config/web.php"
application_access_service="common/services/auth/ApplicationAccessService.php"
admin_layout_file="admin[.]php"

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
  "Application selection page must not use the removed switch interface, POST/fetch flow, old card partial, or old layouts." \
  "switch-application|data-app-switch|\\bfetch[[:space:]]*\\(|method=[\"']?(post|POST)|\\bPOST\\b|_app-card\\.php|views/layouts/main\\.php|modules/icp/views/layouts/${admin_layout_file}" \
  "$application_view"

fail_if_grep \
  "Module admin navbar must not use the removed switch interface, POST/fetch/form flow, old data hook, or global application source." \
  "switch-application|data-app-switch|\\bfetch[[:space:]]*\\(|method=[\"']?(post|POST)|\\bPOST\\b|<form\\b|staffAuth->switchApplication[[:space:]]*\\(|params[[:space:]]*\\[[[:space:]]*[\"']applications[\"'][[:space:]]*\\]" \
  "$module_admin_navbar"

fail_if_grep \
  "Removed application switch route/action must not reappear." \
  "switch-application|actionSwitchApplication|staffAuth->switchApplication" \
  "$default_controller" "$web_config"

fail_if_grep \
  "ApplicationAccessService must not depend on StaffRole for application authorization." \
  "StaffRole" \
  "$application_access_service"

fail_if_grep \
  "Old admin layout references must not remain." \
  "views/layouts/main\\.php|modules/icp/views/layouts/${admin_layout_file}" \
  common modules controllers views config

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

legacy_entry_url="/beian"
legacy_url_helper_pattern="Url::to\\(\\['${legacy_entry_url}'\\]\\)"
legacy_href_pattern="href=\"${legacy_entry_url}\""
legacy_app_entry_pattern="Beian|备案管理后台|备案模块占位入口|${legacy_url_helper_pattern}|${legacy_href_pattern}"

fail_if_grep \
  "Application selection page and access smoke must not reintroduce the old Beian application entry or legacy /beian link." \
  "$legacy_app_entry_pattern" \
  "$application_view" tests/auth/ApplicationAccessSmoke.php

required_isp_access_patterns=(
  "tests/auth/ApplicationAccessSmoke.php:app\\\\modules\\\\isp\\\\Module"
  "tests/auth/ApplicationAccessSmoke.php:'homeUrl'[[:space:]]*=>[[:space:]]*'/isp'"
  "tests/auth/ApplicationAccessSmoke.php:接入商信息核查系统"
  "tests/auth/ApplicationAccessSmoke.php:href=\"/isp\""
  "modules/home/views/default/application.php:homeUrl"
)

for entry in "${required_isp_access_patterns[@]}"; do
  file="${entry%%:*}"
  pattern="${entry#*:}"
  if ! grep -n -E "$pattern" "$file" >/dev/null; then
    echo "missing required ISP application access smoke or selection-page assertion in $file: $pattern" >&2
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

php tests/auth/LoginStaticCheck.php
php tests/auth/WechatOpenLoginStaticCheck.php
php tests/auth/GlobalLoginGuardStaticCheck.php
php tests/auth/StaffOauthBindServiceSmoke.php
php tests/auth/AuthServiceSmoke.php
php tests/auth/SuperAdminPermissionSmoke.php
php tests/auth/ApplicationAccessSmoke.php
php tests/auth/RbacPermissionSmoke.php

echo "Auth static checks and smoke tests passed."
