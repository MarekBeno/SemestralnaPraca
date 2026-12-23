<?php

/** Výpis chýb formulára, vkladá sa cez require do stránok s formulárom. */

/** @var string[] $errors */
?>
<?php if (count($errors) > 0) : ?>
    <div class="alert" role="alert">
        <?php foreach ($errors as $error) : ?>
            <div><?= e($error) ?></div>
        <?php endforeach ?>
    </div>
<?php endif ?>
