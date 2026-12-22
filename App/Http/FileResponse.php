<?php

namespace App\Http;

use Framework\Http\Responses\Response;

/**
 * Odpoveď, ktorá pošle súbor z disku (zobrazenie v prehliadači alebo stiahnutie).
 * Vytvorené s pomocou AI (Claude).
 */
class FileResponse extends Response
{
    public function __construct(
        private string $path,
        private string $name,
        private string $type,
        private bool $download,
        private bool $temporary = false
    ) {
    }

    protected function generate(): void
    {
        header('Content-Type: ' . $this->type);
        header('Content-Length: ' . filesize($this->path));
        // názov s diakritikou sa posiela v kódovaní podľa RFC 5987
        header('Content-Disposition: ' . ($this->download ? 'attachment' : 'inline')
            . "; filename*=UTF-8''" . rawurlencode($this->name));
        // prehliadač nesmie hádať iný typ, než je uvedený
        header('X-Content-Type-Options: nosniff');
        readfile($this->path);
        if ($this->temporary) {
            unlink($this->path);
        }
    }
}
