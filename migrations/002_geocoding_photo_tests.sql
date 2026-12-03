-- Backup database terlebih dahulu. Pilih database aplikasi SAIMED yang benar.
-- Hanya membuat tabel baru; tidak mengubah atau menghapus data lama.
CREATE TABLE IF NOT EXISTS geocoding_photo_tests (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    photo_file VARCHAR(52) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
