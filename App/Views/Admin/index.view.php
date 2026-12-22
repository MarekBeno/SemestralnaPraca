<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>

<div class="container-fluid">
    <div class="row">
        <div class="col">
            <div>
                Vitaj, <strong><?= e($user->getName()) ?></strong>!<br><br>
                Táto časť aplikácie je prístupná iba administrátorovi.
            </div>
        </div>
    </div>
</div>