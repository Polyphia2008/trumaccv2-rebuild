<?php
/**
 * AJAX trung tâm module Shop Acc. Mọi action POST, trả JSON {status,message,...}.
 */
require_once($_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/bootstrap.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') acc_json(false, 'Phương thức không hợp lệ.');
acc_same_origin();
$act = $_POST['action'] ?? '';

$publicActs = ['check_promo'];
if (!in_array($act, $publicActs, true) && !acc_is_login()) {
    acc_json(false, 'Vui lòng đăng nhập để tiếp tục.', ['redirect' => '/dang-nhap']);
}
$me = $taikhoan;
$shop = $me ? AccModel::shopByUser($me) : null;
$needShop = function () use (&$shop) {
    if (!$shop) acc_json(false, 'Bạn chưa có gian hàng.');
    if ($shop['status'] !== 'active') acc_json(false, 'Gian hàng của bạn chưa được duyệt hoặc đã bị khóa.');
};

switch ($act) {
    /* ===== Người dùng ===== */
    case 'open_shop':
        [$ok, $msg] = AccModel::openShop($me, $_POST);
        acc_json($ok, $msg, $ok ? ['redirect' => '/seller'] : []);

    case 'check_promo': {
        $acc = AccModel::one("SELECT * FROM acc_accounts WHERE id=?", 'i', [(int)($_POST['id'] ?? 0)]);
        if (!$acc) acc_json(false, 'Tài khoản không tồn tại.');
        [$ok, $msg, $off] = AccModel::checkPromo((int)$acc['shop_id'], $_POST['code'] ?? '', $acc);
        acc_json($ok, $msg, ['off' => $off, 'total' => AccModel::finalPrice($acc) - $off, 'total_text' => AccModel::money(AccModel::finalPrice($acc) - $off)]);
    }

    case 'buy': {
        [$ok, $msg, $oid] = AccModel::buy($me, (int)($_POST['id'] ?? 0), $_POST['promo'] ?? '');
        acc_json($ok, $msg, $ok ? ['redirect' => '/shop-acc/don-hang?new=' . $oid] : []);
    }

    case 'rate':
        [$ok, $msg] = AccModel::rate($me, (int)($_POST['order'] ?? 0), (int)($_POST['star'] ?? 5), trim($_POST['content'] ?? ''));
        acc_json($ok, $msg);

    case 'submit_card':
        [$ok, $msg] = AccModel::submitCard($me, strtoupper(trim($_POST['telco'] ?? '')), trim($_POST['serial'] ?? ''), trim($_POST['pin'] ?? ''), (int)($_POST['amount'] ?? 0));
        acc_json($ok, $msg);

    /* ===== Seller: tài khoản game ===== */
    case 'add_account': {
        $needShop();
        [$ok, $data] = AccModel::sanitizeAccount($_POST['game'] ?? '', $_POST);
        if (!$ok) acc_json(false, $data);
        $imgs = AccModel::saveImages($_FILES['images'] ?? []);
        if (!$imgs) acc_json(false, 'Vui lòng tải lên ít nhất 1 hình ảnh hợp lệ (jpg/png/webp/gif, tối đa 8MB).');
        $code = AccModel::newCode(); $im = json_encode($imgs);
        AccModel::exec("INSERT INTO acc_accounts (code,shop_id,game,login_type,acc_user,acc_pass,info,description,price,discount,images,attrs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            'sissssssiiss', [$code, $shop['id'], $data['game'], $data['login_type'], $data['acc_user'], $data['acc_pass'], $data['info'], $data['description'], $data['price'], $data['discount'], $im, $data['attrs']]);
        acc_json(true, 'Đăng tài khoản thành công! Mã: ' . $code, ['redirect' => '/seller/acc']);
    }

    case 'edit_account': {
        $needShop();
        $id = (int)($_POST['id'] ?? 0);
        $acc = AccModel::one("SELECT * FROM acc_accounts WHERE id=? AND shop_id=?", 'ii', [$id, $shop['id']]);
        if (!$acc) acc_json(false, 'Không tìm thấy tài khoản.');
        if ($acc['status'] === 'sold') acc_json(false, 'Tài khoản đã bán, không thể chỉnh sửa.');
        [$ok, $data] = AccModel::sanitizeAccount($acc['game'], $_POST);
        if (!$ok) acc_json(false, $data);
        $imgs = json_decode($acc['images'], true) ?: [];
        $new = AccModel::saveImages($_FILES['images'] ?? []);
        if ($new) $imgs = $new;
        $im = json_encode($imgs);
        AccModel::exec("UPDATE acc_accounts SET login_type=?,acc_user=?,acc_pass=?,info=?,description=?,price=?,discount=?,images=?,attrs=? WHERE id=?",
            'sssssiissi', [$data['login_type'], $data['acc_user'], $data['acc_pass'], $data['info'], $data['description'], $data['price'], $data['discount'], $im, $data['attrs'], $id]);
        acc_json(true, 'Đã cập nhật tài khoản.', ['redirect' => '/seller/acc']);
    }

    case 'toggle_account': {
        $needShop();
        $acc = AccModel::one("SELECT * FROM acc_accounts WHERE id=? AND shop_id=?", 'ii', [(int)($_POST['id'] ?? 0), $shop['id']]);
        if (!$acc || $acc['status'] === 'sold') acc_json(false, 'Không thể thay đổi trạng thái tài khoản này.');
        $ns = $acc['status'] === 'available' ? 'hidden' : 'available';
        AccModel::exec("UPDATE acc_accounts SET status=? WHERE id=?", 'si', [$ns, $acc['id']]);
        acc_json(true, $ns === 'hidden' ? 'Đã ẩn tài khoản.' : 'Đã hiển thị tài khoản.');
    }

    case 'delete_account': {
        $needShop();
        $acc = AccModel::one("SELECT * FROM acc_accounts WHERE id=? AND shop_id=?", 'ii', [(int)($_POST['id'] ?? 0), $shop['id']]);
        if (!$acc) acc_json(false, 'Không tìm thấy tài khoản.');
        if ($acc['status'] === 'sold') acc_json(false, 'Tài khoản đã bán, không thể xóa.');
        AccModel::exec("DELETE FROM acc_accounts WHERE id=?", 'i', [$acc['id']]);
        acc_json(true, 'Đã xóa tài khoản.');
    }

    /* ===== Seller: khuyến mãi ===== */
    case 'add_promo': {
        $needShop();
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $type = ($_POST['type'] ?? '') === 'amount' ? 'amount' : 'percent';
        $val = (int)preg_replace('/\D/', '', $_POST['value'] ?? '0');
        $max = max(1, (int)($_POST['max_uses'] ?? 1)); $min = (int)preg_replace('/\D/', '', $_POST['min_order'] ?? '0');
        $game = $_POST['game'] ?? 'all';
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) acc_json(false, 'Mã gồm 3-30 ký tự chữ/số.');
        if ($val < 1 || ($type === 'percent' && $val > 100)) acc_json(false, 'Giá trị giảm không hợp lệ.');
        if ($game !== 'all' && !AccModel::game($game)) acc_json(false, 'Game không hợp lệ.');
        if (AccModel::one("SELECT 1 FROM acc_promos WHERE shop_id=? AND code=?", 'is', [$shop['id'], $code])) acc_json(false, 'Mã này đã tồn tại.');
        AccModel::exec("INSERT INTO acc_promos (shop_id,code,type,value,min_order,game,max_uses) VALUES (?,?,?,?,?,?,?)", 'issiisi', [$shop['id'], $code, $type, $val, $min, $game, $max]);
        acc_json(true, 'Đã tạo mã giảm giá.');
    }

    case 'delete_promo':
        $needShop();
        AccModel::exec("DELETE FROM acc_promos WHERE id=? AND shop_id=?", 'ii', [(int)($_POST['id'] ?? 0), $shop['id']]);
        acc_json(true, 'Đã xóa mã giảm giá.');

    /* ===== Seller: rút tiền / cài đặt ===== */
    case 'withdraw':
        $needShop();
        [$ok, $msg] = AccModel::requestWithdraw($shop, trim($_POST['bank'] ?? ''), trim($_POST['stk'] ?? ''), trim($_POST['ctk'] ?? ''), (int)preg_replace('/\D/', '', $_POST['amount'] ?? '0'));
        acc_json($ok, $msg);

    case 'update_shop':
        if (!$shop) acc_json(false, 'Bạn chưa có gian hàng.');
        $name = trim($_POST['name'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 60) acc_json(false, 'Tên gian hàng từ 3 đến 60 ký tự.');
        AccModel::exec("UPDATE acc_shops SET name=?,content=?,facebook=?,youtube=?,zalo=?,hotline=? WHERE id=?", 'ssssssi',
            [$name, trim($_POST['content'] ?? ''), trim($_POST['facebook'] ?? ''), trim($_POST['youtube'] ?? ''), trim($_POST['zalo'] ?? ''), trim($_POST['hotline'] ?? ''), $shop['id']]);
        acc_json(true, 'Đã lưu thông tin gian hàng.');

    /* ===== Admin ===== */
    case 'admin_shop_status': {
        if (!acc_is_admin()) acc_json(false, 'Bạn không có quyền.');
        $st = $_POST['status'] ?? '';
        if (!in_array($st, ['active', 'pending', 'banned'], true)) acc_json(false, 'Trạng thái không hợp lệ.');
        AccModel::exec("UPDATE acc_shops SET status=? WHERE id=?", 'si', [$st, (int)($_POST['id'] ?? 0)]);
        acc_json(true, 'Đã cập nhật trạng thái gian hàng.');
    }

    case 'admin_withdraw': {
        if (!acc_is_admin()) acc_json(false, 'Bạn không có quyền.');
        [$ok, $msg] = AccModel::resolveWithdraw((int)($_POST['id'] ?? 0), ($_POST['do'] ?? '') === 'approve');
        acc_json($ok, $msg);
    }

    case 'admin_delete_account':
        if (!acc_is_admin()) acc_json(false, 'Bạn không có quyền.');
        $acc = AccModel::one("SELECT status FROM acc_accounts WHERE id=?", 'i', [(int)($_POST['id'] ?? 0)]);
        if (!$acc) acc_json(false, 'Không tìm thấy.');
        if ($acc['status'] === 'sold') acc_json(false, 'Tài khoản đã bán, không thể xóa.');
        AccModel::exec("DELETE FROM acc_accounts WHERE id=?", 'i', [(int)$_POST['id']]);
        acc_json(true, 'Đã xóa tài khoản.');

    case 'admin_card': {
        if (!acc_is_admin()) acc_json(false, 'Bạn không có quyền.');
        $db = AccModel::db(); $db->begin_transaction();
        try {
            $c = AccModel::one("SELECT * FROM ws_history_card WHERE card_id=? FOR UPDATE", 'i', [(int)($_POST['id'] ?? 0)]);
            if (!$c || $c['trangthai'] !== 'xuly') throw new Exception('Thẻ không hợp lệ hoặc đã được xử lý.');
            if (($_POST['do'] ?? '') === 'approve') {
                $rate = max(1, min(100, (int)AccModel::setting('card_rate', '80')));
                $credit = (int)floor($c['menhgia'] * $rate / 100);
                AccModel::walletChange($c['username'], $credit, 'Nạp thẻ ' . $c['loaithe'] . ' ' . number_format($c['menhgia']) . 'đ');
                $tn = (int)AccModel::one("SELECT tongnap FROM users WHERE username=?", 's', [$c['username']])['tongnap'] + $credit;
                AccModel::exec("UPDATE users SET tongnap=? WHERE username=?", 'ss', [(string)$tn, $c['username']]);
                AccModel::exec("UPDATE ws_history_card SET trangthai='thanhcong' WHERE card_id=?", 'i', [$c['card_id']]);
                $msg = 'Đã duyệt thẻ, cộng ' . AccModel::money($credit) . ' cho ' . $c['username'] . '.';
            } else {
                AccModel::exec("UPDATE ws_history_card SET trangthai='thatbai' WHERE card_id=?", 'i', [$c['card_id']]);
                $msg = 'Đã từ chối thẻ.';
            }
            $db->commit(); acc_json(true, $msg);
        } catch (Throwable $e) { $db->rollback(); acc_json(false, $e->getMessage()); }
    }

    case 'admin_settings':
        if (!acc_is_admin()) acc_json(false, 'Bạn không có quyền.');
        $fee = max(0, min(50, (int)($_POST['withdraw_fee'] ?? 5)));
        $min = max(10000, (int)preg_replace('/\D/', '', $_POST['withdraw_min'] ?? '50000'));
        $rate = max(1, min(100, (int)($_POST['card_rate'] ?? 80)));
        AccModel::setSetting('withdraw_fee', (string)$fee); AccModel::setSetting('withdraw_min', (string)$min);
        AccModel::setSetting('card_rate', (string)$rate); AccModel::setSetting('shop_auto_approve', !empty($_POST['shop_auto_approve']) ? '1' : '0');
        acc_json(true, 'Đã lưu cấu hình Shop Acc.');

    default:
        acc_json(false, 'Hành động không tồn tại.');
}
