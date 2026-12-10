<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $cards = [['music_total', 'bi-music-note-list', 'Total music'], ['lyrics_total', 'bi-book', 'Total lyrics'], ['docs_total', 'bi-file-earmark-text', 'Documents'], ['downloads_total', 'bi-download', 'Downloads'],
  ['users_total', 'bi-people', 'Registered users'], ['pending_total', 'bi-hourglass-split', 'Waiting for approval'], ['music_published', 'bi-check2-circle', 'Approved music'], ['donations_total', 'bi-heart-pulse', 'Donations (KES)'], ['online_now', 'bi-broadcast', 'Users online now']];
$max = max(1, ...array_map(static fn($d) => (int) $d['n'], $daily)); ?>
<?php if ((int) $stats['pending_total'] > 0) : ?><div class="alert alert-warning d-flex justify-content-between align-items-center"><span><i class="bi bi-bell"></i> <?= (int) $stats['pending_total'] ?> submission<?= (int) $stats['pending_total'] === 1 ? '' : 's' ?> waiting for review.</span><a class="btn btn-sm btn-warning" href="<?= site_url('admin/submissions') ?>">Review now</a></div><?php endif ?>
<div class="row g-3 mb-4">
  <?php foreach ($cards as [$k, $icon, $label]) : ?><div class="col-6 col-lg-4"><div class="stat"><i class="bi <?= $icon ?>"></i><div><div class="n"><?= number_format((float) $stats[$k]) ?></div><div class="small text-body-secondary"><?= $label ?></div></div></div></div><?php endforeach ?>
</div>
<div class="row g-3">
  <div class="col-lg-8"><div class="card p-3 h-100"><h2 class="h6 fw-bold mb-3">Downloads, last 14 days</h2>
    <div class="bars"><?php foreach ($daily as $d) : ?><div style="height:<?= max(2, round($d['n'] / $max * 100)) ?>%" title="<?= esc(date('M j', strtotime($d['day']))) ?>: <?= (int) $d['n'] ?>"></div><?php endforeach ?></div>
    <div class="bars-lbl mt-1"><?php foreach ($daily as $d) : ?><span><?= date('j', strtotime($d['day'])) ?></span><?php endforeach ?></div></div></div>
  <div class="col-lg-4"><div class="card p-3 h-100"><h2 class="h6 fw-bold mb-3">Top downloads</h2>
    <?php if (! $top) : ?><p class="text-body-secondary small mb-0">No data yet.</p><?php endif ?>
    <?php foreach ($top as $t) : ?><div class="d-flex justify-content-between border-bottom py-2"><a class="text-decoration-none" href="<?= site_url('music/' . $t['slug']) ?>"><?= esc($t['title']) ?></a><span class="tag"><?= number_format((int) $t['download_count']) ?></span></div><?php endforeach ?></div></div>
  <div class="col-lg-6"><div class="card p-3 h-100"><h2 class="h6 fw-bold mb-3">Awaiting review</h2>
    <?php if (! $pending) : ?><p class="text-body-secondary small mb-0">Nothing to review. Nice work!</p><?php endif ?>
    <?php foreach ($pending as $p) : ?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><div><b><?= esc($p['title']) ?></b><div class="small text-body-secondary">by <?= esc($p['name']) ?> · <?= date('M j', strtotime($p['created_at'])) ?></div></div><a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/submissions/' . $p['id']) ?>">Review</a></div><?php endforeach ?></div></div>
  <div class="col-lg-6"><div class="card p-3 h-100"><h2 class="h6 fw-bold mb-3">Recent activity</h2>
    <?php foreach ($activity as $a) : ?><div class="d-flex justify-content-between border-bottom py-2 small"><span><b><?= esc($a['name'] ?? 'Guest') ?></b> · <?= esc($a['action']) ?></span><span class="text-body-secondary"><?= date('M j H:i', strtotime($a['created_at'])) ?></span></div><?php endforeach ?></div></div>
</div>
<?= $this->endSection() ?>
