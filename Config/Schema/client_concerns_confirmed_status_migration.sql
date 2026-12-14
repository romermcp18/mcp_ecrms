ALTER TABLE `client_concerns`
  MODIFY `status` ENUM('Pending', 'Received', 'Rejected', 'Cleared', 'Confirmed') NOT NULL DEFAULT 'Pending';
