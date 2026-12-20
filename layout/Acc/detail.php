<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
preg_match('~^/shop-acc/acc/([A-Za-z0-9]+)~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $m);
$a = AccModel::one("SELECT a.*, s.name shop_name, s.status shop_status, s.username shop_user, s.star_sum, s.star_num, s.id sid FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id WHERE a.code=?", 's', [strtoupper($m[1] ?? '')]);
if (!$a || ($a['status'] === 'hidden' && !(acc_is_login() && $taikhoan === $a['shop_user']))) { http_response_code(404); require $_SERVER['DOCUMENT_ROOT'] . '/app/insert/error/404.php'; exit; }
AccModel::exec("UPDATE acc_accounts SET views=views+1 WHERE id=?", 'i', [$a['id']]);
$g = AccModel::game($a['game']); $attrs = json_decode($a['attrs'] ?? '{}', true) ?: []; $imgs = json_decode($a['images'] ?? '[]', true) ?: [];
$price = AccModel::finalPrice($a); $mine = acc_is_login() && $taikhoan === $a['shop_user'];
$balance = acc_is_login() ? AccModel::balance($taikhoan) : 0;
$acc_title = $g['name'] . ' #' . $a['code']; $acc_desc = 'Mua tài khoản ' . $g['name'] . ' mã ' . $a['code'];
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
$others = AccModel::all("SELECT * FROM acc_accounts WHERE shop_id=? AND status='available' AND id<>? ORDER BY id DESC LIMIT 4", 'ii', [$a['shop_id'], $a['id']]);
?>
<main class="container acc-wrap">
  <div class="content-wrap"><div class="content-layout">
    <?php acc_tabs('home'); ?>
    <div class="acc-detail">
      <section class="acc-card acc-gallery" id="acc-gallery">
        <?php if (!$imgs): ?><img src="<?= acc_e(AccModel::imgUrl('')) ?>" alt=""><?php endif; ?>
        <?php foreach ($imgs as $im): ?><a data-fancybox="acc" href="<?= acc_e(AccModel::imgUrl($im)) ?>"><img class="lazyload" src="<?= acc_e(AccModel::imgUrl($im)) ?>" alt="<?= acc_e($g['name']) ?>"></a><?php endforeach; ?>
      </section>
      <section>
        <div class="acc-card" id="acc-info">
          <h1 class="acc-title"><i class="ri-gamepad-line"></i> <?= acc_e($g['name']) ?> <span class="acc-chip">#<?= acc_e($a['code']) ?></span></h1>
          <div class="acc-price" style="margin-bottom:12px"><b style="font-size:24px"><?= AccModel::money($price) ?></b>
            <?php if ($a['discount'] > 0): ?><s><?= AccModel::money($a['price']) ?></s><span class="acc-badge bad">-<?= (int)$a['discount'] ?>%</span><?php endif; ?></div>
          <ul class="acc-kv">
            <li><span class="k">Đăng nhập bằng</span><span class="v"><?= acc_e($g['logins'][$a['login_type']] ?? $a['login_type']) ?></span></li>
            <?php foreach ($g['fields'] as $k => $f): $v = $attrs[$k] ?? ''; if ($v === '') continue; ?>
              <li><span class="k"><?= acc_e($f['label']) ?></span><span class="v"><?= acc_e(AccModel::attrLabel($a['game'], $k, $v)) ?></span></li>
            <?php endforeach; ?>
            <li><span class="k">Trạng thái</span><span class="v"><?= acc_status_badge($a['status']) ?></span></li>
            <li><span class="k">Gian hàng</span><span class="v"><a href="/shop-acc/shop/<?= (int)$a['sid'] ?>"><?= acc_e($a['shop_name']) ?></a> <span class="acc-star">★ <?= $a['star_num'] ? number_format($a['star_sum'] / $a['star_num'], 1) : '5.0' ?></span></span></li>
            <li><span class="k">Lượt xem</span><span class="v"><?= number_format($a['views']) ?></span></li>
          </ul>
          <?php if ($a['description']): ?><p class="acc-muted" style="margin-top:12px;white-space:pre-line"><?= acc_e($a['description']) ?></p><?php endif; ?>
        </div>

        <div class="acc-card" id="acc-buy-box">
          <?php if ($a['status'] === 'sold'): ?>
            <div class="acc-empty" style="padding:10px">Tài khoản này đã được bán.</div>
          <?php elseif ($mine): ?>
            <div class="acc-muted">Đây là tài khoản của gian hàng bạn. <a href="/seller/sua-acc/<?= (int)$a['id'] ?>">Chỉnh sửa</a></div>
          <?php elseif (!acc_is_login()): ?>
            <a class="acc-btn" style="width:100%" href="/dang-nhap?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>"><i class="ri-login-box-line"></i> Đăng nhập để mua</a>
          <?php else: ?>
            <div class="acc-muted" style="margin-bottom:8px">Số dư ví: <b id="acc-balance"><?= AccModel::money($balance) ?></b></div>
            <div class="form-group" style="display:flex;gap:8px">
              <input class="acc-input" id="acc-promo" placeholder="Mã giảm giá (nếu có)">
              <button class="acc-btn alt" type="button" id="acc-promo-btn">Áp dụng</button>
            </div>
            <div style="display:flex;justify-content:space-between;margin:10px 0"><span>Thanh toán:</span><b id="acc-total" style="color:var(--theme-color);font-size:18px"><?= AccModel::money($price) ?></b></div>
            <?php if ($balance < $price): ?><a class="acc-btn green" style="width:100%;margin-bottom:8px" href="/nap-tien"><i class="ri-wallet-3-line"></i> Số dư không đủ - Nạp tiền</a><?php endif; ?>
            <button class="acc-btn" style="width:100%" id="acc-buy-btn" <?= $balance < $price ? 'disabled' : '' ?>><i class="ri-shopping-cart-2-line"></i> Mua ngay</button>
          <?php endif; ?>
        </div>
      </section>
    </div>
    <?php if ($others): ?>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-store-3-line"></i> Tài khoản khác của gian hàng</h2>
      <div class="acc-grid"><?php foreach ($others as $o) acc_card_item($o); ?></div></section>
    <?php endif; ?>
  </div></div>
</main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
<script>
(function(){
  var id=<?= (int)$a['id'] ?>, promo='';
  $('#acc-promo-btn').on('click',function(){
    var code=$('#acc-promo').val().trim();
    AccUI.post('check_promo',{id:id,code:code},function(r){ if(r.status){promo=code;$('#acc-total').text(r.total_text);}else{promo='';} },this);
  });
  $('#acc-buy-btn').on('click',function(){
    if(!confirm('Xác nhận mua tài khoản này?')) return;
    AccUI.post('buy',{id:id,promo:promo},function(r){ if(r.status&&r.redirect) setTimeout(function(){location.href=r.redirect},700); },this);
  });
})();
</script>
