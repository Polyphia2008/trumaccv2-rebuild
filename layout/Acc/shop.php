<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
preg_match('~^/shop-acc/shop/([0-9]+)~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $m);
$shop = AccModel::shopById((int)($m[1] ?? 0));
if (!$shop || $shop['status'] !== 'active') { http_response_code(404); require $_SERVER['DOCUMENT_ROOT'] . '/app/insert/error/404.php'; exit; }
$acc_title = 'Gian hàng ' . $shop['name']; $acc_desc = $shop['content'] ?: 'Gian hàng bán tài khoản game.';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
$per = 12; $page = max(1, (int)($_GET['page'] ?? 1)); $gf = $_GET['game'] ?? '';
$w = "shop_id=? AND status='available'"; $t = 'i'; $p = [$shop['id']];
if ($gf !== '' && AccModel::game($gf)) { $w .= " AND game=?"; $t .= 's'; $p[] = $gf; }
$total = (int)AccModel::one("SELECT COUNT(*) c FROM acc_accounts WHERE $w", $t, $p)['c'];
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$rows = AccModel::all("SELECT * FROM acc_accounts WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $t, $p);
$sold = (int)AccModel::one("SELECT COUNT(*) c FROM acc_orders WHERE shop_id=?", 'i', [$shop['id']])['c'];
$reviews = AccModel::all("SELECT r.*, u.hovaten FROM acc_ratings r JOIN users u ON u.username=r.username WHERE r.shop_id=? ORDER BY r.id DESC LIMIT 6", 'i', [$shop['id']]);
?>
<main class="container acc-wrap"><div class="content-wrap"><div class="content-layout">
  <?php acc_tabs('home'); ?>
  <section class="acc-card" id="shop-head">
    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      <img src="/<?= __IMG__ ?>/users/<?= acc_e($shop['avatar']) ?>" style="width:72px;height:72px;border-radius:50%;object-fit:cover" alt="">
      <div style="flex:1;min-width:200px">
        <h1 class="acc-title" style="margin:0"><?= acc_e($shop['name']) ?></h1>
        <div class="acc-muted">Chủ shop: <?= acc_e($shop['hovaten']) ?> · <span class="acc-star">★ <?= AccModel::shopRating($shop) ?></span> (<?= (int)$shop['star_num'] ?> đánh giá) · Đã bán <?= $sold ?> acc</div>
        <?php if ($shop['content']): ?><p style="margin:8px 0 0;white-space:pre-line"><?= acc_e($shop['content']) ?></p><?php endif; ?>
      </div>
      <div class="acc-side" style="margin:0">
        <?php if ($shop['zalo']): ?><a href="https://zalo.me/<?= acc_e($shop['zalo']) ?>" target="_blank" rel="noopener">Zalo</a><?php endif; ?>
        <?php if ($shop['facebook']): ?><a href="<?= acc_e($shop['facebook']) ?>" target="_blank" rel="noopener nofollow">Facebook</a><?php endif; ?>
        <?php if ($shop['hotline']): ?><a href="tel:<?= acc_e($shop['hotline']) ?>"><?= acc_e($shop['hotline']) ?></a><?php endif; ?>
      </div>
    </div>
  </section>
  <section class="acc-card">
    <form class="acc-filter" method="get"><select name="game" onchange="this.form.submit()"><option value="">Tất cả game</option>
      <?php foreach (AccModel::games() as $s => $g): ?><option value="<?= acc_e($s) ?>" <?= $gf === $s ? 'selected' : '' ?>><?= acc_e($g['name']) ?></option><?php endforeach; ?></select></form>
    <?php if (!$rows): ?><div class="acc-empty">Gian hàng chưa có tài khoản nào.</div>
    <?php else: ?><div class="acc-grid"><?php foreach ($rows as $a) acc_card_item($a); ?></div><?php endif; ?>
    <?php acc_pager($page, $pages, '/shop-acc/shop/' . (int)$shop['id'] . ($gf ? '?game=' . urlencode($gf) : '')); ?>
  </section>
  <?php if ($reviews): ?>
  <section class="acc-card"><h2 class="acc-title"><i class="ri-chat-smile-2-line"></i> Đánh giá gần đây</h2>
    <?php foreach ($reviews as $r): ?><div style="padding:8px 0;border-bottom:1px dashed var(--main-border-color)">
      <b><?= acc_e($r['hovaten']) ?></b> <span class="acc-star"><?= str_repeat('★', (int)$r['star']) ?></span> <span class="acc-muted"><?= acc_e($r['created_at']) ?></span>
      <div><?= acc_e($r['content']) ?></div></div><?php endforeach; ?></section>
  <?php endif; ?>
</div></div></main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
