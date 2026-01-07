SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- 1. API USAGE
CREATE TABLE `api_usage` (
    `id` bigint NOT NULL AUTO_INCREMENT,
    `user_id` varchar(64) NOT NULL,
    `service` varchar(50) NOT NULL DEFAULT 'cloudflare_ai',
    `used_at` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_date` (`user_id`, `used_at`),
    KEY `idx_date` (`used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. GENERATED ARTS
CREATE TABLE `generated_arts` (
    `generation_id` bigint NOT NULL AUTO_INCREMENT,
    `prompt` text NOT NULL,
    `style` varchar(100) DEFAULT NULL,
    `collection` varchar(100) DEFAULT NULL,
    `image_url` text NOT NULL,
    `user_id` varchar(64) DEFAULT NULL,
    `session_id` varchar(64) DEFAULT NULL,
    `generation_time` int DEFAULT 0,
    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
    `model_used` varchar(50) DEFAULT 'cloudflare-sdxl',
    `likes_count` int DEFAULT 0,
    PRIMARY KEY (`generation_id`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_likes_count` (`likes_count`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_style` (`style`),
    KEY `idx_collection` (`collection`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ART LIKES
CREATE TABLE `art_likes` (
    `like_id` bigint NOT NULL AUTO_INCREMENT,
    `art_id` bigint NOT NULL,
    `user_id` varchar(64) NOT NULL,
    `session_id` varchar(64),
    `liked_at` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`like_id`),
    UNIQUE KEY `unique_like` (`art_id`, `user_id`),
    KEY `idx_art_id` (`art_id`),
    KEY `idx_user_id` (`user_id`),
    CONSTRAINT `fk_art_likes_generated_arts` 
        FOREIGN KEY (`art_id`) 
        REFERENCES `generated_arts` (`generation_id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. INSERT PLACEHOLDERS
INSERT INTO `generated_arts` 
(`prompt`, `style`, `collection`, `image_url`, `likes_count`, `created_at`, `user_id`, `generation_time`) VALUES
('Cyberpunk city at night with neon lights reflecting on wet streets', 'Cyberpunk', 'Cinematic Storyboards', 'assets/placeholder/art_1.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 7 DAY),
('Majestic dragon flying over misty mountains at dawn', 'Fantasy', 'Editorial Content Visuals', 'assets/placeholder/art_2.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 6 DAY),
('Surreal landscape with floating islands and waterfalls', 'Surrealism', NULL, 'assets/placeholder/art_3.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 5 DAY),
('Renaissance portrait of a noblewoman with intricate details', 'Renaissance', 'Lifestyle Photo Sessions', 'assets/placeholder/art_4.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 4 DAY),
('Impressionist sunset over calm lake with water lilies', 'Impressionism', 'Product Shots', 'assets/placeholder/art_5.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 3 DAY),
('Minimalist geometric composition in pastel colors', 'Minimalism', 'Brand Identity & Logos', 'assets/placeholder/art_6.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 2 DAY),
('Steampunk airship navigating through thunderclouds', 'Steampunk', 'Social Media Content', 'assets/placeholder/art_7.jpg', FLOOR(RAND() * 60) + 20, NOW() - INTERVAL 1 DAY),
('Anime character in futuristic neon-lit Tokyo street', 'Anime', 'Cinematic Storyboards', 'assets/placeholder/art_8.jpg', FLOOR(RAND() * 60) + 20, NOW());

COMMIT;