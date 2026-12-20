<?php
require_once('partials/head.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
require_once('partials/nav.php');

$parts = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/')); // admin/acc/{section}
$section = $parts[2] ?? 'shops';
$titles = ['shops' => 'Gian Hàng', 'accounts' => 'Tài Khoản Game', 'orders' => 'Đơn Hàng Shop Acc', 'withdraws' => 'Yêu Cầu Rút Tiền', 'cards' => 'Duyệt Thẻ Cào', 'settings' => 'Cấu Hình Shop Acc'];
if (!isset($titles[$section])) $section = 'shops';
$cnt = fn($sql) => (int)(AccModel::one($sql)['c'] ?? 0);
$e = 'acc_e';
$badge = function ($s) {
    $m = ['active' => ['success', 'Hoạt động'], 'pending' => ['warning', 'Chờ duyệt'], 'banned' => ['danger', 'Bị khóa'], 'available' => ['success', 'Đang bán'],
          'hidden' => ['secondary', 'Đang ẩn'], 'sold' => ['danger', 'Đã bán'], 'done' => ['success', 'Đã chuyển'], 'rejected' => ['danger', 'Từ chối'],
          'xuly' => ['warning', 'Chờ xử lý'], 'thanhcong' => ['success', 'Thành công'], 'thatbai' => ['danger', 'Thất bại']];
    [$c, $t] = $m[$s] ?? ['gray', $s];
    return '<span class="badge bg-' . $c . '">' . $t . '</span>';
};
$tabs = ['shops' => $cnt("SELECT COUNT(*) c FROM acc_shops WHERE status='pending'"), 'accounts' => 0, 'orders' => 0,
         'withdraws' => $cnt("SELECT COUNT(*) c FROM acc_withdraws WHERE status='pending'"), 'cards' => $cnt("SELECT COUNT(*) c FROM ws_history_card WHERE trangthai='xuly'"), 'settings' => 0];
?>
<div class="nk-content">
  <div class="container-fluid"><div class="nk-content-inner"><div class="nk-content-body">
    <div class="nk-block-head">
      <div class="nk-block-between g-3">
        <div class="nk-block-head-content">
          <h3 class="nk-block-title page-title">Shop Acc - <?= $titles[$section] ?></h3>
          <div class="nk-block-des text-soft"><p>Quản lý gian hàng, tài khoản game, đơn hàng, rút tiền và thẻ cào của module bán acc.</p></div>
        </div>
      </div>
      <ul class="nav nav-tabs mt-3" id="acc-admin-tabs">
        <?php foreach ($titles as $k => $t): ?>
          <li class="nav-item"><a class="nav-link <?= $k === $section ? 'active' : '' ?>" href="/admin/acc/<?= $k ?>"><?= $t ?>
            <?php if ($tabs[$k] > 0): ?><span class="badge badge-dim rounded-pill bg-warning"><?= $tabs[$k] ?></span><?php endif; ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="nk-block">
<?php switch ($section):

case 'shops':
  $rows = AccModel::all("SELECT s.*, (SELECT COUNT(*) FROM acc_accounts a WHERE a.shop_id=s.id) accs FROM acc_shops s ORDER BY FIELD(s.status,'pending','active','banned'), s.id DESC"); ?>
  <div class="card card-bordered card-stretch"><div class="card-inner table-responsive">
    <table class="table table-tranx text-nowrap" id="acc-shops"><thead><tr><th>#</th><th>Gian hàng</th><th>Chủ shop</th><th>Số acc</th><th>Số dư</th><th>Đánh giá</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
      <td>#<?= $r['id'] ?></td><td class="fw-bold"><a href="/shop-acc/shop/<?= $r['id'] ?>" target="_blank"><?= $e($r['name']) ?></a></td><td><?= $e($r['username']) ?></td>
      <td><?= (int)$r['accs'] ?></td><td><span class="badge bg-primary"><?= AccModel::money($r['balance']) ?></span></td><td><?= AccModel::shopRating($r) ?> ★ (<?= (int)$r['star_num'] ?>)</td>
      <td><?= $badge($r['status']) ?></td>
      <td class="text-end">
        <?php if ($r['status'] !== 'active'): ?><button class="btn btn-sm btn-success acc-do" data-do="admin_shop_status" data-id="<?= $r['id'] ?>" data-status="active"><?= $r['status'] === 'pending' ? 'Duyệt' : 'Mở khóa' ?></button><?php endif; ?>
        <?php if ($r['status'] !== 'banned'): ?><button class="btn btn-sm btn-danger acc-do" data-do="admin_shop_status" data-id="<?= $r['id'] ?>" data-status="banned" data-confirm="Khóa gian hàng này?">Khóa</button><?php endif; ?>
      </td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-soft">Chưa có gian hàng nào.</td></tr><?php endif; ?></tbody></table>
  </div></div>
<?php break;

case 'accounts':
  $rows = AccModel::all("SELECT a.*, s.name shop_name FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id ORDER BY a.id DESC LIMIT 300"); ?>
  <div class="card card-bordered card-stretch"><div class="card-inner table-responsive">
    <table class="table table-tranx datatable-init text-nowrap" id="acc-accounts"><thead><tr><th>Mã</th><th>Game</th><th>Gian hàng</th><th>Giá</th><th>Xem</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
      <td><a href="/shop-acc/acc/<?= $e($r['code']) ?>" target="_blank">#<?= $e($r['code']) ?></a></td><td><?= $e(AccModel::game($r['game'])['name'] ?? $r['game']) ?></td><td><?= $e($r['shop_name']) ?></td>
      <td><span class="badge bg-primary"><?= AccModel::money(AccModel::finalPrice($r)) ?></span></td><td><?= (int)$r['views'] ?></td><td><?= $badge($r['status']) ?></td>
      <td class="text-end"><?php if ($r['status'] !== 'sold'): ?><button class="btn btn-sm btn-danger acc-do" data-do="admin_delete_account" data-id="<?= $r['id'] ?>" data-confirm="Xóa tài khoản này?">Xóa</button><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div>
<?php break;

case 'orders':
  $rows = AccModel::all("SELECT o.*, s.name shop_name FROM acc_orders o JOIN acc_shops s ON s.id=o.shop_id ORDER BY o.id DESC LIMIT 300");
  $sum = AccModel::one("SELECT COALESCE(SUM(price_paid),0) a, COALESCE(SUM(price_paid-shop_income),0) b FROM acc_orders"); ?>
  <p>Tổng doanh số: <b><?= AccModel::money($sum['a']) ?></b> · Hoa hồng sàn (phí): <b><?= AccModel::money($sum['b']) ?></b></p>
  <div class="card card-bordered card-stretch"><div class="card-inner table-responsive">
    <table class="table table-tranx datatable-init text-nowrap" id="acc-orders"><thead><tr><th>Mã</th><th>Game</th><th>Người mua</th><th>Gian hàng</th><th>Giá thanh toán</th><th>Shop nhận</th><th>Đánh giá</th><th>Thời gian</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td>#<?= $e($r['code']) ?></td><td><?= $e(AccModel::game($r['game'])['name'] ?? $r['game']) ?></td><td><?= $e($r['buyer']) ?></td><td><?= $e($r['shop_name']) ?></td>
      <td><span class="badge bg-primary"><?= AccModel::money($r['price_paid']) ?></span></td><td><?= AccModel::money($r['shop_income']) ?></td><td><?= $r['rating'] ? str_repeat('★', (int)$r['rating']) : '-' ?></td><td><?= $e($r['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div></div>
<?php break;

case 'withdraws':
  $rows = AccModel::all("SELECT w.*, s.name shop_name, s.username FROM acc_withdraws w JOIN acc_shops s ON s.id=w.shop_id ORDER BY FIELD(w.status,'pending','done','rejected'), w.id DESC LIMIT 300"); ?>
  <div class="card card-bordered card-stretch"><div class="card-inner table-responsive">
    <table class="table table-tranx text-nowrap" id="acc-withdraws"><thead><tr><th>#</th><th>Gian hàng</th><th>Ngân hàng</th><th>Số tiền</th><th>Thực nhận</th><th>Thời gian</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td>#<?= $r['id'] ?></td><td><?= $e($r['shop_name']) ?><br><small class="text-soft"><?= $e($r['username']) ?></small></td>
      <td><?= $e($r['bank']) ?><br><span class="badge bg-secondary"><?= $e($r['stk']) ?> <a class="td-copy" data-copy="<?= $e($r['stk']) ?>"><i class="ri-file-copy-line"></i></a></span><br><small><?= $e($r['ctk']) ?></small></td>
      <td><?= AccModel::money($r['amount']) ?> <small class="text-soft">(phí <?= (int)$r['fee_percent'] ?>%)</small></td><td><span class="badge bg-primary"><?= AccModel::money($r['receive']) ?></span></td><td><?= $e($r['created_at']) ?></td><td><?= $badge($r['status']) ?></td>
      <td class="text-end"><?php if ($r['status'] === 'pending'): ?>
        <button class="btn btn-sm btn-success acc-do" data-do="admin_withdraw" data-id="<?= $r['id'] ?>" data-act="approve" data-confirm="Xác nhận đã chuyển khoản cho shop?">Đã chuyển</button>
        <button class="btn btn-sm btn-danger acc-do" data-do="admin_withdraw" data-id="<?= $r['id'] ?>" data-act="reject" data-confirm="Từ chối và hoàn tiền về gian hàng?">Từ chối</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-soft">Chưa có yêu cầu rút tiền.</td></tr><?php endif; ?></tbody></table>
  </div></div>
<?php break;

case 'cards':
  $rows = AccModel::all("SELECT * FROM ws_history_card ORDER BY FIELD(trangthai,'xuly') DESC, card_id DESC LIMIT 300");
  $rate = (int)AccModel::setting('card_rate', '80'); ?>
  <p class="text-soft">Thẻ chờ xử lý sẽ được cộng <b><?= $rate ?>%</b> mệnh giá vào ví người dùng khi bạn bấm <i>Duyệt</i>.</p>
  <div class="card card-bordered card-stretch"><div class="card-inner table-responsive">
    <table class="table table-tranx text-nowrap" id="acc-cards"><thead><tr><th>#</th><th>Tài khoản</th><th>Loại</th><th>Seri</th><th>Mã thẻ</th><th>Mệnh giá</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td>#<?= $r['card_id'] ?></td><td><?= $e($r['username']) ?></td><td><?= $e($r['loaithe']) ?></td>
      <td><span class="badge bg-secondary"><?= $e($r['seri']) ?></span></td><td><span class="badge bg-secondary"><?= $e($r['mathe']) ?> <a class="td-copy" data-copy="<?= $e($r['mathe']) ?>"><i class="ri-file-copy-line"></i></a></span></td>
      <td><span class="badge bg-primary"><?= AccModel::money($r['menhgia']) ?></span></td><td><?= $badge($r['trangthai']) ?></td>
      <td class="text-end"><?php if ($r['trangthai'] === 'xuly'): ?>
        <button class="btn btn-sm btn-success acc-do" data-do="admin_card" data-id="<?= $r['card_id'] ?>" data-act="approve">Duyệt</button>
        <button class="btn btn-sm btn-danger acc-do" data-do="admin_card" data-id="<?= $r['card_id'] ?>" data-act="reject" data-confirm="Từ chối thẻ này?">Từ chối</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-soft">Chưa có thẻ nào.</td></tr><?php endif; ?></tbody></table>
  </div></div>
<?php break;

case 'settings': ?>
  <div class="card card-bordered"><div class="card-inner">
    <form id="acc-settings-form" class="row g-3" style="max-width:640px">
      <div class="col-12"><label class="form-label">Phí rút tiền của gian hàng (%)</label><input class="form-control" type="number" min="0" max="50" name="withdraw_fee" value="<?= (int)AccModel::setting('withdraw_fee', '5') ?>"></div>
      <div class="col-12"><label class="form-label">Số tiền rút tối thiểu (đ)</label><input class="form-control" type="number" min="10000" step="1000" name="withdraw_min" value="<?= (int)AccModel::setting('withdraw_min', '50000') ?>"></div>
      <div class="col-12"><label class="form-label">Tỷ lệ quy đổi thẻ cào (% mệnh giá)</label><input class="form-control" type="number" min="1" max="100" name="card_rate" value="<?= (int)AccModel::setting('card_rate', '80') ?>"></div>
      <div class="col-12"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="auto-approve" name="shop_auto_approve" value="1" <?= AccModel::setting('shop_auto_approve', '0') === '1' ? 'checked' : '' ?>><label class="custom-control-label" for="auto-approve">Tự động duyệt gian hàng mới</label></div></div>
      <div class="col-12"><button class="btn btn-primary" type="submit"><em class="icon ni ni-save"></em> <span>Lưu cấu hình</span></button></div>
    </form>
  </div></div>
<?php break;
endswitch; ?>
    </div>
  </div></div></div>
</div>
<?php require_once('partials/foot.php'); ?>
<script>
(function () {
  function call(data, done) {
    Wsloader(true);
    $.ajax({ type: 'POST', url: '/ajax/acc/global', data: data, dataType: 'json' })
      .done(function (r) { Wsloader(false); r.status ? FuiToast.success(r.message) : FuiToast.error(r.message); if (r.status && done) done(); })
      .fail(function () { Wsloader(false); FuiToast.error('Mất kết nối đến máy chủ'); });
  }
  $(document).on('click', '.acc-do', function () {
    var b = $(this), d = { action: b.data('do'), id: b.data('id') };
    if (b.data('status')) d.status = b.data('status');
    if (b.data('act')) d.do = b.data('act');
    var run = function () { call(d, function () { setTimeout(function () { location.reload(); }, 600); }); };
    if (b.data('confirm')) Swal.fire({ title: 'Xác nhận', text: b.data('confirm'), icon: 'warning', showCancelButton: true, cancelButtonText: 'Hủy', confirmButtonText: 'Đồng ý' }).then(function (x) { if (x.isConfirmed) run(); });
    else run();
  });
  $('#acc-settings-form').on('submit', function (e) { e.preventDefault(); call($(this).serialize() + '&action=admin_settings'); });
})();
</script>
