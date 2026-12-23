-- Zoznamy piesní (modely App\Models\Playlist a App\Models\PlaylistSong).
-- Vzťah M:N: zoznam obsahuje viac piesní a pieseň môže byť vo viacerých zoznamoch, spája ich tabuľka playlist_songs.
-- Vytvorené s pomocou AI (Claude).
SET NAMES utf8mb4;

CREATE TABLE `playlists`
(
    `id`       INT AUTO_INCREMENT PRIMARY KEY,
    `name`     VARCHAR(100) NOT NULL,
    `isPublic` TINYINT      NOT NULL DEFAULT 0,
    `userId`   INT          NOT NULL,
    CONSTRAINT `fk_playlists_user` FOREIGN KEY (`userId`) REFERENCES `users` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- UNIQUE zabezpečí, že tá istá pieseň nebude v zozname dvakrát
-- `isExcluded`: 1 = pieseň je dočasne vyradená z náhodného výberu (napr. už sa hrala)
-- `position`: poradie piesne v zozname
CREATE TABLE `playlist_songs`
(
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `playlistId` INT      NOT NULL,
    `songId`     INT      NOT NULL,
    `addedAt`    DATETIME NOT NULL,
    `isExcluded` TINYINT  NOT NULL DEFAULT 0,
    `position`   INT      NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_playlist_song` (`playlistId`, `songId`),
    CONSTRAINT `fk_playlist_songs_playlist` FOREIGN KEY (`playlistId`) REFERENCES `playlists` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_playlist_songs_song` FOREIGN KEY (`songId`) REFERENCES `songs` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ukážkové dáta
INSERT INTO `playlists` (`id`, `name`, `isPublic`, `userId`)
VALUES (1, 'Svadba 2026', 1, 1),
       (2, 'Skúška kapely', 0, 1),
       (3, 'Valčíky a polky', 1, 2);

INSERT INTO `playlist_songs` (`playlistId`, `songId`, `addedAt`, `position`)
VALUES (1, 1, '2026-11-10 18:00:00', 1),
       (1, 2, '2026-11-10 18:01:00', 2),
       (2, 3, '2026-11-12 17:30:00', 1),
       (3, 2, '2026-11-15 20:00:00', 1),
       (3, 3, '2026-11-15 20:02:00', 2);
