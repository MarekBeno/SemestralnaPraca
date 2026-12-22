-- Tabuľka žánrov (model App\Models\Genre). Spravuje ju administrátor, piesne sa na ňu odkazujú cez genreId.
-- Vytvorené s pomocou AI (Claude).
SET NAMES utf8mb4;

CREATE TABLE `genres`
(
    `id`   INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO `genres` (`id`, `name`)
VALUES (1, 'Ľudová'),
       (2, 'Valčík'),
       (3, 'Polka'),
       (4, 'Čardáš'),
       (5, 'Marš'),
       (6, 'Tango'),
       (7, 'Pop'),
       (8, 'Rock'),
       (9, 'Jazz'),
       (10, 'Klasika'),
       (11, 'Hymna'),
       (12, 'Folk'),
       (13, 'Iné');
