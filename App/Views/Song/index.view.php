<?php

/** @var \App\Models\Song[] $songs */
/** @var int $total */
/** @var bool $mine */
/** @var int $pageSize */
/** @var array $tonalities */
/** @var \App\Models\Genre[] $genres */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

$withActions = true; // pre kartu piesne
?>
<section class="hero">
    <h1><?= $mine ? 'Moje piesne' : 'Objavuj hudobnú knižnicu' ?></h1>
    <p><?= $mine ? 'Tvoje verejné aj súkromné piesne na jednom mieste' : 'Prehliadaj piesne, vytváraj zoznamy a zdieľaj noty s ostatnými hudobníkmi' ?></p>
    <?php if ($user->isLoggedIn()) : ?>
        <a class="btn btn-white" href="<?= $link->url('song.add') ?>">Pridať novú pieseň</a>
    <?php else : ?>
        <a class="btn btn-white" href="<?= $link->url('auth.login') ?>">Prihlás sa a pridaj pieseň</a>
    <?php endif ?>
</section>

<div id="song-library"
     data-filter-url="<?= e($link->url('song.filter', $mine ? ['mine' => 1] : [])) ?>"
     data-delete-url="<?= e($link->url('song.delete')) ?>"
     data-csrf="<?= \App\Core\Csrf::token() ?>"
     data-page-size="<?= $pageSize ?>"
     data-total="<?= $total ?>">

    <section class="card filters" aria-label="Filtrovanie piesní">
        <strong>Filtrovanie</strong>
        <select name="tonality" aria-label="Tónina">
            <option value="">Tónina</option>
            <?php foreach ($tonalities as $group => $names) : ?>
                <optgroup label="<?= e($group) ?>">
                    <?php foreach ($names as $name) : ?>
                        <option value="<?= e($name) ?>"><?= e($name) ?></option>
                    <?php endforeach ?>
                </optgroup>
            <?php endforeach ?>
        </select>
        <select name="genre" aria-label="Typ / Žáner">
            <option value="">Typ / Žáner</option>
            <?php foreach ($genres as $genre) : ?>
                <option value="<?= $genre->getId() ?>"><?= e($genre->getName()) ?></option>
            <?php endforeach ?>
        </select>
        <select name="sort" aria-label="Triedenie">
            <option value="newest">Najnovšie</option>
            <option value="oldest">Najstaršie</option>
            <option value="title">Názov A–Z</option>
            <option value="title_desc">Názov Z–A</option>
            <option value="tonality">Tónina</option>
        </select>
        <input class="search" name="q" type="search" placeholder="Vyhľadaj pieseň, autora..." aria-label="Vyhľadávanie">
    </section>

    <p class="meta" id="song-status" aria-live="polite">Zobrazené <?= count($songs) ?> z <?= $total ?></p>

    <section class="song-grid" id="song-grid" aria-label="Zoznam piesní">
        <?php foreach ($songs as $song) : ?>
            <?php require __DIR__ . '/card.view.php' ?>
        <?php endforeach ?>
    </section>

    <p class="empty" id="song-empty"<?= $total > 0 ? ' hidden' : '' ?>>Žiadne piesne nezodpovedajú zadaným filtrom.</p>
    <div class="more" id="song-more"<?= $total > count($songs) ? '' : ' hidden' ?>>
        <button class="btn" type="button">Načítaj ďalšie</button>
    </div>
</div>
<script src="<?= \App\Core\Asset::url($link, 'js/songs.js') ?>"></script>
