<?php

namespace App\Models;

use Framework\Auth\AppUser;

/**
 * Spoločné pravidlá pre obsah, ktorý patrí používateľovi (piesne, komentáre, zoznamy).
 * Trieda, ktorá trait používa, musí mať vlastnosť $userId.
 * Vytvorené s pomocou AI (Claude).
 */
trait OwnedByUser
{
    /** Meno autora. Neukladá sa pri obsahu, ORM ho načíta z tabuľky users podľa cudzieho kľúča userId. */
    public function getAuthor(): ?string
    {
        return $this->getOneRelated(User::class)?->getUsername();
    }

    /** Patrí obsah danému používateľovi? Len vlastný obsah možno upraviť. Neprihlásený nie je vlastníkom ničoho. */
    public function isOwnedBy(AppUser $user): bool
    {
        return $user->isLoggedIn() && $this->userId === $user->getId();
    }

    /** Smie používateľ obsah zmazať? Vlastník svoj, administrátor akýkoľvek (nevhodný obsah). */
    public function canBeDeletedBy(AppUser $user): bool
    {
        return $this->isOwnedBy($user) || ($user->isLoggedIn() && $user->isAdmin());
    }
}
