<?php
// Seed dữ liệu dev/preview: php database/seed_dev.php
$db = new mysqli(getenv('WS_DB_HOST') ?: 'localhost', getenv('WS_DB_USER') ?: 'wsapp', getenv('WS_DB_PASS') ?: 'wsapp_dev_pw', getenv('WS_DB_NAME') ?: 'trumacc_ws');
$db->set_charset('utf8mb4');
if ($db->query("SELECT 1 FROM ws_settings LIMIT 1")->num_rows == 0) {
  $db->query("INSERT INTO ws_settings (title,keywords,logo,description,`name-site`,`version-code`,zalo,facebook,telegram,`og:image`,`skin-theme`,`key-aes`,`navbar-logo`,ads,`modal-content`,`partner-id`,`partner-key`,`min-transfer`,`cuphap-transfer`,footer,`deploy-date`,https,`anti-spam`,`is-modal`,loader,`landing`,`cache`,backupdb)
   VALUES ('TrumAcc x WusTeam - Shop Acc Game','shop acc game,nap tien,mua acc','/public/src/vtd/img/favicon.png','Hệ thống mua bán tài khoản game uy tín, nạp tiền tự động.','TrumAcc','2.5','','','','','dark','wsdevkey1234567890abcd','/public/src/vtd/img/favicon.png','','',0,'',10000,'NAPTIEN','© TrumAcc x WusTeam',NOW(),0,0,0,0,2,'1.0',0)");
}
$u = $db->prepare("INSERT INTO users (hovaten,username,password,rank,ip,email,sodu,ngaythamgia) VALUES (?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE password=VALUES(password),rank=VALUES(rank),sodu=VALUES(sodu)");
$acc = [
 ['Quản Trị Viên','admin','Admin@123','admin','admin@trumacc.test','10000000'],
 ['Người Bán Demo','seller','Seller@123','members','seller@trumacc.test','0'],
 ['Người Mua Demo','buyer','Buyer@123','members','buyer@trumacc.test','5000000'],
];
foreach ($acc as $a) { $h = password_hash($a[2], PASSWORD_BCRYPT, ['cost'=>7]); $ip='127.0.0.1'; $u->bind_param('sssssss',$a[0],$a[1],$h,$a[3],$ip,$a[4],$a[5]); $u->execute(); }
if ($db->query("SELECT 1 FROM ws_transfer")->num_rows == 0) {
  $db->query("INSERT INTO ws_transfer (stk,chutaikhoan,nganhang,logo,`qr-code`) VALUES ('0123456789','NGUYEN VAN A','MBBank','',''),('9704123456','NGUYEN VAN A','Vietcombank','','')");
}
echo "seed ok\n";
