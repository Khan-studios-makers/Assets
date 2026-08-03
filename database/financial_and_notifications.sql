ALTER TABLE assets ADD COLUMN purchase_cost DECIMAL(12,2) NULL AFTER serial_number;
ALTER TABLE assets ADD COLUMN useful_life_years INT NULL AFTER purchase_cost;
ALTER TABLE assets ADD COLUMN residual_value DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER useful_life_years;
CREATE TABLE notification_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, channel ENUM('email','sms') NOT NULL,
    recipient VARCHAR(180) NOT NULL, subject VARCHAR(180) NOT NULL, message TEXT NOT NULL,
    event_type VARCHAR(80) NOT NULL, entity_type VARCHAR(80) NOT NULL, entity_id INT NULL,
    status ENUM('Queued','Sent','Failed','Skipped') NOT NULL DEFAULT 'Queued',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, sent_at TIMESTAMP NULL,
    KEY idx_notification_status (status, created_at)
);
