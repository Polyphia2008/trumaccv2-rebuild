<?php
// Cấu hình DB: ưu tiên biến môi trường (dev/preview), mặc định rỗng để installer ghi đè.
$localhost_db = getenv('WS_DB_HOST') ?: 'localhost';
$username_db = getenv('WS_DB_USER') ?: '';
$password_db = getenv('WS_DB_PASS') ?: '';
$database_db = getenv('WS_DB_NAME') ?: '';
