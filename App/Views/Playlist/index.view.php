<?php

/** @var \App\Models\Playlist[] $mine */
/** @var \App\Models\Playlist[] $public */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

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
                <article class="card song-card">
                    <div class="song-thumb">
                        <h3><a class="card-link" href="<?= $link->url('playlist.detail', ['id' => $playlist->getId()]) ?>"><?= e($playlist->getName()) ?></a></h3>
                        <p>Počet piesní: <?= count($playlist->getItems($user)) ?></p>
                    </div>
                    <div class="song-body">
                        <?php if ($playlist->isOwnedBy($user)) : ?>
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
            <?php endforeach ?>
        </div>
    </section>
<?php endforeach ?>
<script src="<?= $link->asset('js/playlists.js') ?>"></script>
