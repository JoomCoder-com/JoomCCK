#!/usr/bin/env bash
# Adds the test accounts to the local sites. Safe to run again: existing accounts stay.
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
cd "$(dirname "$0")/../.." || exit 1
for site in jcck-j44 jcck-j54 jcck-j62; do
  (cd "$site" && for pair in "author1:Author" "author2:Author" "member1:Registered" "manager1:Manager"; do
    "$PHP" cli/joomla.php user:add --username="${pair%%:*}" --name="${pair%%:*}" --password='local-test-password' \
      --email="${pair%%:*}@example.com" --usergroup="${pair##*:}" -n --no-ansi 2>&1 | grep -E 'OK|ERROR' | sed "s/^/$site ${pair%%:*}: /"
  done) &
done
wait
