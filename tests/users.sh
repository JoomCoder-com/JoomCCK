#!/usr/bin/env bash
# Adds the test accounts to the local sites: tests/users.sh [site ...]. Safe to run again: existing accounts stay.
# builder1 is an Administrator, not a Super User, who may build Apps: that permission is set here too.
# Joomla's question about statistics is switched off: it covers the pages in the pictures of tests/browser.mjs.
MYSQL=${MYSQL:-/e/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe}
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
PASSWORD=${JCCK_TEST_PASSWORD:-$(cat "$(dirname "$0")/.password")}
cd "$(dirname "$0")/../.." || exit 1
for site in ${@:-jcck-j60 jcck-j62}; do
  (cd "$site" && for pair in "author1:Author" "author2:Author" "member1:Registered" "manager1:Manager" "builder1:Administrator"; do
    "$PHP" cli/joomla.php user:add --username="${pair%%:*}" --name="${pair%%:*}" --password="$PASSWORD" \
      --email="${pair%%:*}@example.com" --usergroup="${pair##*:}" -n --no-ansi 2>&1 | grep -E 'OK|ERROR' | sed "s/^/$site ${pair%%:*}: /"
  done
  "$MYSQL" -uroot -e "update ${site/-/_}.jc7_assets set rules='{\"core.manage\":{\"7\":1},\"joomcck.structure\":{\"7\":1}}' where name='com_joomcck';
    update ${site/-/_}.jc7_extensions set enabled=0 where element='stats' and folder='system'") &
done
wait
