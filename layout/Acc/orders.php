<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
acc_require_login_page();
$acc_title = 'Đơn đã mua';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
$rows = AccModel::all("SELECT o.*, s.name shop_name FROM acc_orders o JOIN acc_shops s ON s.id=o.shop_id WHERE o.buyer=? ORDER BY o.id DESC LIMIT 100", 's', [$taikhoan]);
$new = (int)($_GET['new'] ?? 0);
?>
<main class="container acc-wrap"><div class="content-wrap"><div class="content-layout">
  <?php acc_tabs('orders'); ?>
  <section class="acc-card" id="acc-orders">
    <h1 class="acc-title"><i class="ri-shopping-bag-3-line"></i> Đơn hàng đã mua</h1>
    <?php if (!$rows): ?><div class="acc-empty">Bạn chưa mua tài khoản nào. <a href="/shop-acc">Mua ngay</a></div><?php endif; ?>
    <?php foreach ($rows as $o): $g = AccModel::game($o['game']); ?>
    <div class="acc-card" style="<?= $o['id'] == $new ? 'border-color:var(--theme-color)' : '' ?>">
      <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
        <div><b><?= acc_e($g['name'] ?? $o['game']) ?></b> <span class="acc-chip">#<?= acc_e($o['code']) ?></span>
          <div class="acc-muted">Shop: <a href="/shop-acc/shop/<?= (int)$o['shop_id'] ?>"><?= acc_e($o['shop_name']) ?></a> · <?= acc_e($o['created_at']) ?></div></div>
        <b style="color:var(--theme-color)"><?= AccModel::money($o['price_paid']) ?></b>
      </div>
      <ul class="acc-kv" style="margin-top:10px">
        <li><span class="k">Đăng nhập bằng</span><span class="v"><?= acc_e($g['logins'][$o['login_type']] ?? $o['login_type']) ?></span></li>
        <li><span class="k">Tài khoản</span><span class="v"><?= acc_e($o['acc_user']) ?><i class="ri-file-copy-line acc-copy" data-copy="<?= acc_e($o['acc_user']) ?>"></i></span></li>
        <li><span class="k">Mật khẩu</span><span class="v"><?= acc_e($o['acc_pass']) ?><i class="ri-file-copy-line acc-copy" data-copy="<?= acc_e($o['acc_pass']) ?>"></i></span></li>
        <?php if ($o['info']): ?><li><span class="k">Thông tin thêm</span><span class="v" style="white-space:pre-line"><?= acc_e($o['info']) ?></span></li><?php endif; ?>
        <?php if ($o['promo_code']): ?><li><span class="k">Mã giảm giá</span><span class="v"><?= acc_e($o['promo_code']) ?></span></li><?php endif; ?>
      </ul>
      <?php if ((int)$o['rating'] > 0): ?><div class="acc-muted" style="margin-top:8px">Bạn đã đánh giá: <span class="acc-star"><?= str_repeat('★', (int)$o['rating']) ?></span></div>
      <?php else: ?>
      <form class="acc-form" data-acc-action="rate" data-acc-next="reload" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap">
        <input type="hidden" name="order" value="<?= (int)$o['id'] ?>">
        <select name="star" style="width:110px"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor; ?></select>
        <input name="content" class="acc-input" style="flex:1;min-width:160px" placeholder="Nhận xét về gian hàng..." maxlength="300">
        <button class="acc-btn sm" type="submit">Đánh giá</button>
      </form><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>
</div></div></main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
