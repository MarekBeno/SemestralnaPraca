<?php

/** @var \App\Models\Song $song */
/** @var \App\Models\Sheet[] $sheets */
/** @var string[] $errors */
/** @var array<string, string[]> $tonalities */
/** @var \App\Models\Genre[] $genres */
/** @var string $from */
/** @var \Framework\Support\LinkGenerator $link */
?>
<section class="card panel form-panel" aria-label="Formulár piesne">
    <h1><?= $song->getId() ? 'Úprava piesne' : 'Nová pieseň' ?></h1>

    <?php if (count($errors) > 0) : ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error) : ?>
                <div><?= e($error) ?></div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <form method="post" action="<?= $link->url('song.save') ?>" enctype="multipart/form-data" id="song-form">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="id" value="<?= $song->getId() ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <div class="field">
            <label for="title">Názov</label>
            <input id="title" name="title" type="text" maxlength="100" required value="<?= e($song->getTitle()) ?>">
        </div>
        <div class="field">
            <label for="tonality">Tónina</label>
            <select id="tonality" name="tonality" required>
                <option value="" disabled <?= $song->getTonality() ? '' : 'selected' ?>>Vyber tóninu</option>
                <?php foreach ($tonalities as $group => $items) : ?>
                    <optgroup label="<?= e($group) ?>">
                        <?php foreach ($items as $item) : ?>
                            <option value="<?= e($item) ?>" <?= $song->getTonality() === $item ? 'selected' : '' ?>><?= e($item) ?></option>
                        <?php endforeach ?>
                    </optgroup>
                <?php endforeach ?>
            </select>
        </div>
        <div class="field">
            <label for="genre">Typ / Žáner</label>
            <select id="genre" name="genre" required>
                <option value="" disabled <?= $song->getGenreId() ? '' : 'selected' ?>>Vyber žáner</option>
                <?php foreach ($genres as $genre) : ?>
                    <option value="<?= $genre->getId() ?>" <?= $song->getGenreId() === $genre->getId() ? 'selected' : '' ?>><?= e($genre->getName()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="field" id="sheet-field"
             data-max-size="<?= \App\Models\Sheet::MAX_SIZE ?>"
             data-max-files="<?= \App\Models\Sheet::MAX_FILES ?>">
            <label for="sheet-input">Noty</label>
            <?php if (count($sheets) > 0) : ?>
                <ul class="sheet-list" id="sheet-saved">
                    <?php foreach ($sheets as $sheet) : ?>
                        <li>
                            <img src="<?= e($link->url('sheet.show', ['id' => $sheet->getId()])) ?>" alt="">
                            <span><?= e($sheet->getName()) ?></span>
                            <button class="btn btn-sm" type="submit" form="delete-sheet-<?= $sheet->getId() ?>" aria-label="Zmazať <?= e($sheet->getName()) ?>">Zmazať</button>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
            <input id="sheet-input" name="sheets[]" type="file" multiple accept="<?= implode(',', array_keys(\App\Models\Sheet::TYPES)) ?>">
            <p class="meta">PNG alebo JPG, najviac <?= \App\Models\Sheet::MAX_FILES ?> súborov po <?= \App\Models\Sheet::MAX_SIZE / 1024 / 1024 ?> MB.</p>
        </div>
        <label class="check">
            <input name="isPublic" type="checkbox" value="1" <?= $song->isPublic() ? 'checked' : '' ?>>
            Verejná pieseň (uvidí ju každý)
        </label>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Uložiť</button>
            <a class="btn" href="<?= $from === 'detail' && $song->getId() ? $link->url('song.detail', ['id' => $song->getId()]) : $link->url('song.index') ?>">Späť</a>
        </div>
    </form>

    <?php // formuláre sa nesmú vnárať, preto sú mazacie mimo hlavného a tlačidlá na ne odkazujú atribútom form ?>
    <?php foreach ($sheets as $sheet) : ?>
        <form class="sheet-delete" id="delete-sheet-<?= $sheet->getId() ?>" method="post" action="<?= $link->url('sheet.delete') ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $sheet->getId() ?>">
            <input type="hidden" name="from" value="<?= e($from) ?>">
        </form>
    <?php endforeach ?>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/sheets.js') ?>"></script>
