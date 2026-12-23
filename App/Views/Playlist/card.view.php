<?php

/** Karta zoznamu piesní, vkladá sa cez require na Domov a do prehľadu zoznamov. */

/** @var \App\Models\Playlist $playlist */
/** @var bool $withActions zobraziť vlastníkovi tlačidlá Upraviť a Zmazať? */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<article class="card song-card">
    <div class="song-thumb">
        <h3><a class="card-link" href="<?= $link->url('playlist.detail', ['id' => $playlist->getId()]) ?>"><?= e($playlist->getName()) ?></a></h3>
        <p>Počet piesní: <?= count($playlist->getItems($user)) ?></p>
        <?php // viditeľnosť zaujíma iba vlastníka, cudzie zoznamy v prehľade sú vždy verejné ?>
        <?php if ($playlist->isOwnedBy($user)) : ?>
            <span class="chip"><?= $playlist->isPublic() ? 'Verejný' : 'Súkromný' ?></span>
        <?php endif ?>
    </div>
    <div class="song-body">
        <p class="meta">Vytvoril: <?= e($playlist->getAuthor()) ?></p>
        <?php if ($withActions && $playlist->isOwnedBy($user)) : ?>
            <div class="card-actions">
                <a class="icon-btn" href="<?= $link->url('playlist.edit', ['id' => $playlist->getId()]) ?>" title="Upraviť" aria-label="Upraviť – <?= e($playlist->getName()) ?>">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg>
                </a>
                <form class="inline-form playlist-delete" method="post" action="<?= $link->url('playlist.delete') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
                    <button class="icon-btn" type="submit" title="Zmazať" aria-label="Zmazať – <?= e($playlist->getName()) ?>">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                    </button>
                </form>
            </div>
        <?php endif ?>
    </div>
</article>
