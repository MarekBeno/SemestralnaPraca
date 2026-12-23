<?php

/** @var \App\Models\Playlist $playlist */
/** @var string[] $errors */
/** @var \Framework\Support\LinkGenerator $link */

$isNew = $playlist->getId() === null;
?>
<section class="card panel form-panel" aria-label="Formulár zoznamu">
    <h1><?= $isNew ? 'Nový zoznam' : 'Úprava zoznamu' ?></h1>

    <?php if (count($errors) > 0) : ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error) : ?>
                <div><?= e($error) ?></div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <form method="post" action="<?= $link->url('playlist.save') ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
        <div class="field">
            <label for="name">Názov</label>
            <input id="name" name="name" type="text" maxlength="100" required value="<?= e($playlist->getName()) ?>">
        </div>
        <label class="check">
            <input name="isPublic" type="checkbox" value="1" <?= $playlist->isPublic() ? 'checked' : '' ?>>
            Verejný zoznam (uvidí ho každý)
        </label>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Uložiť</button>
            <a class="btn" href="<?= $isNew ? $link->url('playlist.index') : $link->url('playlist.detail', ['id' => $playlist->getId()]) ?>">Späť</a>
        </div>
    </form>
</section>
