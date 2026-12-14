ALTER TABLE `client_concerns`
  ADD COLUMN `rejected_at` DATETIME DEFAULT NULL AFTER `rejected_email_sent_at`,
  ADD COLUMN `confirmed_at` DATETIME DEFAULT NULL AFTER `cleared_email_sent_at`;
