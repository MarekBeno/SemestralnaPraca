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
        $items = PlaylistSong::getAll('`playlistId` = ?', [$this->id], '`position` asc');
        $visible = [];
        foreach ($items as $item) {
            if ($item->getSong()->isVisibleTo($user)) {
                $visible[] = $item;
            }
        }
        return $visible;
    }

    /** Poradie pre novú pieseň, teda koniec zoznamu. */
    public function getNextPosition(): int
    {
        $last = PlaylistSong::getAll('`playlistId` = ?', [$this->id], '`position` desc', 1);
        if (count($last) === 0) {
            return 1;
        }
        return $last[0]->getPosition() + 1;
    }

    /** Presunie pieseň na zadané miesto (0 = začiatok) a ostatné piesne prečísluje. */
    public function moveSong(AppUser $user, int $songId, int $index): void
    {
        // presúvanú pieseň oddelíme od ostatných
        $moved = null;
        $others = [];
        foreach ($this->getItems($user) as $item) {
            if ($item->getSongId() === $songId) {
                $moved = $item;
            } else {
                $others[] = $item;
            }
        }
        if ($moved === null) {
            return;
        }

        // miesto mimo zoznamu upravíme na začiatok alebo koniec
        $index = max(0, min($index, count($others)));

        // ostatné piesne očíslujeme a na mieste $index necháme voľné číslo pre presúvanú
        $position = 1;
        foreach ($others as $i => $item) {
            if ($i === $index) {
                $position++;
            }
            $item->setPosition($position);
            $item->save();
            $position++;
        }
        $moved->setPosition($index + 1);
        $moved->save();
    }

    /**
     * Náhodne vyberie pieseň zo zoznamu. Vyradené piesne sa preskočia, prázdny žáner alebo tónina znamená ľubovoľný.
     */
    public function pickRandom(AppUser $user, string $genre, string $tonality): ?Song
    {
        $songs = [];
        foreach ($this->getItems($user) as $item) {
            $song = $item->getSong();
            if ($item->isExcluded()) {
                continue;
            }
            if ($genre !== '' && $song->getGenre() !== $genre) {
                continue;
            }
            if ($tonality !== '' && $song->getTonality() !== $tonality) {
                continue;
            }
            $songs[] = $song;
        }

        if (count($songs) === 0) {
            return null;
        }
        return $songs[array_rand($songs)];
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
