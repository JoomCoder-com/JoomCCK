#!/usr/bin/env bash
# Gives the test sites a second language: tests/german.sh [site ...]. Safe to run again.
# It is a small pack with a few German texts (tests/fixtures/de-DE), and german1 is an account that reads in German.
MYSQL=${MYSQL:-/e/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe}
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
export XDEBUG_MODE=off
cd "$(dirname "$0")/.." || exit 1
PASSWORD=${JCCK_TEST_PASSWORD:-$(cat tests/.password)}
mkdir -p dist
zip=$(pwd -W 2>/dev/null || pwd)/dist/german-tests.zip
"$PHP" -r '$zip = new ZipArchive(); $zip->open($argv[1], ZipArchive::CREATE | ZipArchive::OVERWRITE); foreach (glob("tests/fixtures/de-DE/*") as $file) { $zip->addFile($file, basename($file)); } $zip->close();' "$zip" || exit 1
for site in ${@:-jcck-j60 jcck-j62}; do
  (cd "../$site" && db=${site//-/_} && { "$PHP" cli/joomla.php extension:install --path="$zip" --no-ansi
    "$PHP" cli/joomla.php user:add --username=german1 --name=german1 --password="$PASSWORD" --email=german1@example.com --usergroup=Registered -n --no-ansi; } 2>&1 | grep -E 'OK|ERROR' | sed "s/^ */$site: /"
  "$MYSQL" -uroot -e "update $db.jc7_languages set published=1, access=1 where lang_code='de-DE'; update $db.jc7_users set params='{\"language\":\"de-DE\"}' where username='german1'") &
done
wait
