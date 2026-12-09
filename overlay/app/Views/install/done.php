<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Installation</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5" style="max-width:640px">
<?php if ($ok) : ?>
  <div class="alert alert-success"><b>Installed.</b> The installer is now locked.</div>
  <div class="card p-4"><p>Sign in at <a href="<?= site_url('login') ?>">/login</a> with <b><?= esc($adminEmail) ?></b>.</p>
  <?php if ($log !== '') : ?><p>Output (shown once, save it now):</p><pre class="bg-body-secondary p-3 rounded"><?= esc($log) ?></pre><?php endif ?>
  <p class="mb-0 text-danger"><b>Next:</b> delete the <code>INSTALL_TOKEN</code> line from <code>.env</code> and change the admin password.</p></div>
<?php else : ?>
  <div class="alert alert-danger"><b>Installation failed.</b></div><pre class="bg-body-secondary p-3 rounded"><?= esc($log) ?></pre>
  <p>Check the database settings in <code>.env</code>, then reload the install link to try again.</p>
<?php endif ?>
</main></body></html>
