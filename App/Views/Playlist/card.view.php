<?php

/** Karta zoznamu piesní, vkladá sa cez require na Domov a do prehľadu zoznamov. */

/** @var \App\Models\Playlist $playlist */
/** @var bool $withActions zobraziť vlastníkovi stav a tlačidlá Upraviť a Zmazať? */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<article class="card song-card">
    <div class="song-thumb">
        <h3><a class="card-link" href="<?= $link->url('playlist.detail', ['id' => $playlist->getId()]) ?>"><?= e($playlist->getName()) ?></a></h3>
        <p>Počet piesní: <?= count($playlist->getItems($user)) ?></p>
    </div>
    <div class="song-body">
        <?php if ($withActions && $playlist->isOwnedBy($user)) : ?>
            <p><span class="chip"><?= $playlist->isPublic() ? 'Verejný' : 'Súkromný' ?></span></p>
            <div class="card-actions">
                <a class="btn btn-sm" href="<?= $link->url('playlist.edit', ['id' => $playlist->getId()]) ?>">Upraviť</a>
                <form class="inline-form playlist-delete" method="post" action="<?= $link->url('playlist.delete') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
                    <button class="btn btn-sm" type="submit">Zmazať</button>
                </form>
            </div>
        <?php else : ?>
            <p class="meta">Vytvoril: <?= e($playlist->getAuthor()) ?></p>
        <?php endif ?>
    </div>
</article>
