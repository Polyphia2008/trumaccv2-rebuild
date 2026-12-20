<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
$acc_title = 'Shop Acc Game'; $acc_desc = 'Mua bán tài khoản game uy tín, giao dịch tự động, bảo hành rõ ràng.';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
$counts = AccModel::countByGame();
$latest = AccModel::all("SELECT a.* FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id WHERE a.status='available' AND s.status='active' ORDER BY a.id DESC LIMIT 8");
$stats = AccModel::one("SELECT (SELECT COUNT(*) FROM acc_accounts WHERE status='available') av, (SELECT COUNT(*) FROM acc_orders) od, (SELECT COUNT(*) FROM acc_shops WHERE status='active') sh");
?>
<main class="container acc-wrap">
  <div class="content-wrap"><div class="content-layout">
    <?php acc_tabs('home'); ?>
    <section class="acc-card" id="acc-hero">
      <h1 class="acc-title"><i class="ri-store-2-line"></i> Shop Acc Game - Mua bán tài khoản uy tín</h1>
      <p class="acc-muted">Chọn game bên dưới để xem tài khoản đang bán. Thanh toán bằng số dư ví, nhận tài khoản ngay sau khi mua.</p>
      <div class="acc-stats" style="margin:14px 0 0">
        <div class="acc-stat"><span>Tài khoản đang bán</span><b><?= number_format($stats['av']) ?></b></div>
        <div class="acc-stat"><span>Đơn đã giao</span><b><?= number_format($stats['od']) ?></b></div>
        <div class="acc-stat"><span>Gian hàng hoạt động</span><b><?= number_format($stats['sh']) ?></b></div>
      </div>
    </section>

    <section class="acc-card" id="acc-games">
      <h2 class="acc-title"><i class="ri-gamepad-line"></i> Danh mục game</h2>
      <div class="acc-grid">
        <?php foreach (AccModel::games() as $slug => $g): ?>
        <a class="acc-game" href="/shop-acc/<?= acc_e($slug) ?>">
          <img class="lazyload" src="/<?= __IMG__ ?>/acc/categories/<?= acc_e($g['image']) ?>" alt="<?= acc_e($g['name']) ?>">
          <div class="meta"><b><?= acc_e($g['name']) ?></b><span><?= (int)($counts[$slug] ?? 0) ?> tài khoản</span></div>
        </a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="acc-card" id="acc-latest">
      <h2 class="acc-title"><i class="ri-flashlight-line"></i> Tài khoản mới đăng</h2>
      <?php if (!$latest): ?><div class="acc-empty">Chưa có tài khoản nào được đăng bán.</div>
      <?php else: ?><div class="acc-grid"><?php foreach ($latest as $a) acc_card_item($a); ?></div><?php endif; ?>
    </section>
  </div></div>
</main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
