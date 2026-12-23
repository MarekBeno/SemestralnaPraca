<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Http\CsvResponse;
use App\Models\Playlist;
use App\Models\PlaylistSong;
use App\Models\Song;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Zoznamy piesní: prehľad, detail, vytvorenie, úprava, zmazanie a zaraďovanie piesní.
 * Vytvorené s pomocou AI (Claude).
 */
class PlaylistController extends AppController
{
    /** Prehľad, detail a export sú verejné (súkromný zoznam stráži getVisiblePlaylist), ostatné vyžaduje prihlásenie. */
    private const PUBLIC_ACTIONS = ['index', 'detail', 'export'];

    public function authorize(Request $request, string $action): bool
    {
        return in_array($action, self::PUBLIC_ACTIONS, true) || $this->user->isLoggedIn();
    }

    /** Prehľad: vlastné zoznamy prihláseného používateľa a verejné zoznamy ostatných. */
    public function index(Request $request): Response
    {
        $userId = $this->getUserId();
        return $this->html([
            'mine' => Playlist::getAll('`userId` = ?', [$userId], '`name` asc'),
            'public' => Playlist::getAll('`isPublic` = 1 AND `userId` <> ?', [$userId], '`name` asc'),
        ]);
    }

    /** Piesne v zozname a náhodný výber z nich (parameter pick, voliteľne genre a tonality). */
    public function detail(Request $request): Response
    {
        $playlist = $this->getVisiblePlaylist((int)$request->value('id'));
        $genre = (string)$request->value('genre');
        $tonality = (string)$request->value('tonality');
        $wasPicked = $request->value('pick') === '1';
        $picked = null;
        if ($wasPicked) {
            $picked = $playlist->pickRandom($this->user, $genre, $tonality);
        }

        // vo výbere sa ponúkajú iba žánre a tóniny, ktoré v zozname naozaj sú
        $items = $playlist->getItems($this->user);
        $genres = [];
        $tonalities = [];
        $excludedCount = 0;
        foreach ($items as $item) {
            $genres[] = $item->getSong()->getGenre();
            $tonalities[] = $item->getSong()->getTonality();
            if ($item->isExcluded()) {
                $excludedCount++;
            }
        }
        $genres = array_unique($genres);
        $tonalities = array_unique($tonalities);
        sort($genres);
        sort($tonalities);

        return $this->html([
            'playlist' => $playlist,
            'items' => $items,
            'genres' => $genres,
            'tonalities' => $tonalities,
            'excludedCount' => $excludedCount,
            'genre' => $genre,
            'tonality' => $tonality,
            'wasPicked' => $wasPicked,
            'picked' => $picked,
        ]);
    }

    /** Stiahne piesne zoznamu ako tabuľku CSV v poradí, v akom sú v zozname. */
    public function export(Request $request): Response
    {
        $playlist = $this->getVisiblePlaylist((int)$request->value('id'));
        $rows = [['Poradie', 'Názov', 'Tónina', 'Žáner', 'Autor']];
        foreach ($playlist->getItems($this->user) as $index => $item) {
            $song = $item->getSong();
            $rows[] = [$index + 1, $song->getTitle(), $song->getTonality(), $song->getGenre(), $song->getAuthor()];
        }
        return new CsvResponse($playlist->getName() . '.csv', $rows);
    }

    /** Prázdny formulár na nový zoznam. */
    public function add(Request $request): Response
    {
        return $this->formView(new Playlist(), []);
    }

    /** Formulár na úpravu vlastného zoznamu. */
    public function edit(Request $request): Response
    {
        return $this->formView($this->getOwnPlaylistOr403((int)$request->value('id')), []);
    }

    /** Spracovanie formulára: vytvorí nový zoznam, alebo upraví existujúci. */
    public function save(Request $request): Response
    {
        $this->requirePost($request);

        $id = (int)$request->post('id');
        $playlist = $id > 0 ? $this->getOwnPlaylistOr403($id) : new Playlist();
        $playlist->setName(trim((string)$request->post('name')));
        $playlist->setIsPublic($request->post('isPublic') === '1');
        if ($id === 0) {
            // vlastníkom je vždy prihlásený používateľ, z formulára sa nikdy nebere
            $playlist->setUserId($this->user->getId());
        }

        $errors = $this->validate($playlist);
        if (count($errors) > 0) {
            return $this->formView($playlist, $errors);
        }
        $playlist->save();
        return $this->redirect($this->url('playlist.detail', ['id' => $playlist->getId()]));
    }

    /** Zmazanie zoznamu. Piesne ostanú, zmaže sa iba ich zaradenie (ON DELETE CASCADE). */
    public function delete(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getPlaylistOr404((int)$request->post('id'));
        if (!$playlist->canBeDeletedBy($this->user)) {
            throw new HttpException(403);
        }
        $playlist->delete();
        return $this->redirect($this->url('playlist.index'));
    }

