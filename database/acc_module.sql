-- =====================================================================
-- Module Shop Acc (port từ trumacc.vn) cho WusTeam v2.5
-- Tiền tố acc_ để không xung đột bảng WusTeam. Ví dùng chung users.sodu.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `acc_shops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `name` varchar(150) NOT NULL DEFAULT '',
  `content` text DEFAULT NULL,
  `facebook` varchar(255) NOT NULL DEFAULT '',
  `youtube` varchar(255) NOT NULL DEFAULT '',
  `zalo` varchar(100) NOT NULL DEFAULT '',
  `hotline` varchar(50) NOT NULL DEFAULT '',
  `star_sum` int(11) NOT NULL DEFAULT 0,
  `star_num` int(11) NOT NULL DEFAULT 0,
  `balance` bigint(20) NOT NULL DEFAULT 0 COMMENT 'Doanh thu có thể rút của shop',
  `status` enum('pending','active','banned') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shop_user` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL COMMENT 'Mã tài khoản (MTK) hiển thị',
  `shop_id` int(11) NOT NULL,
  `game` varchar(50) NOT NULL,
  `login_type` varchar(50) NOT NULL DEFAULT '',
  `acc_user` varchar(255) NOT NULL,
  `acc_pass` varchar(255) NOT NULL,
  `info` text DEFAULT NULL COMMENT 'Thông tin gửi người mua sau khi bán',
  `description` text DEFAULT NULL,
  `price` bigint(20) NOT NULL DEFAULT 0,
  `discount` int(11) NOT NULL DEFAULT 0 COMMENT 'Giảm giá %',
  `images` longtext DEFAULT NULL COMMENT 'JSON mảng ảnh',
  `attrs` longtext DEFAULT NULL COMMENT 'JSON thuộc tính theo game',
  `status` enum('available','hidden','sold') NOT NULL DEFAULT 'available',
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_game_status` (`game`,`status`),
  KEY `idx_shop` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `buyer` varchar(255) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `game` varchar(50) NOT NULL,
  `login_type` varchar(50) NOT NULL DEFAULT '',
  `acc_user` varchar(255) NOT NULL,
  `acc_pass` varchar(255) NOT NULL,
  `info` text DEFAULT NULL,
  `price_paid` bigint(20) NOT NULL DEFAULT 0,
  `promo_code` varchar(50) DEFAULT NULL,
  `shop_income` bigint(20) NOT NULL DEFAULT 0,
  `rating` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_buyer` (`buyer`),
  KEY `idx_shop` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_promos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('percent','amount') NOT NULL DEFAULT 'percent',
  `value` bigint(20) NOT NULL DEFAULT 0,
  `min_order` bigint(20) NOT NULL DEFAULT 0,
  `game` varchar(50) NOT NULL DEFAULT 'all',
  `max_uses` int(11) NOT NULL DEFAULT 1,
  `used` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shop_code` (`shop_id`,`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_withdraws` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) NOT NULL,
  `bank` varchar(100) NOT NULL,
  `stk` varchar(50) NOT NULL,
  `ctk` varchar(150) NOT NULL,
  `amount` bigint(20) NOT NULL DEFAULT 0,
  `fee_percent` int(11) NOT NULL DEFAULT 0,
  `receive` bigint(20) NOT NULL DEFAULT 0,
  `status` enum('pending','done','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_shop` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `star` tinyint(4) NOT NULL DEFAULT 5,
  `content` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_wallet_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `amount` bigint(20) NOT NULL,
  `balance_after` bigint(20) NOT NULL DEFAULT 0,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `acc_settings` (
  `k` varchar(50) NOT NULL,
  `v` text DEFAULT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `acc_settings` (`k`,`v`) VALUES
 ('withdraw_fee','5'),('withdraw_min','50000'),('card_rate','80'),('shop_auto_approve','0');
