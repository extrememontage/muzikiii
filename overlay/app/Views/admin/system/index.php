<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$fb  = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>';
$set = static fn(bool $has) => $has ? 'placeholder="•••••••• (saved, leave blank to keep)"' : 'placeholder="not set"';
$tab = in_array($tab, ['database', 'email', 'mpesa'], true) ? $tab : 'database';
$confirm = '<div class="col-12"><hr class="my-1"><label class="form-label">Your current password *</label><input class="form-control" type="password" name="current_password" autocomplete="current-password" style="max-width:320px"><div class="invalid-feedback" data-for="current_password"></div><div class="form-text">Required to confirm every change.</div></div>';
?>
<?php if (! $writable) : ?><div class="alert alert-danger"><i class="bi bi-lock"></i> The settings file <code><?= esc($envPath) ?></code> is not writable by the web server, so changes cannot be saved. See <b>docs/system-settings.md</b> for the one-line fix.</div><?php endif ?>
<?php if (! $secure && ENVIRONMENT === 'production') : ?><div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> You are not on HTTPS. Credentials typed here would travel unencrypted. Enable HTTPS first.</div><?php endif ?>
<div class="alert alert-info small mb-3"><i class="bi bi-shield-lock"></i> Only Super Admins can open this page. Saved passwords and keys are never shown again. Leave a secret field blank to keep its current value. Changes apply from the next request; the previous file is backed up and can be restored below.</div>

<ul class="nav nav-tabs mb-3" id="sysTabs">
  <li class="nav-item"><button class="nav-link <?= $tab === 'database' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#t-database" type="button"><i class="bi bi-database"></i> Database</button></li>
  <li class="nav-item"><button class="nav-link <?= $tab === 'email' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#t-email" type="button"><i class="bi bi-envelope"></i> Email</button></li>
  <li class="nav-item"><button class="nav-link <?= $tab === 'mpesa' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#t-mpesa" type="button"><i class="bi bi-phone"></i> M-Pesa <?= $mp['ok'] ? '<span class="badge text-bg-success">ready</span>' : '<span class="badge text-bg-secondary">incomplete</span>' ?></button></li>
</ul>

