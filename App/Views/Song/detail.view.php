<?php

/** @var \App\Models\Song $song */
/** @var \App\Models\Comment[] $comments */
/** @var \App\Models\Sheet[] $sheets */
/** @var int $page */
/** @var \App\Models\Playlist[] $playlists */
/** @var int[] $usedPlaylistIds */
/** @var int $editId */
/** @var int $deleteId */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>
<div class="page-title">
 <h1><?= e($song->getTitle()) ?></h1>
 <span class="chip"><?= $song->isPublic() ? 'Verejná' : 'Súkromná' ?></span>
 <?php if ($song->canBeDeletedBy($user)) : ?>
 <div class="actions">
  <?php if ($song->isOwnedBy($user)) : ?>
  <a class="btn" href="<?= $link->url('song.edit', ['id' => $song->getId(), 'from' => 'detail']) ?>">Upraviť pieseň</a>
  <?php endif ?>
  <form class="inline-form" method="post" action="<?= $link->url('song.delete') ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $song->getId() ?>">
    <button class="btn" type="submit">Zmazať pieseň</button>
   </form>
 </div>
 <?php endif ?>
</div>

<div class="detail-grid">
 <section class="card panel" id="sheets" aria-label="Noty">
  <?php if (count($sheets) > 0) : ?>
   <?php $sheetUrl = $link->url('sheet.show', ['id' => $sheets[$page - 1]->getId()]); ?>
   <div class="notes-preview">
    <a href="<?= e($sheetUrl) ?>" target="_blank" title="Zväčšiť noty"><img src="<?= e($sheetUrl) ?>" alt="Noty – <?= e($song->getTitle()) ?>, strana <?= $page ?>"></a>
   </div>
  <?php else : ?>
   <div class="notes-preview"><div><strong>Bez nôt</strong><p>K tejto piesni zatiaľ nie sú nahrané noty.</p></div></div>
  <?php endif ?>
  <?php if (count($sheets) > 0 && !$song->isOwnedBy($user) && $song->canBeDeletedBy($user)) : ?>
   <?php // vlastník maže noty vo formulári piesne, administrátor tu ?>
   <form class="sheet-moderate" method="post" action="<?= $link->url('sheet.delete') ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $sheets[$page - 1]->getId() ?>">
    <button class="btn btn-sm" type="submit">Zmazať túto stranu nôt</button>
   </form>
  <?php endif ?>
  <?php if (count($sheets) > 1) : ?>
   <div class="pager">
    <?php if ($page > 1) : ?>
     <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId(), 'page' => $page - 1]) ?>">Predchádzajúca</a>
    <?php else : ?>
     <span class="btn btn-sm disabled">Predchádzajúca</span>
    <?php endif ?>
    <span aria-live="polite">Strana <?= $page ?> z <?= count($sheets) ?></span>
    <?php if ($page < count($sheets)) : ?>
     <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId(), 'page' => $page + 1]) ?>">Ďalšia</a>
    <?php else : ?>
     <span class="btn btn-sm disabled">Ďalšia</span>
    <?php endif ?>
   </div>
  <?php endif ?>
 </section>

 <aside class="card panel" aria-label="Informácie o piesni">
  <h2>Informácie</h2>
  <dl class="info">
   <dt>Pridal</dt><dd><?= e($song->getAuthor()) ?></dd>
   <dt>Tónina</dt><dd><?= e($song->getTonality()) ?></dd>
   <dt>Typ / Žáner</dt><dd><?= e($song->getGenre()) ?></dd>
   
  </dl>
  <div class="info-actions">
   <?php if (count($sheets) > 0) : ?>
    <a class="btn btn-primary btn-block" href="<?= $link->url('sheet.download', ['songId' => $song->getId()]) ?>">Stiahnuť noty</a>
   <?php endif ?>
   <?php if (count($playlists) > 0) : ?>
    <form class="playlist-add" id="playlist-add" method="post" action="<?= $link->url('playlist.addSong') ?>">
     <?= \App\Core\Csrf::field() ?>
     <input type="hidden" name="songId" value="<?= $song->getId() ?>">
     <select name="playlistId" required aria-label="Vybrať zoznam">
      <option value="">Vybrať zoznam</option>
      <?php foreach ($playlists as $playlist) : ?>
       <?php $used = in_array($playlist->getId(), $usedPlaylistIds, true); ?>
       <option value="<?= $playlist->getId() ?>"<?= $used ? ' disabled' : '' ?>><?= e($playlist->getName()) ?><?= $used ? ' (pridaná)' : '' ?></option>
      <?php endforeach ?>
     </select>
     <button class="btn btn-block" type="submit">Pridať do zoznamu</button>
     <p class="meta" role="status"></p>
    </form>
   <?php elseif ($user->isLoggedIn()) : ?>
    <a class="btn btn-block" href="<?= $link->url('playlist.add') ?>">Vytvoriť zoznam</a>
   <?php endif ?>
  </div>
 </aside>
