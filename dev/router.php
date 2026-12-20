<?php
/**
 * Router cho PHP built-in server (giả lập .htaccess của Apache).
 * Chạy: php -S 0.0.0.0:8080 -t . dev/router.php
 */
$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $root;

// Chặn vùng nhạy cảm
$deny = '~^/(public/cache/|layout/Client/(admin|msg|products)/|dev/|database/|\.git|install\.lock|\.env)~';
if (preg_match($deny, $uri)) { http_response_code(403); echo 'Forbidden'; return true; }

// File tĩnh có thật
$file = $root . $uri;
if ($uri !== '/' && is_file($file) && !preg_match('~\.(php|phtml|sql)$~', $uri)) { return false; }

$rules = [
  '~^/install/?$~' => '/install/index.php',
  '~^/app/data-modal$~' => '/app/insert/data.modal.php',
  '~^/cron-jobs/global$~' => '/app/cron-jobs/global.php',
  '~^/call-back/card5s$~' => '/app/function/callback/card5s.php',
  '~^/call-back/bank$~' => '/app/function/callback/bank.php',
  '~^/verifybot$~' => '/app/module/protects/__Verifybot.php',
  '~^/goto$~' => '/layout/Pages/goto.php',
  '~^/download(/.*)?$~' => '/layout/Pages/download.php',
  '~^/(view-code|t)/([^/]+)$~' => '/layout/Pages/products.php',
  '~^/ve-chung-toi/?$~' => '/layout/Pages/about-us.php',
  '~^/dieu-khoan/?$~' => '/layout/Pages/tos.php',
  '~^/bang-xep-hang/$~' => '/layout/Pages/bxh.php',
  '~^/xo-so/$~' => '/layout/Pages/xoso.php',
  '~^/RefreshSession$~' => '/layout/Web-Services/Oauth/RefreshSessionChecker.php',
  '~^/(dang-nhap|dang-ky|login|signup|signin|register|user-auth)$~' => '/layout/Pages/vendor/user-auth.php',
  '~^/search/(.*)$~' => '/layout/Pages/search.php',
  '~^/(profile|author)/(.*)$~' => '/user/profile.php',
  '~^/user/(account|balance|history-order|level|plans|security|verify)$~' => '/user/index.php',
  '~^/user/?$~' => '/user/index.php',
  '~^/message/(chat|system)~' => '/message/index.php',
  '~^/message/?$~' => '/message/index.php',
  '~^/dien-dan/$~' => '/layout/Pages/forum.php',
  '~^/dien-dan$~' => '/layout/Pages/forums.php',
  '~^/create/newposts$~' => '/layout/Client/user/newpost.php',
  '~^/api/random-img-sign$~' => '/app/api/random-img.php',
  '~^/api/qr-code$~' => '/app/api/qr-code.php',
  '~^/api/find-info-facebook$~' => '/app/api/find-info-facebook.php',
  '~^/api/cham-ngon$~' => '/app/api/cham-ngon.php',
  '~^/admin/auth/login$~' => '/admin/auth/login.php',
  '~^/admin/auth/logout$~' => '/admin/auth/logout.php',
  '~^/admin/profile/logs$~' => '/admin/logs.php',
  '~^/admin/?$~' => '/admin/index.php',
  '~^/admin/dashboard$~' => '/admin/index.php',
  '~^/admin/analytics$~' => '/admin/analytics.php',
  '~^/admin/create/product$~' => '/admin/add-product.php',
  '~^/admin/create/forum$~' => '/admin/forum.php',
  '~^/admin/products/list$~' => '/admin/product-list.php',
  '~^/admin/history/product$~' => '/admin/history-product.php',
  '~^/admin/users/list$~' => '/admin/user-list.php',
  '~^/admin/users/banned$~' => '/admin/user-banned.php',
  '~^/admin/history/bank$~' => '/admin/bank.php',
  '~^/admin/history/card$~' => '/admin/card.php',
  '~^/admin/manager/payment$~' => '/admin/payment.php',
  '~^/admin/comments$~' => '/admin/comments.php',
  '~^/admin/activity/log$~' => '/admin/activity.php',
  '~^/admin/handle/report$~' => '/admin/report.php',
  '~^/admin/manager/plan$~' => '/admin/plan.php',
  '~^/admin/cron-jobs$~' => '/admin/cron-job.php',
  '~^/admin/verify$~' => '/admin/verify.php',
  '~^/admin/upload-img-get-link$~' => '/admin/upload-img.php',
  '~^/admin/handle/view-report/t/([0-9a-zA-Z]+)$~' => '/admin/view-report.php',
  '~^/admin/users/edit/([0-9a-zA-Z]+)$~' => '/admin/edit-user.php',
  '~^/admin/settings(/.*)?$~' => '/admin/settings.php',
  '~^/ajax/users/global\.users$~' => '/app/ajax/users/global.users.php',
  '~^/ajax/admin/global\.admin$~' => '/app/ajax/admin/global.admin.php',
  '~^/ajax/default/installer$~' => '/app/ajax/default/installer.php',
  '~^/ajax/human$~' => '/app/ajax/default/human.php',
];
// @@ACC_RULES@@ — rules của module Shop Acc (dev/acc_rules.php)
if (is_file(__DIR__ . '/acc_rules.php')) { $rules = array_merge(require __DIR__ . '/acc_rules.php', $rules); }

foreach ($rules as $re => $target) {
  if (preg_match($re, $uri)) {
    $script = $root . $target;
    if (!is_file($script)) break;
    $_SERVER['SCRIPT_NAME'] = $target;
    $_SERVER['SCRIPT_FILENAME'] = $script;
    chdir(dirname($script));
    require $script;
    return true;
  }
}
// Trang chủ / file php trực tiếp
if ($uri === '/' ) { chdir($root); require $root . '/index.php'; return true; }
if (preg_match('~\.php$~', $uri) && is_file($file)) { chdir(dirname($file)); require $file; return true; }
http_response_code(404);
$e = $root . '/app/insert/error/404.php';
if (is_file($e)) { require $e; } else { echo '404'; }
return true;
