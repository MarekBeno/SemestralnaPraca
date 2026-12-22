<?php

namespace App\Controllers;

use App\Models\Comment;
use App\Models\Song;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Správa komentárov (pridanie, úprava, zmazanie). Komentáre nemajú vlastnú stránku,
 * zobrazujú sa a spravujú priamo na detaile piesne, ku ktorej patria (vzťah 1:N).
 */
class CommentController extends BaseController
{
    /** Pridávať, upravovať a mazať smie iba prihlásený používateľ. */
    private const PROTECTED_ACTIONS = ['save', 'delete'];

    public function authorize(Request $request, string $action): bool
    {
        // PHP nerozlišuje veľkosť písmen v názvoch metód, preto sa porovnáva malými
        return !in_array(strtolower($action), self::PROTECTED_ACTIONS, true) || $this->user->isLoggedIn();
    }

    /** Samostatný zoznam komentárov neexistuje, komentáre sú na detaile piesne. */
    public function index(Request $request): Response
    {
        return $this->redirect($this->url('song.index'));
    }

    /** Spracovanie formulára z detailu piesne: uloží nový komentár, alebo upraví existujúci. */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $id = (int)$request->post('id');
        $comment = $id > 0 ? $this->getOwnComment($id) : new Comment();
        $comment->setText(trim((string)$request->post('text')));
        if ($id === 0) {
            // pieseň sa určuje len pri novom komentári, úpravou sa komentár nedá presunúť k inej piesni
            $comment->setSongId((int)$request->post('songId'));
            // nový komentár patrí prihlásenému používateľovi (autor sa z formulára nikdy nebere)
            $comment->setUserId($this->user->getId());
            $comment->setAuthor($this->user->getName());
            $comment->setCreatedAt(date('Y-m-d H:i:s'));
        }

        // neplatný komentár (neexistujúca alebo cudzia súkromná pieseň, prázdny alebo príliš dlhý text) sa neuloží
        if ($this->isValid($comment)) {
            $comment->save();
        }
        return $this->redirectBack($comment->getSongId());
    }

    /** Zmazanie komentára (Delete), povolené len metódou POST. */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $comment = $this->getCommentOr404((int)$request->post('id'));
        if (!$comment->canBeDeletedBy($this->user)) {
            throw new HttpException(403);
        }
        $songId = $comment->getSongId();
        $comment->delete();
        return $this->redirectBack($songId);
    }

    /** Po operácii sa vrátime na detail piesne. */
    private function redirectBack(?int $songId): Response
    {
        if ($songId && Song::getOne($songId)?->isVisibleTo($this->user)) {
            return $this->redirect($this->url('song.detail', ['id' => $songId]));
        }
        return $this->redirect($this->url('song.index'));
    }

    private function getCommentOr404(int $id): Comment
    {
        $comment = Comment::getOne($id);
        if ($comment === null) {
            throw new HttpException(404);
        }
        return $comment;
    }

    /** Komentár, ktorý smie aktuálny používateľ meniť (len vlastný), inak chyba 403. */
    private function getOwnComment(int $id): Comment
    {
        $comment = $this->getCommentOr404($id);
        if (!$comment->isOwnedBy($this->user)) {
            throw new HttpException(403);
        }
        return $comment;
    }

    private function isValid(Comment $comment): bool
    {
        return Song::getOne((int)$comment->getSongId())?->isVisibleTo($this->user)
            && $comment->getText() !== ''
            && mb_strlen($comment->getText()) <= 500;
    }
}
