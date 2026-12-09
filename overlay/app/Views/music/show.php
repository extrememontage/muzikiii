<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php helper('ui'); [$emoji, $grad] = category_style($cats[0]['name'] ?? null); ?>
<div class="pt-4">
  <a href="<?= site_url('music') ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to library</a>
  <div class="row g-4 mt-1">
    <div class="col-md-4 col-lg-3"><div class="card overflow-hidden"><div class="cov big" style="background:linear-gradient(135deg,<?= $grad ?>)">
      <img src="<?= site_url('music/' . $m['slug'] . '/cover') ?>" alt="" onerror="this.remove()"><span><?= $emoji ?></span></div></div></div>
    <div class="col-md-8 col-lg-9">
      <div class="d-flex flex-wrap gap-2 mb-2"><?php foreach ($cats as $c) : ?><a class="tag text-decoration-none" href="<?= site_url('categories/' . $c['slug']) ?>"><?= esc($c['name']) ?></a><?php endforeach ?></div>
      <h1 class="h2 fw-bold"><?= esc($m['title']) ?></h1>
      <p class="text-body-secondary mb-2">
        <?php if ($m['composer']) : ?>Composer: <b><?= esc($m['composer']) ?></b><?php endif ?>
        <?php if ($m['artist']) : ?> · Artist: <b><?= esc($m['artist']) ?></b><?php endif ?>
        · <?= esc($m['language']) ?><?= $m['genre'] ? ' · ' . esc($m['genre']) : '' ?>
      </p>
      <p class="small text-body-secondary"><i class="bi bi-eye"></i> <?= number_format((int) $m['view_count']) ?> views · <i class="bi bi-download"></i> <?= number_format((int) $m['download_count']) ?> downloads · <i class="bi bi-paperclip"></i> <?= count($docs) ?> document<?= count($docs) === 1 ? '' : 's' ?></p>
      <?php if ($m['description']) : ?><p><?= esc($m['description']) ?></p><?php endif ?>
      <div class="d-flex flex-wrap gap-2">
        <?php if ($lyrics) : ?><a class="btn btn-primary" href="<?= site_url('lyrics/' . $m['slug']) ?>"><i class="bi bi-book"></i> Read Lyrics</a>
        <a class="btn btn-outline-primary" href="<?= site_url('lyrics/' . $m['slug'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf"></i> Lyrics PDF</a><?php endif ?>
        <button type="button" class="btn btn-outline-primary fav-lg <?= $isFav ? 'on' : '' ?>" data-slug="<?= esc($m['slug'], 'attr') ?>"><i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i> <span><?= $isFav ? 'Favourited' : 'Add to favourites' ?></span></button>
        <button type="button" class="btn btn-outline-secondary" id="shareBtn"><i class="bi bi-share"></i> Share</button>
        <?php if (setting('donations_enabled', true)) : ?><a class="btn btn-success" href="<?= site_url('donate') ?>"><i class="bi bi-heart-pulse"></i> Donate</a><?php endif ?>
      </div>
    </div>
  </div>
  <?php if ($lyrics) : $excerpt = implode("\n", array_slice(preg_split('/\R/', trim($lyrics['content'])), 0, 8)); ?>
  <h2 class="h4 mt-5">Lyrics preview</h2>
  <div class="card p-4"><div style="white-space:pre-line;font-family:Georgia,serif;line-height:1.9"><?= esc($excerpt) ?></div>
    <div class="mt-3"><a href="<?= site_url('lyrics/' . $m['slug']) ?>" class="btn btn-sm btn-primary">Open in booklet reader</a></div></div>
  <?php endif ?>
  <h2 class="h4 mt-5">Associated documents</h2>
  <div class="card p-2"><?= view('music/_documents', ['docs' => $docs]) ?>
    <?php if ($docs || $lyrics) : ?><div class="p-2"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('music/' . $m['slug'] . '/download-all') ?>"><i class="bi bi-file-zip"></i> Download all (ZIP)</a></div><?php endif ?></div>
  <?php if ($related) : ?>
  <h2 class="h4 mt-5">You may also like</h2>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3"><?php foreach ($related as $r) : ?><?= view('music/_card', ['m' => $r, 'favs' => $favs]) ?><?php endforeach ?></div>
  <?php endif ?>
</div>
<?= $this->endSection() ?>
