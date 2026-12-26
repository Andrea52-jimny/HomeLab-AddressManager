-- HomeLab Address Manager - schema
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  name  VARCHAR(64) PRIMARY KEY,
  value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categorie salvate: restano disponibili anche se nessun servizio le usa,
-- così non vanno riscritte a mano ogni volta.
CREATE TABLE IF NOT EXISTS categories (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(80) NOT NULL,
  sort_order INT         NOT NULL DEFAULT 0,
  created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  kind        VARCHAR(16)  NOT NULL DEFAULT 'link',   -- 'link' | 'folder'
  parent_id   INT          DEFAULT NULL,              -- cartella che contiene l'indirizzo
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
  is_private  TINYINT(1)   NOT NULL DEFAULT 0,        -- 1 = visibile solo da admin
  is_pinned   TINYINT(1)   NOT NULL DEFAULT 0,        -- 1 = in evidenza in cima alla vista
  check_status TINYINT(1)  NOT NULL DEFAULT 1,        -- 0 = non controllare se risponde
  sort_order  INT          NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_services_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Esito dell'ultimo controllo di ogni indirizzo.
CREATE TABLE IF NOT EXISTS service_status (
  service_id INT PRIMARY KEY,
  state      VARCHAR(8) NOT NULL,                     -- 'up' | 'error' | 'down'
  http_code  INT        DEFAULT NULL,
  ms         INT        DEFAULT NULL,
  checked_at TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password sbagliate degli ultimi minuti, per limitare i tentativi.
CREATE TABLE IF NOT EXISTS login_attempts (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  addr VARCHAR(45) NOT NULL,
  at   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts (addr, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (name, value) VALUES ('schema_version', '5')
  ON DUPLICATE KEY UPDATE value = VALUES(value);
