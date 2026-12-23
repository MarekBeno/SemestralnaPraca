<?php

/** @var \App\Models\Comment $comment */
/** @var \App\Models\Song[] $songs */
/** @var string[] $errors */
/** @var string $from */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<section class="card panel form-panel" aria-label="Formulár komentára">
    <h1><?= $comment->getId() ? 'Úprava komentára' : 'Nový komentár' ?></h1>

    <?php if (count($errors) > 0) : ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error) : ?>
                <div><?= e($error) ?></div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <p class="meta">Komentuješ ako <strong><?= e($user->getName()) ?></strong></p>

    <form method="post" action="<?= $link->url('comment.save') ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="id" value="<?= $comment->getId() ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <div class="field">
            <label for="songId">Pieseň</label>
            <select id="songId" name="songId" required>
                <option value="" disabled <?= $comment->getSongId() ? '' : 'selected' ?>>Vyber pieseň</option>
                <?php foreach ($songs as $song) : ?>
                    <option value="<?= $song->getId() ?>" <?= $comment->getSongId() === $song->getId() ? 'selected' : '' ?>><?= e($song->getTitle()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="field">
            <label for="text">Komentár</label>
            <textarea id="text" name="text" rows="4" maxlength="500" required><?= e($comment->getText()) ?></textarea>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Uložiť</button>
            <a class="btn" href="<?= $from === 'detail' && $comment->getSongId() ? $link->url('song.detail', ['id' => $comment->getSongId()]) : $link->url('comment.index') ?>">Späť</a>
        </div>
    </form>
</section>
