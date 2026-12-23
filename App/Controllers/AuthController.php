<?php

namespace App\Controllers;

use App\Configuration;
use App\Core\AppController;
use App\Models\User;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Prihlásenie, registrácia a odhlásenie používateľov.
 * Samotné overenie hesla robí App\Auth\DbAuthenticator, tu sa spracúvajú formuláre.
 */
class AuthController extends AppController
{
    /** Prihlásenie, registrácia a odhlásenie sú dostupné každému. */
    public function authorize(Request $request, string $action): bool
    {
        return true;
    }

    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    /** Prihlasovací formulár (GET) a jeho spracovanie (POST). */
    public function login(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('song.index'));
        }

        $username = '';
        $message = null;
        if ($request->isPost()) {
            $username = trim((string)$request->post('username'));
            if ($this->app->getAuthenticator()->login($username, (string)$request->post('password'))) {
                return $this->redirect($this->url('song.index'));
            }
            // rovnaká správa pre neexistujúce meno aj zlé heslo, aby sa nedalo zistiť, ktoré mená existujú
            $message = 'Nesprávne používateľské meno alebo heslo.';
            // o blokovaní sa dozvie len ten, kto zadal správne heslo
            if ($this->app->getAuthenticator()->isBlocked()) {
                $message = 'Tento účet je zablokovaný administrátorom.';
            }
        }
        return $this->html(['message' => $message, 'username' => $username]);
    }

    /** Registračný formulár (GET) a vytvorenie účtu (POST). */
    public function register(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('song.index'));
        }

        $username = '';
        $errors = [];
        if ($request->isPost()) {
            $username = trim((string)$request->post('username'));
            $password = (string)$request->post('password');
            $errors = $this->validateRegistration($username, $password, (string)$request->post('password2'));

            if (count($errors) === 0) {
                $user = new User();
                $user->setUsername($username);
                $user->setPassword($password); // uloží sa iba hash
                $user->setRole('user');
                $user->save();

                // po registrácii používateľa rovno prihlásime
                $this->app->getAuthenticator()->login($username, $password);
                return $this->redirect($this->url('song.index'));
            }
        }
        return $this->html(['errors' => $errors, 'username' => $username]);
    }

    /** Odhlásenie: zruší session a vráti používateľa na zoznam piesní. Povolené len metódou POST. */
    public function logout(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $this->app->getAuthenticator()->logout();
        return $this->redirect($this->url('song.index'));
    }

    private function validateRegistration(string $username, string $password, string $password2): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Používateľské meno musí mať 3 až 30 znakov (písmená bez diakritiky, čísla alebo podčiarkovník).';
        } elseif (User::findByUsername($username) !== null) {
            $errors[] = 'Toto používateľské meno je už obsadené.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Heslo musí mať aspoň 6 znakov.';
        } elseif (strlen($password) > 72) {
            // bcrypt spracuje najviac 72 bajtov, dlhšie heslo by sa potichu orezalo
            $errors[] = 'Heslo môže mať najviac 72 znakov.';
        }
        if ($password !== $password2) {
            $errors[] = 'Heslá sa nezhodujú.';
        }
        return $errors;
    }
}
