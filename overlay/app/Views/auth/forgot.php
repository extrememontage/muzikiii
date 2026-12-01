<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<div class="box">
  <h1 class="h3 fw-bold mb-1">Forgot your password?</h1>
  <p class="text-body-secondary mb-4">Enter your email and we'll send you a link to choose a new one.</p>
  <form action="<?= site_url('forgot-password') ?>" method="post" data-ajax novalidate>
    <div class="form-floating mb-3"><input type="email" class="form-control" id="fe" name="email" placeholder="Email" autocomplete="email" required><label for="fe">Email address</label><div class="invalid-feedback" data-for="email"></div></div>
    <button class="btn btn-p w-100" type="submit"><span class="lbl">Send reset link</span></button>
  </form>
  <p class="text-center small mt-3 mb-0"><a href="<?= site_url('login') ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Back to login</a></p>
</div>
<?= $this->endSection() ?>
