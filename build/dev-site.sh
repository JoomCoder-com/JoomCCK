#!/usr/bin/env bash
# Runs JoomCCK from this folder: Joomla is put around the source, so every change is on the site at once.
#   build/dev-site.sh <Joomla full package.zip>   the first time
#   build/dev-site.sh                             again after new plugins or tables; content stays
# Git ignores the files of Joomla. The database has the name of the folder.
# Joomla itself must not remove or update JoomCCK here, that would change the source: its extensions are locked.
set -e
cd "$(dirname "$0")/.."
export XDEBUG_MODE=off
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
MYSQL=${MYSQL:-/e/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe}
site=$(basename "$PWD")
db=${site//-/_}
sql() { "$MYSQL" -uroot -N -e "$1" | tr -d '\r'; }

if [ ! -f configuration.php ]; then
  [ -f "$1" ] || { echo "Give the full package of Joomla 6: build/dev-site.sh <file.zip>"; exit 1; }
  [ -z "$(sql "SHOW DATABASES LIKE '${db//_/\\_}'")" ] || { echo "The database $db exists already: nothing was changed."; exit 1; }
  password=${JCCK_TEST_PASSWORD:-$(cat tests/.password)}
  unzip -nq "$1" -d .
  sql "CREATE DATABASE \`$db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  "$PHP" installation/joomla.php install --site-name="JoomCCK 7" --admin-user=Admin --admin-username=admin \
    --admin-password="$password" --admin-email=admin@example.com --db-type=mysqli --db-host=localhost --db-user=root \
    --db-pass= --db-name="$db" --db-prefix=jc7_ --db-encryption=0 -n --no-ansi
  rm -rf installation
fi

# New tables. Changed ones are only listed: what is on the site should stay.
tables=administrator/components/com_joomcck/sql/install.mysql.sql
if [ -n "$(sql "SELECT 1 FROM $db.jc7_extensions WHERE element='com_joomcck' AND state=0")" ]; then
  sed 's/#__/jc7_/g' "$tables" | "$MYSQL" -uroot "$db"
fi

"$PHP" cli/joomla.php extension:discover --no-ansi > /dev/null
mine="(element='com_joomcck' OR (type='plugin' AND (folder LIKE 'joomcck%' OR element LIKE 'joomcck%')) OR (type='module' AND element LIKE 'mod\\_joomcck%'))"
for id in $(sql "SELECT extension_id FROM $db.jc7_extensions WHERE state=-1 AND $mine ORDER BY type, folder, element"); do
  "$PHP" cli/joomla.php extension:discover:install --eid="$id" --no-ansi | grep -E '\[(OK|ERROR|WARNING)\]' || true
  sql "UPDATE $db.jc7_extensions SET enabled=1, locked=1 WHERE extension_id=$id"
done
rm -f administrator/cache/autoload_psr4.php

sql "DROP DATABASE IF EXISTS ${db}_schema; CREATE DATABASE ${db}_schema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
sed 's/#__/jc7_/g' "$tables" | "$MYSQL" -uroot "${db}_schema"
sql "SELECT CONCAT('To change by hand: ', table_name, '.', column_name, ' ', GROUP_CONCAT(CONCAT(IF(table_schema='$db', 'here ', 'should be '), column_type) SEPARATOR ', '))
  FROM information_schema.columns WHERE table_schema IN ('$db', '${db}_schema') AND table_name LIKE 'jc7\\_joomcck%'
  GROUP BY table_name, column_name HAVING COUNT(*) = 1 OR COUNT(DISTINCT column_type) > 1; DROP DATABASE ${db}_schema"
bash tests/users.sh "$site"
echo "http://localhost/$site/ and http://localhost/$site/administrator/"
