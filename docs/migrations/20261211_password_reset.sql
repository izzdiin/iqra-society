-- Apply on isolated staging first. No production authorization.
CREATE TABLE IF NOT EXISTS password_reset_tokens (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 user_id BIGINT NOT NULL,
 password_snapshot CHAR(64) CHARACTER SET ascii NOT NULL,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 INDEX idx_reset_user (user_id),
 INDEX idx_reset_expiry (expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_reset_limits (
 bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 window_id BIGINT NOT NULL,
 attempts INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