<div class="tab-content" style="max-width:820px">
  <div class="tab-pane fade <?= $tab === 'database' ? 'show active' : '' ?>" id="t-database">
    <form class="card p-4" action="<?= site_url('admin/system/database') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
      <p class="text-body-secondary small">The new settings are tested before they are saved. The target database must already contain the Mziki tables (for example a restored backup).</p>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Database type</label><select class="form-select" name="db_driver" id="dbDriver"><option value="Postgre" <?= $db['driver'] === 'Postgre' ? 'selected' : '' ?>>PostgreSQL</option><option value="MySQLi" <?= $db['driver'] === 'MySQLi' ? 'selected' : '' ?>>MySQL / MariaDB</option></select><?= $fb('db_driver') ?></div>
        <div class="col-md-5"><label class="form-label">Host</label><input class="form-control" name="db_host" value="<?= esc($db['host'], 'attr') ?>"><?= $fb('db_host') ?></div>
        <div class="col-md-3"><label class="form-label">Port</label><input class="form-control" name="db_port" id="dbPort" value="<?= esc($db['port'], 'attr') ?>"><?= $fb('db_port') ?></div>
        <div class="col-md-4"><label class="form-label">Database name</label><input class="form-control" name="db_name" value="<?= esc($db['name'], 'attr') ?>"><?= $fb('db_name') ?></div>
        <div class="col-md-4"><label class="form-label">Username</label><input class="form-control" name="db_user" value="<?= esc($db['user'], 'attr') ?>" autocomplete="off"><?= $fb('db_user') ?></div>
        <div class="col-md-4"><label class="form-label">Password</label><input class="form-control" type="password" name="db_pass" autocomplete="new-password" <?= $set($db['hasPass']) ?>><?= $fb('db_pass') ?></div>
        <?= $confirm ?>
      </div>
      <div class="d-flex flex-wrap gap-2 mt-3"><button type="button" class="btn btn-outline-primary js-test" data-url="<?= site_url('admin/system/test-database') ?>"><i class="bi bi-plug"></i> Test connection</button>
        <button class="btn btn-success" type="submit" data-confirm="Switch the site to these database settings?"><i class="bi bi-check2"></i> Save</button></div>
    </form>
  </div>

  <div class="tab-pane fade <?= $tab === 'email' ? 'show active' : '' ?>" id="t-email">
    <form class="card p-4" action="<?= site_url('admin/system/email') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
      <p class="text-body-secondary small">Used for verification, password reset, review and receipt emails. "Send test email" goes to your own address using what is typed here (nothing is saved).</p>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">From email *</label><input class="form-control" type="email" name="from_email" value="<?= esc($mail['from'], 'attr') ?>"><?= $fb('from_email') ?></div>
        <div class="col-md-6"><label class="form-label">From name</label><input class="form-control" name="from_name" value="<?= esc($mail['fromName'], 'attr') ?>"><?= $fb('from_name') ?></div>
        <div class="col-md-4"><label class="form-label">Method</label><select class="form-select" name="protocol"><?php foreach (['smtp' => 'SMTP (recommended)', 'sendmail' => 'Sendmail', 'mail' => 'PHP mail()'] as $k => $v) : ?><option value="<?= $k ?>" <?= $mail['protocol'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select><?= $fb('protocol') ?></div>
        <div class="col-md-5"><label class="form-label">SMTP host</label><input class="form-control" name="smtp_host" placeholder="smtp.example.com" value="<?= esc($mail['host'], 'attr') ?>"><?= $fb('smtp_host') ?></div>
        <div class="col-md-3"><label class="form-label">Port</label><input class="form-control" name="smtp_port" value="<?= esc($mail['port'], 'attr') ?>"><?= $fb('smtp_port') ?></div>
        <div class="col-md-4"><label class="form-label">Encryption</label><select class="form-select" name="smtp_crypto"><?php foreach (['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None'] as $k => $v) : ?><option value="<?= $k ?>" <?= ($mail['crypto'] ?: 'none') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
        <div class="col-md-4"><label class="form-label">SMTP username</label><input class="form-control" name="smtp_user" autocomplete="off" value="<?= esc($mail['user'], 'attr') ?>"><?= $fb('smtp_user') ?></div>
        <div class="col-md-4"><label class="form-label">SMTP password</label><input class="form-control" type="password" name="smtp_pass" autocomplete="new-password" <?= $set($mail['hasPass']) ?>><?= $fb('smtp_pass') ?>
          <?php if ($mail['hasPass']) : ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_smtp_pass" value="1" id="clrp"><label class="form-check-label small" for="clrp">Remove the saved password</label></div><?php endif ?></div>
        <?= $confirm ?>
      </div>
      <div class="d-flex flex-wrap gap-2 mt-3"><button type="button" class="btn btn-outline-primary js-test" data-url="<?= site_url('admin/system/test-email') ?>"><i class="bi bi-send"></i> Send test email</button>
        <button class="btn btn-success" type="submit"><i class="bi bi-check2"></i> Save</button></div>
    </form>
  </div>

  <div class="tab-pane fade <?= $tab === 'mpesa' ? 'show active' : '' ?>" id="t-mpesa">
    <form class="card p-4" action="<?= site_url('admin/system/mpesa') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
      <p class="text-body-secondary small">Safaricom Daraja credentials for STK Push. Turn M-Pesa on or off for visitors in <a href="<?= site_url('admin/settings') ?>">Website Settings</a>. Guide: docs/donations.md.</p>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Environment</label><select class="form-select" name="mpesa_env"><option value="sandbox" <?= $mp['env'] === 'sandbox' ? 'selected' : '' ?>>Sandbox (testing)</option><option value="production" <?= $mp['env'] === 'production' ? 'selected' : '' ?>>Production (real money)</option></select><?= $fb('mpesa_env') ?></div>
        <div class="col-md-4"><label class="form-label">Shortcode (Paybill/Till)</label><input class="form-control" name="shortcode" value="<?= esc($mp['shortcode'], 'attr') ?>"><?= $fb('shortcode') ?></div>
        <div class="col-md-4"><label class="form-label">Transaction type</label><select class="form-select" name="transaction_type"><option value="CustomerPayBillOnline" <?= $mp['ttype'] === 'CustomerPayBillOnline' ? 'selected' : '' ?>>Paybill</option><option value="CustomerBuyGoodsOnline" <?= $mp['ttype'] === 'CustomerBuyGoodsOnline' ? 'selected' : '' ?>>Till (Buy Goods)</option></select><?= $fb('transaction_type') ?></div>
        <div class="col-md-6"><label class="form-label">Consumer key</label><input class="form-control" type="password" name="consumer_key" autocomplete="off" <?= $set($mp['hasKey']) ?>><?= $fb('consumer_key') ?></div>
        <div class="col-md-6"><label class="form-label">Consumer secret</label><input class="form-control" type="password" name="consumer_secret" autocomplete="off" <?= $set($mp['hasSecret']) ?>><?= $fb('consumer_secret') ?></div>
        <div class="col-md-6"><label class="form-label">Passkey</label><input class="form-control" type="password" name="passkey" autocomplete="off" <?= $set($mp['hasPasskey']) ?>><?= $fb('passkey') ?></div>
        <div class="col-md-6"><label class="form-label">Till number (only for Till; "PartyB")</label><input class="form-control" name="party_b" value="<?= esc($mp['partyB'], 'attr') ?>"><?= $fb('party_b') ?></div>
        <div class="col-md-8"><label class="form-label">Callback secret (24+ letters/numbers)</label>
          <div class="input-group"><input class="form-control" type="password" name="callback_secret" id="cbSecret" autocomplete="off" <?= $set($mp['hasCb']) ?>><button class="btn btn-outline-secondary" type="button" id="genCb">Generate</button></div><?= $fb('callback_secret') ?>
          <div class="form-text">Becomes part of the address Safaricom calls. Generating a new one replaces the old one when you save.</div></div>
        <div class="col-md-4"><label class="form-label">Public callback base address</label><input class="form-control" name="callback_url" placeholder="blank = site address" value="<?= esc($mp['callbackUrl'], 'attr') ?>"><?= $fb('callback_url') ?></div>
        <div class="col-12"><label class="form-label">Allowed Safaricom IPs (optional, comma separated)</label><input class="form-control" name="allowed_ips" value="<?= esc($mp['ips'], 'attr') ?>"><?= $fb('allowed_ips') ?></div>
        <?= $confirm ?>
      </div>
      <div class="border rounded p-3 mt-3"><div class="fw-semibold mb-1"><i class="bi bi-phone"></i> Prompt not arriving? Send a test</div>
        <div class="small text-body-secondary mb-2">Sends a real KES 1 STK Push using the values typed above (nothing is saved). It shows exactly what Safaricom answers. In Sandbox no real phone is ever prompted.</div>
        <div class="input-group" style="max-width:420px"><input class="form-control" name="test_phone" placeholder="Your number, e.g. 0712 345 678" inputmode="tel" autocomplete="off"><button type="button" class="btn btn-outline-primary js-test" data-url="<?= site_url('admin/system/test-stk') ?>"><i class="bi bi-send"></i> Send test prompt</button></div></div>
      <div class="d-flex flex-wrap gap-2 mt-3"><button type="button" class="btn btn-outline-primary js-test" data-url="<?= site_url('admin/system/test-mpesa') ?>"><i class="bi bi-patch-check"></i> Test key and secret</button>
        <button class="btn btn-success" type="submit"><i class="bi bi-check2"></i> Save</button></div>
      <div class="diag alert alert-secondary small mt-3 mb-0 d-none"></div>
    </form>
  </div>
</div>

<div class="card p-3 mt-4" style="max-width:820px"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div><b>Undo</b><div class="small text-body-secondary"><?= $backups ? 'Latest backup: ' . esc($backups[0]) . ' (' . count($backups) . ' kept)' : 'No backups yet. One is made before every change.' ?></div></div>
  <?php if ($backups) : ?><form action="<?= site_url('admin/system/revert') ?>" method="post" data-admin-form class="d-flex gap-2 align-items-center"><?= csrf_field() ?>
    <input class="form-control form-control-sm" type="password" name="current_password" placeholder="Your password" autocomplete="current-password" style="width:170px"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Restore the previous settings file?">Restore previous</button></form><?php endif ?></div>
  <div class="small text-body-secondary mt-2">If a bad change ever makes the site unreachable, run <code>php spark env:restore</code> on the server.</div></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script>
document.querySelectorAll('.js-test').forEach(b => b.addEventListener('click', async () => {
  b.disabled = true;
  const box = b.closest('form').querySelector('.diag');
  try {
    const d = await api(b.dataset.url, { method: 'POST', body: new FormData(b.closest('form')) }); notify(d.ok ? 'success' : 'failure', d.message);
    if (box) { box.classList.toggle('d-none', !(d.details && d.details.length)); box.replaceChildren(...(d.details || []).map(t => { const p = document.createElement('div'); p.className = 'mb-1'; p.textContent = t; return p; })); }
  } catch (e) {}
  b.disabled = false;
}));
document.getElementById('genCb')?.addEventListener('click', () => {
  const a = new Uint8Array(16); crypto.getRandomValues(a);
  const i = document.getElementById('cbSecret'); i.type = 'text'; i.value = Array.from(a, x => x.toString(16).padStart(2, '0')).join('');
  notify('info', 'Generated. Save to apply it.');
});
document.getElementById('dbDriver')?.addEventListener('change', e => { const p = document.getElementById('dbPort'); if (['5432', '3306', ''].includes(p.value)) p.value = e.target.value === 'MySQLi' ? '3306' : '5432'; });
</script><?= $this->endSection() ?>
