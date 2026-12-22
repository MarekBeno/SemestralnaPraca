<?php

namespace App\Models;

use App\Configuration;
use Framework\Core\Model;

/**
 * Model notového súboru (jedna strana nôt). Zodpovedá tabuľke `sheets`.
 * Cudzí kľúč `songId` odkazuje na pieseň (vzťah 1:N, jedna pieseň má viac súborov s notami).
 * Vytvorené s pomocou AI (Claude).
 */
class Sheet extends Model
{
    /** Povolené typy súborov a ich prípony. */
    public const TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg'];

    /** Najväčšia veľkosť jedného súboru v bajtoch (5 MB). */
    public const MAX_SIZE = 5 * 1024 * 1024;

    /** Najvyšší počet súborov pri jednej piesni. */
    public const MAX_FILES = 5;

    /** Súbory s touto predponou sú ukážkové dáta z repozitára, z disku sa nemažú. */
    private const SAMPLE_PREFIX = 'ukazka-';

    protected ?int $id = null;
    protected ?int $songId = null;
    /** Názov, ktorý vidí používateľ (pod ním sa súbor aj stiahne). */
    protected ?string $name = null;
    /** Náhodný názov súboru na disku. */
    protected ?string $storedName = null;
    protected ?string $type = null;

    /** Pieseň, ku ktorej noty patria. */
    public function getSong(): ?Song
    {
        return $this->getOneRelated(Song::class);
    }

    /** Priečinok s notami. Je mimo public/, takže súbory sa dajú získať iba cez SheetController. */
    public static function getDirectory(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . Configuration::UPLOAD_DIR;
    }

    /** Úplná cesta k súboru na disku. */
    public function getPath(): string
    {
        return self::getDirectory() . $this->storedName;
    }

    /** Zmaže záznam z databázy aj súbor z disku. */
    public function delete(): void
    {
        parent::delete();
        $this->deleteFile();
    }

    /** Zmaže iba súbor z disku (záznam mohla zmazať databáza cez ON DELETE CASCADE). */
    public function deleteFile(): void
    {
        if (!str_starts_with($this->storedName, self::SAMPLE_PREFIX) && is_file($this->getPath())) {
            unlink($this->getPath());
        }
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setStoredName(string $storedName): void
    {
        $this->storedName = $storedName;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }
}
