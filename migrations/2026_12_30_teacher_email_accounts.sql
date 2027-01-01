-- Fitur email resmi pengajar (pengajar mengajukan, admin menyetujui).
-- Jalankan SEKALI di database IQRA sebelum mengaktifkan TEACHER_EMAIL_ENABLED.
-- Fitur belum pernah dideploy saat kolom operasi/rekonsiliasi ditambahkan
-- (30 Des 2026), jadi migration awal ini diperbarui langsung, bukan migration
-- tambahan. Bila tabel versi lama sudah terlanjur dibuat di suatu lingkungan,
-- jangan jalankan ulang file ini; buat migration ALTER terpisah.
-- ALTER untuk lingkungan yang sudah membuat tabel sebelum 1 Jan 2027:
--   ALTER TABLE teacher_email_accounts
--     MODIFY operation_status ENUM('claimed','api_succeeded',
--       'needs_reconciliation','reconciling') NULL,
--     ADD COLUMN operation_api_succeeded TINYINT(1) NOT NULL DEFAULT 0;
-- Catatan: user_id/reviewed_by memakai INT UNSIGNED mengikuti pola id users
-- yang dipakai kode (bind "i"); verifikasi tipe users.id di DB target dan
-- sesuaikan bila berbeda. Foreign key sengaja tidak dipasang agar migration
-- tidak gagal karena perbedaan engine/collation; integritas dijaga service
-- + unique active_slot di bawah.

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
        'resetting',
        'suspending',
        'reactivating',
        'needs_reconciliation',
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
    -- Permintaan reset eksplisit dari pengajar. Admin hanya boleh menyetujui
    -- reset bila kedua kolom ini terisi oleh pemilik mailbox.
    reset_requested_at DATETIME NULL,
    reset_requested_by INT UNSIGNED NULL,
    -- Ledger operasi provider: klaim atomik sebelum API dipanggil.
    operation_id CHAR(36) NULL,
    operation_type ENUM('create', 'reset', 'suspend', 'reactivate') NULL,
    operation_status ENUM('claimed', 'api_succeeded', 'needs_reconciliation', 'reconciling') NULL,
    -- API terbukti sukses; terpisah dari operation_status agar lease
    -- rekonsiliasi tidak menghapus bukti sukses (penting untuk reset).
    operation_api_succeeded TINYINT(1) NOT NULL DEFAULT 0,
    operation_actor_id INT UNSIGNED NULL,
    operation_claimed_at DATETIME NULL,
    operation_expires_at DATETIME NULL,
    operation_result_provider_user_id VARCHAR(255) NULL,
    operation_result_status VARCHAR(32) NULL,
    last_operation VARCHAR(64) NULL,
    last_error_code VARCHAR(100) NULL,
    last_error_message VARCHAR(500) NULL,
    -- Satu slot non-final per pengajar, ditegakkan database (anti balapan
    -- dua pengajuan username berbeda oleh user yang sama).
    active_slot INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN status IN (
            'pending', 'approved_waiting_password', 'provisioning',
            'provisioning_failed', 'active', 'reset_approved_waiting_password',
            'resetting', 'suspending', 'reactivating', 'needs_reconciliation',
            'suspended'
        ) THEN user_id ELSE NULL END
    ) STORED,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teacher_email_address (email_address),
    UNIQUE KEY uq_teacher_email_active_slot (active_slot),
    UNIQUE KEY uq_teacher_email_operation (operation_id),
    KEY idx_teacher_email_user_status (user_id, status),
    KEY idx_teacher_email_status_requested (status, requested_at),
    KEY idx_teacher_email_reset_queue (reset_requested_at),
    KEY idx_teacher_email_provider_user (provider, provider_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rollback (manual, hanya bila fitur dibatalkan dan data tidak diperlukan):
-- DROP TABLE teacher_email_accounts;
