<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:640px" action="<?= site_url('admin/donations') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <p class="text-body-secondary">Use this for gifts received outside the website: cash, bank transfer or direct Paybill/Till payments. It is saved as <b>paid</b> and appears in reports.</p>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Amount (KES) *</label><input class="form-control" type="number" step="0.01" min="1" name="amount" required><?= $fb('amount') ?></div>
    <div class="col-md-6"><label class="form-label">Received on *</label><input class="form-control" type="date" name="paid_on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required><?= $fb('paid_on') ?></div>
    <div class="col-md-6"><label class="form-label">Method *</label><select class="form-select" name="method"><?php foreach ($methods as $k => $v) : ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach ?></select><?= $fb('method') ?></div>
    <div class="col-md-6"><label class="form-label">Donor name</label><input class="form-control" name="donor_name" maxlength="120"><?= $fb('donor_name') ?></div>
    <div class="col-12"><label class="form-label">Donor email</label><input class="form-control" type="email" name="donor_email" maxlength="190"><?= $fb('donor_email') ?></div>
    <div class="col-12"><label class="form-label">Note or external reference</label><input class="form-control" name="note" maxlength="500" placeholder="e.g. M-Pesa code, bank slip number"><?= $fb('note') ?></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="anonymous" value="1" id="an"><label class="form-check-label" for="an">Anonymous (do not store the name)</label></div></div>
  </div>
  <div class="d-flex gap-2 mt-3"><button class="btn btn-success" type="submit">Save donation</button><a class="btn btn-link" href="<?= site_url('admin/donations') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
