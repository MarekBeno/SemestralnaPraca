<?php

/** @var \App\Models\Playlist $playlist */
/** @var \App\Models\PlaylistSong[] $items */
/** @var string[] $genres žánre a tóniny piesní v zozname */
/** @var string[] $tonalities */
/** @var int $excludedCount počet vyradených piesní */
/** @var string $genre zvolený žáner a tónina */
/** @var string $tonality */
/** @var bool $wasPicked */
/** @var \App\Models\Song|null $picked */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

$isOwner = $playlist->isOwnedBy($user);
?>
<div class="page-title">
    <h1><?= e($playlist->getName()) ?></h1>
    <span class="chip"><?= $playlist->isPublic() ? 'Verejný' : 'Súkromný' ?></span>
    <?php if ($playlist->canBeDeletedBy($user)) : ?>
        <div class="actions">
            <?php if ($isOwner) : ?>
                <a class="btn" href="<?= $link->url('playlist.edit', ['id' => $playlist->getId()]) ?>">Upraviť zoznam</a>
            <?php endif ?>
            <form class="inline-form playlist-delete" method="post" action="<?= $link->url('playlist.delete') ?>">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
                <button class="btn" type="submit">Zmazať zoznam</button>
            </form>
        </div>
    <?php endif ?>
</div>

<div id="playlist">
<?php if (count($items) > 0) : ?>
<section class="card panel random" aria-label="Náhodný výber piesne">
    <h2>Náhodný výber</h2>
    <form class="random-form" method="get" action="?">
        <input type="hidden" name="c" value="playlist">
        <input type="hidden" name="a" value="detail">
        <input type="hidden" name="id" value="<?= $playlist->getId() ?>">
        <input type="hidden" name="pick" value="1">
        <select name="genre" aria-label="Typ / Žáner">
            <option value="">Ľubovoľný žáner</option>
            <?php foreach ($genres as $name) : ?>
                <option value="<?= e($name) ?>" <?= $name === $genre ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
        </select>
        <select name="tonality" aria-label="Tónina">
            <option value="">Ľubovoľná tónina</option>
            <?php foreach ($tonalities as $name) : ?>
                <option value="<?= e($name) ?>" <?= $name === $tonality ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
        </select>
        <button class="btn btn-primary" type="submit">Vybrať pieseň</button>
    </form>
    <?php if ($picked !== null) : ?>
        <div class="random-result" role="status">
            <div>
                <a href="<?= $link->url('song.detail', ['id' => $picked->getId()]) ?>"><strong><?= e($picked->getTitle()) ?></strong></a>
                <p class="meta"><?= e($picked->getTonality()) ?> &bull; <?= e($picked->getGenre()) ?></p>
            </div>
            <?php if ($isOwner) : ?>
                <form class="inline-form" method="post" action="<?= $link->url('playlist.exclude') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                    <input type="hidden" name="songId" value="<?= $picked->getId() ?>">
                    <input type="hidden" name="excluded" value="1">
                    <input type="hidden" name="genre" value="<?= e($genre) ?>">
                    <input type="hidden" name="tonality" value="<?= e($tonality) ?>">
                    <button class="btn btn-sm" type="submit">Zahraná, vyradiť</button>
                </form>
            <?php endif ?>
        </div>
    <?php elseif ($wasPicked) : ?>
        <p class="random-result" role="status">Výberu nezodpovedá žiadna nevyradená pieseň.</p>
    <?php endif ?>
</section>
<?php endif ?>

