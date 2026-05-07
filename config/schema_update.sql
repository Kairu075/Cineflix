-- Run this ONLY if upgrading an existing installation
-- If running fresh, run schema.sql instead

USE cineflix;

-- Add avatar to users if missing
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL;

-- Change seat_type to remove premium
ALTER TABLE seats MODIFY COLUMN seat_type ENUM('regular','vip') DEFAULT 'regular';

-- Update any existing 'premium' seats to 'regular'
UPDATE seats SET seat_type = 'regular' WHERE seat_type = 'premium';

-- Add is_classic to movies if missing
ALTER TABLE movies ADD COLUMN IF NOT EXISTS is_classic TINYINT(1) DEFAULT 0;

-- Add trailer_url to movies if missing  
ALTER TABLE movies ADD COLUMN IF NOT EXISTS trailer_url VARCHAR(500) NULL;

-- Add booking_id to reviews if missing (nullable)
ALTER TABLE reviews ADD COLUMN IF NOT EXISTS booking_id INT NULL;

-- Add image to food_items if missing
ALTER TABLE food_items ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;

-- Add image to branches if missing
ALTER TABLE branches ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;
