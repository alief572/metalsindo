-- Kolom tanggal ganti password (kebijakan masa berlaku password). NULL = wajib ganti saat login.
ALTER TABLE `users` ADD COLUMN `password_changed_on` DATETIME NULL DEFAULT NULL;
