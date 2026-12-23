<?php

namespace App\Controllers;

use App\Core\AppController;
use App\Http\SheetUpload;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\PlaylistSong;
use App\Models\Song;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Správa piesní (CRUD): zoznam, detail, pridanie, úprava a zmazanie.
 */
class SongController extends AppController
{
    /** Akcie, ktoré smú vykonať iba prihlásení používatelia. Ostatné (zoznam, filter, detail) sú verejné. */
    private const PROTECTED_ACTIONS = ['mine', 'add', 'edit', 'save', 'delete'];

    /** Neprihlásený používateľ sa pri chránenej akcii presmeruje na prihlásenie (rieši framework). */
    public function authorize(Request $request, string $action): bool
    {
        // PHP nerozlišuje veľkosť písmen v názvoch metód, preto sa porovnáva malými
        return !in_array(strtolower($action), self::PROTECTED_ACTIONS, true) || $this->user->isLoggedIn();
    }

    /** Počet piesní načítaných naraz (prvá strana aj každé „Načítaj ďalšie“). */
    private const PAGE_SIZE = 6;

    /** Povolené spôsoby triedenia: kľúč z formulára => časť ORDER BY (nikdy sa nevkladá priamo vstup). */
    private const SORTS = [
        'newest' => '`id` desc',
        'oldest' => '`id` asc',
        'title' => '`title` asc',
        'title_desc' => '`title` desc',
        'tonality' => '`tonality` asc, `title` asc',
    ];

    /** Zoznam piesní (Read): prvá strana sa vykreslí na serveri, ďalšie dopĺňa JavaScript cez akciu filter. */
    public function index(Request $request): Response
    {
        return $this->libraryView(false);
    }

    /** Moje piesne: rovnaká stránka ako zoznam piesní, ale iba s piesňami prihláseného používateľa. */
    public function mine(Request $request): Response
    {
        return $this->libraryView(true);
    }

    private function libraryView(bool $mine): Response
    {
        $where = $this->visibleWhere($mine);
        $params = [$this->getUserId()];
        return $this->html([
            'songs' => Song::getAll($where, $params, self::SORTS['newest'], self::PAGE_SIZE),
            'total' => Song::getCount($where, $params),
            'mine' => $mine,
            'pageSize' => self::PAGE_SIZE,
            'tonalities' => Song::TONALITIES,
            'genres' => Genre::getAll(orderBy: '`name` asc'),
        ], 'index');
    }

    /**
     * Podmienka WHERE pre piesne, ktoré smie používateľ vidieť: iba vlastné, alebo verejné a vlastné.
     * Otáznik sa nahradí jeho id.
     */
    private function visibleWhere(bool $mine): string
    {
        if ($mine) {
            return '`userId` = ?';
        }
        return '(`isPublic` = 1 OR `userId` = ?)';
    }

    /**
     * AJAX: vráti JSON s piesňami podľa filtra (q, tonality, genre, mine), triedenia (sort) a stránkovania (offset).
     * Všetky hodnoty idú do dotazu ako parametre (prepared statement), triedenie len z whitelistu.
     */
    public function filter(Request $request): Response
    {
        // podmienky sa postupne pridávajú do poľa $where a ich hodnoty do $params
        $where = [$this->visibleWhere($request->value('mine') === '1')];
        $params = [$this->getUserId()];

        $q = trim((string)$request->value('q'));
        if ($q !== '') {
            // znaky % a _ v hľadanom texte escapujeme, aby sa brali doslovne
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(`title` LIKE ? OR `userId` IN (SELECT `id` FROM `users` WHERE `username` LIKE ?))';
            $params[] = $like;
            $params[] = $like;
        }
        $tonality = trim((string)$request->value('tonality'));
        if ($tonality !== '') {
            $where[] = '`tonality` = ?';
            $params[] = $tonality;
        }
        $genreId = (int)$request->value('genre');
        if ($genreId > 0) {
            $where[] = '`genreId` = ?';
            $params[] = $genreId;
        }
        $whereSql = implode(' AND ', $where);

        $sort = self::SORTS[(string)$request->value('sort')] ?? self::SORTS['newest'];
        $offset = max(0, (int)$request->value('offset'));

        $items = [];
        foreach (Song::getAll($whereSql, $params, $sort, self::PAGE_SIZE, $offset) as $song) {
            // odkaz na stiahnutie nôt, null znamená, že pieseň žiadne nemá
            $sheetsUrl = null;
            if (count($song->getSheets()) > 0) {
                $sheetsUrl = $this->url('sheet.download', ['songId' => $song->getId()]);
            }
            $items[] = [
                'id' => $song->getId(),
                'title' => $song->getTitle(),
                'tonality' => $song->getTonality(),
                'genre' => $song->getGenre(),
                'author' => $song->getAuthor(),
                'isPublic' => $song->isPublic(),
                // JavaScript podľa tohto príznaku zobrazí tlačidlá Upraviť a Zmazať (server aj tak kontroluje vlastníctvo)
                'canEdit' => $song->isOwnedBy($this->user),
                'canDelete' => $song->canBeDeletedBy($this->user),
                'detailUrl' => $this->url('song.detail', ['id' => $song->getId()]),
                'editUrl' => $this->url('song.edit', ['id' => $song->getId()]),
                'sheetsUrl' => $sheetsUrl,
            ];
        }
        return $this->json(['items' => $items, 'total' => Song::getCount($whereSql, $params)]);
    }

