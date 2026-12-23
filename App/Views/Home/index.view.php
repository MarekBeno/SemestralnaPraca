<?php

/** @var \App\Models\Song[] $songs */
/** @var \App\Models\Playlist[] $playlists */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

$withActions = false; // na úvodnej stránke sú karty bez úprav a mazania
?>
<section class="hero">
    <h1>Vitaj v MusicListe</h1>
    <p>Spravuj svoje noty a zoznamy piesní a objavuj noty, ktoré zdieľajú ďalší hudobníci.</p>
    <a class="btn btn-white" href="<?= $link->url('song.index') ?>">Prejsť na piesne</a>
</section>

<section class="playlist-section" aria-label="Najnovšie piesne">
    <h2>Najnovšie piesne</h2>
    <?php if (count($songs) === 0) : ?>
        <p class="empty">Zatiaľ tu nie sú žiadne piesne.</p>
    <?php endif ?>
    <div class="song-grid">
        <?php foreach ($songs as $song) : ?>
            <?php require __DIR__ . '/../Song/card.view.php' ?>
        <?php endforeach ?>
    </div>
</section>

<section class="playlist-section" aria-label="Najnovšie zoznamy">
    <h2>Najnovšie zoznamy</h2>
    <?php if (count($playlists) === 0) : ?>
        <p class="empty">Zatiaľ tu nie sú žiadne verejné zoznamy.</p>
    <?php endif ?>
    <div class="song-grid">
        <?php foreach ($playlists as $playlist) : ?>
            <?php require __DIR__ . '/../Playlist/card.view.php' ?>
        <?php endforeach ?>
    </div>
</section>
