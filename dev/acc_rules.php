<?php
// Rewrite cho module Shop Acc (dev router). Bản Apache tương ứng nằm trong .htaccess.
return [
  '~^/shop-acc/?$~' => '/layout/Acc/index.php',
  '~^/shop-acc/don-hang/?$~' => '/layout/Acc/orders.php',
  '~^/shop-acc/acc/([A-Za-z0-9]+)/?$~' => '/layout/Acc/detail.php',
  '~^/shop-acc/shop/([0-9]+)/?$~' => '/layout/Acc/shop.php',
  '~^/shop-acc/([a-z0-9-]+)/?$~' => '/layout/Acc/game.php',
  '~^/nap-tien/?$~' => '/layout/Acc/topup.php',
  '~^/seller/?$~' => '/layout/Acc/seller.php',
  '~^/seller/(acc|them-acc|don-ban|khuyen-mai|rut-tien|cai-dat)/?$~' => '/layout/Acc/seller.php',
  '~^/seller/them-acc/([a-z0-9-]+)/?$~' => '/layout/Acc/seller.php',
  '~^/seller/sua-acc/([0-9]+)/?$~' => '/layout/Acc/seller.php',
  '~^/ajax/acc/global$~' => '/app/ajax/acc/global.acc.php',
  '~^/admin/acc/(shops|accounts|orders|withdraws|settings)/?$~' => '/admin/acc.php',
  '~^/call-back/acc-card$~' => '/app/function/callback/acc-card.php',
];
