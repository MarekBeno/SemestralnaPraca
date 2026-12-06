<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Autentifikácia používateľov podľa údajov v databáze (tabuľka users) s hashovanými heslami.
 */
class DbAuthenticator extends SessionAuthenticator
{
    /** Hash neexistujúceho hesla: overenie prebehne aj pre neznáme meno, takže čas odpovede neprezradí, či účet existuje. */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $user = User::findByUsername(trim($username));
        $hash = $user?->getPasswordHash() ?? self::DUMMY_HASH;

        if (password_verify($password, $hash) && $user !== null) {
            return new AppIdentity($user->getId(), $user->getUsername(), $user->getRole());
        }
        return null;
    }

    public function login(string $username, string $password): bool
    {
        $success = parent::login($username, $password);
        if ($success) {
            // nové session id po prihlásení chráni pred session fixation
            session_regenerate_id(true);
        }
        return $success;
    }
}
