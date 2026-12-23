<?php

namespace App\Core;

/**
 * Ochrana proti CSRF: cudzia stránka vie odoslať formulár v mene prihláseného používateľa, nepozná však
 * náhodný token uložený v jeho session. Každý POST formulár ho preto posiela v skrytom poli.
 * Vytvorené s pomocou AI (Claude).
 */
class Csrf
{
    private const SESSION_KEY = 'app.csrf.token';
    private const FIELD = 'csrfToken';

    /** Token aktuálnej session, pri prvom použití sa vygeneruje. */
    public static function token(): string
    {
        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    /** Skryté pole do formulára (token má iba znaky 0-9 a a-f, preto ho netreba escapovať). */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . self::token() . '">';
    }

    /** Sedí token z odoslaného formulára? */
    public static function isValid(array $post): bool
    {
        $sent = $post[self::FIELD] ?? null;
        return is_string($sent) && hash_equals(self::token(), $sent);
    }
}
