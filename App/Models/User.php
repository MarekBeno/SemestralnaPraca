<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Model používateľa. Zodpovedá tabuľke `users`.
 * Heslo sa nikdy neukladá v čitateľnej podobe, ale iba ako hash (password_hash).
 */
class User extends Model
{
    protected ?int $id = null;
    protected ?string $username = null;
    protected ?string $passwordHash = null;
    protected ?string $role = null;
    /** 1 = účet zablokoval administrátor, používateľ sa neprihlási. */
    protected ?int $isBlocked = 0;

    /** Nájde používateľa podľa prihlasovacieho mena (dotaz s parametrom, bez rizika SQL injection). */
    public static function findByUsername(string $username): ?User
    {
        $users = self::getAll('`username` = ?', [$username], null, 1);
        return $users[0] ?? null;
    }

    /** Zmaže účet. Jeho obsah zmaže databáza (CASCADE), súbory s notami z disku treba odstrániť tu. */
    public function delete(): void
    {
        $sheets = [];
        foreach ($this->getSongs() as $song) {
            foreach ($song->getSheets() as $sheet) {
                $sheets[] = $sheet;
            }
        }
        parent::delete();
        foreach ($sheets as $sheet) {
            $sheet->deleteFile();
        }
    }

    /** @return Song[] */
    public function getSongs(): array
    {
        return $this->getAllRelated(Song::class);
    }

    /** @return Comment[] */
    public function getComments(): array
    {
        return $this->getAllRelated(Comment::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked === 1;
    }

    public function setIsBlocked(bool $isBlocked): void
    {
        $this->isBlocked = $isBlocked ? 1 : 0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getPasswordHash(): ?string
    {
        return $this->passwordHash;
    }

    /** Prijíma heslo v čitateľnej podobe a uloží z neho hash. */
    public function setPassword(string $password): void
    {
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }

    /** Zhoduje sa zadané heslo s uloženým hashom? */
    public function hasPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    /**
     * Pravidlá pre nové heslo, rovnaké pri registrácii aj pri zmene hesla.
     * @return string[] chybové hlášky
     */
    public static function validatePassword(string $password, string $password2): array
    {
        $errors = [];
        if (strlen($password) < 6) {
            $errors[] = 'Heslo musí mať aspoň 6 znakov.';
        } elseif (strlen($password) > 72) {
            // bcrypt spracuje najviac 72 bajtov, dlhšie heslo by sa potichu orezalo
            $errors[] = 'Heslo môže mať najviac 72 znakov.';
        }
        if ($password !== $password2) {
            $errors[] = 'Heslá sa nezhodujú.';
        }
        return $errors;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }
}
