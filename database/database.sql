CREATE DATABASE IF NOT EXISTS water_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE water_management_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments, bills, meter_readings, customers, water_tariffs, notifications, system_settings, districts, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(120) UNIQUE,
  phone VARCHAR(30),
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  district_id INT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  remember_token_hash VARCHAR(255) NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE districts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
  ADD CONSTRAINT fk_users_district FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(140) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(255) NOT NULL,
  district_id INT NOT NULL,
  house_number VARCHAR(30) NOT NULL UNIQUE,
  meter_number VARCHAR(50) NOT NULL UNIQUE,
  connection_date DATE NOT NULL,
  status ENUM('active','inactive','disconnected') NOT NULL DEFAULT 'active',
  photo VARCHAR(255) NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customers_district FOREIGN KEY (district_id) REFERENCES districts(id),
  CONSTRAINT fk_customers_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE water_tariffs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  price_per_unit DECIMAL(10,2) NOT NULL,
  effective_date DATE NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tariffs_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE meter_readings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  previous_reading DECIMAL(12,2) NOT NULL DEFAULT 0,
  current_reading DECIMAL(12,2) NOT NULL,
  units_used DECIMAL(12,2) NOT NULL,
  reading_date DATE NOT NULL,
  recorded_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_readings_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_readings_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_units_nonnegative CHECK (current_reading >= previous_reading)
) ENGINE=InnoDB;

CREATE TABLE bills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bill_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  meter_reading_id INT NOT NULL,
  tariff_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_date DATE NOT NULL,
  bill_month TINYINT NOT NULL,
  bill_year SMALLINT NOT NULL,
  status ENUM('unpaid','partial','paid','overdue') NOT NULL DEFAULT 'unpaid',
  generated_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bills_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_bills_reading FOREIGN KEY (meter_reading_id) REFERENCES meter_readings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bills_tariff FOREIGN KEY (tariff_id) REFERENCES water_tariffs(id),
  CONSTRAINT fk_bills_user FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  bill_id INT NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL,
  payment_method ENUM('cash','mobile_money','bank','card') NOT NULL DEFAULT 'cash',
  transaction_number VARCHAR(100) NULL,
  payment_date DATETIME NOT NULL,
  received_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_bill FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  role_target ENUM('admin','staff','all') NOT NULL DEFAULT 'all',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE system_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO districts (id, name, description, status) VALUES
(1, 'Garsoor', 'Garsoor district supply area', 'active'),
(2, 'Horumar', 'Horumar residential and commercial zone', 'active'),
(3, 'Israac', 'Israac neighborhood distribution network', 'active');

INSERT INTO users (full_name, username, email, phone, password_hash, role, district_id, status) VALUES
('System Administrator', 'admin', 'admin@galkayowater.local', '+252610000001', '$2y$10$iUXw8sNOcOECZXB/cMi41OBOfCK3z/woptQLR0s2TYk6mEdrGcrdK', 'admin', NULL, 'active'),
('Ahmed Staff', 'staff', 'staff@galkayowater.local', '+252610000002', '$2y$10$n8hCclSXdzBjS7YpyQrlNuSOnGCu6uRkyynCf6LabK4Gu7Gqhjtwe', 'staff', 1, 'active');

INSERT INTO water_tariffs (price_per_unit, effective_date, status, created_by) VALUES
(1.50, '2026-01-01', 'active', 1);

INSERT INTO customers (customer_code, full_name, phone, address, district_id, house_number, meter_number, connection_date, status, created_by) VALUES
('CUS-0001', 'Amina Hassan', '+252615111111', 'Garsoor Main Road', 1, 'H-101', 'MTR-1001', '2025-08-10', 'active', 2),
('CUS-0002', 'Mohamed Ali', '+252615222222', 'Horumar Market Street', 2, 'H-220', 'MTR-1002', '2025-10-04', 'active', 2),
('CUS-0003', 'Fatima Yusuf', '+252615333333', 'Israac Block B', 3, 'H-550', 'MTR-1003', '2026-01-12', 'active', 2);

INSERT INTO meter_readings (customer_id, previous_reading, current_reading, units_used, reading_date, recorded_by) VALUES
(1, 120, 155, 35, '2026-05-01', 2),
(2, 80, 106, 26, '2026-05-01', 2),
(3, 30, 48, 18, '2026-05-01', 2);

INSERT INTO bills (bill_number, customer_id, meter_reading_id, tariff_id, amount, amount_paid, due_date, bill_month, bill_year, status, generated_by) VALUES
('BILL-202605-0001', 1, 1, 1, 52.50, 52.50, '2026-05-15', 5, 2026, 'paid', 2),
('BILL-202605-0002', 2, 2, 1, 39.00, 15.00, '2026-05-15', 5, 2026, 'partial', 2),
('BILL-202605-0003', 3, 3, 1, 27.00, 0.00, '2026-05-15', 5, 2026, 'unpaid', 2);

INSERT INTO payments (payment_number, customer_id, bill_id, amount_paid, payment_method, transaction_number, payment_date, received_by) VALUES
('PAY-202605-0001', 1, 1, 52.50, 'mobile_money', 'ZAAD-10001', '2026-05-05 09:20:00', 2),
('PAY-202605-0002', 2, 2, 15.00, 'cash', 'CASH-10002', '2026-05-06 11:45:00', 2);

INSERT INTO notifications (title, message, type, role_target) VALUES
('Overdue bills review', 'Check May unpaid and partial bills before the end of the week.', 'warning', 'admin'),
('New customer registration', 'A new customer profile was created in Israac.', 'success', 'all');

INSERT INTO system_settings (setting_key, setting_value) VALUES
('company_name', 'Galkayo Water Company'),
('company_logo', 'assets/images/logo.svg'),
('address', 'Galkayo, Somalia'),
('contact_info', '+252 61 0000000 | info@galkayowater.local'),
('currency', 'USD'),
('theme', 'light');

