<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php helper('ui'); ?>
<a class="small text-decoration-none" href="<?= site_url('admin/submissions') ?>"><i class="bi bi-arrow-left"></i> All submissions</a>
<div class="row g-3 mt-1">
  <div class="col-lg-8">
    <div class="card p-4 mb-3">
      <div class="d-flex justify-content-between align-items-start gap-2"><div><h2 class="h4 fw-bold mb-1"><?= esc($m['title']) ?></h2>
        <div class="text-body-secondary"><?= $m['composer'] ? 'Composer: ' . esc($m['composer']) : 'No composer' ?><?= $m['artist'] ? ' · Artist: ' . esc($m['artist']) : '' ?> · <?= esc($m['language']) ?></div></div><?= status_badge($s['status']) ?></div>
      <div class="mt-2"><?php foreach ($cats as $c) : ?><span class="tag me-1"><?= esc($c) ?></span><?php endforeach ?><?php if (! $cats) : ?><span class="text-danger small">No category</span><?php endif ?></div>
      <?php if ($m['description']) : ?><p class="mt-3 mb-0"><?= esc($m['description']) ?></p><?php endif ?>
      <?php if ($hasCover) : ?><div class="small text-body-secondary mt-3">Cover uploaded (visible on the song page once published).</div><?php endif ?>
    </div>
    <div class="card p-4 mb-3"><h3 class="h6 fw-bold">Lyrics</h3>
      <?php if ($lyrics) : ?><div style="white-space:pre-line;font-family:Georgia,serif;line-height:1.8;max-height:420px;overflow:auto"><?= esc($lyrics) ?></div><?php else : ?><p class="text-body-secondary mb-0">No lyrics text (see documents).</p><?php endif ?></div>
    <div class="card p-3"><h3 class="h6 fw-bold">Documents</h3><?= view('music/_documents', ['docs' => $docs]) ?></div>
  </div>
  <div class="col-lg-4">
    <div class="card p-4 mb-3"><h3 class="h6 fw-bold">Submitted by</h3><div><?= esc($submitter['name']) ?></div><div class="small text-body-secondary"><?= esc($submitter['email']) ?></div>
      <div class="small text-body-secondary mt-2">On <?= date('M j, Y H:i', strtotime($s['created_at'])) ?></div></div>
    <?php if ($s['status'] === 'pending') : ?>
    <form class="card p-4" action="<?= site_url('admin/submissions/' . $s['id'] . '/decide') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
      <h3 class="h6 fw-bold">Decision</h3>
      <label class="form-label small">Notes to the contributor (required unless approving)</label>
      <textarea class="form-control mb-1" name="notes" rows="4" maxlength="1000"></textarea><div class="invalid-feedback mb-2" data-for="notes"></div>
      <div class="d-grid gap-2"><button class="btn btn-success" name="decision" value="approve" data-confirm="Approve and publish this song?"><i class="bi bi-check2-circle"></i> Approve &amp; publish</button>
        <button class="btn btn-outline-primary" name="decision" value="changes"><i class="bi bi-pencil"></i> Request changes</button>
        <button class="btn btn-outline-danger" name="decision" value="reject" data-confirm="Reject this submission?"><i class="bi bi-x-circle"></i> Reject</button></div>
    </form>
    <?php else : ?><div class="card p-4"><h3 class="h6 fw-bold">Review</h3><?= status_badge($s['status']) ?><?php if ($s['review_notes']) : ?><p class="mt-2 mb-0"><?= esc($s['review_notes']) ?></p><?php endif ?><div class="small text-body-secondary mt-2"><?= $s['reviewed_at'] ? date('M j, Y H:i', strtotime($s['reviewed_at'])) : '' ?></div></div><?php endif ?>
  </div>
</div>
<?= $this->endSection() ?>
