-- Tabuľka piesní pre aplikáciu MusicList (model App\Models\Song).
-- Skript sa automaticky vykoná pri prvom spustení databázového kontajnera.
SET NAMES utf8mb4;

CREATE TABLE `songs`
(
    `id`       INT AUTO_INCREMENT PRIMARY KEY,
    `title`    VARCHAR(100) NOT NULL,
    `tonality` VARCHAR(20)  NOT NULL,
    `genre`    VARCHAR(50)  NOT NULL,
    `author`   VARCHAR(100) NOT NULL,
    `userId`   INT          NOT NULL,
    `isPublic` TINYINT      NOT NULL DEFAULT 1,
    CONSTRAINT `fk_songs_user` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ukážkové dáta
-- `author` je meno autora zobrazené na karte, `userId` určuje vlastníka (smie pieseň upraviť a zmazať)
-- `isPublic`: 1 = verejná pieseň, 0 = súkromná (vidí ju iba vlastník)
INSERT INTO `songs` (`title`, `tonality`, `genre`, `author`, `userId`, `isPublic`)
VALUES ('Kopala studienku', 'G dur', 'Ľudová', 'marek', 1, 1),
       ('Viedenský valčík', 'C dur', 'Valčík', 'eva', 2, 1),
       ('Polka z Detvy', 'B dur', 'Polka', 'jan', 3, 1),
       ('Rozpracovaný pochod', 'F dur', 'Marš', 'marek', 1, 0);
