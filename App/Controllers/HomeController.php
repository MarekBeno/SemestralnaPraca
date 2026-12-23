<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Models\Playlist;
use App\Models\Song;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Úvodná stránka aplikácie MusicList.
 */
class HomeController extends AppController
{
    /** Počet najnovších piesní a zoznamov na úvodnej stránke. */
    private const LATEST_LIMIT = 3;

    public function authorize(Request $request, string $action): bool
    {
        return true;
    }

    public function index(Request $request): Response
    {
        return $this->html([
            'songs' => Song::getAll('`isPublic` = 1', orderBy: '`id` desc', limit: self::LATEST_LIMIT),
            'playlists' => Playlist::getAll('`isPublic` = 1', orderBy: '`id` desc', limit: self::LATEST_LIMIT),
        ]);
    }
}
