-- =============================================================
-- dashboard_migration.sql
-- Tambah tracking durasi halaman & aktivitas sesi VIP
-- =============================================================

-- 1. Tambah kolom time_on_page ke page_visits (durasi dalam detik)
ALTER TABLE `page_visits`
    ADD COLUMN IF NOT EXISTS `time_on_page` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Durasi di halaman (detik)';

-- 2. Tabel vip_activity_log — mencatat kapan VIP login & logout
CREATE TABLE IF NOT EXISTS `vip_activity_log` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vip_member_id`   INT UNSIGNED    NOT NULL,
    `session_id`      VARCHAR(128)    NOT NULL,
    `event_type`      ENUM('login','logout','heartbeat') NOT NULL DEFAULT 'heartbeat',
    `page_path`       VARCHAR(512)    NULL,
    `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_vip_member_id` (`vip_member_id`),
    KEY `idx_created_at`    (`created_at`),
    CONSTRAINT `fk_val_member`
        FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
