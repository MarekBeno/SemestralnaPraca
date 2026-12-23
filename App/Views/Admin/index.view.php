<?php

/** @var \App\Models\User[] $users */
/** @var \App\Models\Comment[] $comments */
/** @var int $deleteId */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<div class="page-title">
    <h1>Administrácia</h1>
    <div class="actions">
        <a class="btn" href="<?= $link->url('genre.index') ?>">Spravovať žánre</a>
    </div>
</div>

<div id="admin">
    <section class="card panel admin-section" aria-label="Používatelia">
        <h2>Používatelia (<?= count($users) ?>)</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Meno</th><th>Rola</th><th>Piesne</th><th>Komentáre</th><th>Stav</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account) : ?>
                        <tr>
                            <td><strong><?= e($account->getUsername()) ?></strong></td>
                            <td><?= $account->isAdmin() ? 'admin' : 'používateľ' ?></td>
                            <td><?= count($account->getSongs()) ?></td>
                            <td><?= count($account->getComments()) ?></td>
                            <td><?= $account->isBlocked() ? '<span class="chip">Zablokovaný</span>' : 'Aktívny' ?></td>
                            <td>
                                <?php if (!$account->isAdmin()) : ?>
                                    <div class="actions">
                                        <?php if ($account->getId() === $deleteId) : ?>
                                            <span>Zmazať účet aj s obsahom?</span>
                                            <form class="inline-form" method="post" action="<?= $link->url('admin.delete') ?>">
                                                <?= \App\Core\Csrf::field() ?>
                                                <input type="hidden" name="id" value="<?= $account->getId() ?>">
                                                <button class="btn btn-sm btn-primary" type="submit">Áno</button>
                                            </form>
                                            <a class="btn btn-sm" href="<?= $link->url('admin.index') ?>">Nie</a>
                                        <?php else : ?>
                                            <form class="inline-form" method="post" action="<?= $link->url('admin.block') ?>">
                                                <?= \App\Core\Csrf::field() ?>
                                                <input type="hidden" name="id" value="<?= $account->getId() ?>">
                                                <input type="hidden" name="blocked" value="<?= $account->isBlocked() ? 0 : 1 ?>">
                                                <button class="btn btn-sm" type="submit"><?= $account->isBlocked() ? 'Odblokovať' : 'Zablokovať' ?></button>
                                            </form>
                                            <a class="btn btn-sm" href="<?= $link->url('admin.index', ['confirmDelete' => $account->getId()]) ?>">Zmazať</a>
                                        <?php endif ?>
                                    </div>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card panel admin-section" aria-label="Najnovšie komentáre">
        <h2>Najnovšie komentáre</h2>
        <p class="meta">Nevhodnú pieseň, noty, zoznam alebo komentár zmažeš priamo na ich stránke.</p>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Autor</th><th>Komentár</th><th>Pieseň</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $comment) : ?>
                        <tr>
                            <td><?= e($comment->getAuthor()) ?></td>
                            <td class="text"><?= e($comment->getText()) ?></td>
                            <td><a href="<?= $link->url('song.detail', ['id' => $comment->getSongId()]) ?>#comment-<?= $comment->getId() ?>"><?= e($comment->getSong()->getTitle()) ?></a></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<script src="<?= $link->asset('js/admin.js') ?>"></script>
