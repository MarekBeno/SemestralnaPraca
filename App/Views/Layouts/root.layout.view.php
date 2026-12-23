<?php

/** @var string $contentHTML */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */

// aktuálny kontrolér (na zvýraznenie položky v menu)
$current = strtolower($_GET['c'] ?? 'home');
// Moje piesne majú v menu vlastnú položku, hoci ich zobrazuje kontrolér song
if ($current === 'song' && strtolower($_GET['a'] ?? '') === 'mine') {
    $current = 'mine';
}
// správa žánrov patrí v menu pod Admin
if ($current === 'genre') {
    $current = 'admin';
}
$active = fn(string $controller) => $current === $controller ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= App\Configuration::APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $link->asset('favicons/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= \App\Core\Asset::url($link, 'css/style.css') ?>">
    <script src="<?= \App\Core\Asset::url($link, 'js/theme.js') ?>"></script>
    <script src="<?= \App\Core\Asset::url($link, 'js/page.js') ?>"></script>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= $link->url('home.index') ?>"><img class="logo" src="<?= $link->asset('favicons/favicon.svg') ?>" alt=""><?= App\Configuration::APP_NAME ?></a>
        <input type="checkbox" id="menu-toggle" aria-label="Zobraziť menu">
        <label class="menu-btn" for="menu-toggle">Menu</label>
        <nav class="main-nav" aria-label="Hlavná navigácia">
            <ul>
                <li><a href="<?= $link->url('home.index') ?>"<?= $active('home') ?>>Domov</a></li>
                <li><a href="<?= $link->url('song.index') ?>"<?= $active('song') ?>>Piesne</a></li>
                <?php if ($user->isLoggedIn()) : ?>
                    <li><a href="<?= $link->url('song.mine') ?>"<?= $active('mine') ?>>Moje piesne</a></li>
                <?php endif ?>
                <li><a href="<?= $link->url('playlist.index') ?>"<?= $active('playlist') ?>>Zoznamy</a></li>
                <?php if ($user->isLoggedIn() && $user->isAdmin()) : ?>
                    <li><a href="<?= $link->url('admin.index') ?>"<?= $active('admin') ?>>Admin</a></li>
                <?php endif ?>
            </ul>
        </nav>
        <div class="auth">
            <button class="theme-toggle" id="theme-toggle" type="button" hidden>
                <svg class="icon moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/></svg>
                <svg class="icon sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/></svg>
            </button>
            <?php if ($user->isLoggedIn()) { ?>
                <a class="user" href="<?= $link->url('profile.index') ?>" title="Profil a zmena hesla"><span class="avatar"><?= e(mb_strtoupper(mb_substr($user->getName(), 0, 2))) ?></span><span class="user-name"><?= e($user->getName()) ?></span></a>
                <form class="inline-form" method="post" action="<?= $link->url('auth.logout') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <button class="btn btn-cream" type="submit">Odhlásiť sa</button>
                </form>
            <?php } else { ?>
                <a class="btn btn-cream" href="<?= $link->url('auth.login') ?>">Prihlásiť sa</a>
                <a class="btn btn-light" href="<?= $link->url('auth.register') ?>">Registrovať sa</a>
            <?php } ?>
        </div>
    </div>
</header>
<main>
    <div class="container">
        <?= $contentHTML ?>
    </div>
</main>
</body>
</html>
