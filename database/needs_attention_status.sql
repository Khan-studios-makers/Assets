ALTER TABLE assets MODIFY status ENUM('Active','Needs Attention','Under Repair','Retired','In Storage') DEFAULT 'Active';
