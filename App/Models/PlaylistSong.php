<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Zaradenie piesne do zoznamu. Zodpovedá spojovacej tabuľke `playlist_songs` (rozklad vzťahu M:N).
 * Vytvorené s pomocou AI (Claude).
 */
class PlaylistSong extends Model
{
    protected static ?string $tableName = 'playlist_songs';

    protected ?int $id = null;
    protected ?int $playlistId = null;
    protected ?int $songId = null;
    protected ?string $addedAt = null;

    public function getSong(): ?Song
    {
        return $this->getOneRelated(Song::class);
    }

    /** Nájde zaradenie konkrétnej piesne v konkrétnom zozname. */
    public static function find(int $playlistId, int $songId): ?PlaylistSong
    {
        return self::getAll('`playlistId` = ? AND `songId` = ?', [$playlistId, $songId])[0] ?? null;
    }

    public function getPlaylistId(): ?int
    {
        return $this->playlistId;
    }

    public function setPlaylistId(int $playlistId): void
    {
        $this->playlistId = $playlistId;
    }

    public function getSongId(): ?int
    {
        return $this->songId;
    }

    public function setSongId(int $songId): void
    {
        $this->songId = $songId;
    }

    public function setAddedAt(string $addedAt): void
    {
        $this->addedAt = $addedAt;
    }
}
