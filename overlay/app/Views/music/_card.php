<?php helper('ui'); [$emoji, $grad] = category_style($m['category'] ?? null); $fav = in_array($m['id'], $favs ?? [], true); ?>
<div class="col"><article class="card h-100 mcard">
  <a href="<?= site_url('music/' . $m['slug']) ?>" class="cov" style="background:linear-gradient(135deg,<?= $grad ?>)" aria-label="<?= esc($m['title'], 'attr') ?>">
    <?php if (pg_bool($m['has_cover'])) : ?><img src="<?= site_url('music/' . $m['slug'] . '/cover') ?>" alt="" loading="lazy"><?php else : ?><span><?= $emoji ?></span><?php endif ?>
  </a>
  <div class="p-3 d-flex flex-column flex-grow-1">
    <div class="d-flex justify-content-between align-items-start gap-2">
      <?php if (! empty($m['category'])) : ?><span class="tag"><?= esc($m['category']) ?></span><?php endif ?>
      <button type="button" class="fav btn btn-sm p-0 <?= $fav ? 'on' : '' ?>" data-slug="<?= esc($m['slug'], 'attr') ?>" aria-label="Toggle favourite"><i class="bi <?= $fav ? 'bi-heart-fill' : 'bi-heart' ?>"></i></button>
    </div>
    <h3 class="h6 fw-bold mt-2 mb-1"><a href="<?= site_url('music/' . $m['slug']) ?>" class="stretched text-reset text-decoration-none"><?= esc($m['title']) ?></a></h3>
    <div class="small text-body-secondary"><?= esc($m['composer'] ?? 'Unknown composer') ?><?= ! empty($m['artist']) ? ' · ' . esc($m['artist']) : '' ?></div>
    <div class="small text-body-secondary mt-auto pt-2"><?= $m['published_at'] ? date('M j, Y', strtotime($m['published_at'])) : '' ?> · <i class="bi bi-download"></i> <?= number_format((int) $m['download_count']) ?></div>
  </div>
</article></div>