    /** Detail jednej piesne (Read). */
    public function detail(Request $request): Response
    {
        $song = $this->getSongOr404((int)$request->value('id'));
        if (!$song->isVisibleTo($this->user)) {
            throw new HttpException(403);
        }
        // komentáre tejto piesne (vzťah 1:N cez cudzí kľúč songId)
        $comments = Comment::getAll('`songId` = ?', [$song->getId()], '`id` desc');
        $sheets = $song->getSheets();

        // vlastné zoznamy do výberu „Pridať do zoznamu“ (návštevník má id 0, takže nemá žiadne)
        $playlists = Playlist::getAll('`userId` = ?', [$this->getUserId()], '`name` asc');
        // id zoznamov, v ktorých už pieseň je
        $usedPlaylistIds = [];
        foreach (PlaylistSong::getAll('`songId` = ?', [$song->getId()]) as $item) {
            $usedPlaylistIds[] = $item->getPlaylistId();
        }

        return $this->html([
            'song' => $song,
            'comments' => $comments,
            'playlists' => $playlists,
            'usedPlaylistIds' => $usedPlaylistIds,
            'sheets' => $sheets,
            // zobrazená strana nôt (parameter page), vždy v rozsahu 1 až počet strán
            'page' => max(1, min(count($sheets), (int)$request->value('page'))),
            // komentár, ktorý sa práve upravuje priamo v zozname (parameter edit)
            'editId' => (int)$request->value('edit'),
            // komentár, pri ktorom sa zobrazí otázka na potvrdenie zmazania (parameter confirmDelete)
            'deleteId' => (int)$request->value('confirmDelete'),
        ]);
    }

    /** Prázdny formulár na pridanie piesne (Create). */
    public function add(Request $request): Response
    {
        return $this->formView(new Song(), [], 'index');
    }

    /** Formulár na úpravu existujúcej piesne (Update). */
    public function edit(Request $request): Response
    {
        return $this->formView($this->getOwnSongOr403((int)$request->value('id')), [], $this->getFrom($request));
    }

    /** Spracovanie formulára: uloží novú pieseň, alebo upraví existujúcu. */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        // id > 0 znamená úpravu existujúcej piesne, inak vytvárame novú
        $id = (int)$request->post('id');
        $song = $id > 0 ? $this->getOwnSongOr403($id) : new Song();
        $song->setTitle(trim((string)$request->post('title')));
        $song->setTonality(trim((string)$request->post('tonality')));
        $song->setGenreId((int)$request->post('genre'));
        $song->setIsPublic($request->post('isPublic') === '1');
        if ($id === 0) {
            // nová pieseň patrí prihlásenému používateľovi (vlastník sa z formulára nikdy nebere)
            $song->setUserId($this->user->getId());
        }

        $upload = new SheetUpload('sheets');
        $existing = $id > 0 ? count($song->getSheets()) : 0;
        $errors = array_merge($this->validate($song), $upload->validate($existing));
        if (count($errors) > 0) {
            return $this->formView($song, $errors, $this->getFrom($request));
        }

        $song->save();
        $upload->store((int)$song->getId());
        // po úprave sa vrátime tam, odkiaľ používateľ prišiel (detail alebo zoznam)
        if ($id > 0 && $this->getFrom($request) === 'detail') {
            return $this->redirect($this->url('song.detail', ['id' => $song->getId()]));
        }
        return $this->redirect($this->url('song.index'));
    }

    /** Zmazanie piesne (Delete), povolené len metódou POST. */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $song = $this->getSongOr404((int)$request->post('id'));
        if (!$song->canBeDeletedBy($this->user)) {
            throw new HttpException(403);
        }
        $song->delete();
        return $this->redirect($this->url('song.index'));
    }

    /** Zobrazí formulár spolu so zoznamami tónin a žánrov pre výber. */
    private function formView(Song $song, array $errors, string $from): Response
    {
        return $this->html([
            'song' => $song,
            'sheets' => $song->getId() ? $song->getSheets() : [],
            'errors' => $errors,
            'from' => $from,
            'tonalities' => Song::TONALITIES,
            'genres' => Genre::getAll(orderBy: '`name` asc'),
        ], 'form');
    }

    /** Odkiaľ používateľ prišiel na formulár: 'detail' alebo 'index' (zoznam). */
    private function getFrom(Request $request): string
    {
        return $request->value('from') === 'detail' ? 'detail' : 'index';
    }

    /** Pieseň, ktorú smie aktuálny používateľ meniť (len vlastná), inak chyba 403. */
    private function getOwnSongOr403(int $id): Song
    {
        $song = $this->getSongOr404($id);
        if (!$song->isOwnedBy($this->user)) {
            throw new HttpException(403);
        }
        return $song;
    }

    private function getSongOr404(int $id): Song
    {
        $song = Song::getOne($id);
        if ($song === null) {
            throw new HttpException(404);
        }
        return $song;
    }

    private function validate(Song $song): array
    {
        $errors = [];
        if ($song->getTitle() === '') {
            $errors[] = 'Pole „Názov“ je povinné.';
        } elseif (mb_strlen($song->getTitle()) > 100) {
            $errors[] = 'Pole „Názov“ môže mať najviac 100 znakov.';
        }
        // tónina musí byť z povolených hodnôt a žáner musí existovať v databáze (formulár ich ponúka vo výbere)
        $tonalityExists = false;
        foreach (Song::TONALITIES as $group) {
            if (in_array($song->getTonality(), $group, true)) {
                $tonalityExists = true;
            }
        }
        if (!$tonalityExists) {
            $errors[] = 'Vyber tóninu zo zoznamu.';
        }
        if (Genre::getOne($song->getGenreId()) === null) {
            $errors[] = 'Vyber žáner zo zoznamu.';
        }
        return $errors;
    }
}
