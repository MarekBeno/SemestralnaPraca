<?php

/** @var \App\Models\Comment[] $comments */
/** @var \App\Models\Song[] $songs */
/** @var int $editId */
/** @var int $deleteId */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<div class="page-title">
    <h1>Komentáre</h1>
    <div class="actions">
        <?php if ($user->isLoggedIn()) : ?>
            <a class="btn btn-primary" href="<?= $link->url('comment.add') ?>">Pridať komentár</a>
        <?php else : ?>
            <a class="btn btn-primary" href="<?= $link->url('auth.login') ?>">Prihlás sa a komentuj</a>
        <?php endif ?>
    </div>
</div>

<section class="card panel" id="comments" aria-label="Zoznam komentárov">
    <?php if (count($comments) > 0) : ?>
        <ul class="comments">
            <?php foreach ($comments as $comment) : ?>
                <?php $song = $comment->getSong(); ?>
                <?php $editing = $comment->isOwnedBy($user) && $comment->getId() === $editId; ?>
                <?php $deleting = $comment->isOwnedBy($user) && $comment->getId() === $deleteId; ?>
                <li class="comment<?= $editing ? ' editing' : '' ?><?= $deleting ? ' deleting' : '' ?>" id="comment-<?= $comment->getId() ?>">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($comment->getAuthor(), 0, 2))) ?></span>
                    <?php if ($editing) : ?>
                        <form class="comment-edit" method="post" action="<?= $link->url('comment.save') ?>">
                            <?= \App\Core\Csrf::field() ?>
                            <input type="hidden" name="id" value="<?= $comment->getId() ?>">
                            <input type="hidden" name="from" value="index">
                            <strong><?= e($comment->getAuthor()) ?></strong>
                            <select name="songId" required aria-label="Pieseň">
                                <?php foreach ($songs as $s) : ?>
                                    <option value="<?= $s->getId() ?>" <?= $comment->getSongId() === $s->getId() ? 'selected' : '' ?>><?= e($s->getTitle()) ?></option>
                                <?php endforeach ?>
                            </select>
                            <textarea name="text" rows="1" maxlength="500" required aria-label="Upraviť komentár"><?= e($comment->getText()) ?></textarea>
                            <div class="comment-actions">
                                <button class="btn btn-sm btn-primary" type="submit">Uložiť</button>
                                <a class="btn btn-sm" href="<?= $link->url('comment.index') ?>">Zrušiť</a>
                            </div>
                        </form>
                    <?php elseif ($deleting) : ?>
                        <div>
                            <strong><?= e($comment->getAuthor()) ?></strong>
                            <p>Naozaj chceš zmazať tento komentár?</p>
                        </div>
                        <div class="comment-actions">
                            <form class="inline-form" method="post" action="<?= $link->url('comment.delete') ?>">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= $comment->getId() ?>">
                                <input type="hidden" name="from" value="index">
                                <button class="btn btn-sm btn-primary" type="submit">Áno</button>
                            </form>
                            <a class="btn btn-sm" href="<?= $link->url('comment.index') ?>">Nie</a>
                        </div>
                    <?php else : ?>
                        <div>
                            <strong><?= e($comment->getAuthor()) ?></strong>
                            <span class="meta"><?= e(date('j. n. Y', strtotime($comment->getCreatedAt()))) ?></span>
                            <p><?= e($comment->getText()) ?></p>
                            <p class="meta">K piesni:
                                <a href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>"><strong><?= e($song->getTitle()) ?></strong></a>
                            </p>
                        </div>
                        <?php if ($comment->isOwnedBy($user)) : ?>
                            <div class="comment-actions">
                                <a class="btn btn-sm" href="<?= $link->url('comment.index', ['edit' => $comment->getId()]) ?>#comment-<?= $comment->getId() ?>">Upraviť</a>
                                <a class="btn btn-sm" href="<?= $link->url('comment.index', ['confirmDelete' => $comment->getId()]) ?>">Zmazať</a>
                            </div>
                        <?php endif ?>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php else : ?>
        <p class="empty">Zatiaľ tu nie sú žiadne komentáre.</p>
    <?php endif ?>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/comments.js') ?>"></script>
