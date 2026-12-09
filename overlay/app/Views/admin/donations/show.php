<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<a class="small text-decoration-none" href="<?= site_url('admin/donations') ?>"><i class="bi bi-arrow-left"></i> All donations</a>
<?php $meta = json_decode((string) ($d['metadata'] ?? ''), true) ?: []; ?>
<div class="row g-3 mt-1">
  <div class="col-lg-5"><div class="card p-4"><div class="d-flex justify-content-between"><h2 class="h5 mb-0"><?= esc($d['reference']) ?></h2><?= status_badge($d['status']) ?></div>
    <dl class="row mt-3 mb-0 small"><dt class="col-5">Amount</dt><dd class="col-7"><?= esc($d['currency']) ?> <?= number_format((float) $d['amount'], 2) ?></dd>
      <dt class="col-5">Method</dt><dd class="col-7"><?= esc(ucwords(str_replace('_', ' ', $d['payment_method']))) ?></dd>
      <dt class="col-5">Donor</dt><dd class="col-7"><?= pg_bool($d['is_anonymous']) ? 'Anonymous' : esc($d['donor_name'] ?: '—') ?></dd>
      <dt class="col-5">Email</dt><dd class="col-7"><?= esc($d['donor_email'] ?: '—') ?></dd>
      <dt class="col-5">Created</dt><dd class="col-7"><?= date('M j, Y H:i', strtotime($d['created_at'])) ?></dd>
      <dt class="col-5">Paid</dt><dd class="col-7"><?= $d['paid_at'] ? date('M j, Y H:i', strtotime($d['paid_at'])) : '—' ?></dd>
      <?php if (! empty($meta['note'])) : ?><dt class="col-5">Note</dt><dd class="col-7"><?= esc($meta['note']) ?></dd><?php endif ?></dl>
    <?php if ($d['status'] === 'pending') : ?><div class="d-flex gap-2 mt-3"><button class="btn btn-primary js-act" data-url="<?= site_url('admin/donations/' . $d['id'] . '/verify') ?>">Verify with M-Pesa</button>
      <button class="btn btn-outline-danger js-act" data-url="<?= site_url('admin/donations/' . $d['id'] . '/cancel') ?>" data-confirm="Cancel this pending donation?">Cancel</button></div><?php endif ?></div></div>
  <div class="col-lg-7"><div class="card p-4"><h3 class="h6 fw-bold">Payment attempts</h3>
    <?php if (! $tx) : ?><p class="small text-body-secondary mb-0">No provider transactions (manual record).</p><?php endif ?>
    <?php foreach ($tx as $t) : ?><div class="border rounded p-2 mb-2 small"><div class="d-flex justify-content-between"><b><?= esc(strtoupper($t['provider'])) ?></b><span><?= status_badge($t['status'] === 'success' ? 'paid' : ($t['status'] === 'initiated' ? 'pending' : $t['status'])) ?></span></div>
      <div>Phone: <?= esc($t['phone_masked'] ?? '—') ?> · Receipt: <?= esc($t['provider_receipt'] ?? '—') ?></div>
      <div>Result: <?= esc($t['result_code'] ?? '—') ?> <?= esc($t['result_desc'] ?? '') ?></div>
      <details class="mt-1"><summary>Raw response</summary><pre class="small mb-0" style="white-space:pre-wrap;max-height:220px;overflow:auto"><?= esc((string) $t['raw_payload']) ?></pre></details></div><?php endforeach ?></div></div>
</div>
<?= $this->endSection() ?>
