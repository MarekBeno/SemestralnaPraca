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

    /** Nájde používateľa podľa prihlasovacieho mena (dotaz s parametrom, bez rizika SQL injection). */
    public static function findByUsername(string $username): ?User
    {
        $users = self::getAll('`username` = ?', [$username], null, 1);
        return $users[0] ?? null;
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
