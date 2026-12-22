-- Tabuľka používateľov (model App\Models\User).
-- Heslá sa ukladajú iba ako hash (password_hash, algoritmus bcrypt), nikdy v čitateľnej podobe.
-- Súbory v tomto priečinku sa spúšťajú podľa abecedy, preto je users prvá (songs a comments na ňu odkazujú).
SET NAMES utf8mb4;

CREATE TABLE `users`
(
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `username`     VARCHAR(30)  NOT NULL UNIQUE,
    `passwordHash` VARCHAR(255) NOT NULL,
    `role`         VARCHAR(20)  NOT NULL DEFAULT 'user',
    `isBlocked`    TINYINT      NOT NULL DEFAULT 0
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- testovacie účty (heslo všetkých je: heslo123)
INSERT INTO `users` (`username`, `passwordHash`, `role`)
VALUES ('marek', '$2y$10$IoDOFTcFsJwhv1Np/FAgG.YW1rGid2HtPY4r6aayeQc4PrDo0jLG6', 'user'),
       ('eva', '$2y$10$IoDOFTcFsJwhv1Np/FAgG.YW1rGid2HtPY4r6aayeQc4PrDo0jLG6', 'user'),
       ('jan', '$2y$10$IoDOFTcFsJwhv1Np/FAgG.YW1rGid2HtPY4r6aayeQc4PrDo0jLG6', 'user'),
       ('tester', '$2y$10$IoDOFTcFsJwhv1Np/FAgG.YW1rGid2HtPY4r6aayeQc4PrDo0jLG6', 'user'),
       ('admin', '$2y$10$IoDOFTcFsJwhv1Np/FAgG.YW1rGid2HtPY4r6aayeQc4PrDo0jLG6', 'admin');
