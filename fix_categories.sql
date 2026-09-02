-- Fix: Create missing categories table
-- Run this in PhpMyAdmin or via MySQL CLI

DROP TABLE IF EXISTS `categories`;

CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`, `slug`) VALUES 
('Tecnologia', 'tecnologia'),
('Negócios', 'negocios'),
('Finanças', 'financas'),
('Design', 'design'),
('Marketing', 'marketing'),
('Carreira', 'carreira'),
('Cursos Técnicos', 'cursos-tecnicos'),
('Idiomas', 'idiomas'),
('Trabalho remoto', 'trabalho-remoto');

-- Verify
SELECT COUNT(*) as total_categories FROM `categories`;
