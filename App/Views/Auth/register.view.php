<?php

/** @var string[] $errors */
/** @var string $username */
/** @var \Framework\Support\LinkGenerator $link */
?>
<section class="card panel form-panel" aria-label="Registrácia">
    <h1>Registrácia</h1>

    <?php require __DIR__ . '/../errors.view.php' ?>

    <form method="post" action="<?= $link->url('auth.register') ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="field">
            <label for="username">Používateľské meno (3 až 15 znakov)</label>
            <input id="username" name="username" type="text" minlength="3" maxlength="15" required autofocus
                   pattern="[A-Za-z0-9_]+" autocomplete="username" value="<?= e($username) ?>">
        </div>
        <div class="field">
            <label for="password">Heslo (aspoň 6 znakov)</label>
            <input id="password" name="password" type="password" minlength="6" maxlength="72" required
                   autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password2">Heslo znova</label>
            <input id="password2" name="password2" type="password" minlength="6" maxlength="72" required
                   autocomplete="new-password">
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Vytvoriť účet</button>
            <a class="btn" href="<?= $link->url('auth.login') ?>">Mám účet</a>
        </div>
    </form>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/auth.js') ?>"></script>
