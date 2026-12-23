<?php

namespace App\Core;

use Framework\Support\LinkGenerator;

/**
 * Odkaz na CSS alebo JS súbor doplnený o čas jeho poslednej zmeny (style.css?v=...). Po úprave súboru sa adresa
 * zmení, takže prehliadač nepoužije starú verziu zo svojej pamäte a netreba stláčať Ctrl+F5.
 */
class Asset
{
    public static function url(LinkGenerator $link, string $path): string
    {
        $file = dirname(__DIR__, 2) . '/public/' . $path;
        $url = $link->asset($path);
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }
        return $url;
    }
}
