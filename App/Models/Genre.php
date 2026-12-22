<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Model žánru. Zodpovedá tabuľke `genres`.
 * Vzťah 1:N: jeden žáner má viac piesní, pieseň má práve jeden žáner.
 * Vytvorené s pomocou AI (Claude).
 */
class Genre extends Model
{
    protected ?int $id = null;
    protected ?string $name = null;

    /** Počet piesní, ktoré žáner používajú. Používaný žáner sa nedá zmazať. */
    public function getSongCount(): int
    {
        return count($this->getAllRelated(Song::class));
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
}
