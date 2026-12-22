-- Tabuľka piesní pre aplikáciu MusicList (model App\Models\Song).
-- Skript sa automaticky vykoná pri prvom spustení databázového kontajnera.
SET NAMES utf8mb4;

CREATE TABLE `songs`
(
    `id`       INT AUTO_INCREMENT PRIMARY KEY,
    `title`    VARCHAR(100) NOT NULL,
    `tonality` VARCHAR(20)  NOT NULL,
    `genreId`  INT          NOT NULL,
    `author`   VARCHAR(100) NOT NULL,
    `userId`   INT          NOT NULL,
    `isPublic` TINYINT      NOT NULL DEFAULT 1,
    CONSTRAINT `fk_songs_user` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_songs_genre` FOREIGN KEY (`genreId`) REFERENCES `genres` (`id`)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ukážkové dáta
-- `author` je meno autora zobrazené na karte, `userId` určuje vlastníka (smie pieseň upraviť a zmazať)
-- `isPublic`: 1 = verejná pieseň, 0 = súkromná (vidí ju iba vlastník)
INSERT INTO `songs` (`title`, `tonality`, `genreId`, `author`, `userId`, `isPublic`)
VALUES ('Kopala studienku', 'G dur', 1, 'marek', 1, 1),
       ('Viedenský valčík', 'C dur', 2, 'eva', 2, 1),
       ('Polka z Detvy', 'B dur', 3, 'jan', 3, 1),
       ('Rozpracovaný pochod', 'F dur', 5, 'marek', 1, 0);
