<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
acc_require_login_page();

/* ---- Định tuyến mềm theo URL ---- */
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $path);              // seller[/section[/param]]
$section = $parts[1] ?? 'home';
$param = $parts[2] ?? null;
$map = ['home' => 'Tổng quan', 'acc' => 'Tài khoản của tôi', 'them-acc' => 'Đăng bán tài khoản', 'sua-acc' => 'Sửa tài khoản',
        'don-ban' => 'Đơn đã bán', 'khuyen-mai' => 'Mã khuyến mãi', 'rut-tien' => 'Rút tiền', 'cai-dat' => 'Cài đặt gian hàng'];
if (!isset($map[$section])) $section = 'home';

$shop = AccModel::shopByUser($taikhoan);
$acc_title = $shop ? $map[$section] . ' - ' . $shop['name'] : 'Mở gian hàng';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
?>
<main class="container acc-wrap"><div class="content-wrap"><div class="content-layout">
<?php acc_tabs('seller');

/* ---- Chưa có gian hàng: form đăng ký ---- */
if (!$shop): ?>
  <section class="acc-card" id="open-shop">
    <h2 class="acc-title"><i class="ri-store-3-line"></i> Đăng ký mở gian hàng</h2>
    <p class="acc-muted">Mở gian hàng để đăng bán tài khoản game. Quản trị viên sẽ duyệt đăng ký của bạn trước khi gian hàng hoạt động.</p>
    <form class="acc-form" data-acc-action="open_shop">
      <div class="form-group"><label>Tên gian hàng *</label><input class="form-control" name="name" required minlength="3" maxlength="60"></div>
      <div class="form-group"><label>Giới thiệu</label><textarea class="form-control" name="content" rows="3"></textarea></div>
      <div class="row-2">
        <div class="form-group"><label>Facebook</label><input class="form-control" name="facebook" placeholder="https://facebook.com/..."></div>
        <div class="form-group"><label>Zalo</label><input class="form-control" name="zalo"></div>
        <div class="form-group"><label>Youtube</label><input class="form-control" name="youtube"></div>
        <div class="form-group"><label>Hotline</label><input class="form-control" name="hotline"></div>
      </div>
      <button class="acc-btn" type="submit"><i class="ri-send-plane-line"></i> Gửi đăng ký</button>
    </form>
  </section>
<?php elseif ($shop['status'] !== 'active'): ?>
  <section class="acc-card"><div class="acc-empty">
    <?= acc_status_badge($shop['status']) ?>
    <p><?= $shop['status'] === 'pending' ? 'Gian hàng <b>' . acc_e($shop['name']) . '</b> đang chờ quản trị viên duyệt.' : 'Gian hàng của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.' ?></p>
  </div></section>
