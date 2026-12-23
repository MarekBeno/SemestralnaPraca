<?php

/** @var string|null $message */
/** @var string $username */
/** @var \Framework\Support\LinkGenerator $link */
?>
<section class="card panel form-panel" aria-label="Prihlásenie">
    <h1>Prihlásenie</h1>

    <?php if ($message) : ?>
        <div class="alert" role="alert"><?= e($message) ?></div>
    <?php endif ?>

    <form method="post" action="<?= $link->url('auth.login') ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="field">
            <label for="username">Používateľské meno</label>
            <input id="username" name="username" type="text" maxlength="30" required autofocus
                   autocomplete="username" value="<?= e($username) ?>">
        </div>
        <div class="field">
            <label for="password">Heslo</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Prihlásiť sa</button>
            <a class="btn" href="<?= $link->url('auth.register') ?>">Registrovať sa</a>
        </div>
    </form>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/auth.js') ?>"></script>
