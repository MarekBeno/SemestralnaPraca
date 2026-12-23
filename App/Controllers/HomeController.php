<?php

namespace App\Controllers;

use App\Core\AppController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Úvodná stránka aplikácie MusicList.
 */
class HomeController extends AppController
{
    public function authorize(Request $request, string $action): bool
    {
        return true;
    }

    public function index(Request $request): Response
    {
        return $this->html();
    }
}