<?php else:
  $sid = (int)$shop['id'];
  $subTabs = ['home' => ['/seller', 'ri-dashboard-line'], 'acc' => ['/seller/acc', 'ri-gamepad-line'], 'them-acc' => ['/seller/them-acc', 'ri-add-circle-line'],
              'don-ban' => ['/seller/don-ban', 'ri-receipt-line'], 'khuyen-mai' => ['/seller/khuyen-mai', 'ri-coupon-3-line'],
              'rut-tien' => ['/seller/rut-tien', 'ri-bank-card-line'], 'cai-dat' => ['/seller/cai-dat', 'ri-settings-3-line']];
  echo '<div class="acc-tabs scroll-x no-scrollbar" id="seller-nav">';
  foreach ($subTabs as $k => [$href, $ic]) echo '<a href="' . $href . '" class="' . ($k === $section || ($k === 'acc' && $section === 'sua-acc') ? 'active' : '') . '"><i class="' . $ic . '"></i> ' . $map[$k] . '</a>';
  echo '</div>';

  switch ($section):
  /* ================= TỔNG QUAN ================= */
  case 'home':
    $st = AccModel::one("SELECT COUNT(*) total, SUM(status='available') av, SUM(status='sold') sold FROM acc_accounts WHERE shop_id=?", 'i', [$sid]);
    $rev = AccModel::one("SELECT COALESCE(SUM(shop_income),0) s FROM acc_orders WHERE shop_id=?", 'i', [$sid])['s'];
    $recent = AccModel::all("SELECT * FROM acc_orders WHERE shop_id=? ORDER BY id DESC LIMIT 5", 'i', [$sid]); ?>
    <section class="acc-stats" id="seller-stats">
      <div class="acc-stat"><span>Số dư gian hàng</span><b><?= AccModel::money($shop['balance']) ?></b></div>
      <div class="acc-stat"><span>Tổng doanh thu</span><b><?= AccModel::money($rev) ?></b></div>
      <div class="acc-stat"><span>Đang bán</span><b><?= (int)$st['av'] ?></b></div>
      <div class="acc-stat"><span>Đã bán</span><b><?= (int)$st['sold'] ?></b></div>
      <div class="acc-stat"><span>Đánh giá</span><b><i class="ri-star-fill acc-star"></i> <?= AccModel::shopRating($shop) ?> (<?= (int)$shop['star_num'] ?>)</b></div>
    </section>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-receipt-line"></i> Đơn bán gần đây</h2>
      <div class="acc-scroll"><table class="acc-table"><thead><tr><th>Mã</th><th>Game</th><th>Người mua</th><th>Thực nhận</th><th>Thời gian</th></tr></thead><tbody>
      <?php foreach ($recent as $o): ?><tr><td>#<?= acc_e($o['code']) ?></td><td><?= acc_e(AccModel::game($o['game'])['name'] ?? $o['game']) ?></td><td><?= acc_e($o['buyer']) ?></td><td><?= AccModel::money($o['shop_income']) ?></td><td><?= acc_e($o['created_at']) ?></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="5" class="acc-empty">Chưa có đơn hàng.</td></tr><?php endif; ?></tbody></table></div>
      <p style="margin-top:12px"><a class="acc-btn" href="/seller/them-acc"><i class="ri-add-line"></i> Đăng acc mới</a>
      <a class="acc-btn ghost" href="/shop-acc/shop/<?= $sid ?>"><i class="ri-external-link-line"></i> Xem gian hàng</a></p>
    </section>
  <?php break;

  /* ================= DANH SÁCH ACC ================= */
  case 'acc':
    $list = AccModel::all("SELECT * FROM acc_accounts WHERE shop_id=? ORDER BY id DESC", 'i', [$sid]); ?>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-gamepad-line"></i> Tài khoản của tôi (<?= count($list) ?>)</h2>
      <div class="acc-scroll"><table class="acc-table" id="seller-acc-table"><thead><tr><th>Ảnh</th><th>Mã</th><th>Game</th><th>Giá</th><th>Lượt xem</th><th>Trạng thái</th><th></th></tr></thead><tbody>
      <?php foreach ($list as $a): ?><tr>
        <td><img src="<?= acc_e(AccModel::imgUrl(AccModel::thumb($a))) ?>" style="width:54px;height:40px;object-fit:cover;border-radius:6px" alt=""></td>
        <td><a href="/shop-acc/acc/<?= acc_e($a['code']) ?>">#<?= acc_e($a['code']) ?></a></td>
        <td><?= acc_e(AccModel::game($a['game'])['name'] ?? $a['game']) ?></td>
        <td><b><?= AccModel::money(AccModel::finalPrice($a)) ?></b><?php if ($a['discount'] > 0): ?> <small class="acc-muted">(-<?= (int)$a['discount'] ?>%)</small><?php endif; ?></td>
        <td><?= (int)$a['views'] ?></td><td><?= acc_status_badge($a['status']) ?></td>
        <td style="white-space:nowrap"><?php if ($a['status'] !== 'sold'): ?>
          <a class="acc-btn sm ghost" href="/seller/sua-acc/<?= (int)$a['id'] ?>" title="Sửa"><i class="ri-edit-line"></i></a>
          <button class="acc-btn sm ghost" data-acc-do="toggle_account" data-p-id="<?= (int)$a['id'] ?>" title="Ẩn/Hiện"><i class="<?= $a['status'] === 'available' ? 'ri-eye-off-line' : 'ri-eye-line' ?>"></i></button>
          <button class="acc-btn sm ghost" data-acc-do="delete_account" data-p-id="<?= (int)$a['id'] ?>" data-confirm="Xóa tài khoản này?" title="Xóa"><i class="ri-delete-bin-line"></i></button>
        <?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="acc-empty">Bạn chưa đăng tài khoản nào.</td></tr><?php endif; ?></tbody></table></div>
    </section>
  <?php break;

  /* ================= THÊM / SỬA ACC ================= */
  case 'them-acc':
  case 'sua-acc':
    $edit = null; $slug = $param;
    if ($section === 'sua-acc') {
      $edit = AccModel::one("SELECT * FROM acc_accounts WHERE id=? AND shop_id=?", 'ii', [(int)$param, $sid]);
      if (!$edit || $edit['status'] === 'sold') { echo '<section class="acc-card"><div class="acc-empty">Không tìm thấy tài khoản hoặc tài khoản đã bán.</div></section>'; break; }
      $slug = $edit['game'];
    }
    if (!$slug || !AccModel::game($slug)) { // chọn game
      echo '<section class="acc-card"><h2 class="acc-title"><i class="ri-add-circle-line"></i> Chọn game muốn đăng bán</h2><div class="acc-grid" id="game-picker">';
      foreach (AccModel::games() as $k => $g) echo '<a class="acc-game" href="/seller/them-acc/' . $k . '"><img src="/' . __IMG__ . '/acc/categories/' . acc_e($g['image']) . '" alt=""><span>' . acc_e($g['name']) . '</span></a>';
      echo '</div></section>'; break;
    }
    $g = AccModel::game($slug); $at = $edit ? (json_decode($edit['attrs'], true) ?: []) : [];
    $val = fn($k, $d = '') => acc_e($edit[$k] ?? $d); ?>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-gamepad-line"></i> <?= $edit ? 'Sửa' : 'Đăng bán' ?> tài khoản <?= acc_e($g['name']) ?></h2>
      <form class="acc-form" id="account-form" data-acc-action="<?= $edit ? 'edit_account' : 'add_account' ?>" enctype="multipart/form-data">
        <input type="hidden" name="game" value="<?= acc_e($slug) ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <div class="row-2">
          <div class="form-group"><label>Loại đăng nhập *</label><select name="login"><?php foreach ($g['logins'] as $k => $l): ?><option value="<?= acc_e($k) ?>" <?= ($edit['login_type'] ?? '') === $k ? 'selected' : '' ?>><?= acc_e($l) ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label>Tài khoản game *</label><input class="form-control" name="account" required value="<?= $val('acc_user') ?>"></div>
          <div class="form-group"><label>Mật khẩu game *</label><input class="form-control" name="password" required value="<?= $val('acc_pass') ?>"></div>
          <div class="form-group"><label>Giá bán (đ) *</label><input class="form-control acc-money" name="price" required value="<?= $edit ? number_format($edit['price'], 0, ',', '.') : '' ?>"></div>
          <div class="form-group"><label>Giảm giá (%)</label><input class="form-control" type="number" name="discount" min="0" max="90" value="<?= (int)($edit['discount'] ?? 0) ?>"></div>
        </div>
        <h3 class="acc-title" style="font-size:15px">Thông tin hiển thị</h3>
        <div class="row-2">
        <?php foreach ($g['fields'] as $name => $f): ?>
          <div class="form-group"><label><?= acc_e($f['label']) ?> *</label>
          <?php if ($f['type'] === 'select'): ?><select name="<?= acc_e($name) ?>"><?php foreach ($f['options'] as $ov => $ol): ?><option value="<?= acc_e($ov) ?>" <?= (string)($at[$name] ?? '') === (string)$ov ? 'selected' : '' ?>><?= acc_e($ol) ?></option><?php endforeach; ?></select>
          <?php else: ?><input class="form-control" name="<?= acc_e($name) ?>" required value="<?= acc_e($at[$name] ?? '') ?>"><?php endif; ?></div>
        <?php endforeach; ?>
        </div>
        <div class="form-group"><label>Mô tả công khai</label><textarea class="form-control" name="describe" rows="3"><?= $val('description') ?></textarea></div>
        <div class="form-group"><label>Thông tin gửi người mua sau khi bán * <small class="acc-muted">(email khôi phục, ghi chú đổi pass... chỉ người mua thấy)</small></label><textarea class="form-control" name="info" rows="3" required><?= $val('info') ?></textarea></div>
        <div class="form-group"><label>Hình ảnh (tối đa 8 ảnh)<?= $edit ? ' - chọn ảnh mới sẽ thay thế toàn bộ ảnh cũ' : ' *' ?></label>
          <input class="form-control acc-files" type="file" name="images[]" accept="image/*" multiple data-preview="#img-preview" <?= $edit ? '' : 'required' ?>><div class="acc-preview" id="img-preview"></div></div>
        <button class="acc-btn" type="submit"><i class="ri-save-line"></i> <?= $edit ? 'Lưu thay đổi' : 'Đăng bán' ?></button>
        <a class="acc-btn ghost" href="/seller/acc">Hủy</a>
      </form>
    </section>
  <?php break;

  /* ================= ĐƠN ĐÃ BÁN ================= */
  case 'don-ban':
    $orders = AccModel::all("SELECT * FROM acc_orders WHERE shop_id=? ORDER BY id DESC LIMIT 100", 'i', [$sid]); ?>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-receipt-line"></i> Đơn đã bán</h2>
      <div class="acc-scroll"><table class="acc-table" id="seller-orders"><thead><tr><th>Mã</th><th>Game</th><th>Người mua</th><th>Giá bán</th><th>Thực nhận</th><th>Đánh giá</th><th>Thời gian</th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr><td>#<?= acc_e($o['code']) ?></td><td><?= acc_e(AccModel::game($o['game'])['name'] ?? $o['game']) ?></td><td><?= acc_e($o['buyer']) ?></td>
        <td><?= AccModel::money($o['price_paid']) ?></td><td><b><?= AccModel::money($o['shop_income']) ?></b></td>
        <td><?= $o['rating'] ? '<span class="acc-star">' . str_repeat('★', (int)$o['rating']) . '</span>' : '<span class="acc-muted">-</span>' ?></td><td><?= acc_e($o['created_at']) ?></td></tr><?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="7" class="acc-empty">Chưa có đơn hàng.</td></tr><?php endif; ?></tbody></table></div></section>
  <?php break;

  /* ================= KHUYẾN MÃI ================= */
  case 'khuyen-mai':
    $promos = AccModel::all("SELECT * FROM acc_promos WHERE shop_id=? ORDER BY id DESC", 'i', [$sid]); ?>
    <div class="acc-detail">
    <section class="acc-card"><h2 class="acc-title"><i class="ri-coupon-3-line"></i> Tạo mã giảm giá</h2>
      <form class="acc-form" data-acc-action="add_promo" data-acc-next="reload">
        <div class="form-group"><label>Mã *</label><input class="form-control" name="code" required maxlength="30" style="text-transform:uppercase"></div>
        <div class="row-2"><div class="form-group"><label>Loại</label><select name="type"><option value="percent">Giảm theo %</option><option value="amount">Giảm số tiền</option></select></div>
          <div class="form-group"><label>Giá trị *</label><input class="form-control acc-money" name="value" required></div>
          <div class="form-group"><label>Đơn tối thiểu (đ)</label><input class="form-control acc-money" name="min_order" value="0"></div>
          <div class="form-group"><label>Số lượt dùng</label><input class="form-control" type="number" name="max_uses" min="1" value="10"></div></div>
        <div class="form-group"><label>Áp dụng cho game</label><select name="game"><option value="all">Tất cả game</option><?php foreach (AccModel::games() as $k => $gg): ?><option value="<?= acc_e($k) ?>"><?= acc_e($gg['name']) ?></option><?php endforeach; ?></select></div>
        <button class="acc-btn" type="submit"><i class="ri-add-line"></i> Tạo mã</button>
      </form></section>
    <section class="acc-card"><h2 class="acc-title">Danh sách mã</h2>
      <div class="acc-scroll"><table class="acc-table" id="promo-table"><thead><tr><th>Mã</th><th>Giảm</th><th>Đã dùng</th><th></th></tr></thead><tbody>
      <?php foreach ($promos as $p): ?><tr><td><b><?= acc_e($p['code']) ?></b><br><small class="acc-muted"><?= $p['game'] === 'all' ? 'Tất cả game' : acc_e(AccModel::game($p['game'])['name'] ?? $p['game']) ?></small></td>
        <td><?= $p['type'] === 'percent' ? (int)$p['value'] . '%' : AccModel::money($p['value']) ?></td><td><?= (int)$p['used'] ?>/<?= (int)$p['max_uses'] ?></td>
        <td><button class="acc-btn sm ghost" data-acc-do="delete_promo" data-p-id="<?= (int)$p['id'] ?>" data-confirm="Xóa mã này?"><i class="ri-delete-bin-line"></i></button></td></tr><?php endforeach; ?>
      <?php if (!$promos): ?><tr><td colspan="4" class="acc-empty">Chưa có mã.</td></tr><?php endif; ?></tbody></table></div></section>
    </div>
  <?php break;

  /* ================= RÚT TIỀN ================= */
  case 'rut-tien':
    $wd = AccModel::all("SELECT * FROM acc_withdraws WHERE shop_id=? ORDER BY id DESC LIMIT 50", 'i', [$sid]);
    $fee = (int)AccModel::setting('withdraw_fee', '5'); $wmin = (int)AccModel::setting('withdraw_min', '50000'); ?>
    <div class="acc-detail">
    <section class="acc-card"><h2 class="acc-title"><i class="ri-bank-card-line"></i> Yêu cầu rút tiền</h2>
      <p class="acc-muted">Số dư: <b><?= AccModel::money($shop['balance']) ?></b> · Tối thiểu <?= AccModel::money($wmin) ?> · Phí <?= $fee ?>%</p>
      <form class="acc-form" data-acc-action="withdraw" data-acc-next="reload">
        <div class="form-group"><label>Ngân hàng *</label><input class="form-control" name="bank" required placeholder="VD: MBBank"></div>
        <div class="form-group"><label>Số tài khoản *</label><input class="form-control" name="stk" required inputmode="numeric"></div>
        <div class="form-group"><label>Chủ tài khoản *</label><input class="form-control" name="ctk" required></div>
        <div class="form-group"><label>Số tiền rút (đ) *</label><input class="form-control acc-money" name="amount" required></div>
        <button class="acc-btn" type="submit"><i class="ri-send-plane-line"></i> Gửi yêu cầu</button>
      </form></section>
    <section class="acc-card"><h2 class="acc-title">Lịch sử rút tiền</h2>
      <div class="acc-scroll"><table class="acc-table" id="withdraw-history"><thead><tr><th>Thời gian</th><th>Ngân hàng</th><th>Số tiền</th><th>Thực nhận</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($wd as $w): ?><tr><td><?= acc_e($w['created_at']) ?></td><td><?= acc_e($w['bank']) ?><br><small class="acc-muted"><?= acc_e($w['stk']) ?></small></td><td><?= AccModel::money($w['amount']) ?></td><td><?= AccModel::money($w['receive']) ?></td><td><?= acc_status_badge($w['status']) ?></td></tr><?php endforeach; ?>
      <?php if (!$wd): ?><tr><td colspan="5" class="acc-empty">Chưa có yêu cầu.</td></tr><?php endif; ?></tbody></table></div></section>
    </div>
  <?php break;

  /* ================= CÀI ĐẶT ================= */
  case 'cai-dat': ?>
    <section class="acc-card"><h2 class="acc-title"><i class="ri-settings-3-line"></i> Thông tin gian hàng</h2>
      <form class="acc-form" data-acc-action="update_shop" data-acc-next="reload">
        <div class="form-group"><label>Tên gian hàng *</label><input class="form-control" name="name" required value="<?= acc_e($shop['name']) ?>"></div>
        <div class="form-group"><label>Giới thiệu</label><textarea class="form-control" name="content" rows="3"><?= acc_e($shop['content']) ?></textarea></div>
        <div class="row-2">
          <div class="form-group"><label>Facebook</label><input class="form-control" name="facebook" value="<?= acc_e($shop['facebook']) ?>"></div>
          <div class="form-group"><label>Zalo</label><input class="form-control" name="zalo" value="<?= acc_e($shop['zalo']) ?>"></div>
          <div class="form-group"><label>Youtube</label><input class="form-control" name="youtube" value="<?= acc_e($shop['youtube']) ?>"></div>
          <div class="form-group"><label>Hotline</label><input class="form-control" name="hotline" value="<?= acc_e($shop['hotline']) ?>"></div>
        </div>
        <button class="acc-btn" type="submit"><i class="ri-save-line"></i> Lưu</button>
      </form></section>
  <?php break;
  endswitch;
endif; ?>
</div></div></main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
