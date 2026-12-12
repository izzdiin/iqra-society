-- Staging only. Verify schema and backup before applying.
CREATE TABLE IF NOT EXISTS gateway_creation_attempts (
 order_ref VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 gateway VARCHAR(16) NOT NULL,
 order_kind VARCHAR(16) NOT NULL,
 state ENUM('creating','created','uncertain') NOT NULL DEFAULT 'creating',
 gateway_reference VARCHAR(191) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_gateway_attempt_state (state, updated_at)
) ENGINE=InnoDB;
