<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $money = static fn($v) => 'KES ' . number_format((float) $v); ?>
<?php if (! $mpesaOk) : ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> M-Pesa credentials are incomplete, so STK Push is hidden from donors. A Super Admin can add them under <b>System Settings > M-Pesa</b> (guide: docs/donations.md).</div><?php endif ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="stat"><i class="bi bi-cash-coin"></i><div><div class="n"><?= $money($sum['paid']['total'] ?? 0) ?></div><div class="small text-body-secondary">Paid (<?= (int) ($sum['paid']['n'] ?? 0) ?>)</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><i class="bi bi-hourglass-split"></i><div><div class="n"><?= (int) ($sum['pending']['n'] ?? 0) ?></div><div class="small text-body-secondary">Pending</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><i class="bi bi-x-circle"></i><div><div class="n"><?= (int) ($sum['failed']['n'] ?? 0) + (int) ($sum['cancelled']['n'] ?? 0) ?></div><div class="small text-body-secondary">Failed or cancelled</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="card p-3 h-100"><div class="small fw-semibold mb-1">Paid by method</div><?php foreach ($by as $m) : ?><div class="d-flex justify-content-between small"><span><?= esc(ucwords(str_replace('_', ' ', $m['payment_method']))) ?></span><b><?= $money($m['total']) ?></b></div><?php endforeach ?><?php if (! $by) : ?><span class="small text-body-secondary">No paid donations in this period.</span><?php endif ?></div></div>
</div>
<form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="get">
  <div><label class="form-label small mb-0">From</label><input class="form-control" type="date" name="from" value="<?= esc($from, 'attr') ?>"></div>
  <div><label class="form-label small mb-0">To</label><input class="form-control" type="date" name="to" value="<?= esc($to, 'attr') ?>"></div>
  <div><label class="form-label small mb-0">Status</label><select class="form-select" name="status"><option value="">Any</option><?php foreach ($statuses as $s) : ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select></div>
  <div><label class="form-label small mb-0">Search</label><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Reference, name, email"></div>
  <button class="btn btn-outline-primary">Apply</button>
  <a class="btn btn-outline-success" href="<?= site_url('admin/donations/export') . '?' . http_build_query(['from' => $from, 'to' => $to, 'status' => $st, 'q' => $q]) ?>"><i class="bi bi-filetype-csv"></i> Export</a>
  <a class="btn btn-success ms-auto" href="<?= site_url('admin/donations/new') ?>"><i class="bi bi-plus-lg"></i> Record donation</a></form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Reference</th><th>Donor</th><th class="text-end">Amount</th><th>Method</th><th>Status</th><th>Date</th><th class="text-end"></th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="7" class="text-center text-body-secondary py-4">No donations found.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><td><a class="text-decoration-none" href="<?= site_url('admin/donations/' . $r['id']) ?>"><b><?= esc($r['reference']) ?></b></a><?php if ($r['receipt']) : ?><div class="small text-body-secondary"><?= esc($r['receipt']) ?></div><?php endif ?></td>
    <td class="small"><?= pg_bool($r['is_anonymous']) ? '<i>Anonymous</i>' : esc($r['donor_name'] ?: '—') ?><div class="text-body-secondary"><?= esc($r['donor_email'] ?? '') ?></div></td>
    <td class="text-end"><?= $money($r['amount']) ?></td><td class="small"><?= esc(ucwords(str_replace('_', ' ', $r['payment_method']))) ?></td><td><?= status_badge($r['status']) ?></td>
    <td class="small"><?= date('M j, Y H:i', strtotime($r['created_at'])) ?></td>
    <td class="text-end text-nowrap"><?php if ($r['status'] === 'pending') : ?><button class="btn btn-sm btn-outline-primary js-act" data-url="<?= site_url('admin/donations/' . $r['id'] . '/verify') ?>">Verify</button>
      <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/donations/' . $r['id'] . '/cancel') ?>" data-confirm="Cancel this pending donation?">Cancel</button><?php endif ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
