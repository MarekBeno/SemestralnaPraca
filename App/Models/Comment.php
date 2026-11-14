<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Model komentára. Zodpovedá tabuľke `comments`.
 * Cudzí kľúč `songId` odkazuje na pieseň (vzťah 1:N, jedna pieseň má viac komentárov).
 */
class Comment extends Model
{
    /** Zatiaľ bez prihlasovania je používateľom vždy testovací používateľ. */
    public const CURRENT_USER = 'tester';

    protected ?int $id = null;
    protected ?int $songId = null;
    protected ?string $author = null;
    protected ?string $text = null;
    protected ?string $createdAt = null;

    /** Pieseň, ku ktorej komentár patrí (ORM načíta záznam podľa cudzieho kľúča songId). */
    public function getSong(): ?Song
    {
        return $this->getOneRelated(Song::class);
    }

    /** Patrí komentár aktuálnemu (testovaciemu) používateľovi? Len svoje komentáre možno upraviť a zmazať. */
    public function isOwn(): bool
    {
        return $this->author === self::CURRENT_USER;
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
