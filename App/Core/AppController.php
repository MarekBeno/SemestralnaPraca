<?php

namespace App\Core;

use Framework\Core\App;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;

/**
 * Spoločný predok kontrolérov aplikácie. Pred každou akciou skontroluje CSRF token, takže sa na kontrolu
 * nedá v žiadnom kontroléri zabudnúť.
 * Vytvorené s pomocou AI (Claude).
 */
abstract class AppController extends BaseController
{
    /** Framework volá túto metódu ako prvú, ešte pred autorizáciou a samotnou akciou. */
    public function setApp(App $app): void
    {
        parent::setApp($app);
        Menu::setCurrent($app->getRouter()->getControllerName(), $app->getRouter()->getAction());

        $request = $app->getRequest();
        if (!$request->isPost()) {
            return;
        }
        // pri prekročení limitu post_max_size PHP zahodí celý formulár aj s tokenom
        if (count($request->post()) === 0 && (int)$request->server('CONTENT_LENGTH') > 0) {
            throw new HttpException(413, 'Odoslané súbory sú spolu príliš veľké.');
        }
        if (!Csrf::isValid($request->post())) {
            throw new HttpException(403, 'Platnosť formulára vypršala. Vráť sa späť, obnov stránku a skús to znova.');
        }
    }

    /** Akcie, ktoré menia dáta, sú povolené iba metódou POST, inak chyba 405. */
    protected function requirePost(Request $request): void
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
    }

    /** Id prihláseného používateľa. Návštevník má 0, ktorá žiadnemu používateľovi nepatrí. */
    protected function getUserId(): int
    {
        if ($this->user->isLoggedIn()) {
            return $this->user->getId();
        }
        return 0;
    }
}
