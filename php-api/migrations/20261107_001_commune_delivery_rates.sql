CREATE TABLE IF NOT EXISTS delivery_rates (
    id VARCHAR(120) PRIMARY KEY,
    commune VARCHAR(120) NOT NULL,
    amount DECIMAL(12,2) NULL,
    distance_km DECIMAL(8,2) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @delivery_ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE orders ADD COLUMN delivery_snapshot JSON NULL', 'DO 0') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_snapshot');
PREPARE delivery_statement FROM @delivery_ddl;
EXECUTE delivery_statement;
DEALLOCATE PREPARE delivery_statement;
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('bandalungwa','Bandalungwa',5,5.6,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('barumbu','Barumbu',5,7.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('bumbu','Bumbu',5,7.9,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('gombe','Gombe',5,3.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kalamu','Kalamu',5,6.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kasa-vubu','Kasa-Vubu',5,4.6,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kimbanseke','Kimbanseke',10,20.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kinshasa','Kinshasa',5,5.5,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kintambo','Kintambo',5,4.1,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('kisenso','Kisenso',10,17.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('lemba','Lemba',10,13.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('limete','Limete',10,11.5,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('lingwala','Lingwala',5,1.9,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('makala','Makala',5,8.3,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('maluku','Maluku',10,108,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('masina','Masina',10,18.2,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('matete','Matete',10,13.7,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('mont-ngafula','Mont-Ngafula',10,23.4,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('ndjili','N’djili',10,16.6,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('ngaba','Ngaba',10,13.7,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('ngaliema','Ngaliema',5,9.1,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('ngiri-ngiri','Ngiri-Ngiri',5,6,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('nsele','N’sele',10,26.5,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
INSERT INTO delivery_rates (id,commune,amount,distance_km,active,updated_at) VALUES ('selembao','Selembao',10,11.9,1,'2026-11-07T00:00:00Z') ON DUPLICATE KEY UPDATE id = VALUES(id);