</div>

<section class="card panel" id="comments" aria-label="Komentáre">
 <h2>Komentáre (<?= count($comments) ?>)</h2>
 <?php if ($user->isLoggedIn()) : ?>
 <form class="comment-form" method="post" action="<?= $link->url('comment.save') ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="songId" value="<?= $song->getId() ?>">
  <input type="hidden" name="from" value="detail">
  <input type="text" name="text" maxlength="500" required placeholder="Napíš komentár..." aria-label="Nový komentár">
  <button class="btn btn-primary" type="submit">Odoslať</button>
 </form>
 <?php else : ?>
 <p class="meta">Na pridanie komentára sa <a href="<?= $link->url('auth.login') ?>">prihlás</a>.</p>
 <?php endif ?>
 <ul class="comments">
  <?php foreach ($comments as $comment) : ?>
   <?php $editing = $comment->isOwnedBy($user) && $comment->getId() === $editId; ?>
   <?php $deleting = $comment->canBeDeletedBy($user) && $comment->getId() === $deleteId; ?>
   <li class="comment<?= $editing ? ' editing' : '' ?><?= $deleting ? ' deleting' : '' ?>" id="comment-<?= $comment->getId() ?>">
    <span class="avatar"><?= e(mb_strtoupper(mb_substr($comment->getAuthor(), 0, 2))) ?></span>
    <?php if ($editing) : ?>
     <form class="comment-edit" method="post" action="<?= $link->url('comment.save') ?>">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="id" value="<?= $comment->getId() ?>">
      <input type="hidden" name="songId" value="<?= $song->getId() ?>">
      <input type="hidden" name="from" value="detail">
      <strong><?= e($comment->getAuthor()) ?></strong>
      <textarea name="text" rows="1" maxlength="500" required aria-label="Upraviť komentár"><?= e($comment->getText()) ?></textarea>
      <div class="comment-actions">
       <button class="btn btn-sm btn-primary" type="submit">Uložiť</button>
       <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>">Zrušiť</a>
      </div>
     </form>
    <?php elseif ($deleting) : ?>
     <div>
      <strong><?= e($comment->getAuthor()) ?></strong>
      <p>Naozaj chceš zmazať tento komentár?</p>
     </div>
     <div class="comment-actions">
      <form class="inline-form" method="post" action="<?= $link->url('comment.delete') ?>">
       <?= \App\Core\Csrf::field() ?>
       <input type="hidden" name="id" value="<?= $comment->getId() ?>">
       <input type="hidden" name="from" value="detail">
       <button class="btn btn-sm btn-primary" type="submit">Áno</button>
      </form>
      <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId()]) ?>">Nie</a>
     </div>
    <?php else : ?>
     <div>
      <strong><?= e($comment->getAuthor()) ?></strong>
      <span class="meta"><?= e(date('j. n. Y', strtotime($comment->getCreatedAt()))) ?></span>
      <p><?= e($comment->getText()) ?></p>
     </div>
     <?php if ($comment->canBeDeletedBy($user)) : ?>
      <div class="comment-actions">
       <?php if ($comment->isOwnedBy($user)) : ?>
       <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId(), 'edit' => $comment->getId()]) ?>#comment-<?= $comment->getId() ?>">Upraviť</a>
       <?php endif ?>
       <a class="btn btn-sm" href="<?= $link->url('song.detail', ['id' => $song->getId(), 'confirmDelete' => $comment->getId()]) ?>">Zmazať</a>
      </div>
     <?php endif ?>
    <?php endif ?>
   </li>
  <?php endforeach ?>
 </ul>
</section>
<script src="<?= \App\Core\Asset::url($link, 'js/comments.js') ?>"></script>
<script src="<?= \App\Core\Asset::url($link, 'js/sheets.js') ?>"></script>
<script src="<?= \App\Core\Asset::url($link, 'js/playlists.js') ?>"></script>
