-- MySQL 5.7. Apply to a new empty database, never to the legacy schema.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS pv_settings (
  name VARCHAR(64) PRIMARY KEY, value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO pv_settings VALUES
 ('auto_send','0'),('analysis_days','90'),('fresh_hours','30'),
 ('absence_threshold','0.02'),('safety_days','0.5'),('weather_enabled','0');
CREATE TABLE IF NOT EXISTS pv_shops (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(16) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL, address VARCHAR(255) NOT NULL DEFAULT '',
  enabled TINYINT NOT NULL DEFAULT 1,
  category_1_days SMALLINT UNSIGNED NOT NULL DEFAULT 8, category_2_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  category_3_days SMALLINT UNSIGNED NOT NULL DEFAULT 6, category_4_days SMALLINT UNSIGNED NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO pv_shops(code,name,address,enabled) VALUES
 ('00П1','Гурзуфская','Гурзуфская 1',1),('00П2','Киевская','Киевская 101',1),
 ('00П3','Астраханская','Астраханская 51',1),('00ПБ','Богдановка','Евпаторийская 73А/1',1),
 ('00PG','ГРЭС','Парковая 1, к.2',1),('00P5','Заречное','Просторная 24',1),
 ('00P7','Никанорова','Никанорова 1',1),('CENTRAL','Центральный','',0);
UPDATE pv_shops SET category_1_days=14,category_2_days=10,category_3_days=7 WHERE code IN ('00П3','00PG');
UPDATE pv_shops SET category_1_days=10,category_2_days=8,category_3_days=7 WHERE code='00П2';
CREATE TABLE IF NOT EXISTS pv_suppliers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL, email VARCHAR(254) NOT NULL DEFAULT '',
  order_type ENUM('shop','total') NOT NULL DEFAULT 'shop',
  buffer_kind ENUM('min','category') NOT NULL DEFAULT 'min',
  enabled TINYINT NOT NULL DEFAULT 1,
  analysis_days SMALLINT UNSIGNED NULL, safety_days DECIMAL(6,2) NULL,
  suspicious_policy ENUM('review','normal','zero') NOT NULL DEFAULT 'review'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO pv_suppliers(slug,name) VALUES
 ('alur','Алюр'),('aprel','Апрель'),('avto','Автотовары'),('arkadia','Аркадия'),
 ('dakort','Дакорт'),('dakort_pivo','Дакорт ПИВО'),
 ('import','Импорт, бокалы, авто'),('investtorg','Инвестторг'),('kamelot','Камелот'),
 ('korona','Корона'),('kryatchenko','Крятченко'),('kyb','Куб'),('metro','Метро'),
 ('mysaev','Мусаев'),('partner','Партнер'),('pioner','Пионер'),('ryslana','Руслана'),
 ('sapfir','Сапфир'),('satyrn','Сатурн'),('santalov','Санталов'),('hadyz','Хадыженское'),
 ('ug_opt','Юг Опт'),('ug_servis','Юг Сервис'),('fenixug','Феникс Юг'),('siplus','Си Плюс'),
 ('baranov','Баранов'),('onishenko','Онищенко'),('fedorov','Федоров'),('mgo','Электронки'),('utk','ЮТК');
INSERT IGNORE INTO pv_suppliers(slug,name,buffer_kind) VALUES ('brovar','Крымский Барс / Бровар','category');
CREATE TABLE IF NOT EXISTS pv_routes (
  supplier_id INT UNSIGNED NOT NULL, shop_id SMALLINT UNSIGNED NOT NULL,
  days_mask TINYINT UNSIGNED NOT NULL DEFAULT 0, order_time TIME NOT NULL DEFAULT '09:00:00',
  lead_days SMALLINT UNSIGNED NOT NULL DEFAULT 1, fallback_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  mode ENUM('manual','review','auto') NOT NULL DEFAULT 'manual',
  category_1_days SMALLINT UNSIGNED NULL,category_2_days SMALLINT UNSIGNED NULL,category_3_days SMALLINT UNSIGNED NULL,category_4_days SMALLINT UNSIGNED NULL,
  enabled TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY(supplier_id,shop_id), FOREIGN KEY(supplier_id) REFERENCES pv_suppliers(id), FOREIGN KEY(shop_id) REFERENCES pv_shops(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_blackouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, supplier_id INT UNSIGNED NOT NULL,
  shop_id SMALLINT UNSIGNED NULL, date_from DATE NOT NULL,date_to DATE NOT NULL,
  label VARCHAR(200) NOT NULL DEFAULT '', KEY(supplier_id,date_from,date_to),
  FOREIGN KEY(supplier_id) REFERENCES pv_suppliers(id), FOREIGN KEY(shop_id) REFERENCES pv_shops(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, label VARCHAR(160) NOT NULL,
  date_from DATE NOT NULL,date_to DATE NOT NULL, category VARCHAR(100) NOT NULL DEFAULT '',
  factor DECIMAL(6,3) NOT NULL DEFAULT 1.0, KEY(date_from,date_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_weather (
  day DATE PRIMARY KEY, temp_max DECIMAL(5,2) NULL, precip_mm DECIMAL(7,2) NULL,
  observed TINYINT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(64) COLLATE utf8mb4_bin NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL, category VARCHAR(100) NOT NULL DEFAULT '',
  unit ENUM('шт','л','кг') NOT NULL DEFAULT 'шт',
  unit_confirmed TINYINT NOT NULL DEFAULT 0, legacy_pack DECIMAL(14,3) NULL, archived TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_product_shop (
  product_id INT UNSIGNED NOT NULL,shop_id SMALLINT UNSIGNED NOT NULL,
  enabled TINYINT NOT NULL DEFAULT 0, legacy_buffer DECIMAL(14,3) NULL,
  min_qty DECIMAL(14,3) NULL, max_order DECIMAL(14,3) NULL,
  PRIMARY KEY(product_id,shop_id), FOREIGN KEY(product_id) REFERENCES pv_products(id), FOREIGN KEY(shop_id) REFERENCES pv_shops(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_supplier_products (
  supplier_id INT UNSIGNED NOT NULL,product_id INT UNSIGNED NOT NULL,
  pack DECIMAL(14,3) NULL, order_name VARCHAR(255) NOT NULL DEFAULT '',
  order_unit ENUM('base','pack') NOT NULL DEFAULT 'base', enabled TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY(supplier_id,product_id), FOREIGN KEY(supplier_id) REFERENCES pv_suppliers(id), FOREIGN KEY(product_id) REFERENCES pv_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_imports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,supplier_id INT UNSIGNED NOT NULL,
  file_hash BINARY(32) NOT NULL, filename VARCHAR(255) NOT NULL,
  date_from DATE NOT NULL,date_to DATE NOT NULL, as_of DATETIME NOT NULL,
  created_at DATETIME NOT NULL, row_count INT UNSIGNED NOT NULL, pair_count INT UNSIGNED NOT NULL,
  UNIQUE(supplier_id,file_hash,date_from,date_to,as_of), KEY(supplier_id,as_of), FOREIGN KEY(supplier_id) REFERENCES pv_suppliers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_stock (
  supplier_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, shop_id SMALLINT UNSIGNED NOT NULL,
  qty DECIMAL(16,3) NOT NULL, import_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(supplier_id,product_id,shop_id), KEY(supplier_id,shop_id),
  FOREIGN KEY(import_id) REFERENCES pv_imports(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_daily (
  supplier_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL,shop_id SMALLINT UNSIGNED NOT NULL, day DATE NOT NULL,
  sold DECIMAL(16,3) NOT NULL DEFAULT 0, received DECIMAL(16,3) NOT NULL DEFAULT 0,
  written_off DECIMAL(16,3) NOT NULL DEFAULT 0, other_out DECIMAL(16,3) NOT NULL DEFAULT 0,
  PRIMARY KEY(supplier_id,shop_id,product_id,day),KEY(supplier_id,day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_coverage (
  import_id BIGINT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, shop_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY(import_id,product_id,shop_id),KEY(shop_id,product_id,import_id),
  FOREIGN KEY(import_id) REFERENCES pv_imports(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, supplier_id INT UNSIGNED NOT NULL,
  order_date DATE NOT NULL, mode ENUM('manual','review','auto') NOT NULL,
  status ENUM('draft','review','ready','sending','sent','failed','empty') NOT NULL DEFAULT 'draft',
  source_import_id BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, sent_at DATETIME NULL,
  note TEXT NOT NULL, mail_message_id VARCHAR(128) NULL, mail_to VARCHAR(254) NULL,
  FOREIGN KEY(supplier_id) REFERENCES pv_suppliers(id),KEY(status,order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_order_shops (
  order_id BIGINT UNSIGNED NOT NULL,supplier_id INT UNSIGNED NOT NULL,
  shop_id SMALLINT UNSIGNED NOT NULL,order_date DATE NOT NULL,
  PRIMARY KEY(order_id,shop_id),UNIQUE(supplier_id,shop_id,order_date),
  FOREIGN KEY(order_id) REFERENCES pv_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_order_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,
  shop_id SMALLINT UNSIGNED NOT NULL,product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(255) NOT NULL, unit VARCHAR(10) NOT NULL, pack DECIMAL(14,3) NOT NULL,
  order_unit ENUM('base','pack') NOT NULL DEFAULT 'base',
  book_stock DECIMAL(16,3) NOT NULL, used_stock DECIMAL(16,3) NOT NULL,
  forecast DECIMAL(16,3) NOT NULL, suggested DECIMAL(16,3) NOT NULL, qty DECIMAL(16,3) NOT NULL,
  suspicious TINYINT NOT NULL DEFAULT 0, needs_review TINYINT NOT NULL DEFAULT 0,
  explanation TEXT NOT NULL, UNIQUE(order_id,shop_id,product_id),
  FOREIGN KEY(order_id) REFERENCES pv_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pv_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, created_at DATETIME NOT NULL,
  event VARCHAR(64) NOT NULL, message TEXT NOT NULL, KEY(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
