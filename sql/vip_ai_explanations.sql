CREATE TABLE IF NOT EXISTS `vip_ai_explanations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vip_member_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `explanation_text` TEXT NOT NULL,
  `model_used` VARCHAR(64) NOT NULL DEFAULT 'gemini',
  `fallback_used` BOOLEAN NOT NULL DEFAULT FALSE,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vip_member` (`vip_member_id`),
  KEY `idx_question` (`question_id`),
  CONSTRAINT `fk_vip_ai_expl_member` FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vip_ai_expl_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
