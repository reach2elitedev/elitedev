CREATE TABLE quotes (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100), email VARCHAR(150), company VARCHAR(120), country VARCHAR(80),
  service VARCHAR(60), budget VARCHAR(60), timeline VARCHAR(60), message TEXT,
  status ENUM('new','contacted','won','lost') DEFAULT 'new', consent_at DATETIME, ip_hash CHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARSET=utf8mb4;
CREATE TABLE startup_applications (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100), email VARCHAR(150), startup VARCHAR(120), country VARCHAR(80),
  stage VARCHAR(40), pitch TEXT, status ENUM('new','reviewing','call','accepted','declined') DEFAULT 'new',
  consent_at DATETIME, ip_hash CHAR(64), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARSET=utf8mb4;
CREATE TABLE subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) UNIQUE, token CHAR(48), status ENUM('pending','confirmed','unsubscribed') DEFAULT 'pending',
  consent_at DATETIME, ip_hash CHAR(64), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARSET=utf8mb4;
CREATE TABLE rate_limits (
  id INT AUTO_INCREMENT PRIMARY KEY, ip_hash CHAR(64), bucket VARCHAR(20), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip_hash, bucket, created_at)) CHARSET=utf8mb4;
