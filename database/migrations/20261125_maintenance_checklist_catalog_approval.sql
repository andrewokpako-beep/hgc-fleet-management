CREATE TABLE IF NOT EXISTS maintenance_checklist_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_key VARCHAR(64) NOT NULL,
  label VARCHAR(120) NOT NULL,
  applies_to ENUM('ALL','HORSE','TRAILER') NOT NULL DEFAULT 'ALL',
  is_critical TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_maintenance_checklist_key (item_key),
  KEY idx_maintenance_checklist_active (is_active,sort_order),
  CONSTRAINT fk_maintenance_checklist_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maintenance_checklist_change_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id BIGINT UNSIGNED NULL,
  item_key VARCHAR(64) NOT NULL,
  request_action ENUM('ADD','DISABLE') NOT NULL,
  proposed_label VARCHAR(120) NOT NULL,
  applies_to ENUM('ALL','HORSE','TRAILER') NOT NULL DEFAULT 'ALL',
  is_critical TINYINT(1) NOT NULL DEFAULT 0,
  request_status ENUM('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  requested_by BIGINT UNSIGNED NOT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by BIGINT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  PRIMARY KEY (id),
  KEY idx_maintenance_checklist_request_status (request_status,requested_at),
  KEY idx_maintenance_checklist_request_item (item_id,request_status),
  CONSTRAINT fk_maintenance_checklist_request_item FOREIGN KEY (item_id) REFERENCES maintenance_checklist_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_maintenance_checklist_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_maintenance_checklist_decider FOREIGN KEY (decided_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO maintenance_checklist_items(item_key,label,applies_to,is_critical,sort_order)
VALUES
 ('brakes','Brakes','ALL',1,10),
 ('tyres','Tyres and tread','ALL',1,20),
 ('wheel_fixings','Wheel fixings','ALL',1,30),
 ('lights_indicators','Lights and indicators','ALL',1,40),
 ('steering','Steering','ALL',1,50),
 ('mirrors_windows','Mirrors and windows','ALL',0,60),
 ('wipers_washers','Wipers and washers','ALL',0,70),
 ('horn','Horn','ALL',0,80),
 ('fluids_leaks','Fluids and visible leaks','ALL',1,90),
 ('body_condition','Bodywork and panels','ALL',0,100),
 ('safety_equipment','Safety equipment','ALL',1,110),
 ('vehicle_documents','Vehicle documents','ALL',0,120),
 ('load_security','Load security','ALL',1,130),
 ('coupling','Trailer coupling / kingpin','TRAILER',1,140)
ON DUPLICATE KEY UPDATE item_key=VALUES(item_key);
