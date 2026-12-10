<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $uid = session()->get('user_id'); $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<div class="pt-4">
  <h1 class="h2 fw-bold mb-3">My profile</h1>
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card p-4 text-center">
        <div class="mb-3" id="avatarBox"><?= avatar_tag($u['name'], $avatarV ? $uid : null, $avatarV ? (int) $avatarV : null, 112, 'shadow-sm') ?></div>
        <h2 class="h5 fw-bold mb-0" id="pName"><?= esc($u['name']) ?></h2>
        <div class="text-body-secondary small mb-2"><?= esc($u['email']) ?></div>
        <div class="mb-3"><?php foreach ($roles as $r) : ?><span class="tag me-1"><?= esc($r) ?></span><?php endforeach ?></div>
        <input type="file" id="avatarFile" accept="image/jpeg,image/png,image/webp" hidden data-url="<?= site_url('profile/avatar') ?>">
        <div class="d-flex gap-2 justify-content-center">
          <button class="btn btn-sm btn-outline-primary" type="button" id="avatarPick"><i class="bi bi-camera"></i> Change photo</button>
          <?php if ($avatarV) : ?><button class="btn btn-sm btn-outline-danger" type="button" id="avatarDel" data-url="<?= site_url('profile/avatar/remove') ?>"><i class="bi bi-trash"></i></button><?php endif ?>
        </div>
        <div class="form-text">JPG, PNG or WebP, up to 2 MB. It is cropped to a square.</div>
        <hr>
        <dl class="row text-start small mb-0">
          <dt class="col-6 text-body-secondary fw-normal">Member since</dt><dd class="col-6 mb-1"><?= date('M j, Y', strtotime($u['created_at'])) ?></dd>
          <dt class="col-6 text-body-secondary fw-normal">Last sign-in</dt><dd class="col-6 mb-1"><?= $u['last_login_at'] ? date('M j, Y H:i', strtotime($u['last_login_at'])) : '—' ?></dd>
          <dt class="col-6 text-body-secondary fw-normal">Uploads</dt><dd class="col-6 mb-1"><a href="<?= site_url('my-uploads') ?>"><?= (int) $stats['uploads'] ?></a></dd>
          <dt class="col-6 text-body-secondary fw-normal">Favourites</dt><dd class="col-6 mb-0"><a href="<?= site_url('favorites') ?>"><?= (int) $stats['favourites'] ?></a></dd>
        </dl>
      </div>
    </div>

    <div class="col-lg-8">
      <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tDetails" type="button">Details</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tEmail" type="button">Email</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tPassword" type="button">Password</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tSecurity" type="button">Devices</button></li>
      </ul>
      <div class="tab-content">

        <div class="tab-pane fade show active" id="tDetails"><form class="card p-4" action="<?= site_url('profile') ?>" method="post" data-pf novalidate><?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="pn">Full name *</label><input class="form-control" id="pn" name="name" maxlength="120" required autocomplete="name" value="<?= esc($u['name'], 'attr') ?>"><?= $fb('name') ?></div>
          <div class="mb-3"><label class="form-label" for="pp">Phone</label><input class="form-control" id="pp" name="phone" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="+254 712 345 678" value="<?= esc((string) $u['phone'], 'attr') ?>"><?= $fb('phone') ?></div>
          <div class="mb-3"><label class="form-label" for="pb">About you</label><textarea class="form-control" id="pb" name="bio" rows="4" maxlength="500" placeholder="A few words about you or your music"><?= esc((string) $u['bio']) ?></textarea><?= $fb('bio') ?></div>
          <div><button class="btn btn-success" type="submit"><i class="bi bi-check2"></i> Save changes</button></div>
        </form></div>

        <div class="tab-pane fade" id="tEmail"><form class="card p-4" action="<?= site_url('profile/email') ?>" method="post" data-pf data-redirect novalidate><?= csrf_field() ?>
          <p class="mb-3">Current address: <b><?= esc($u['email']) ?></b> <?= $u['email_verified_at'] ? '<span class="badge text-bg-success">Verified</span>' : '<span class="badge text-bg-warning">Not verified</span>' ?></p>
          <div class="mb-3"><label class="form-label" for="pe">New email address</label><input class="form-control" type="email" id="pe" name="email" maxlength="190" required autocomplete="email"><?= $fb('email') ?></div>
          <div class="mb-3"><label class="form-label" for="pec">Current password</label><input class="form-control" type="password" id="pec" name="current_password" required autocomplete="current-password"><?= $fb('current_password') ?></div>
          <div class="form-text mb-3">We will send a verification link to the new address and a notice to the old one.</div>
          <div><button class="btn btn-primary" type="submit">Change email</button></div>
        </form></div>

        <div class="tab-pane fade" id="tPassword"><form class="card p-4" action="<?= site_url('profile/password') ?>" method="post" data-pf data-reset novalidate><?= csrf_field() ?>
          <div class="mb-3"><label class="form-label" for="pw0">Current password</label><input class="form-control" type="password" id="pw0" name="current_password" required autocomplete="current-password"><?= $fb('current_password') ?></div>
          <div class="mb-3"><label class="form-label" for="pw1">New password</label><input class="form-control" type="password" id="pw1" name="password" required minlength="10" autocomplete="new-password"><div class="form-text">At least 10 characters with a letter and a number.</div><?= $fb('password') ?></div>
          <div class="mb-3"><label class="form-label" for="pw2">Confirm new password</label><input class="form-control" type="password" id="pw2" name="password_confirm" required autocomplete="new-password"><?= $fb('password_confirm') ?></div>
          <div class="form-text mb-3">Changing your password signs you out on all other devices.</div>
          <div><button class="btn btn-primary" type="submit">Change password</button></div>
        </form></div>

        <div class="tab-pane fade" id="tSecurity"><div class="card p-4">
          <h2 class="h6 fw-bold">Sign out other devices</h2>
          <p class="text-body-secondary">Lost a phone or used a shared computer? This signs you out everywhere except here.</p>
          <div><button class="btn btn-outline-danger" type="button" id="signOutOthers" data-url="<?= site_url('profile/sign-out-others') ?>"><i class="bi bi-box-arrow-right"></i> Sign out other devices</button></div>
        </div></div>

      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script src="<?= base_url('assets/js/profile.js') ?>"></script><?= $this->endSection() ?>
