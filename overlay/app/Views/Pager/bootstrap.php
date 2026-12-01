<?php $pager->setSurroundCount(2); ?>
<nav aria-label="Pagination">
  <ul class="pagination justify-content-center flex-wrap">
    <?php if ($pager->hasPreviousPage()) : ?>
      <li class="page-item"><a class="page-link" href="<?= $pager->getFirst() ?>" aria-label="First">«</a></li>
      <li class="page-item"><a class="page-link" href="<?= $pager->getPreviousPage() ?>" aria-label="Previous">‹</a></li>
    <?php endif ?>
    <?php foreach ($pager->links() as $link) : ?>
      <li class="page-item <?= $link['active'] ? 'active' : '' ?>"><a class="page-link" href="<?= $link['uri'] ?>"><?= $link['title'] ?></a></li>
    <?php endforeach ?>
    <?php if ($pager->hasNextPage()) : ?>
      <li class="page-item"><a class="page-link" href="<?= $pager->getNextPage() ?>" aria-label="Next">›</a></li>
      <li class="page-item"><a class="page-link" href="<?= $pager->getLast() ?>" aria-label="Last">»</a></li>
    <?php endif ?>
  </ul>
</nav>
