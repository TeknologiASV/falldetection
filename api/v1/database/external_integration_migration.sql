-- Apply once after api_migration.sql and mvp_migration.sql.
-- Existing device-scoped clients are preserved; only their assigned buildings
-- are backfilled. Clients without an assignment receive no building grants.
ALTER TABLE api_clients
  MODIFY device_id BIGINT UNSIGNED NULL,
  ADD COLUMN organization_name VARCHAR(150) NULL AFTER client_name;

CREATE TABLE api_client_buildings (
  api_client_id BIGINT UNSIGNED NOT NULL,
  building_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (api_client_id, building_id),
  KEY idx_api_client_building_building (building_id),
  CONSTRAINT fk_api_client_building_client FOREIGN KEY (api_client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
  CONSTRAINT fk_api_client_building_building FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO api_client_buildings (api_client_id, building_id)
SELECT DISTINCT c.id, b.id
FROM api_clients c
JOIN device_room_assignments a ON a.device_id=c.device_id
JOIN rooms r ON r.id=a.room_id
JOIN floors f ON f.id=r.floor_id
JOIN buildings b ON b.id=f.building_id
WHERE c.device_id IS NOT NULL AND a.unassigned_at IS NULL;

ALTER TABLE fall_alarms
  ADD COLUMN reset_by_api_client_id BIGINT UNSIGNED NULL,
  ADD COLUMN external_reference VARCHAR(100) NULL,
  ADD KEY idx_fall_alarms_reset_client (reset_by_api_client_id),
  ADD CONSTRAINT fk_fall_alarm_reset_client FOREIGN KEY (reset_by_api_client_id) REFERENCES api_clients(id) ON DELETE SET NULL;

CREATE TABLE api_notification_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type VARCHAR(40) NOT NULL,
  event_uuid CHAR(36) NOT NULL,
  device_name VARCHAR(100) NOT NULL,
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_api_notification_event (event_type,event_uuid),
  KEY idx_api_notification_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed still-open alarms so clients can recover notifications that predate the migration.
INSERT IGNORE INTO api_notification_events (event_type,event_uuid,device_name,occurred_at)
SELECT 'fall.detected',event_uuid,device_name,detected_at
FROM fall_alarms WHERE status IN ('pending','failed');

DELIMITER //
CREATE TRIGGER api_fall_alarm_created_event AFTER INSERT ON fall_alarms
FOR EACH ROW
BEGIN
  IF NEW.status = 'pending' THEN
    INSERT IGNORE INTO api_notification_events (event_type,event_uuid,device_name,occurred_at)
    VALUES ('fall.detected',NEW.event_uuid,NEW.device_name,NEW.detected_at);
  END IF;
END//

CREATE TRIGGER api_fall_alarm_reset_event AFTER UPDATE ON fall_alarms
FOR EACH ROW
BEGIN
  IF NEW.status = 'reset' AND OLD.status <> 'reset' THEN
    INSERT IGNORE INTO api_notification_events (event_type,event_uuid,device_name,occurred_at)
    VALUES ('fall.reset',NEW.event_uuid,NEW.device_name,COALESCE(NEW.reset_at,NOW()));
  END IF;
END//
DELIMITER ;
