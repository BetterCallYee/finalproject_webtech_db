CREATE DATABASE IF NOT EXISTS parking_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parking_db;

CREATE TABLE IF NOT EXISTS user (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS location (
  location_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lot (
  lot_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_lot_location FOREIGN KEY (location_id)
    REFERENCES location(location_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS spot (
  spot_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lot_id INT UNSIGNED NOT NULL,
  label VARCHAR(20) NOT NULL,
  status ENUM('free','occupied','reserved','maintenance') NOT NULL DEFAULT 'free',
  CONSTRAINT fk_spot_lot FOREIGN KEY (lot_id)
    REFERENCES lot(lot_id) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uniq_lot_label (lot_id, label)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicle (
  vehicle_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  plate VARCHAR(20) NOT NULL,
  type ENUM('motorcycle','car','van') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vehicle_user FOREIGN KEY (user_id)
    REFERENCES user(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_plan (
  rate_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lot_id INT UNSIGNED NOT NULL,
  vehicle_type ENUM('motorcycle','car','van') NOT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL,
  daily_max DECIMAL(10,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_rate_lot FOREIGN KEY (lot_id)
    REFERENCES lot(lot_id) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY uniq_rate (lot_id, vehicle_type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation (
  res_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  spot_id INT UNSIGNED NOT NULL,
  vehicle_type ENUM('motorcycle','car','van') NOT NULL,
  start_time DATETIME NOT NULL,
  end_time DATETIME NOT NULL,
  status ENUM('hold','confirmed','cancelled','expired') NOT NULL DEFAULT 'hold',
  hold_expires_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_user FOREIGN KEY (user_id)
    REFERENCES user(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_res_spot FOREIGN KEY (spot_id)
    REFERENCES spot(spot_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_reservation_spot_time ON reservation (spot_id, start_time, end_time, status);

CREATE TABLE IF NOT EXISTS ticket (
  ticket_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  res_id INT UNSIGNED NOT NULL UNIQUE,
  spot_id INT UNSIGNED NOT NULL,
  checkin_time DATETIME NOT NULL,
  checkout_time DATETIME NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ticket_res FOREIGN KEY (res_id)
    REFERENCES reservation(res_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ticket_spot FOREIGN KEY (spot_id)
    REFERENCES spot(spot_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment (
  payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  method ENUM('onsite','transfer','qr','card') NOT NULL DEFAULT 'transfer',
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  reference VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_ticket FOREIGN KEY (ticket_id)
    REFERENCES ticket(ticket_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
  log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  details JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (actor_user_id)
    REFERENCES user(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
