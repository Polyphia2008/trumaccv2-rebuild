<?php
/**
 * Catalog game của module Shop Acc (port từ trumacc.vn setup/game/*.php + form thêm acc).
 * Data-driven: thêm game mới chỉ cần thêm 1 phần tử vào mảng.
 */
return [
  'lien-quan' => [
    'name' => 'Liên Quân Mobile',
    'image' => 'lien-quan.jpg',
    'logins' => ['garena' => 'Garena', 'facebook' => 'Facebook', 'apple-id' => 'Apple ID'],
    'fields' => [
      'tuong' => ['label' => 'Tướng', 'type' => 'text'],
      'skin' => ['label' => 'Trang phục', 'type' => 'text'],
      'rank' => ['label' => 'Hạng', 'type' => 'select', 'options' => ['empty' => 'Chưa có', 'bronze' => 'Đồng', 'silver' => 'Bạc', 'gold' => 'Vàng', 'platinum' => 'Bạch kim', 'diamond' => 'Kim cương', 'veteran' => 'Tinh anh', 'master' => 'Cao thủ']],
    ],
  ],
  'free-fire' => [
    'name' => 'Free Fire',
    'image' => 'free-fire.jpg',
    'logins' => ['apple-id' => 'Apple ID', 'facebook' => 'Facebook', 'vkontakte' => 'VKontakte', 'google' => 'Google', 'twitter' => 'Twitter'],
    'fields' => [
      'skin' => ['label' => 'Skin súng', 'type' => 'select', 'options' => ['vip' => 'VIP', 'upgrade' => 'Nâng cấp', 'normal' => 'Thường']],
      'thevocuc' => ['label' => 'Thẻ vô cực', 'type' => 'select', 'options' => ['0' => 'Không', '1' => 'Có']],
      'rank' => ['label' => 'Hạng', 'type' => 'select', 'options' => ['empty' => 'Chưa có', 'bronze' => 'Đồng', 'silver' => 'Bạc', 'gold' => 'Vàng', 'platinum' => 'Bạch kim', 'diamond' => 'Kim cương', 'heroic' => 'Huyền thoại', 'grandmaster' => 'Thách đấu']],
    ],
  ],
  'genshin-impact' => [
    'name' => 'Genshin Impact',
    'image' => 'genshin-impact.jpg',
    'logins' => ['hoyoverse' => 'Hoyoverse', 'apple-id' => 'Apple ID', 'facebook' => 'Facebook', 'twitter' => 'Twitter'],
    'fields' => [
      'server' => ['label' => 'Server', 'type' => 'select', 'options' => ['asia' => 'Asia', 'america' => 'America', 'europe' => 'Europe', 'tw-hk-mo' => 'TW/HK/MO (SAR)']],
      'ar' => ['label' => 'AR', 'type' => 'text'],
      'nv' => ['label' => 'Nhân vật', 'type' => 'text'],
      'vk' => ['label' => 'Vũ khí', 'type' => 'text'],
    ],
  ],
  'roblox' => [
    'name' => 'Roblox',
    'image' => 'roblox.jpg',
    'logins' => ['roblox' => 'Roblox'],
    'fields' => [
      'category' => ['label' => 'Thể loại', 'type' => 'select', 'options' => ['blox_fruits' => 'Blox Fruits', 'king_legacy' => 'King Legacy', 'pet_simulator_x' => 'Pet Simulator X', 'anime_adventures' => 'Anime Adventures', 'shindo_life' => 'Shindo Life', 'all_star_tower_defense' => 'All Star Tower Defense', 'grand_piece_online' => 'Grand Piece Online']],
    ],
  ],
  'ngoc-rong-online' => [
    'name' => 'Ngọc Rồng Online',
    'image' => 'ngoc-rong-online.jpg',
    'logins' => ['ngoc-rong-online' => 'Ngọc Rồng Online'],
    'fields' => [
      'planet' => ['label' => 'Hành tinh', 'type' => 'select', 'options' => ['earth' => 'Trái đất', 'xayda' => 'Xayda', 'namec' => 'Namec']],
      'server' => ['label' => 'Server', 'type' => 'select', 'options' => ['1' => 'Server 1', '2' => 'Server 2', '3' => 'Server 3', '4' => 'Server 4', '5' => 'Server 5', '6' => 'Server 6', '7' => 'Server 7', '8' => 'Server 8', '9' => 'Server 9', '10' => 'Server 10', '11' => 'Server 11']],
      'earring' => ['label' => 'Bông tai', 'type' => 'select', 'options' => ['0' => 'Không', '1' => 'Có']],
    ],
  ],
  'fifa-online' => [
    'name' => 'FIFA Online',
    'image' => 'fifa-online.jpg',
    'logins' => ['garena' => 'Garena'],
    'fields' => [
      'squad_value' => ['label' => 'Giá trị đội hình', 'type' => 'text'],
      'bpwhite' => ['label' => 'BP Trắng', 'type' => 'text'],
    ],
  ],
  'dot-kich' => [
    'name' => 'Đột Kích',
    'image' => 'dot-kich.jpg',
    'logins' => ['goplay' => 'GoPlay'],
    'fields' => [
      'chuyen' => ['label' => 'Chuyên', 'type' => 'select', 'options' => ['all' => 'Tất cả', 'zombie' => 'Zombie', 'bomb' => 'Đặt bom C4', 'single' => 'Đấu đơn', 'ai' => 'Chế độ AI']],
      'VIPnumber' => ['label' => 'Số VIP', 'type' => 'text'],
    ],
  ],
  'pubg-mobile' => [
    'name' => 'PUBG Mobile',
    'image' => 'pubg-mobile.jpg',
    'logins' => ['facebook' => 'Facebook', 'apple-id' => 'Apple ID'],
    'fields' => [
      'fashion' => ['label' => 'Trang phục', 'type' => 'text'],
      'skin' => ['label' => 'Skin súng', 'type' => 'text'],
    ],
  ],
  'lien-minh' => [
    'name' => 'Liên Minh Huyền Thoại',
    'image' => 'lien-minh.jpg',
    'logins' => ['riotgames' => 'Riotgames'],
    'fields' => [
      'tuong' => ['label' => 'Tướng', 'type' => 'text'],
      'skin' => ['label' => 'Trang phục', 'type' => 'text'],
      'rank' => ['label' => 'Hạng', 'type' => 'select', 'options' => ['empty' => 'Chưa có', 'iron' => 'Sắt', 'bronze' => 'Đồng', 'silver' => 'Bạc', 'gold' => 'Vàng', 'platinum' => 'Bạch kim', 'diamond' => 'Kim cương', 'master' => 'Cao thủ', 'grandmaster' => 'Đại cao thủ', 'challenger' => 'Thách đấu']],
    ],
  ],
  'toc-chien' => [
    'name' => 'Tốc Chiến',
    'image' => 'toc-chien.jpg',
    'logins' => ['apple-id' => 'Apple ID', 'riotgames' => 'Riotgames', 'facebook' => 'Facebook', 'xbox' => 'Xbox'],
    'fields' => [
      'tuong' => ['label' => 'Tướng', 'type' => 'text'],
      'skin' => ['label' => 'Trang phục', 'type' => 'text'],
      'rank' => ['label' => 'Hạng', 'type' => 'select', 'options' => ['empty' => 'Chưa có', 'iron' => 'Sắt', 'bronze' => 'Đồng', 'silver' => 'Bạc', 'gold' => 'Vàng', 'platinum' => 'Bạch kim', 'emerald' => 'Lục bảo', 'diamond' => 'Kim cương', 'master' => 'Cao thủ', 'grandmaster' => 'Đại cao thủ', 'challenger' => 'Thách đấu']],
    ],
  ],
  'zing-speed-mobile' => [
    'name' => 'Zing Speed Mobile',
    'image' => 'zing-speed-mobile.jpg',
    'logins' => ['garena' => 'Garena', 'facebook' => 'Facebook', 'apple-id' => 'Apple ID'],
    'fields' => [
      'sex' => ['label' => 'Giới tính', 'type' => 'select', 'options' => ['male' => 'Nam', 'female' => 'Nữ', 'both' => 'Cả 2']],
    ],
  ],
  'play-together' => [
    'name' => 'Play Together',
    'image' => 'play-together.jpg',
    'logins' => ['apple-id' => 'Apple ID', 'zing-id' => 'Zing ID', 'facebook' => 'Facebook'],
    'fields' => [
      'fashion' => ['label' => 'Thời trang', 'type' => 'select', 'options' => ['male' => 'Nam', 'female' => 'Nữ', 'both' => 'Cả 2']],
    ],
  ],
];
