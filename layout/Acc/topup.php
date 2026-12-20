<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');
acc_require_login_page();
$acc_title = 'Nạp tiền';
require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_start.php';
$banks = AccModel::all("SELECT * FROM ws_transfer ORDER BY transfer_id");
$memo = $TD->Setting('cuphap-transfer') . $user['user_id'];
$minTopup = (int)$TD->Setting('min-transfer'); $rate = (int)AccModel::setting('card_rate', '80');
$cards = AccModel::all("SELECT * FROM ws_history_card WHERE username=? ORDER BY card_id DESC LIMIT 10", 's', [$taikhoan]);
$logs = AccModel::all("SELECT * FROM acc_wallet_log WHERE username=? ORDER BY id DESC LIMIT 10", 's', [$taikhoan]);
$bankLogo = function ($name) { $k = strtolower(preg_replace('/[^a-z]/i', '', $name)); foreach (['mb' => 'mb', 'vietcombank' => 'vietcombank', 'acb' => 'acb', 'momo' => 'momo', 'zalopay' => 'zalopay', 'shopeepay' => 'shopeepay'] as $n => $f) if (strpos($k, $n) === 0) return '/' . __IMG__ . '/acc/bank/' . $f . '.png'; return '/' . __IMG__ . '/no-thumbnail.png'; };
?>
<main class="container acc-wrap"><div class="content-wrap"><div class="content-layout">
  <?php acc_tabs('topup'); ?>
  <section class="acc-stats">
    <div class="acc-stat"><span>Số dư hiện tại</span><b id="acc-wallet"><?= AccModel::money(AccModel::balance($taikhoan)) ?></b></div>
    <div class="acc-stat"><span>Tổng đã nạp</span><b><?= AccModel::money($user['tongnap']) ?></b></div>
    <div class="acc-stat"><span>Tổng đã chi</span><b><?= AccModel::money($user['tongtieu']) ?></b></div>
  </section>
  <div class="acc-detail">
    <section class="acc-card" id="topup-bank">
      <h2 class="acc-title"><i class="ri-bank-line"></i> Nạp qua chuyển khoản</h2>
      <p class="acc-muted">Chuyển khoản đúng nội dung bên dưới, tiền sẽ được cộng tự động. Tối thiểu <?= AccModel::money($minTopup) ?>.</p>
      <?php foreach ($banks as $b): ?>
      <div class="acc-bank"><img src="<?= acc_e($bankLogo($b['nganhang'])) ?>" alt="">
        <div style="flex:1"><b><?= acc_e($b['nganhang']) ?></b>
          <div>STK: <b><?= acc_e($b['stk']) ?></b><i class="ri-file-copy-line acc-copy" data-copy="<?= acc_e($b['stk']) ?>"></i></div>
          <div class="acc-muted">Chủ TK: <?= acc_e($b['chutaikhoan']) ?></div></div></div>
      <?php endforeach; ?>
      <?php if (!$banks): ?><div class="acc-empty">Quản trị viên chưa cấu hình tài khoản ngân hàng.</div><?php endif; ?>
      <div class="acc-bank" style="border-color:var(--theme-color)"><div style="flex:1"><span class="acc-muted">Nội dung chuyển khoản</span><br><b style="font-size:18px;color:var(--theme-color)"><?= acc_e($memo) ?></b></div>
        <i class="ri-file-copy-line acc-copy" data-copy="<?= acc_e($memo) ?>"></i></div>
    </section>
    <section class="acc-card" id="topup-card">
      <h2 class="acc-title"><i class="ri-sim-card-line"></i> Nạp thẻ cào</h2>
      <p class="acc-muted">Tỷ lệ quy đổi: <b><?= $rate ?>%</b> mệnh giá thẻ. Thẻ sai mệnh giá sẽ bị từ chối.</p>
      <form class="acc-form" data-acc-action="submit_card" data-acc-next="reload">
        <div class="row-2"><div class="form-group"><label>Nhà mạng</label><select name="telco"><?php foreach (['VIETTEL', 'VINAPHONE', 'MOBIFONE', 'VNMOBI', 'ZING', 'GATE'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label>Mệnh giá</label><select name="amount"><?php foreach ([10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000, 1000000] as $v): ?><option value="<?= $v ?>"><?= number_format($v, 0, ',', '.') ?>đ</option><?php endforeach; ?></select></div></div>
        <div class="form-group"><label>Số seri</label><input class="form-control" name="serial" required maxlength="25"></div>
        <div class="form-group"><label>Mã thẻ</label><input class="form-control" name="pin" required maxlength="25"></div>
        <button class="acc-btn" style="width:100%" type="submit"><i class="ri-send-plane-line"></i> Gửi thẻ</button>
      </form>
    </section>
  </div>
  <section class="acc-card"><h2 class="acc-title"><i class="ri-history-line"></i> Lịch sử nạp thẻ</h2>
    <div class="acc-scroll"><table class="acc-table"><thead><tr><th>Thời gian</th><th>Loại</th><th>Seri</th><th>Mệnh giá</th><th>Trạng thái</th></tr></thead><tbody>
    <?php foreach ($cards as $c): ?><tr><td><?= acc_e($c['thoigian']) ?></td><td><?= acc_e($c['loaithe']) ?></td><td><?= acc_e($c['seri']) ?></td><td><?= AccModel::money($c['menhgia']) ?></td><td><?= acc_status_badge($c['trangthai']) ?></td></tr><?php endforeach; ?>
    <?php if (!$cards): ?><tr><td colspan="5" class="acc-empty">Chưa có giao dịch.</td></tr><?php endif; ?></tbody></table></div></section>
  <section class="acc-card"><h2 class="acc-title"><i class="ri-exchange-funds-line"></i> Biến động số dư</h2>
    <div class="acc-scroll"><table class="acc-table"><thead><tr><th>Thời gian</th><th>Nội dung</th><th>Biến động</th><th>Số dư sau</th></tr></thead><tbody>
    <?php foreach ($logs as $l): ?><tr><td><?= acc_e($l['created_at']) ?></td><td><?= acc_e($l['reason']) ?></td><td style="color:<?= $l['amount'] >= 0 ? '#16a34a' : '#dc2626' ?>"><?= ($l['amount'] >= 0 ? '+' : '') . AccModel::money($l['amount']) ?></td><td><?= AccModel::money($l['balance_after']) ?></td></tr><?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="4" class="acc-empty">Chưa có biến động.</td></tr><?php endif; ?></tbody></table></div></section>
</div></div></main>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/page_end.php'; ?>
