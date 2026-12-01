<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="box">
  <h1 class="h3 fw-bold mb-1">Choose a new password</h1>
  <p class="text-body-secondary mb-4">This link can be used once and expires one hour after it was sent.</p>
  <form action="<?= site_url('reset-password') ?>" method="post" data-ajax novalidate>
    <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
    <div class="pw form-floating mb-3"><input type="password" class="form-control pw-meter" id="rp" name="password" placeholder="New password" autocomplete="new-password" required><label for="rp">New password</label><button type="button" class="tg" aria-label="Show password"><i class="bi bi-eye"></i></button><div class="invalid-feedback" data-for="password"></div></div>
    <div class="meter"><i></i></div><div class="small text-body-secondary mb-3 meter-text">At least 10 characters with a letter and a number.</div>
    <div class="pw form-floating mb-3"><input type="password" class="form-control" id="rc" name="password_confirm" placeholder="Confirm" autocomplete="new-password" required><label for="rc">Confirm new password</label><button type="button" class="tg" aria-label="Show password"><i class="bi bi-eye"></i></button><div class="invalid-feedback" data-for="password_confirm"></div></div>
    <button class="btn btn-p w-100" type="submit"><span class="lbl">Update password</span></button>
  </form>
</div>
<?= $this->endSection() ?>
