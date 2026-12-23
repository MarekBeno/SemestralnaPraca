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
    use OwnedByUser;

    protected ?int $id = null;
    protected ?string $name = null;
    /** 1 = verejný zoznam (vidí ho každý), 0 = súkromný (vidí ho len vlastník). */
    protected ?int $isPublic = 0;
    /** Vlastník zoznamu (cudzí kľúč na users.id). */
    protected ?int $userId = null;

    /** Smie používateľ zoznam vidieť? Verejný každý, súkromný iba vlastník. */
    public function isVisibleTo(AppUser $user): bool
    {
        return $this->isPublic() || $this->isOwnedBy($user);
    }

    /**
     * Položky zoznamu v poradí (riadky spojovacej tabuľky), z každej sa dá získať pieseň cez getSong().
     * Súkromné piesne sa vynechajú, ak ich daný používateľ nesmie vidieť.
     * @return PlaylistSong[]
     */
    public function getItems(AppUser $user): array
    {
        return array_values(array_filter(
            $this->getSortedItems(),
            fn(PlaylistSong $item) => $item->getSong()->isVisibleTo($user)
        ));
    }

    /** @return PlaylistSong[] všetky položky zoradené podľa poradia */
    private function getSortedItems(): array
    {
        $items = $this->getAllRelated(PlaylistSong::class);
        usort($items, fn(PlaylistSong $a, PlaylistSong $b) => $a->getPosition() <=> $b->getPosition());
        return $items;
    }

    /** Poradie pre novú pieseň, teda koniec zoznamu. */
    public function getNextPosition(): int
    {
        $items = $this->getSortedItems();
        return count($items) > 0 ? end($items)->getPosition() + 1 : 1;
    }

    /** Presunie pieseň na zadané miesto (0 = začiatok) medzi piesňami, ktoré používateľ vidí, a prečísluje zoznam. */
    public function moveSong(AppUser $user, int $songId, int $index): void
    {
        $visible = $this->getItems($user);
        $isMoved = fn(PlaylistSong $item) => $item->getSongId() === $songId;
        $moved = array_values(array_filter($visible, $isMoved));
        $order = array_values(array_filter($visible, fn(PlaylistSong $item) => !$isMoved($item)));
        array_splice($order, max(0, $index), 0, $moved);

        // piesne, ktoré používateľ nevidí (cudzie súkromné), ostanú na konci
        $hidden = array_filter($this->getSortedItems(), fn(PlaylistSong $item) => !in_array($item, $visible, true));
        foreach (array_merge($order, $hidden) as $i => $item) {
            $item->setPosition($i + 1);
            $item->save();
        }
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
