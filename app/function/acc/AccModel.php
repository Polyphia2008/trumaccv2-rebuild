<?php
/**
 * AccModel - Lõi nghiệp vụ module Shop Acc (port từ trumacc.vn sang WusTeam).
 * - Dùng chung ví users.sodu (varchar) của WusTeam.
 * - Mọi truy vấn dùng prepared statements; thao tác tiền dùng transaction + khóa hàng.
 */
if (!class_exists('DatabaseConnection')) { header('location: /'); exit; }

class AccModel extends DatabaseConnection
{
    private static $games;

    public static function games(): array
    {
        return self::$games ??= require __DIR__ . '/games.php';
    }

    public static function game(string $slug): ?array
    {
        return self::games()[$slug] ?? null;
    }

    /* ---------- helpers ---------- */
    public static function db(): mysqli { return self::ThanhDieuDB(); }

    public static function setting(string $k, $default = null)
    {
        $st = self::db()->prepare("SELECT v FROM acc_settings WHERE k=?");
        $st->bind_param('s', $k); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        return $r ? $r['v'] : $default;
    }

    public static function setSetting(string $k, string $v): void
    {
        $st = self::db()->prepare("INSERT INTO acc_settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)");
        $st->bind_param('ss', $k, $v); $st->execute();
    }

