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
            array_push($sheets, ...$song->getSheets());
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

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }
}
