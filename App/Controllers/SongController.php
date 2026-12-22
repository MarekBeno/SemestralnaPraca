<?php

namespace App\Controllers;

use App\Http\SheetUpload;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\PlaylistSong;
use App\Models\Song;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Správa piesní (CRUD): zoznam, detail, pridanie, úprava a zmazanie.
 */
class SongController extends BaseController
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
        [$where, $params] = $this->visibleSongs($mine);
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
     * Podmienka WHERE, ktorá vyberie len piesne, ktoré smie používateľ vidieť: verejné a vlastné, alebo iba vlastné.
     * @return array{string, array} časť dotazu a jej parametre
     */
    private function visibleSongs(bool $mine): array
    {
        // návštevník má id 0, ktoré žiadnemu používateľovi nepatrí
        $userId = $this->user->isLoggedIn() ? $this->user->getId() : 0;
        return [$mine ? '`userId` = ?' : '(`isPublic` = 1 OR `userId` = ?)', [$userId]];
    }

    /**
     * AJAX: vráti JSON s piesňami podľa filtra (q, tonality, genre, mine), triedenia (sort) a stránkovania (offset).
     * Všetky hodnoty idú do dotazu ako parametre (prepared statement), triedenie len z whitelistu.
     */
    public function filter(Request $request): Response
    {
        [$visible, $params] = $this->visibleSongs($request->value('mine') === '1');
        $where = [$visible];

        $q = trim((string)$request->value('q'));
        if ($q !== '') {
            // znaky % a _ v hľadanom texte escapujeme, aby sa brali doslovne
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(`title` LIKE ? OR `author` LIKE ?)';
            array_push($params, $like, $like);
        }
        // pole formulára => stĺpec tabuľky
        foreach (['tonality' => 'tonality', 'genre' => 'genreId'] as $field => $column) {
            $value = trim((string)$request->value($field));
            if ($value !== '') {
                $where[] = "`$column` = ?";
                $params[] = $value;
            }
        }
        $whereSql = implode(' AND ', $where);

        $sort = self::SORTS[(string)$request->value('sort')] ?? self::SORTS['newest'];
        $offset = max(0, (int)$request->value('offset'));

        $items = [];
        foreach (Song::getAll($whereSql, $params, $sort, self::PAGE_SIZE, $offset) as $song) {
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
                // odkaz na stiahnutie nôt, null znamená, že pieseň žiadne nemá
                'sheetsUrl' => count($song->getSheets()) > 0
                    ? $this->url('sheet.download', ['songId' => $song->getId()]) : null,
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
        // komentár, ktorý sa práve upravuje priamo v zozname (parameter edit)
        return $this->html([
            'song' => $song,
            'comments' => $comments,
            // vlastné zoznamy do výberu „Pridať do zoznamu“ a id zoznamov, v ktorých už pieseň je
            'playlists' => $this->user->isLoggedIn()
                ? Playlist::getAll('`userId` = ?', [$this->user->getId()], '`name` asc') : [],
            'usedPlaylistIds' => array_map(
                fn(PlaylistSong $item) => $item->getPlaylistId(),
                PlaylistSong::getAll('`songId` = ?', [$song->getId()])
            ),
            'sheets' => $sheets,
            // zobrazená strana nôt (parameter page), vždy v rozsahu 1 až počet strán
            'page' => max(1, min(count($sheets), (int)$request->value('page'))),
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
        // pri prekročení limitu post_max_size PHP zahodí celý formulár, preto by chýbali všetky polia
        if (count($request->post()) === 0) {
            throw new HttpException(413, 'Odoslané súbory sú spolu príliš veľké.');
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
            $song->setAuthor($this->user->getName());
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
        if (!in_array($song->getTonality(), array_merge(...array_values(Song::TONALITIES)), true)) {
            $errors[] = 'Vyber tóninu zo zoznamu.';
        }
        if (Genre::getOne($song->getGenreId()) === null) {
            $errors[] = 'Vyber žáner zo zoznamu.';
        }
        return $errors;
    }
}