    public static function one(string $sql, string $types = '', array $params = []): ?array
    {
        $st = self::db()->prepare($sql);
        if ($types) $st->bind_param($types, ...$params);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    public static function all(string $sql, string $types = '', array $params = []): array
    {
        $st = self::db()->prepare($sql);
        if ($types) $st->bind_param($types, ...$params);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public static function exec(string $sql, string $types = '', array $params = []): int
    {
        $st = self::db()->prepare($sql);
        if ($types) $st->bind_param($types, ...$params);
        $st->execute();
        return $st->affected_rows;
    }

    public static function money($n): string { return number_format((int)$n, 0, ',', '.') . 'đ'; }

    public static function finalPrice(array $acc): int
    {
        $p = (int)$acc['price']; $d = max(0, min(100, (int)$acc['discount']));
        return (int)round($p * (100 - $d) / 100);
    }

    public static function thumb(array $acc): string
    {
        $imgs = json_decode($acc['images'] ?? '[]', true) ?: [];
        return $imgs[0] ?? '';
    }

    public static function imgUrl(string $f): string
    {
        if ($f === '') return '/' . __IMG__ . '/no-thumbnail.png';
        return '/' . __IMG__ . '/uploads/acc/' . $f;
    }

    /* ---------- ví ---------- */
    public static function balance(string $username): int
    {
        $r = self::one("SELECT sodu FROM users WHERE username=?", 's', [$username]);
        return $r ? (int)$r['sodu'] : 0;
    }

    /** Cộng/trừ ví trong transaction đã mở. Ném Exception nếu không đủ tiền. */
    public static function walletChange(string $username, int $delta, string $reason): int
    {
        $db = self::db();
        $st = $db->prepare("SELECT sodu FROM users WHERE username=? FOR UPDATE");
        $st->bind_param('s', $username); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        if (!$r) throw new Exception('Không tìm thấy tài khoản.');
        $new = (int)$r['sodu'] + $delta;
        if ($new < 0) throw new Exception('Số dư không đủ. Vui lòng nạp thêm tiền.');
        $s = (string)$new;
        $up = $db->prepare("UPDATE users SET sodu=? WHERE username=?");
        $up->bind_param('ss', $s, $username); $up->execute();
        if ($delta < 0) {
            $t = (string)((int)self::one("SELECT tongtieu FROM users WHERE username=?", 's', [$username])['tongtieu'] - $delta);
            self::exec("UPDATE users SET tongtieu=? WHERE username=?", 'ss', [$t, $username]);
        }
        $lg = $db->prepare("INSERT INTO acc_wallet_log (username,amount,balance_after,reason) VALUES (?,?,?,?)");
        $lg->bind_param('siis', $username, $delta, $new, $reason); $lg->execute();
        return $new;
    }

    /* ---------- shop ---------- */
    public static function shopByUser(string $username): ?array
    {
        return self::one("SELECT * FROM acc_shops WHERE username=?", 's', [$username]);
    }

    public static function shopById(int $id): ?array
    {
        return self::one("SELECT s.*, u.hovaten, u.avatar FROM acc_shops s JOIN users u ON u.username=s.username WHERE s.id=?", 'i', [$id]);
    }

    public static function openShop(string $username, array $in): array
    {
        if (self::shopByUser($username)) return [false, 'Bạn đã đăng ký gian hàng rồi.'];
        $name = trim($in['name'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 60) return [false, 'Tên gian hàng từ 3 đến 60 ký tự.'];
        $status = self::setting('shop_auto_approve', '0') === '1' ? 'active' : 'pending';
        $content = trim($in['content'] ?? ''); $fb = trim($in['facebook'] ?? ''); $zalo = trim($in['zalo'] ?? '');
        $hot = trim($in['hotline'] ?? ''); $yt = trim($in['youtube'] ?? '');
        self::exec("INSERT INTO acc_shops (username,name,content,facebook,youtube,zalo,hotline,status) VALUES (?,?,?,?,?,?,?,?)",
            'ssssssss', [$username, $name, $content, $fb, $yt, $zalo, $hot, $status]);
        return [true, $status === 'active' ? 'Mở gian hàng thành công!' : 'Đã gửi đăng ký, vui lòng chờ quản trị viên duyệt.'];
    }

    public static function shopRating(array $shop): string
    {
        return $shop['star_num'] > 0 ? number_format($shop['star_sum'] / $shop['star_num'], 1) : '5.0';
    }

    /* ---------- tài khoản game ---------- */
    public static function newCode(): string
    {
        do {
            $c = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        } while (self::one("SELECT 1 FROM acc_accounts WHERE code=?", 's', [$c]));
        return $c;
    }

    /** Validate + chuẩn hóa dữ liệu form đăng acc theo catalog game. */
    public static function sanitizeAccount(string $game, array $in): array
    {
        $g = self::game($game);
        if (!$g) return [false, 'Game không tồn tại.'];
        $login = $in['login'] ?? '';
        if (!isset($g['logins'][$login])) return [false, 'Loại đăng nhập không hợp lệ.'];
        $user = trim($in['account'] ?? ''); $pass = trim($in['password'] ?? '');
        if ($user === '' || $pass === '') return [false, 'Vui lòng nhập tài khoản và mật khẩu game.'];
        $price = (int)preg_replace('/\D/', '', $in['price'] ?? '0');
        if ($price < 1000) return [false, 'Giá bán tối thiểu 1.000đ.'];
        $discount = max(0, min(90, (int)($in['discount'] ?? 0)));
        $info = trim($in['info'] ?? '');
        if ($info === '') return [false, 'Thông tin gửi người mua sau khi bán không được bỏ trống.'];
        $attrs = [];
        foreach ($g['fields'] as $name => $f) {
            $v = trim((string)($in[$name] ?? ''));
            if ($f['type'] === 'select' && !array_key_exists($v, $f['options'])) return [false, 'Giá trị "' . $f['label'] . '" không hợp lệ.'];
            $attrs[$name] = mb_substr($v, 0, 200);
        }
        return [true, [
            'game' => $game, 'login_type' => $login, 'acc_user' => mb_substr($user, 0, 250), 'acc_pass' => mb_substr($pass, 0, 250),
            'info' => $info, 'description' => trim($in['describe'] ?? ''), 'price' => $price, 'discount' => $discount,
            'attrs' => json_encode($attrs, JSON_UNESCAPED_UNICODE),
        ]];
    }

    public static function attrLabel(string $game, string $name, string $value): string
    {
        $f = self::game($game)['fields'][$name] ?? null;
        if ($f && $f['type'] === 'select') return (string)($f['options'][$value] ?? $value);
        return $value;
    }

    public static function countByGame(): array
    {
        $rows = self::all("SELECT a.game, COUNT(*) c FROM acc_accounts a JOIN acc_shops s ON s.id=a.shop_id WHERE a.status='available' AND s.status='active' GROUP BY a.game");
        $m = []; foreach ($rows as $r) $m[$r['game']] = (int)$r['c'];
        return $m;
    }

    /* ---------- mã giảm giá ---------- */
    public static function checkPromo(int $shopId, string $code, array $acc): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') return [false, 'Vui lòng nhập mã giảm giá.', 0, null];
        $p = self::one("SELECT * FROM acc_promos WHERE shop_id=? AND code=?", 'is', [$shopId, $code]);
        if (!$p) return [false, 'Mã giảm giá không tồn tại.', 0, null];
        if ($p['used'] >= $p['max_uses']) return [false, 'Mã giảm giá đã hết lượt sử dụng.', 0, null];
        if ($p['game'] !== 'all' && $p['game'] !== $acc['game']) return [false, 'Mã không áp dụng cho game này.', 0, null];
        $base = self::finalPrice($acc);
        if ($base < (int)$p['min_order']) return [false, 'Đơn tối thiểu ' . self::money($p['min_order']) . ' để dùng mã.', 0, null];
        $off = $p['type'] === 'percent' ? (int)floor($base * min(100, (int)$p['value']) / 100) : (int)$p['value'];
        $off = min($off, $base);
        return [true, 'Áp dụng thành công, giảm ' . self::money($off), $off, $p];
    }

    /* ---------- MUA ACC (transaction) ---------- */
    public static function buy(string $buyer, int $accountId, string $promoCode = ''): array
    {
        $db = self::db();
        $db->begin_transaction();
        try {
            $st = $db->prepare("SELECT * FROM acc_accounts WHERE id=? FOR UPDATE");
            $st->bind_param('i', $accountId); $st->execute();
            $acc = $st->get_result()->fetch_assoc();
            if (!$acc || $acc['status'] !== 'available') throw new Exception('Tài khoản này đã được bán hoặc không còn tồn tại.');
            $shop = self::one("SELECT * FROM acc_shops WHERE id=?", 'i', [(int)$acc['shop_id']]);
            if (!$shop || $shop['status'] !== 'active') throw new Exception('Gian hàng hiện không hoạt động.');
            if ($shop['username'] === $buyer) throw new Exception('Bạn không thể mua tài khoản của chính mình.');

            $price = self::finalPrice($acc); $used = null;
            if (trim($promoCode) !== '') {
                [$ok, $msg, $off, $p] = self::checkPromo((int)$shop['id'], $promoCode, $acc);
                if (!$ok) throw new Exception($msg);
                $lk = $db->prepare("UPDATE acc_promos SET used=used+1 WHERE id=? AND used<max_uses");
                $lk->bind_param('i', $p['id']); $lk->execute();
                if ($lk->affected_rows < 1) throw new Exception('Mã giảm giá đã hết lượt sử dụng.');
                $price -= $off; $used = $p['code'];
            }
            self::walletChange($buyer, -$price, 'Mua acc #' . $acc['code']);
            $db->query("UPDATE acc_accounts SET status='sold' WHERE id=" . (int)$acc['id']);
            $db->query("UPDATE acc_shops SET balance=balance+" . $price . " WHERE id=" . (int)$shop['id']);
            $o = $db->prepare("INSERT INTO acc_orders (buyer,shop_id,account_id,code,game,login_type,acc_user,acc_pass,info,price_paid,promo_code,shop_income) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $o->bind_param('siissssssisi', $buyer, $acc['shop_id'], $acc['id'], $acc['code'], $acc['game'], $acc['login_type'], $acc['acc_user'], $acc['acc_pass'], $acc['info'], $price, $used, $price);
            $o->execute();
            $oid = $db->insert_id;
            $db->commit();
            return [true, 'Mua tài khoản thành công!', $oid];
        } catch (Throwable $e) {
            $db->rollback();
            return [false, $e->getMessage(), 0];
        }
    }

    /* ---------- đánh giá ---------- */
    public static function rate(string $buyer, int $orderId, int $star, string $content): array
    {
        $o = self::one("SELECT * FROM acc_orders WHERE id=? AND buyer=?", 'is', [$orderId, $buyer]);
        if (!$o) return [false, 'Không tìm thấy đơn hàng.'];
        if ((int)$o['rating'] > 0) return [false, 'Bạn đã đánh giá đơn này rồi.'];
        $star = max(1, min(5, $star));
        $db = self::db(); $db->begin_transaction();
        try {
            self::exec("INSERT INTO acc_ratings (order_id,shop_id,username,star,content) VALUES (?,?,?,?,?)", 'iisis', [$orderId, $o['shop_id'], $buyer, $star, mb_substr($content, 0, 500)]);
            self::exec("UPDATE acc_orders SET rating=? WHERE id=?", 'ii', [$star, $orderId]);
            self::exec("UPDATE acc_shops SET star_sum=star_sum+?, star_num=star_num+1 WHERE id=?", 'ii', [$star, $o['shop_id']]);
            $db->commit();
            return [true, 'Cảm ơn bạn đã đánh giá!'];
        } catch (Throwable $e) { $db->rollback(); return [false, 'Không thể lưu đánh giá.']; }
    }

    /* ---------- nạp thẻ ---------- */
    public static function submitCard(string $username, string $telco, string $serial, string $pin, int $amount): array
    {
        $telcos = ['VIETTEL', 'VINAPHONE', 'MOBIFONE', 'VNMOBI', 'ZING', 'GATE'];
        $amts = [10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000, 1000000];
        if (!in_array($telco, $telcos, true)) return [false, 'Nhà mạng không hợp lệ.'];
        if (!in_array($amount, $amts, true)) return [false, 'Mệnh giá không hợp lệ.'];
        if (!preg_match('/^[0-9A-Za-z]{6,25}$/', $serial) || !preg_match('/^[0-9A-Za-z]{6,25}$/', $pin)) return [false, 'Seri / mã thẻ không đúng định dạng.'];
        if (self::one("SELECT 1 FROM ws_history_card WHERE seri=? AND mathe=?", 'ss', [$serial, $pin])) return [false, 'Thẻ này đã được gửi trước đó.'];
        self::exec("INSERT INTO ws_history_card (username,loaithe,seri,mathe,menhgia,trangthai) VALUES (?,?,?,?,?,'xuly')", 'ssssi', [$username, $telco, $serial, $pin, $amount]);
        return [true, 'Gửi thẻ thành công, thẻ đang chờ xử lý.'];
    }

    /* ---------- rút tiền ---------- */
    public static function requestWithdraw(array $shop, string $bank, string $stk, string $ctk, int $amount): array
    {
        $min = (int)self::setting('withdraw_min', '50000'); $fee = (int)self::setting('withdraw_fee', '5');
        if ($amount < $min) return [false, 'Số tiền rút tối thiểu ' . self::money($min) . '.'];
        if ($bank === '' || !preg_match('/^[0-9]{6,20}$/', $stk) || mb_strlen($ctk) < 3) return [false, 'Thông tin ngân hàng chưa hợp lệ.'];
        $db = self::db(); $db->begin_transaction();
        try {
            $lock = $db->prepare("UPDATE acc_shops SET balance=balance-? WHERE id=? AND balance>=?");
            $lock->bind_param('iii', $amount, $shop['id'], $amount); $lock->execute();
            if ($lock->affected_rows < 1) throw new Exception('Số dư gian hàng không đủ.');
            $recv = (int)floor($amount * (100 - $fee) / 100);
            self::exec("INSERT INTO acc_withdraws (shop_id,bank,stk,ctk,amount,fee_percent,receive) VALUES (?,?,?,?,?,?,?)", 'isssiii', [$shop['id'], $bank, $stk, strtoupper($ctk), $amount, $fee, $recv]);
            $db->commit();
            return [true, 'Đã gửi yêu cầu rút ' . self::money($amount) . ', thực nhận ' . self::money($recv) . '.'];
        } catch (Throwable $e) { $db->rollback(); return [false, $e->getMessage()]; }
    }

    public static function resolveWithdraw(int $id, bool $approve): array
    {
        $w = self::one("SELECT * FROM acc_withdraws WHERE id=?", 'i', [$id]);
        if (!$w || $w['status'] !== 'pending') return [false, 'Yêu cầu không hợp lệ hoặc đã được xử lý.'];
        $db = self::db(); $db->begin_transaction();
        try {
            if ($approve) {
                self::exec("UPDATE acc_withdraws SET status='done' WHERE id=?", 'i', [$id]);
            } else {
                self::exec("UPDATE acc_withdraws SET status='rejected' WHERE id=?", 'i', [$id]);
                self::exec("UPDATE acc_shops SET balance=balance+? WHERE id=?", 'ii', [$w['amount'], $w['shop_id']]);
            }
            $db->commit();
            return [true, $approve ? 'Đã duyệt rút tiền.' : 'Đã từ chối và hoàn tiền về gian hàng.'];
        } catch (Throwable $e) { $db->rollback(); return [false, $e->getMessage()]; }
    }

    /* ---------- upload ảnh ---------- */
    public static function saveImages(array $files, int $max = 8): array
    {
        $saved = []; $dir = $_SERVER['DOCUMENT_ROOT'] . '/' . __IMG__ . '/uploads/acc/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $n = is_array($files['name'] ?? null) ? count($files['name']) : 0;
        for ($i = 0; $i < $n && count($saved) < $max; $i++) {
            if (($files['error'][$i] ?? 4) !== UPLOAD_ERR_OK) continue;
            if ($files['size'][$i] > 8 * 1024 * 1024) continue;
            $info = @getimagesize($files['tmp_name'][$i]);
            if (!$info) continue;
            $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2]] ?? null;
            if (!$ext) continue;
            $name = bin2hex(random_bytes(12)) . '.' . $ext;
            if (move_uploaded_file($files['tmp_name'][$i], $dir . $name)) $saved[] = $name;
        }
        return $saved;
    }
}
