<?php

/** @var \App\Models\Playlist $playlist */
/** @var \App\Models\PlaylistSong[] $items */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

$isOwner = $playlist->isOwnedBy($user);
?>
<div class="page-title">
    <h1><?= e($playlist->getName()) ?></h1>
    <span class="chip"><?= $playlist->isPublic() ? 'Verejný' : 'Súkromný' ?></span>
    <?php if ($isOwner) : ?>
        <div class="actions">
            <a class="btn" href="<?= $link->url('playlist.edit', ['id' => $playlist->getId()]) ?>">Upraviť zoznam</a>
            <form class="inline-form playlist-delete" method="post" action="<?= $link->url('playlist.delete') ?>">
                <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
                <button class="btn" type="submit">Zmazať zoznam</button>
            </form>
        </div>
    <?php endif ?>
</div>

<section class="card panel" id="playlist" aria-label="Piesne v zozname">
    <p class="meta">Vytvoril: <?= e($playlist->getOwner()->getUsername()) ?> &bull; Počet piesní: <span id="playlist-count"><?= count($items) ?></span></p>
    <ul class="playlist-songs">
        <?php foreach ($items as $item) : ?>
            <?php $song = $item->getSong(); ?>
            <li>
                <div>
                    <a href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>"><strong><?= e($song->getTitle()) ?></strong></a>
                    <p class="meta"><?= e($song->getTonality()) ?> &bull; <?= e($song->getGenre()) ?><?= $song->isPublic() ? '' : ' &bull; Súkromná' ?></p>
                </div>
                <?php if (count($song->getSheets()) > 0) : ?>
                    <a class="icon-btn" href="<?= $link->url('sheet.download', ['songId' => $song->getId()]) ?>" aria-label="Stiahnuť noty – <?= e($song->getTitle()) ?>">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                    </a>
                <?php endif ?>
                <?php if ($isOwner) : ?>
                    <form class="inline-form playlist-remove" method="post" action="<?= $link->url('playlist.removeSong') ?>">
                        <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                        <input type="hidden" name="songId" value="<?= $song->getId() ?>">
                        <button class="btn btn-sm" type="submit" aria-label="Odobrať <?= e($song->getTitle()) ?>">Odobrať</button>
                    </form>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
    <p class="empty" id="playlist-empty"<?= count($items) > 0 ? ' hidden' : '' ?>>
        Zoznam je prázdny.
        <?php if ($isOwner) : ?>
            Piesne doň pridáš na <a class="text-link" href="<?= $link->url('song.index') ?>">detaile piesne</a>.
        <?php endif ?>
    </p>
</section>
<script src="<?= $link->asset('js/playlists.js') ?>"></script>