<section class="card panel" aria-label="Piesne v zozname">
    <p class="meta">Vytvoril: <?= e($playlist->getAuthor()) ?> &bull; Počet piesní: <?= count($items) ?></p>
    <?php if (count($items) > 0) : ?>
        <p class="restore-form"><a class="btn btn-sm" href="<?= $link->url('playlist.export', ['id' => $playlist->getId()]) ?>">Stiahnuť ako CSV</a></p>
    <?php endif ?>
    <?php if ($isOwner && $excludedCount > 0) : ?>
        <form class="restore-form" method="post" action="<?= $link->url('playlist.restore') ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
            <button class="btn btn-sm" type="submit">Vrátiť všetky vyradené (<?= $excludedCount ?>)</button>
        </form>
    <?php endif ?>
    <?php if ($isOwner && count($items) > 1) : ?>
        <p class="meta">Poradie zmeníš pretiahnutím piesne myšou alebo šípkami.</p>
    <?php endif ?>
    <ol class="playlist-songs">
        <?php foreach ($items as $index => $item) : ?>
            <?php $song = $item->getSong(); ?>
            <li<?= $item->isExcluded() ? ' class="excluded"' : '' ?><?= $isOwner ? ' draggable="true"' : '' ?>>
                <span class="number"><?= $index + 1 ?>.</span>
                <div>
                    <a href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>"><strong><?= e($song->getTitle()) ?></strong></a>
                    <p class="meta"><?= e($song->getTonality()) ?> &bull; <?= e($song->getGenre()) ?><?= $song->isPublic() ? '' : ' <span class="chip">Súkromná</span>' ?><?= $item->isExcluded() ? ' &bull; Vyradená z výberu' : '' ?></p>
                </div>
                <?php if (count($song->getSheets()) > 0) : ?>
                    <a class="icon-btn" href="<?= $link->url('sheet.download', ['songId' => $song->getId()]) ?>" aria-label="Stiahnuť noty – <?= e($song->getTitle()) ?>">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                    </a>
                <?php endif ?>
                <?php if ($isOwner) : ?>
                    <form class="inline-form playlist-move" method="post" action="<?= $link->url('playlist.move') ?>">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                        <input type="hidden" name="songId" value="<?= $song->getId() ?>">
                        <input type="hidden" name="index" value="<?= $index - 1 ?>">
                        <button class="icon-btn" type="submit" aria-label="Posunúť hore – <?= e($song->getTitle()) ?>" <?= $index === 0 ? 'disabled' : '' ?>>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>
                        </button>
                    </form>
                    <form class="inline-form playlist-move" method="post" action="<?= $link->url('playlist.move') ?>">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                        <input type="hidden" name="songId" value="<?= $song->getId() ?>">
                        <input type="hidden" name="index" value="<?= $index + 1 ?>">
                        <button class="icon-btn" type="submit" aria-label="Posunúť dole – <?= e($song->getTitle()) ?>" <?= $index === count($items) - 1 ? 'disabled' : '' ?>>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
                        </button>
                    </form>
                    <form class="inline-form" method="post" action="<?= $link->url('playlist.exclude') ?>">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                        <input type="hidden" name="songId" value="<?= $song->getId() ?>">
                        <input type="hidden" name="excluded" value="<?= $item->isExcluded() ? 0 : 1 ?>">
                        <button class="btn btn-sm" type="submit" aria-label="<?= $item->isExcluded() ? 'Vrátiť do výberu' : 'Vyradiť z výberu' ?> – <?= e($song->getTitle()) ?>"><?= $item->isExcluded() ? 'Vrátiť' : 'Vyradiť' ?></button>
                    </form>
                    <form class="inline-form" method="post" action="<?= $link->url('playlist.removeSong') ?>">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="playlistId" value="<?= $playlist->getId() ?>">
                        <input type="hidden" name="songId" value="<?= $song->getId() ?>">
                        <button class="btn btn-sm" type="submit" aria-label="Odobrať <?= e($song->getTitle()) ?>">Odobrať</button>
                    </form>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ol>
    <?php if (count($items) === 0) : ?>
        <p class="empty">
            Zoznam je prázdny.
            <?php if ($isOwner) : ?>
                Piesne doň pridáš na <a class="text-link" href="<?= $link->url('song.index') ?>">detaile piesne</a>.
            <?php endif ?>
        </p>
    <?php endif ?>
</section>
</div>
<script src="<?= \App\Core\Asset::url($link, 'js/playlists.js') ?>"></script>
