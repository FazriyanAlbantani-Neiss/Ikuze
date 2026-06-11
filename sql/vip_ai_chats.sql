CREATE TABLE IF NOT EXISTS `vip_ai_chats` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vip_member_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `chat_number` INT UNSIGNED NOT NULL,
  `user_message` TEXT NOT NULL,
  `ai_response` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vip_member_chat` (`vip_member_id`),
  KEY `idx_question_chat` (`question_id`),
  CONSTRAINT `fk_vip_ai_chat_member` FOREIGN KEY (`vip_member_id`) REFERENCES `vip_members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vip_ai_chat_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
