<?php

/** @var \App\Models\Genre[] $genres */
/** @var string[] $errors */
/** @var \Framework\Support\LinkGenerator $link */
?>
<div class="page-title">
    <h1>Žánre</h1>
    <div class="actions">
        <a class="btn" href="<?= $link->url('admin.index') ?>">Späť na administráciu</a>
    </div>
</div>

<div id="admin">
    <section class="card panel" aria-label="Správa žánrov">
        <?php if (count($errors) > 0) : ?>
            <div class="alert" role="alert">
                <?php foreach ($errors as $error) : ?>
                    <div><?= e($error) ?></div>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <form class="genre-form" method="post" action="<?= $link->url('genre.save') ?>">
            <?= \App\Core\Csrf::field() ?>
            <input name="name" type="text" maxlength="50" required placeholder="Nový žáner" aria-label="Názov nového žánru">
            <button class="btn btn-primary" type="submit">Pridať</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Názov</th><th>Piesne</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($genres as $genre) : ?>
                        <?php $count = $genre->getSongCount(); ?>
                        <tr>
                            <td>
                                <form class="genre-form" method="post" action="<?= $link->url('genre.save') ?>">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= $genre->getId() ?>">
                                    <input name="name" type="text" maxlength="50" required value="<?= e($genre->getName()) ?>" aria-label="Názov žánru <?= e($genre->getName()) ?>">
                                    <button class="btn btn-sm" type="submit">Uložiť</button>
                                </form>
                            </td>
                            <td><?= $count ?></td>
                            <td>
                                <?php if ($count === 0) : ?>
                                    <form class="actions" method="post" action="<?= $link->url('genre.delete') ?>">
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= $genre->getId() ?>">
                                        <button class="btn btn-sm" type="submit" aria-label="Zmazať <?= e($genre->getName()) ?>">Zmazať</button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<script src="<?= \App\Core\Asset::url($link, 'js/admin.js') ?>"></script>
