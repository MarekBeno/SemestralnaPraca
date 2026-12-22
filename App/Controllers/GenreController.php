<?php

namespace App\Controllers;

use App\Models\Genre;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Správa žánrov (CRUD), prístupná iba administrátorovi.
 * Vytvorené s pomocou AI (Claude).
 */
class GenreController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    /** Zoznam žánrov s formulármi na pridanie, premenovanie a zmazanie. */
    public function index(Request $request): Response
    {
        return $this->listView([]);
    }

    /** Pridá nový žáner, alebo premenuje existujúci (ak formulár pošle id). */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $id = (int)$request->post('id');
        $genre = $id > 0 ? $this->getGenreOr404($id) : new Genre();
        $genre->setName(trim((string)$request->post('name')));

        $errors = $this->validate($genre);
        if (count($errors) > 0) {
            return $this->listView($errors);
        }
        $genre->save();
        return $this->redirect($this->url('genre.index'));
    }

    /** Zmaže žáner, ktorý nepoužíva žiadna pieseň. */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $genre = $this->getGenreOr404((int)$request->post('id'));
        if ($genre->getSongCount() > 0) {
            return $this->listView(['Žáner „' . $genre->getName() . '“ používajú piesne, preto sa nedá zmazať.']);
        }
        $genre->delete();
        return $this->redirect($this->url('genre.index'));
    }

    private function listView(array $errors): Response
    {
        return $this->html(['genres' => Genre::getAll(orderBy: '`name` asc'), 'errors' => $errors], 'index');
    }

    private function getGenreOr404(int $id): Genre
    {
        $genre = Genre::getOne($id);
        if ($genre === null) {
            throw new HttpException(404);
        }
        return $genre;
    }

    private function validate(Genre $genre): array
    {
        $errors = [];
        if ($genre->getName() === '') {
            $errors[] = 'Názov žánru je povinný.';
        } elseif (mb_strlen($genre->getName()) > 50) {
            $errors[] = 'Názov žánru môže mať najviac 50 znakov.';
        } elseif (Genre::getCount('`name` = ? AND `id` <> ?', [$genre->getName(), $genre->getId() ?? 0]) > 0) {
            $errors[] = 'Žáner s týmto názvom už existuje.';
        }
        return $errors;
    }
}
