-- Fitur email resmi pengajar (pengajar mengajukan, admin menyetujui).
-- Jalankan SEKALI di database IQRA sebelum mengaktifkan TEACHER_EMAIL_ENABLED.
-- Catatan: user_id/reviewed_by memakai INT UNSIGNED mengikuti pola id users
-- yang dipakai kode (bind "i"); verifikasi tipe users.id di DB target dan
-- sesuaikan bila berbeda. Foreign key sengaja tidak dipasang agar migration
-- tidak gagal karena perbedaan engine/collation; integritas dijaga service.

CREATE TABLE IF NOT EXISTS teacher_email_accounts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    local_part VARCHAR(64) NOT NULL,
    email_address VARCHAR(255) NOT NULL,
    provider ENUM('google', 'zoho', 'mock') NOT NULL DEFAULT 'mock',
    provider_user_id VARCHAR(255) NULL,
    status ENUM(
        'pending',
        'rejected',
        'cancelled',
        'approved_waiting_password',
        'provisioning',
        'active',
        'provisioning_failed',
        'reset_approved_waiting_password',
        'suspended',
        'closed'
    ) NOT NULL DEFAULT 'pending',
    requested_at DATETIME NOT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_note VARCHAR(500) NULL,
    provisioned_at DATETIME NULL,
    suspended_at DATETIME NULL,
    closed_at DATETIME NULL,
    last_operation VARCHAR(64) NULL,
    last_error_code VARCHAR(100) NULL,
    last_error_message VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teacher_email_address (email_address),
    KEY idx_teacher_email_user_status (user_id, status),
    KEY idx_teacher_email_status_requested (status, requested_at),
    KEY idx_teacher_email_provider_user (provider, provider_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rollback (manual, hanya bila fitur dibatalkan dan data tidak diperlukan):
-- DROP TABLE teacher_email_accounts;
