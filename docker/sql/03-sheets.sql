-- Tabuľka súborov s notami (model App\Models\Sheet).
-- Vzťah 1:N: jedna pieseň môže mať viac súborov. Samotné obrázky sú v priečinku uploads/, tu sú len údaje o nich.
-- Vytvorené s pomocou AI (Claude).
SET NAMES utf8mb4;

CREATE TABLE `sheets`
(
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `songId`     INT          NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `storedName` VARCHAR(50)  NOT NULL UNIQUE,
    `type`       VARCHAR(20)  NOT NULL,
    CONSTRAINT `fk_sheets_song` FOREIGN KEY (`songId`) REFERENCES `songs` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ukážkové dáta (obrázky ukazka-*.png sú súčasťou repozitára)
INSERT INTO `sheets` (`songId`, `name`, `storedName`, `type`)
VALUES (1, 'studienka.png', 'ukazka-studienka.png', 'image/png'),
       (2, 'valcik-1.png', 'ukazka-valcik-1.png', 'image/png'),
       (2, 'valcik-2.png', 'ukazka-valcik-2.png', 'image/png');
