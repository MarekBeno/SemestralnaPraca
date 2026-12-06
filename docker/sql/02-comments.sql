-- Tabuľka komentárov (model App\Models\Comment).
-- Vzťah 1:N: jedna pieseň môže mať viac komentárov, komentár patrí práve jednej piesni.
-- Pri zmazaní piesne sa zmažú aj jej komentáre (ON DELETE CASCADE).
SET NAMES utf8mb4;

CREATE TABLE `comments`
(
    `id`        INT AUTO_INCREMENT PRIMARY KEY,
    `songId`    INT          NOT NULL,
    `author`    VARCHAR(100) NOT NULL,
    `userId`    INT          NOT NULL,
    `text`      VARCHAR(500) NOT NULL,
    `createdAt` DATETIME     NOT NULL,
    CONSTRAINT `fk_comments_song` FOREIGN KEY (`songId`) REFERENCES `songs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comments_user` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ukážkové dáta
INSERT INTO `comments` (`songId`, `author`, `userId`, `text`, `createdAt`)
VALUES (2, 'jan', 3, 'Výborné, čitateľné noty.', '2026-11-02 18:30:00'),
       (2, 'eva', 2, 'Hrali sme to na svadbe, funguje to skvele.', '2026-11-03 20:15:00'),
       (2, 'tester', 4, 'Klasika! Milujem túto skladbu.', '2026-11-04 09:05:00'),
       (1, 'tester', 4, 'Pridal som aj verziu v tónine G dur.', '2026-11-05 10:20:00');
