<?php
/** Bootstrap chung cho các trang/ajax của module Shop Acc. */
require_once($_SERVER['DOCUMENT_ROOT'] . '/config/Database.php');
require_once __DIR__ . '/AccModel.php';

function acc_is_login(): bool
{
    global $isLogin, $taikhoan, $user;
    return $isLogin->TD($taikhoan, $user);
}

function acc_require_login_page(): void
{
    if (!acc_is_login()) { header('Location: /dang-nhap?next=' . urlencode($_SERVER['REQUEST_URI'])); exit; }
}

function acc_is_admin(): bool
{
    global $user;
    return acc_is_login() && UserSession::CheckAdmin($user);
}

function acc_json(bool $ok, string $msg, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => $ok, 'message' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Chặn CSRF cơ bản: yêu cầu POST cùng origin. */
function acc_same_origin(): void
{
    $h = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    if ($h === '') return;
    $host = parse_url($h, PHP_URL_HOST);
    if ($host && strcasecmp($host, explode(':', $_SERVER['HTTP_HOST'])[0]) !== 0) acc_json(false, 'Yêu cầu không hợp lệ (cross-origin).');
}

function acc_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Mở trang với khung WusTeam (head + nav). */
function acc_page_start(string $title, string $desc = ''): void
{
    global $TD, $thanhdieudb, $user, $taikhoan, $isLogin, $databaseWs, $domain, $website_domain, $current_url, $totals, $plans, $transfer, $images_plans, $title_plans;
    $GLOBALS['options_header'] = ['title' => $title . ' | ' . $TD->Setting('name-site'), 'description' => $desc ?: $TD->Setting('description')];
    require_once($_SERVER['DOCUMENT_ROOT'] . '/include/head.php');
    echo '<link rel="stylesheet" href="/' . __CSS__ . '/acc.css?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . '/' . __CSS__ . '/acc.css') . '">';
    require_once($_SERVER['DOCUMENT_ROOT'] . '/include/nav.php');
}

function acc_page_end(): void
{
    global $TD, $thanhdieudb, $user, $taikhoan, $isLogin, $databaseWs, $domain, $website_domain, $current_url, $transfer, $plans;
    echo '<script src="/' . __JS__ . '/acc.js?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . '/' . __JS__ . '/acc.js') . '"></script>';
    require_once($_SERVER['DOCUMENT_ROOT'] . '/include/foot.php');
}

function acc_tabs(string $active): void
{
    $tabs = ['/shop-acc' => ['ri-store-2-line', 'Shop Acc', 'home'], '/nap-tien' => ['ri-wallet-3-line', 'Nạp tiền', 'topup'],
             '/shop-acc/don-hang' => ['ri-shopping-bag-3-line', 'Đơn đã mua', 'orders'], '/seller' => ['ri-store-3-line', 'Gian hàng của tôi', 'seller']];
    echo '<div class="acc-tabs scroll-x no-scrollbar">';
    foreach ($tabs as $href => [$ic, $label, $key]) echo '<a href="' . $href . '" class="' . ($key === $active ? 'active' : '') . '"><i class="' . $ic . '"></i> ' . $label . '</a>';
    echo '</div>';
}
