-- Backup dahulu dan pilih HANYA database aplikasi SAIMED, bukan database lain.
-- Nullable untuk aktivitas lama dan pengunjung yang tidak membagikan lokasi.
SET @saimed_lat_migration = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'analytics_events' AND COLUMN_NAME = 'latitude'),
    'SELECT ''Kolom latitude sudah tersedia'' AS hasil',
    'ALTER TABLE analytics_events ADD COLUMN latitude DECIMAL(10,7) NULL'
);
PREPARE saimed_lat_statement FROM @saimed_lat_migration;
EXECUTE saimed_lat_statement;
DEALLOCATE PREPARE saimed_lat_statement;
SET @saimed_lat_migration = NULL;

SET @saimed_lng_migration = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'analytics_events' AND COLUMN_NAME = 'longitude'),
    'SELECT ''Kolom longitude sudah tersedia'' AS hasil',
    'ALTER TABLE analytics_events ADD COLUMN longitude DECIMAL(10,7) NULL'
);
PREPARE saimed_lng_statement FROM @saimed_lng_migration;
EXECUTE saimed_lng_statement;
DEALLOCATE PREPARE saimed_lng_statement;
SET @saimed_lng_migration = NULL;
