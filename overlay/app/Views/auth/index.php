<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>
<?php
$pw = static fn(string $id, string $name, string $label, string $auto, bool $meter = false) =>
  '<div class="pw form-floating mb-3"><input type="password" class="form-control' . ($meter ? ' pw-meter' : '') . '" id="' . $id . '" name="' . $name . '" placeholder="' . $label . '" autocomplete="' . $auto . '" required>'
  . '<label for="' . $id . '">' . $label . '</label><button type="button" class="tg" aria-label="Show password"><i class="bi bi-eye"></i></button><div class="invalid-feedback" data-for="' . $name . '"></div></div>'
  . ($meter ? '<div class="meter"><i></i></div><div class="small text-body-secondary mb-3 meter-text">At least 10 characters with a letter and a number.</div>' : '');
?>
<div class="box" data-mode="<?= esc($mode) ?>" id="box">
  <h1 class="h3 fw-bold mb-1" id="ttl"><?= $mode === 'login' ? 'Welcome back' : 'Create your account' ?></h1>
  <p class="text-body-secondary mb-4">Sign in to upload, favourite and download music.</p>
  <div class="seg mb-4" data-mode="<?= esc($mode) ?>" id="seg"><span class="ind"></span>
    <button type="button" data-tab="login">Login</button><button type="button" data-tab="signup">Sign Up</button></div>

  <form id="f-login" action="<?= site_url('login') ?>" method="post" data-ajax novalidate>
    <div class="form-floating mb-3"><input type="email" class="form-control" id="le" name="email" placeholder="Email" autocomplete="email" required><label for="le">Email address</label><div class="invalid-feedback" data-for="email"></div></div>
    <?= $pw('lp', 'password', 'Password', 'current-password') ?>
    <div class="text-end mb-3"><a href="<?= site_url('forgot-password') ?>" class="small text-decoration-none">Forgot password?</a></div>
    <button class="btn btn-p w-100" type="submit"><span class="lbl">Log in</span></button>
    <p class="text-center small mt-3 mb-0">New here? <a href="#" data-tab="signup" class="text-decoration-none">Create an account</a></p>
  </form>

  <form id="f-signup" action="<?= site_url('register') ?>" method="post" data-ajax novalidate>
    <div class="form-floating mb-3"><input class="form-control" id="sn" name="name" placeholder="Full name" autocomplete="name" required minlength="2"><label for="sn">Full name</label><div class="invalid-feedback" data-for="name"></div></div>
    <div class="form-floating mb-3"><input type="email" class="form-control" id="se" name="email" placeholder="Email" autocomplete="email" required><label for="se">Email address</label><div class="invalid-feedback" data-for="email"></div></div>
    <?= $pw('sp', 'password', 'Password', 'new-password', true) ?>
    <?= $pw('sc', 'password_confirm', 'Confirm password', 'new-password') ?>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="tm" name="terms" value="1" required><label class="form-check-label small" for="tm">I agree to the Terms and Privacy Policy</label><div class="invalid-feedback" data-for="terms"></div></div>
    <button class="btn btn-p w-100" type="submit"><span class="lbl">Create account</span></button>
    <p class="text-center small mt-3 mb-0">Already have an account? <a href="#" data-tab="login" class="text-decoration-none">Log in</a></p>
  </form>
</div>
<?= $this->endSection() ?>
