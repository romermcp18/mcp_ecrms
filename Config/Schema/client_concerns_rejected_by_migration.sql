ALTER TABLE `client_concerns`
  ADD COLUMN `rejected_by_user_id` INT DEFAULT NULL AFTER `rejected_at`;
