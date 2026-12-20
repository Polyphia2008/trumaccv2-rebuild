#!/bin/bash
# Khởi động môi trường dev: MariaDB + PHP built-in server (cổng 8080)
cd "$(dirname "$0")/.."
if ! pgrep -x mariadbd >/dev/null; then sudo mkdir -p /run/mysqld && sudo chown mysql:mysql /run/mysqld; sudo sh -c 'nohup mysqld_safe >/tmp/mysqld.log 2>&1 &'; sleep 6; fi
export WS_DB_HOST=localhost WS_DB_USER=wsapp WS_DB_PASS=wsapp_dev_pw WS_DB_NAME=trumacc_ws
fuser -k 8080/tcp 2>/dev/null; sleep 1
setsid -f php -d display_errors=0 -d log_errors=1 -d error_log=/tmp/php_err.log -d upload_max_filesize=20M -d post_max_size=40M -S 0.0.0.0:8080 -t . dev/router.php > /tmp/php_server.log 2>&1 < /dev/null
sleep 1; echo started
