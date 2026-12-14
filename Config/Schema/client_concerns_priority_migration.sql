ALTER TABLE `client_concerns`
  ADD COLUMN `priority` ENUM('High', 'Medium', 'Low') DEFAULT NULL AFTER `status`;
