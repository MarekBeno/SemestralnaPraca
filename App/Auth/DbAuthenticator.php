<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\AppUser;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Autentifikácia používateľov podľa údajov v databáze (tabuľka users) s hashovanými heslami.
 */
class DbAuthenticator extends SessionAuthenticator
{
    /** Hash neexistujúceho hesla: overenie prebehne aj pre neznáme meno, takže čas odpovede neprezradí, či účet existuje. */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /** Prihlásený používateľ overený v databáze (v rámci jednej požiadavky stačí raz). */
    private ?AppUser $currentUser = null;

    /** Zadal používateľ správne heslo k zablokovanému účtu? */
    private bool $blocked = false;

    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $user = User::findByUsername(trim($username));
        $hash = $user?->getPasswordHash() ?? self::DUMMY_HASH;

        if (password_verify($password, $hash) && $user !== null) {
            if ($user->isBlocked()) {
                $this->blocked = true;
                return null;
            }
            return new AppIdentity($user->getId(), $user->getUsername(), $user->getRole());
        }
        return null;
    }

    public function login(string $username, string $password): bool
    {
        $success = parent::login($username, $password);
        $this->currentUser = null;
        if ($success) {
            // nové session id po prihlásení chráni pred session fixation
            session_regenerate_id(true);
        }
        return $success;
    }

    /** Zlyhalo posledné prihlásenie preto, že je účet zablokovaný? */
    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    /**
     * Identita zo session sa pri každej požiadavke overí v databáze. Zablokovaný alebo zmazaný používateľ
     * tak príde o prístup okamžite, nie až po odhlásení.
     */
    public function getUser(): AppUser
    {
        if ($this->currentUser === null) {
            $this->currentUser = new AppUser(); // neprihlásený
            $sessionUser = parent::getUser();
            if ($sessionUser->isLoggedIn()) {
                $user = User::getOne($sessionUser->getId());
                if ($user !== null && !$user->isBlocked()) {
                    $identity = new AppIdentity($user->getId(), $user->getUsername(), $user->getRole());
                    $this->currentUser = new AppUser($identity);
                }
            }
        }
        return $this->currentUser;
    }
}
