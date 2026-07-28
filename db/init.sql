-- HomeLab Address Manager - schema
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  name  VARCHAR(64) PRIMARY KEY,
  value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  description TEXT,
  ip          VARCHAR(64)  DEFAULT NULL,
  port        INT          DEFAULT NULL,
  url         VARCHAR(512) DEFAULT NULL,
  scheme      VARCHAR(8)   NOT NULL DEFAULT 'http',
  icon        VARCHAR(8)   DEFAULT NULL,
  icon_url    VARCHAR(512) DEFAULT NULL,
  category    VARCHAR(80)  DEFAULT NULL,
  location    ENUM('internal','external') NOT NULL DEFAULT 'internal',
  sort_order  INT          NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (name, value) VALUES ('schema_version', '3')
  ON DUPLICATE KEY UPDATE value = VALUES(value);
