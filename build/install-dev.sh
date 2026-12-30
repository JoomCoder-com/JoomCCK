#!/usr/bin/env bash
# Builds the package and installs it on the two local test sites: build/install-dev.sh [version]
set -e
cd "$(dirname "$0")/.."
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
version=${1:-7.0.0-dev}
zip="$(pwd -W 2>/dev/null || pwd)/dist/pkg_joomcck_v$version.zip"
XDEBUG_MODE=off "$PHP" build/build.php "$version"
for site in jcck-j60 jcck-j62; do
  (cd "../$site" && out=$(XDEBUG_MODE=off "$PHP" cli/joomla.php extension:install --path="$zip" --no-ansi 2>&1) && code=0 || code=$?; echo "$site exit $code: $(echo "$out" | grep -E '\[(OK|ERROR|WARNING)\]|rror|arning|development version' | head -8)") &
done
wait
