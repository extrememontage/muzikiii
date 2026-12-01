<?php if (! $items) : ?>
  <div class="text-center text-body-secondary py-5"><i class="bi bi-music-note-list fs-1"></i><p class="mt-2">No music matches your search yet.</p></div>
<?php else : ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
    <?php foreach ($items as $m) : ?><?= view('music/_card', ['m' => $m, 'favs' => $favs ?? []]) ?><?php endforeach ?>
  </div>
  <div class="mt-4"><?= $pager->links('default', 'bootstrap') ?></div>
<?php endif ?>
