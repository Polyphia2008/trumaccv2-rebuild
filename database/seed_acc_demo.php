<?php
// Seed dữ liệu demo module Shop Acc: php database/seed_acc_demo.php (chạy sau seed_dev.php)
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
chdir($_SERVER['DOCUMENT_ROOT']);
$db = new mysqli(getenv('WS_DB_HOST') ?: 'localhost', getenv('WS_DB_USER') ?: 'wsapp', getenv('WS_DB_PASS') ?: 'wsapp_dev_pw', getenv('WS_DB_NAME') ?: 'trumacc_ws');
$db->set_charset('utf8mb4');
$games = require $_SERVER['DOCUMENT_ROOT'] . '/app/function/acc/games.php';
$dir = $_SERVER['DOCUMENT_ROOT'] . '/public/src/vtd/img/uploads/acc/';
@mkdir($dir, 0755, true);

// Shop demo (đã duyệt) cho user "seller"
$db->query("INSERT IGNORE INTO acc_shops (username,name,content,facebook,zalo,hotline,status) VALUES ('seller','Shop Acc Demo','Gian hàng demo - acc uy tín, bảo hành đổi pass, hỗ trợ 24/7.','https://facebook.com/','0986379490','0986379490','active')");
$sid = (int)$db->query("SELECT id FROM acc_shops WHERE username='seller'")->fetch_row()[0];

// Ảnh minh họa bằng GD
function demo_img($path, $title, $seed) {
    $im = imagecreatetruecolor(800, 450);
    mt_srand($seed);
    $c1 = [mt_rand(20, 120), mt_rand(20, 120), mt_rand(80, 200)];
    for ($y = 0; $y < 450; $y++) {
        $col = imagecolorallocate($im, $c1[0] + $y / 6, $c1[1] + $y / 8, $c1[2] - $y / 8);
        imageline($im, 0, $y, 800, $y, $col);
    }
    $w = imagecolorallocate($im, 255, 255, 255);
    imagestring($im, 5, 330, 200, $title, $w);
    imagestring($im, 3, 340, 230, 'DEMO IMAGE', $w);
    imagejpeg($im, $path, 85); imagedestroy($im);
}

$samples = [
  ['lien-quan', 'garena', ['tuong' => '95 tướng', 'skin' => '120 trang phục', 'rank' => 'diamond'], 450000, 10],
  ['lien-quan', 'facebook', ['tuong' => '60 tướng', 'skin' => '45 trang phục', 'rank' => 'gold'], 150000, 0],
  ['free-fire', 'facebook', ['skin' => 'vip', 'thevocuc' => '1', 'rank' => 'heroic'], 320000, 5],
  ['free-fire', 'google', ['skin' => 'normal', 'thevocuc' => '0', 'rank' => 'gold'], 90000, 0],
  ['genshin-impact', 'hoyoverse', ['server' => 'asia', 'ar' => '58', 'nv' => 'Raiden, Zhongli, Nahida', 'vk' => 'Engulfing Lightning'], 1200000, 15],
  ['roblox', array_key_first($games['roblox']['logins']), null, 60000, 0],
  ['pubg-mobile', array_key_first($games['pubg-mobile']['logins']), null, 210000, 0],
  ['lien-minh', array_key_first($games['lien-minh']['logins']), null, 380000, 20],
];
$n = (int)$db->query("SELECT COUNT(*) FROM acc_accounts WHERE shop_id=$sid")->fetch_row()[0];
if ($n === 0) {
  $stmt = $db->prepare("INSERT INTO acc_accounts (code,shop_id,game,login_type,acc_user,acc_pass,info,description,price,discount,images,attrs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
  foreach ($samples as $i => [$g, $login, $attrs, $price, $disc]) {
    if ($attrs === null) { $attrs = []; foreach ($games[$g]['fields'] as $k => $f) $attrs[$k] = $f['type'] === 'select' ? array_key_first($f['options']) : 'Demo'; }
    $code = strtoupper(substr(md5("demo$i"), 0, 8)); $imgs = [];
    for ($j = 0; $j < 2; $j++) { $name = "demo_{$code}_$j.jpg"; demo_img($dir . $name, $games[$g]['name'] . " #$code", $i * 10 + $j); $imgs[] = $name; }
    $im = json_encode($imgs); $at = json_encode($attrs, JSON_UNESCAPED_UNICODE);
    $user = "demo_acc_$i"; $pass = "Pass@$i" . "xyz"; $info = "Email khôi phục: demo$i@mail.test - Vui lòng đổi mật khẩu ngay sau khi nhận acc.";
    $desc = 'Tài khoản demo, trắng thông tin, không lỗi.';
    $stmt->bind_param('sissssssiiss', $code, $sid, $g, $login, $user, $pass, $info, $desc, $price, $disc, $im, $at);
    $stmt->execute();
  }
}
$db->query("INSERT IGNORE INTO acc_promos (shop_id,code,type,value,min_order,game,max_uses) VALUES ($sid,'GIAM10','percent',10,50000,'all',100)");
echo "seed acc demo ok\n";
