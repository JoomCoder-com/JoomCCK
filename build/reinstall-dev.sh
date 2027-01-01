#!/usr/bin/env bash
# Removes JoomCCK from the two local test sites, checks nothing stays behind, and installs the package again.
# For changes to the tables during development. The records on the test sites are lost: build/reinstall-dev.sh <version>
cd "$(dirname "$0")/.." || exit 1
PHP=${PHP83:-/e/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe}
MYSQL=${MYSQL:-/e/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe}
for site in jcck-j60 jcck-j62; do
  (cd "../$site" || exit
   db="${site/-/_}"
   id=$("$MYSQL" -uroot -N -e "select extension_id from $db.jc7_extensions where element='pkg_joomcck'" | tr -d '\r')
   [ -n "$id" ] && echo yes | XDEBUG_MODE=off "$PHP" cli/joomla.php extension:remove "$id" --no-ansi 2>&1 | grep -E '\[(OK|ERROR|WARNING)\]|rror' | sed "s/^/$site remove: /"
   left=$("$MYSQL" -uroot -N -e "select concat('extension ',type,' ',folder,' ',element) from $db.jc7_extensions where element like '%joomcck%' or folder like 'joomcck%'; select concat('table ',table_name) from information_schema.tables where table_schema='$db' and table_name like 'jc7\\_joomcck%'; select concat('asset ',name) from $db.jc7_assets where name like 'com_joomcck%'; select concat('task ',title) from $db.jc7_scheduler_tasks where type like 'joomcck.%'; select concat('mail ',template_id) from $db.jc7_mail_templates where template_id like 'com_joomcck%'" | tr -d '\r')
   files=$(ls -d administrator/components/com_joomcck components/com_joomcck media/com_joomcck media/plg_joomcck* plugins/joomcck/* plugins/joomcckapps/* plugins/console/joomcck plugins/task/joomcck modules/mod_joomcck* administrator/manifests/packages/joomcck administrator/manifests/packages/pkg_joomcck.xml 2>/dev/null)
   echo "$site left behind: ${left:-nothing in the database}; ${files:-no files}") &
done
wait
bash build/install-dev.sh "$@"
bash tests/users.sh > /dev/null
