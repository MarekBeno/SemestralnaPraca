<?php

/**
 * Karta piesne, vkladá sa cez require na Domov a do zoznamu piesní (rovnakú kartu skladá aj songs.js).
 */

/** @var \App\Models\Song $song */
/** @var bool $withActions zobraziť tlačidlá Upraviť a Zmazať? */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<article class="card song-card">
    <div class="song-thumb">
        <h2><a class="card-link" href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>"><?= e($song->getTitle()) ?></a></h2>
        <p><?= e($song->getTonality()) ?> &bull; <?= e($song->getGenre()) ?></p>
    </div>
    <div class="song-body">
        <p class="meta">Pridal: <?= e($song->getAuthor()) ?><?= $song->isPublic() ? '' : ' &bull; Súkromná' ?></p>
        <div class="card-actions">
            <?php if (count($song->getSheets()) > 0) : ?>
                <a class="icon-btn" href="<?= $link->url('sheet.download', ['songId' => $song->getId()]) ?>" aria-label="Stiahnuť noty – <?= e($song->getTitle()) ?>">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                </a>
            <?php endif ?>
            <?php if ($withActions && $song->isOwnedBy($user)) : ?>
                <a class="btn btn-sm" href="<?= $link->url('song.edit', ['id' => $song->getId()]) ?>">Upraviť</a>
            <?php endif ?>
            <?php if ($withActions && $song->canBeDeletedBy($user)) : ?>
                <form class="inline-form" method="post" action="<?= $link->url('song.delete') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $song->getId() ?>">
                    <button class="btn btn-sm" type="submit">Zmazať</button>
                </form>
            <?php endif ?>
        </div>
    </div>
</article>
