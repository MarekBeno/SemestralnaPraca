<?php

namespace App\Models;

use Framework\Auth\AppUser;
use Framework\Core\Model;

/**
 * Model zoznamu piesní. Zodpovedá tabuľke `playlists`.
 * S piesňami je vo vzťahu M:N cez model PlaylistSong.
 * Vytvorené s pomocou AI (Claude).
 */
class Playlist extends Model
{
    protected ?int $id = null;
    protected ?string $name = null;
    /** 1 = verejný zoznam (vidí ho každý), 0 = súkromný (vidí ho len vlastník). */
    protected ?int $isPublic = 0;
    /** Vlastník zoznamu (cudzí kľúč na users.id). */
    protected ?int $userId = null;

    /** Patrí zoznam danému používateľovi? Len vlastné zoznamy možno meniť. */
    public function isOwnedBy(AppUser $user): bool
    {
        return $user->isLoggedIn() && $this->userId === $user->getId();
    }

    /** Smie používateľ zoznam vidieť? Verejný každý, súkromný iba vlastník. */
    public function isVisibleTo(AppUser $user): bool
    {
        return $this->isPublic() || $this->isOwnedBy($user);
    }

    public function getOwner(): ?User
    {
        return $this->getOneRelated(User::class);
    }

    /**
     * Položky zoznamu (riadky spojovacej tabuľky), z každej sa dá získať pieseň cez getSong().
     * Súkromné piesne sa vynechajú, ak ich daný používateľ nesmie vidieť.
     * @return PlaylistSong[]
     */
    public function getItems(AppUser $user): array
    {
        return array_values(array_filter(
            $this->getAllRelated(PlaylistSong::class),
            fn(PlaylistSong $item) => $item->getSong()->isVisibleTo($user)
        ));
    }

    /**
     * Náhodne vyberie pieseň zo zoznamu. Vyradené piesne sa preskočia, prázdny žáner alebo tónina znamená ľubovoľný.
     */
    public function pickRandom(AppUser $user, string $genre, string $tonality): ?Song
    {
        $songs = [];
        foreach ($this->getItems($user) as $item) {
            $song = $item->getSong();
            if (!$item->isExcluded()
                && ($genre === '' || $song->getGenre() === $genre)
                && ($tonality === '' || $song->getTonality() === $tonality)
            ) {
                $songs[] = $song;
            }
        }
        return count($songs) > 0 ? $songs[random_int(0, count($songs) - 1)] : null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function isPublic(): bool
    {
        return $this->isPublic === 1;
    }

    public function setIsPublic(bool $isPublic): void
    {
        $this->isPublic = $isPublic ? 1 : 0;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }
}
