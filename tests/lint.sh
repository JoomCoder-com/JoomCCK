#!/usr/bin/env bash
# Syntax check of every PHP file on the oldest supported PHP, in parallel and without Xdebug.
PHP=${PHP81:-/e/laragon/bin/php/php-8.1.34-nts-Win32-vs16-x64/php.exe}
cd "$(dirname "$0")/.." || exit 1
out=$(find administrator components plugins build tests -name '*.php' -not -path '*/node_modules/*' -print0 | xargs -0 -P 8 -n 1 "$PHP" -n -l 2>&1 | grep -v '^No syntax errors' | grep -v '^$')
# Joomla 5.4 answers null, not 0, for a missing number: every call names its default.
out+=$(grep -rnE "get(Int|Uint|String|Cmd|Float|Bool)\('[a-z_]+'\)" administrator components plugins --include='*.php' | sed 's/^/no default: /')
[ -z "$out" ] && echo "lint: ok" || { echo "$out"; exit 1; }
