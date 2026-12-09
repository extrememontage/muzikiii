<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<link href="<?= base_url('assets/css/reader.css') ?>" rel="stylesheet">
<?php $slug = esc($m['slug'], 'attr'); $total = count($pages); ?>
<div class="pt-4 reader-wrap">
  <div class="reader-bar d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('music') ?>"><i class="bi bi-arrow-left"></i> Back to Library</a>
    <div class="d-flex flex-wrap gap-2">
      <div class="btn-group btn-group-sm" role="group" aria-label="Font size"><button class="btn btn-outline-primary" id="fsDown" type="button" aria-label="Smaller text">A−</button><button class="btn btn-outline-primary" id="fsUp" type="button" aria-label="Larger text">A+</button></div>
      <a class="btn btn-sm btn-primary" href="<?= site_url('lyrics/' . $m['slug'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf"></i> Lyrics PDF</a>
      <?php if ($sheet) : ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url('documents/' . $sheet['id'] . '/download') ?>"><i class="bi bi-music-note-beamed"></i> Sheet Music</a><?php endif ?>
      <?php if ($chords) : ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url('documents/' . $chords['id'] . '/download') ?>"><i class="bi bi-vinyl"></i> Chord Sheet</a><?php endif ?>
      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('music/' . $m['slug'] . '/download-all') ?>"><i class="bi bi-file-zip"></i> All Documents</a>
      <button class="btn btn-sm btn-outline-secondary" id="printBtn" type="button"><i class="bi bi-printer"></i> Print</button>
      <button class="btn btn-sm btn-outline-secondary" id="shareBtn" type="button"><i class="bi bi-share"></i> Share</button>
      <?php if (setting('donations_enabled', true)) : ?><a class="btn btn-sm btn-success" href="<?= site_url('donate') ?>"><i class="bi bi-heart-pulse"></i> Donate</a><?php endif ?>
    </div>
  </div>

  <div class="book" id="book" data-total="<?= $total ?>">
    <?php foreach ($pages as $pi => $stanzas) : ?>
      <section class="leaf" <?= $pi ? 'hidden' : '' ?> aria-label="Page <?= $pi + 1 ?>">
        <div class="paper">
          <?php if ($pi === 0) : ?>
            <h1><?= esc($m['title']) ?></h1>
            <div class="meta"><?= $m['composer'] ? 'Composer: ' . esc($m['composer']) : '' ?><?= $m['artist'] ? ' · Artist: ' . esc($m['artist']) : '' ?><br>
              Category: <?= esc(implode(', ', array_column($cats, 'name')) ?: '—') ?> · <?= esc($m['language']) ?></div>
            <div class="rule"></div>
          <?php endif ?>
          <?php foreach ($stanzas as $s) : ?>
            <?php if ($s['label']) : ?><h4><?= esc($s['label']) ?></h4><?php endif ?>
            <p><?= esc(implode("\n", $s['lines'])) ?></p>
            <?php foreach ($notes[$s['idx']] ?? [] as $n) : ?><div class="note">♪ <?= esc($n) ?></div><?php endforeach ?>
          <?php endforeach ?>
        </div>
        <div class="pgn">— <?= $pi + 1 ?> of <?= $total ?> —</div>
      </section>
    <?php endforeach ?>
  </div>

  <div class="d-flex justify-content-center align-items-center gap-3 reader-bar">
    <button class="btn btn-outline-primary" id="prevBtn" type="button"><i class="bi bi-chevron-left"></i> Prev page</button>
    <span class="small text-body-secondary" id="pageLabel">Page 1 of <?= $total ?></span>
    <button class="btn btn-outline-primary" id="nextBtn" type="button">Next page <i class="bi bi-chevron-right"></i></button>
  </div>

  <h2 class="h4 mt-5 reader-bar" id="docs">Associated Documents</h2>
  <div class="card p-2 reader-bar"><?= view('music/_documents', ['docs' => $docs]) ?></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script src="<?= base_url('assets/js/reader.js') ?>"></script><?= $this->endSection() ?>
