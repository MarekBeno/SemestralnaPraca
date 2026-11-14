<?php

namespace App\Controllers;

use App\Models\Comment;
use App\Models\Song;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Správa komentárov (CRUD). Každý komentár patrí práve jednej piesni (vzťah 1:N).
 */
class CommentController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return true;
    }

    /** Zoznam všetkých komentárov (Read); úprava komentára prebieha priamo v zozname. */
    public function index(Request $request): Response
    {
        return $this->html([
            'comments' => Comment::getAll(orderBy: '`id` desc'),
            'songs' => Song::getAll(orderBy: '`title`'),
            // komentár, ktorý sa práve upravuje priamo v zozname (parameter edit)
            'editId' => (int)$request->value('edit'),
            // komentár, pri ktorom sa zobrazí otázka na potvrdenie zmazania (parameter confirmDelete)
            'deleteId' => (int)$request->value('confirmDelete'),
        ]);
    }

    /** Formulár na pridanie komentára (Create); pieseň sa dá predvybrať parametrom songId. */
    public function add(Request $request): Response
    {
        $comment = new Comment();
        $songId = (int)$request->value('songId');
        if ($songId > 0) {
            $comment->setSongId($songId);
        }
        return $this->formView($comment, [], 'index');
    }

    /** Spracovanie formulára: uloží nový komentár, alebo upraví existujúci. */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $id = (int)$request->post('id');
        $comment = $id > 0 ? $this->getOwnComment($id) : new Comment();
        $comment->setSongId((int)$request->post('songId'));
        $comment->setText(trim((string)$request->post('text')));
        if ($id === 0) {
            // nový komentár patrí aktuálnemu používateľovi
            $comment->setAuthor(Comment::CURRENT_USER);
            $comment->setCreatedAt(date('Y-m-d H:i:s'));
        }

        $errors = $this->validate($comment);
        if (count($errors) > 0) {
            return $this->formView($comment, $errors, $this->getFrom($request));
        }

        $comment->save();
        return $this->redirectBack($request, $comment->getSongId());
    }

    /** Zmazanie komentára (Delete), povolené len metódou POST. */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }
        $comment = $this->getOwnComment((int)$request->post('id'));
        $songId = $comment->getSongId();
        $comment->delete();
        return $this->redirectBack($request, $songId);
    }

    /** Zobrazí formulár spolu so zoznamom piesní na výber. */
    private function formView(Comment $comment, array $errors, string $from): Response
    {
        return $this->html([
            'comment' => $comment,
            'errors' => $errors,
            'from' => $from,
            'songs' => Song::getAll(orderBy: '`title`'),
        ], 'form');
    }

    /** Po operácii sa vrátime na detail piesne (ak sme prišli odtiaľ), inak na zoznam komentárov. */
    private function redirectBack(Request $request, ?int $songId): Response
    {
        if ($this->getFrom($request) === 'detail' && $songId) {
            return $this->redirect($this->url('song.detail', ['id' => $songId]));
        }
        return $this->redirect($this->url('comment.index'));
    }

    private function getFrom(Request $request): string
    {
        return $request->value('from') === 'detail' ? 'detail' : 'index';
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
        if (!$comment->isOwn()) {
            throw new HttpException(403);
        }
        return $comment;
    }

    private function validate(Comment $comment): array
    {
        $errors = [];
        if (Song::getOne($comment->getSongId()) === null) {
            $errors[] = 'Vyber pieseň zo zoznamu.';
        }
        if ($comment->getText() === '') {
            $errors[] = 'Pole „Komentár“ je povinné.';
        } elseif (mb_strlen($comment->getText()) > 500) {
            $errors[] = 'Pole „Komentár“ môže mať najviac 500 znakov.';
        }
        return $errors;
    }
}
