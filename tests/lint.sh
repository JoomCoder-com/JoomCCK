#!/usr/bin/env bash
# Syntax check of every PHP file, 40 in one process (new in PHP 8.3), in parallel and without Xdebug.
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
cd "$(dirname "$0")/.." || exit 1
out=$(find administrator/components/com_joomcck components/com_joomcck modules/mod_joomcck* plugins/joomcck* plugins/*/joomcck* build tests -name '*.php' -not -path '*/node_modules/*' -print0 | xargs -0 -P 6 -n 40 "$PHP" -n -l 2>&1 | grep -v '^No syntax errors' | grep -v '^$')
# Joomla answers null, not 0, for a missing number: every call names its default.
out+=$(grep -rnE "get(Int|Uint|String|Cmd|Float|Bool)\('[a-z_]+'\)" administrator/components/com_joomcck components/com_joomcck modules/mod_joomcck* plugins/joomcck* plugins/*/joomcck* --include='*.php' | sed 's/^/no default: /')
[ -z "$out" ] && echo "lint: ok" || { echo "$out"; exit 1; }