    /** Zaradí pieseň do vlastného zoznamu. JavaScript dostane JSON, bežný formulár presmerovanie na zoznam. */
    public function addSong(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getOwnPlaylistOr403((int)$request->post('playlistId'));
        $song = Song::getOne((int)$request->post('songId'));
        if ($song === null) {
            throw new HttpException(404);
        }
        if (!$song->isVisibleTo($this->user)) {
            throw new HttpException(403);
        }

        // opakované pridanie tej istej piesne nič nezmení
        if (PlaylistSong::find($playlist->getId(), $song->getId()) === null) {
            $item = new PlaylistSong();
            $item->setPlaylistId($playlist->getId());
            $item->setSongId($song->getId());
            $item->setAddedAt(date('Y-m-d H:i:s'));
            $item->setPosition($playlist->getNextPosition());
            $item->save();
        }
        return $this->respond($request, $playlist);
    }

    /** Odoberie pieseň z vlastného zoznamu (samotná pieseň ostane). */
    public function removeSong(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getOwnPlaylistOr403((int)$request->post('playlistId'));
        PlaylistSong::find($playlist->getId(), (int)$request->post('songId'))?->delete();
        return $this->respond($request, $playlist);
    }

    /** Zmení poradie: presunie pieseň na miesto podľa parametra index (0 = začiatok zoznamu). */
    public function move(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getOwnPlaylistOr403((int)$request->post('playlistId'));
        $songId = (int)$request->post('songId');
        if (PlaylistSong::find($playlist->getId(), $songId) === null) {
            throw new HttpException(404);
        }
        $playlist->moveSong($this->user, $songId, (int)$request->post('index'));
        return $this->redirect($this->url('playlist.detail', ['id' => $playlist->getId()]));
    }

    /** Dočasne vyradí pieseň z náhodného výberu, alebo ju doň vráti (parameter excluded). */
    public function exclude(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getOwnPlaylistOr403((int)$request->post('playlistId'));
        $item = PlaylistSong::find($playlist->getId(), (int)$request->post('songId'));
        if ($item === null) {
            throw new HttpException(404);
        }
        $item->setIsExcluded($request->post('excluded') === '1');
        $item->save();
        // zvolený žáner a tónina ostanú vybrané, aby sa dalo hneď vyberať ďalej
        return $this->redirect($this->url('playlist.detail', [
            'id' => $playlist->getId(),
            'genre' => (string)$request->post('genre'),
            'tonality' => (string)$request->post('tonality'),
        ]));
    }

    /** Vráti do náhodného výberu všetky vyradené piesne zoznamu. */
    public function restore(Request $request): Response
    {
        $this->requirePost($request);
        $playlist = $this->getOwnPlaylistOr403((int)$request->post('playlistId'));
        foreach (PlaylistSong::getAll('`playlistId` = ? AND `isExcluded` = 1', [$playlist->getId()]) as $item) {
            $item->setIsExcluded(false);
            $item->save();
        }
        return $this->redirect($this->url('playlist.detail', ['id' => $playlist->getId()]));
    }

    private function respond(Request $request, Playlist $playlist): Response
    {
        if ($request->wantsJson()) {
            return $this->json([
                'name' => $playlist->getName(),
                'count' => count($playlist->getItems($this->user)),
            ]);
        }
        return $this->redirect($this->url('playlist.detail', ['id' => $playlist->getId()]));
    }

    private function formView(Playlist $playlist, array $errors): Response
    {
        return $this->html(['playlist' => $playlist, 'errors' => $errors], 'form');
    }

    private function requirePost(Request $request): void
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
    }

    private function getPlaylistOr404(int $id): Playlist
    {
        $playlist = Playlist::getOne($id);
        if ($playlist === null) {
            throw new HttpException(404);
        }
        return $playlist;
    }

    /** Zoznam, ktorý smie aktuálny používateľ vidieť (verejný alebo vlastný), inak chyba 403. */
    private function getVisiblePlaylist(int $id): Playlist
    {
        $playlist = $this->getPlaylistOr404($id);
        if (!$playlist->isVisibleTo($this->user)) {
            throw new HttpException(403);
        }
        return $playlist;
    }

    /** Zoznam, ktorý smie aktuálny používateľ meniť (len vlastný), inak chyba 403. */
    private function getOwnPlaylistOr403(int $id): Playlist
    {
        $playlist = $this->getPlaylistOr404($id);
        if (!$playlist->isOwnedBy($this->user)) {
            throw new HttpException(403);
        }
        return $playlist;
    }

    private function validate(Playlist $playlist): array
    {
        $errors = [];
        if ($playlist->getName() === '') {
            $errors[] = 'Pole „Názov“ je povinné.';
        } elseif (mb_strlen($playlist->getName()) > 100) {
            $errors[] = 'Pole „Názov“ môže mať najviac 100 znakov.';
        }
        return $errors;
    }
}
