<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Models\Comment;
use App\Models\User;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class AdminController
 *
 * This controller manages admin-related actions within the application.It extends the base controller functionality
 * provided by BaseController.
 *
 * @package App\Controllers
 */
class AdminController extends AppController
{
    /** Počet najnovších komentárov v prehľade. */
    private const COMMENTS_LIMIT = 10;

    /**
     * Authorizes actions in this controller.
     *
     * Admin časť je prístupná iba používateľovi s rolou admin. Neprihláseného framework presmeruje na prihlásenie,
     * prihlásený používateľ bez tejto roly dostane chybu 403.
     *
     * @param string $action The name of the action to authorize.
     * @return bool Returns true if the user is an admin; false otherwise.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    /**
     * Displays the index page of the admin panel.
     *
     * This action requires authorization. It returns an HTML response for the admin dashboard or main page.
     * Zobrazuje používateľov (dajú sa vyhľadať podľa mena, parameter q) a najnovšie komentáre.
     *
     * @return Response Returns a response object containing the rendered HTML.
     */
    public function index(Request $request): Response
    {
        $q = trim((string)$request->value('q'));
        return $this->html([
            // znaky % a _ v hľadanom mene escapujeme, aby sa brali doslovne; prázdne hľadanie nájde všetkých
            'users' => User::getAll('`username` LIKE ?', ['%' . addcslashes($q, '%_\\') . '%'], '`username` asc'),
            'q' => $q,
            // súkromné piesne administrátor nevidí, preto ani komentáre pri nich
            'comments' => Comment::getAll(
                '`songId` IN (SELECT `id` FROM `songs` WHERE `isPublic` = 1)',
                orderBy: '`id` desc',
                limit: self::COMMENTS_LIMIT
            ),
            // účet, pri ktorom sa zobrazí otázka na potvrdenie zmazania (parameter confirmDelete)
            'deleteId' => (int)$request->value('confirmDelete'),
        ]);
    }

    /** Zablokuje alebo odblokuje účet (parameter blocked), povolené len metódou POST. */
    public function block(Request $request): Response
    {
        $user = $this->getManagedUser($request);
        $user->setIsBlocked($request->post('blocked') === '1');
        $user->save();
        return $this->redirectBack($request);
    }

    /** Zmaže účet so všetkým jeho obsahom, povolené len metódou POST. */
    public function delete(Request $request): Response
    {
        $this->getManagedUser($request)->delete();
        return $this->redirectBack($request);
    }

    /** Po akcii sa vrátime na prehľad s rovnakým vyhľadávaním. */
    private function redirectBack(Request $request): Response
    {
        $q = trim((string)$request->post('q'));
        return $this->redirect($this->url('admin.index', $q !== '' ? ['q' => $q] : []));
    }

    /** Účet z odoslaného formulára. Administrátorov (ani sám seba) nemožno blokovať ani zmazať. */
    private function getManagedUser(Request $request): User
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $user = User::getOne((int)$request->post('id'));
        if ($user === null) {
            throw new HttpException(404);
        }
        if ($user->isAdmin()) {
            throw new HttpException(403);
        }
        return $user;
    }
}
