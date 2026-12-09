<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:720px" action="<?= site_url('admin/settings') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Site name *</label><input class="form-control" name="site_name" maxlength="60" required value="<?= esc(setting('site_name', 'Mziki Library'), 'attr') ?>"><?= $fb('site_name') ?></div>
  <div class="mb-3"><label class="form-label">Tagline</label><input class="form-control" name="tagline" maxlength="160" value="<?= esc(setting('tagline', ''), 'attr') ?>"><?= $fb('tagline') ?></div>
  <div class="mb-3"><label class="form-label">Contact email (shown in the footer)</label><input class="form-control" type="email" name="contact_email" maxlength="190" value="<?= esc(setting('contact_email', ''), 'attr') ?>"><?= $fb('contact_email') ?></div>
  <div class="mb-3"><label class="form-label">Footer text</label><input class="form-control" name="footer_text" maxlength="200" placeholder="Leave empty for the default copyright line" value="<?= esc(setting('footer_text', ''), 'attr') ?>"><?= $fb('footer_text') ?></div>
  <div class="mb-3"><label class="form-label">Suggested donation amounts (KES, comma separated)</label><input class="form-control" name="donation_amounts" value="<?= esc(implode(', ', (array) setting('donation_amounts', [200, 500, 1000, 2500])), 'attr') ?>"><?= $fb('donation_amounts') ?></div>
  <h2 class="h6 fw-bold mt-4">Donations</h2>
  <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="donations_enabled" value="1" id="dn" <?= setting('donations_enabled', true) ? 'checked' : '' ?>><label class="form-check-label" for="dn">Show donations on the site (Donate menu, buttons and page)</label></div>
  <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" name="donate_mpesa_enabled" value="1" id="dm" <?= setting('donate_mpesa_enabled', true) ? 'checked' : '' ?>><label class="form-check-label" for="dm">Offer M-Pesa STK Push</label></div>
  <?php $mp = (new \App\Libraries\Payments\MpesaProvider())->configured(); ?>
  <div class="form-text mb-2 <?= $mp ? 'text-success' : 'text-danger' ?>"><?= $mp ? 'M-Pesa credentials found in .env.' : 'M-Pesa credentials are incomplete, so this method stays hidden until they are added (Super Admin: System Settings > M-Pesa).' ?></div>
  <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="donate_manual_enabled" value="1" id="dx" <?= setting('donate_manual_enabled', false) ? 'checked' : '' ?>><label class="form-check-label" for="dx">Show "Other ways to give" (bank, Paybill, cash)</label></div>
  <div class="mb-4"><textarea class="form-control" name="donate_manual_text" rows="4" maxlength="1500" placeholder="e.g. Paybill 123456, account MZIKI. Bank: ..."><?= esc(setting('donate_manual_text', '')) ?></textarea><?= $fb('donate_manual_text') ?></div>
  <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" name="allow_registration" value="1" id="reg" <?= setting('allow_registration', true) ? 'checked' : '' ?>><label class="form-check-label" for="reg">Allow new sign-ups</label></div>
  <div><button class="btn btn-success" type="submit"><i class="bi bi-check2"></i> Save settings</button></div>
</form>
<?= $this->endSection() ?>
