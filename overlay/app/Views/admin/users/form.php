<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $new = $u === null; $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; $uid = $new ? '' : $u['id']; ?>
<div class="row g-4">
<div class="col-lg-7">
<form class="card p-4" action="<?= site_url($new ? 'admin/users' : 'admin/users/' . $uid) ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" maxlength="120" required value="<?= esc($u['name'] ?? '', 'attr') ?>"><?= $fb('name') ?></div>
  <div class="mb-3"><label class="form-label">Email <?= $new ? '*' : '' ?></label>
    <input class="form-control" name="email" type="email" maxlength="190" <?= $new ? 'required' : ($isSuper ? '' : 'disabled') ?> value="<?= esc($u['email'] ?? '', 'attr') ?>"><?= $fb('email') ?>
    <?php if (! $new && ! $isSuper) : ?><div class="form-text">Only a Super Admin can change an email address.</div><?php elseif (! $new) : ?><div class="form-text">Changing it marks the address as not verified.</div><?php endif ?></div>
  <div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="30" inputmode="tel" value="<?= esc((string) ($u['phone'] ?? ''), 'attr') ?>"><?= $fb('phone') ?></div>
  <?php if ($new) : ?>
  <div class="mb-3"><label class="form-label">Password</label><input class="form-control" name="password" type="password" autocomplete="new-password" minlength="10" placeholder="Leave empty to email a link instead"><?= $fb('password') ?>
    <div class="form-text">Empty: the person receives an email link to choose their own password (recommended).</div></div>
  <?php endif ?>
  <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status" <?= $self ? 'disabled' : '' ?>><option value="active" <?= ($u['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= ($u['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option></select>
    <?php if ($self) : ?><input type="hidden" name="status" value="active"><div class="form-text">You cannot suspend yourself.</div><?php endif ?><?= $fb('status') ?></div>
  <div class="mb-3"><label class="form-label">Roles</label><?php foreach ($allRoles as $r) : $can = in_array($r['slug'], $assignable, true) && ! $self; $on = $new ? $r['slug'] === 'user' : in_array($r['slug'], $u['role_slugs'], true); ?>
    <div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="<?= $r['slug'] ?>" id="r<?= $r['slug'] ?>" <?= $on ? 'checked' : '' ?> <?= $can ? '' : 'disabled' ?>><label class="form-check-label" for="r<?= $r['slug'] ?>"><?= esc($r['name']) ?><?= $can ? '' : ' <span class="text-body-secondary small">(locked)</span>' ?></label></div><?php endforeach ?></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="verified" value="1" id="ver" <?= ! $new && $u['email_verified_at'] ? 'checked disabled' : '' ?>><label class="form-check-label" for="ver">Email verified<?= ! $new && $u['email_verified_at'] ? ' on ' . date('M j, Y', strtotime($u['email_verified_at'])) : ' (tick to verify manually)' ?></label></div>
  <div class="d-flex gap-2"><button class="btn btn-success" type="submit"><?= $new ? 'Create user' : 'Save' ?></button><a class="btn btn-link" href="<?= site_url('admin/users') ?>">Cancel</a></div>
</form>
</div>

<?php if (! $new) : ?>
<div class="col-lg-5">
  <div class="card p-4 mb-3">
    <h2 class="h6 fw-bold mb-3">Account</h2>
    <dl class="row small mb-0">
      <dt class="col-5 text-body-secondary fw-normal">Created</dt><dd class="col-7"><?= date('M j, Y', strtotime($u['created_at'])) ?></dd>
      <dt class="col-5 text-body-secondary fw-normal">Last sign-in</dt><dd class="col-7"><?= $u['last_login_at'] ? date('M j, Y H:i', strtotime($u['last_login_at'])) : 'never' ?></dd>
    </dl>
  </div>
  <div class="card p-4 mb-3">
    <h2 class="h6 fw-bold mb-3">Actions</h2>
    <div class="d-grid gap-2">
      <button class="btn btn-outline-primary js-act text-start" data-url="<?= site_url('admin/users/' . $uid . '/reset-link') ?>" data-confirm="Email a password reset link to <?= esc($u['email'], 'attr') ?>?"><i class="bi bi-envelope-arrow-up"></i> Send password reset link</button>
      <?php if (! $u['email_verified_at']) : ?><button class="btn btn-outline-primary js-act text-start" data-url="<?= site_url('admin/users/' . $uid . '/resend-verification') ?>"><i class="bi bi-envelope-check"></i> Resend verification email</button><?php endif ?>
      <?php if (! $self) : ?><button class="btn btn-outline-warning js-act text-start" data-url="<?= site_url('admin/users/' . $uid . '/force-logout') ?>" data-confirm="Sign this user out on all devices?"><i class="bi bi-box-arrow-right"></i> Sign out on all devices</button><?php endif ?>
    </div>
  </div>
  <?php if ($isSuper) : ?>
  <form class="card p-4" action="<?= site_url('admin/users/' . $uid . '/password') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
    <h2 class="h6 fw-bold mb-1">Set a password</h2><p class="small text-body-secondary">Super Admin only. Signs the person out everywhere. The reset link above is safer because you never see the password.</p>
    <div class="mb-3"><input class="form-control" type="password" name="password" minlength="10" autocomplete="new-password" placeholder="New password (10+ characters, letter and number)"><?= $fb('password') ?></div>
    <button class="btn btn-outline-danger" type="submit" data-confirm="Set this password and sign the user out everywhere?">Set password</button>
  </form>
  <?php endif ?>
</div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
