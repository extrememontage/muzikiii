<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $max = max(1, ...array_map(static fn($d) => (int) $d['n'], $daily));
$cards = [['downloads', 'Downloads', 'bi-download'], ['songs_downloaded', 'Songs downloaded', 'bi-music-note'], ['new_users', 'New users', 'bi-person-plus'], ['submissions', 'Submissions', 'bi-inbox'], ['published', 'Songs published', 'bi-check2-circle'], ['donations', 'Donations (KES)', 'bi-heart-pulse']]; ?>
<form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="get">
  <div><label class="form-label small mb-0">From</label><input class="form-control" type="date" name="from" value="<?= esc($from, 'attr') ?>"></div>
  <div><label class="form-label small mb-0">To</label><input class="form-control" type="date" name="to" value="<?= esc($to, 'attr') ?>"></div>
  <button class="btn btn-outline-primary">Apply</button><span class="small text-body-secondary">Up to 93 days</span></form>
<div class="row g-3 mb-3"><?php foreach ($cards as [$k, $l, $i]) : ?><div class="col-6 col-xl-2"><div class="stat"><i class="bi <?= $i ?>"></i><div><div class="n"><?= number_format((float) $totals[$k]) ?></div><div class="small text-body-secondary"><?= $l ?></div></div></div></div><?php endforeach ?></div>
<div class="card p-3 mb-3"><h2 class="h6 fw-bold mb-3">Downloads per day</h2>
  <div class="bars"><?php foreach ($daily as $d) : ?><div style="height:<?= max(2, round($d['n'] / $max * 100)) ?>%" title="<?= esc(date('M j', strtotime($d['day']))) ?>: <?= (int) $d['n'] ?>"></div><?php endforeach ?></div></div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card p-3 h-100"><h2 class="h6 fw-bold">Top songs</h2><?php if (! $top) : ?><p class="small text-body-secondary mb-0">No data.</p><?php endif ?>
    <?php foreach ($top as $t) : ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= esc($t['title']) ?></span><span class="tag"><?= number_format((int) $t['n']) ?></span></div><?php endforeach ?></div></div>
  <div class="col-lg-3"><div class="card p-3 h-100"><h2 class="h6 fw-bold">By category</h2><?php if (! $byCat) : ?><p class="small text-body-secondary mb-0">No data.</p><?php endif ?>
    <?php foreach ($byCat as $t) : ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= esc($t['name']) ?></span><b><?= number_format((int) $t['n']) ?></b></div><?php endforeach ?></div></div>
  <div class="col-lg-3"><div class="card p-3 h-100"><h2 class="h6 fw-bold">By document type</h2><?php if (! $byType) : ?><p class="small text-body-secondary mb-0">No data.</p><?php endif ?>
    <?php foreach ($byType as $t) : ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= esc(ucwords(str_replace('_', ' ', $t['doc_type']))) ?></span><b><?= number_format((int) $t['n']) ?></b></div><?php endforeach ?></div></div>
  <div class="col-12"><div class="card p-3"><h2 class="h6 fw-bold">Library by status</h2><div class="d-flex flex-wrap gap-3"><?php foreach ($status as $s) : ?><span><?= status_badge($s['status']) ?> <b><?= (int) $s['n'] ?></b></span><?php endforeach ?></div></div></div>
</div>
<?= $this->endSection() ?>
