-- Migration 05: Manga Automobiles Automotive Inventory, Media & Social Channels
-- Transforms properties catalog into automotive showroom inventory while maintaining backward compatibility

-- 1. Expand type & category columns to VARCHAR for flexible automotive categories
ALTER TABLE properties
    MODIFY COLUMN type VARCHAR(50) NOT NULL DEFAULT 'sale',
    MODIFY COLUMN category VARCHAR(50) NOT NULL DEFAULT 'suv',
    MODIFY COLUMN video_url VARCHAR(500) NULL DEFAULT NULL;

-- 2. Add automotive specification & per-car social media columns (safe idempotent procedure)
DELIMITER //
DROP PROCEDURE IF EXISTS upgrade_manga_automobiles_schema //
CREATE PROCEDURE upgrade_manga_automobiles_schema()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'make') THEN
        ALTER TABLE properties ADD COLUMN make VARCHAR(100) NULL AFTER title;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'model') THEN
        ALTER TABLE properties ADD COLUMN model VARCHAR(100) NULL AFTER make;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'model_year') THEN
        ALTER TABLE properties ADD COLUMN model_year INT NULL AFTER model;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'mileage') THEN
        ALTER TABLE properties ADD COLUMN mileage INT DEFAULT 0 AFTER model_year;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'transmission') THEN
        ALTER TABLE properties ADD COLUMN transmission VARCHAR(50) DEFAULT 'Automatic' AFTER mileage;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'fuel_type') THEN
        ALTER TABLE properties ADD COLUMN fuel_type VARCHAR(50) DEFAULT 'Petrol' AFTER transmission;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'engine_spec') THEN
        ALTER TABLE properties ADD COLUMN engine_spec VARCHAR(100) NULL AFTER fuel_type;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'exterior_color') THEN
        ALTER TABLE properties ADD COLUMN exterior_color VARCHAR(60) NULL AFTER engine_spec;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'interior_color') THEN
        ALTER TABLE properties ADD COLUMN interior_color VARCHAR(60) NULL AFTER exterior_color;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'car_condition') THEN
        ALTER TABLE properties ADD COLUMN car_condition VARCHAR(50) DEFAULT 'Foreign Used' AFTER interior_color;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'vin_number') THEN
        ALTER TABLE properties ADD COLUMN vin_number VARCHAR(100) NULL AFTER car_condition;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'customs_cleared') THEN
        ALTER TABLE properties ADD COLUMN customs_cleared TINYINT(1) DEFAULT 1 AFTER vin_number;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'facebook_url') THEN
        ALTER TABLE properties ADD COLUMN facebook_url VARCHAR(500) NULL AFTER video_url;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'instagram_url') THEN
        ALTER TABLE properties ADD COLUMN instagram_url VARCHAR(500) NULL AFTER facebook_url;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'tiktok_url') THEN
        ALTER TABLE properties ADD COLUMN tiktok_url VARCHAR(500) NULL AFTER instagram_url;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'youtube_url') THEN
        ALTER TABLE properties ADD COLUMN youtube_url VARCHAR(500) NULL AFTER tiktok_url;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties' AND COLUMN_NAME = 'whatsapp_url') THEN
        ALTER TABLE properties ADD COLUMN whatsapp_url VARCHAR(500) NULL AFTER youtube_url;
    END IF;
END //
DELIMITER ;

CALL upgrade_manga_automobiles_schema();
DROP PROCEDURE IF EXISTS upgrade_manga_automobiles_schema;

-- 3. Update Global System Settings for Manga Automobiles
INSERT INTO system_settings (setting_key, setting_value, setting_type, setting_group, is_public, updated_by) VALUES
('company_name', 'Manga Automobiles', 'text', 'general', 1, 'Migration'),
('company_short_name', 'Manga Autos', 'text', 'general', 1, 'Migration'),
('company_tagline', 'Abuja''s Premier Luxury, Performance & Executive Car Dealership — Sales, Swaps & Concierge Delivery', 'text', 'general', 1, 'Migration'),
('company_email', 'sales@mangaautos.com', 'text', 'general', 1, 'Migration'),
('company_phone', '+234 809 999 9915', 'text', 'general', 1, 'Migration'),
('company_address', 'No. 34 Shehu Shagari Way, By Transcorp Hilton, Maitama, Abuja, Nigeria', 'text', 'general', 1, 'Migration'),
('website_url', 'http://localhost/MangaAutos', 'text', 'general', 1, 'Migration'),
('hero_video_url', 'https://assets.mixkit.co/videos/preview/mixkit-driving-a-luxury-car-at-night-41835-large.mp4', 'text', 'branding', 1, 'Migration'),
('hero_facebook_video_url', 'https://web.facebook.com/search/top?q=manga%20muhammad', 'text', 'branding', 1, 'Migration'),
('social_facebook', 'https://web.facebook.com/search/top?q=manga%20muhammad', 'text', 'general', 1, 'Migration'),
('social_instagram', 'https://www.instagram.com/', 'text', 'general', 1, 'Migration'),
('social_tiktok', 'https://www.tiktok.com/', 'text', 'general', 1, 'Migration'),
('social_youtube', 'https://www.youtube.com/', 'text', 'general', 1, 'Migration'),
('whatsapp_number', '2348099999915', 'text', 'general', 1, 'Migration')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by);
