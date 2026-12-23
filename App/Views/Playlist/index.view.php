<?php

/** @var \App\Models\Playlist[] $mine */
/** @var \App\Models\Playlist[] $public */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

$withActions = true; // pre kartu zoznamu

// vlastné a verejné zoznamy sa zobrazujú rovnakými kartami
$sections = ['Verejné zoznamy' => $public];
if ($user->isLoggedIn()) {
    $sections = ['Moje zoznamy' => $mine] + $sections;
}
?>
<div class="page-title">
    <h1>Zoznamy piesní</h1>
    <?php if ($user->isLoggedIn()) : ?>
        <div class="actions">
            <a class="btn btn-primary" href="<?= $link->url('playlist.add') ?>">Nový zoznam</a>
        </div>
    <?php endif ?>
</div>

<?php foreach ($sections as $title => $playlists) : ?>
    <section class="playlist-section" aria-label="<?= $title ?>">
        <h2><?= $title ?></h2>
        <?php if (count($playlists) === 0) : ?>
            <p class="empty">Zatiaľ tu nie sú žiadne zoznamy.</p>
        <?php endif ?>
        <div class="song-grid">
            <?php foreach ($playlists as $playlist) : ?>
                <?php require __DIR__ . '/card.view.php' ?>
            <?php endforeach ?>
        </div>
    </section>
<?php endforeach ?>
<script src="<?= \App\Core\Asset::url($link, 'js/playlists.js') ?>"></script>
