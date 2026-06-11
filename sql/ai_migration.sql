-- =============================================================
-- FILE INI: sql/ai_migration.sql
-- Versi fix: menyesuaikan tipe kolom dengan tabel yang sudah ada
--   vip_members.id  = int(10) UNSIGNED  → vip_member_id  INT UNSIGNED
--   questions.id    = int(11)  SIGNED   → question_id    INT(11)
-- =============================================================

-- 1. Tabel `settings` untuk menyimpan API Key & model Gemini
CREATE TABLE IF NOT EXISTS `settings` (
  `key_name` VARCHAR(64) NOT NULL,
  `value`    TEXT        NOT NULL,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel `vip_ai_explanations` (cache penjelasan AI per user VIP per soal)
CREATE TABLE IF NOT EXISTS `vip_ai_explanations` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `vip_member_id`    INT UNSIGNED  NOT NULL,          -- cocok dengan vip_members.id (int unsigned)
  `question_id`      INT(11)       NOT NULL,           -- cocok dengan questions.id   (int signed)
  `explanation_text` TEXT          NOT NULL,
  `model_used`       VARCHAR(64)   NOT NULL DEFAULT 'gemini-2.5-flash-lite',
  `fallback_used`    TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vip_member` (`vip_member_id`),
  KEY `idx_question`   (`question_id`),
  CONSTRAINT `fk_ai_expl_member`
      FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ai_expl_question`
      FOREIGN KEY (`question_id`)   REFERENCES `questions`   (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
