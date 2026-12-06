<?php

namespace App\Models;

use Framework\Auth\AppUser;
use Framework\Core\Model;

/**
 * Model komentára. Zodpovedá tabuľke `comments`.
 * Cudzí kľúč `songId` odkazuje na pieseň (vzťah 1:N, jedna pieseň má viac komentárov).
 */
class Comment extends Model
{
    protected ?int $id = null;
    protected ?int $songId = null;
    protected ?string $author = null;
    /** Autor komentára (cudzí kľúč na users.id). */
    protected ?int $userId = null;
    protected ?string $text = null;
    protected ?string $createdAt = null;

    /** Pieseň, ku ktorej komentár patrí (ORM načíta záznam podľa cudzieho kľúča songId). */
    public function getSong(): ?Song
    {
        return $this->getOneRelated(Song::class);
    }

    /** Patrí komentár danému používateľovi? Len vlastné komentáre možno upraviť a zmazať. */
    public function isOwnedBy(AppUser $user): bool
    {
        return $user->isLoggedIn() && $this->userId === $user->getId();
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSongId(): ?int
    {
        return $this->songId;
    }

    public function setSongId(int $songId): void
    {
        $this->songId = $songId;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        $this->author = $author;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}
