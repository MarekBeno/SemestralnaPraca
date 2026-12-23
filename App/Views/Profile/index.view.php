<?php

/** @var \App\Models\User $account */
/** @var string[] $errors */
/** @var bool $changed */
/** @var \Framework\Support\LinkGenerator $link */
?>
<section class="card panel form-panel" aria-label="Profil">
    <h1>Profil</h1>
    <dl class="info">
        <dt>Používateľské meno</dt><dd><?= e($account->getUsername()) ?></dd>
        <dt>Rola</dt><dd><?= $account->isAdmin() ? 'admin' : 'používateľ' ?></dd>
        <dt>Pridané piesne</dt><dd><?= count($account->getSongs()) ?></dd>
        <dt>Komentáre</dt><dd><?= count($account->getComments()) ?></dd>
    </dl>

    <h2>Zmena hesla</h2>
    <?php if (count($errors) > 0) : ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error) : ?>
                <div><?= e($error) ?></div>
            <?php endforeach ?>
        </div>
    <?php elseif ($changed) : ?>
        <div class="alert" role="status">Heslo bolo zmenené.</div>
    <?php endif ?>

    <form method="post" action="<?= $link->url('profile.password') ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="field">
            <label for="current">Súčasné heslo</label>
            <input id="current" name="current" type="password" required autocomplete="current-password">
        </div>
        <div class="field">
            <label for="password">Nové heslo (aspoň 6 znakov)</label>
            <input id="password" name="password" type="password" minlength="6" maxlength="72" required
                   autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password2">Nové heslo znova</label>
            <input id="password2" name="password2" type="password" minlength="6" maxlength="72" required
                   autocomplete="new-password">
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Zmeniť heslo</button>
        </div>
    </form>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/auth.js') ?>"></script>
