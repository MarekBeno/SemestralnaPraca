<?php

namespace App\Core;

/**
 * Zvýraznenie aktuálnej položky v hlavnom menu. Framework neposiela do layoutu dáta z kontroléra, preto
 * AppController uloží položku sem a layout sa na ňu iba opýta.
 */
class Menu
{
    /** Položka menu, do ktorej patrí práve zobrazená stránka. */
    private static string $current = '';

    /** Určí položku menu podľa kontroléra a akcie. */
    public static function setCurrent(string $controller, string $action): void
    {
        $item = strtolower($controller);
        // Moje piesne majú v menu vlastnú položku, hoci ich zobrazuje kontrolér song
        if ($item === 'song' && strtolower($action) === 'mine') {
            $item = 'mine';
        }
        // správa žánrov patrí v menu pod Admin
        if ($item === 'genre') {
            $item = 'admin';
        }
        self::$current = $item;
    }

    /** Atribút pre odkaz v menu: vyplnený pri aktuálnej položke, inak prázdny. */
    public static function active(string $item): string
    {
        if ($item === self::$current) {
            return ' aria-current="page"';
        }
        return '';
    }
}
