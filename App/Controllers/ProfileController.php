<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Models\User;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Profil prihláseného používateľa a zmena hesla.
 */
class ProfileController extends AppController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    public function index(Request $request): Response
    {
        return $this->profileView([], $request->value('changed') === '1');
    }

    /** Zmena hesla: treba zadať aj súčasné heslo, aby ho nezmenil niekto pri nezamknutom počítači. */
    public function password(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        // mení sa vždy účet prihláseného používateľa, id sa z formulára neberie
        $account = $this->getAccount();
        $password = (string)$request->post('password');

        $errors = User::validatePassword($password, (string)$request->post('password2'));
        if (!$account->hasPassword((string)$request->post('current'))) {
            array_unshift($errors, 'Súčasné heslo nie je správne.');
        }
        if (count($errors) > 0) {
            return $this->profileView($errors, false);
        }

        $account->setPassword($password);
        $account->save();
        session_regenerate_id(true);
        return $this->redirect($this->url('profile.index', ['changed' => 1]));
    }

    private function getAccount(): User
    {
        return User::getOne($this->user->getId());
    }

    private function profileView(array $errors, bool $changed): Response
    {
        return $this->html(['account' => $this->getAccount(), 'errors' => $errors, 'changed' => $changed], 'index');
    }
}
