-- Run once only on installations that still use tag_number.
ALTER TABLE assets CHANGE tag_number rfid_tag VARCHAR(50) NOT NULL;
