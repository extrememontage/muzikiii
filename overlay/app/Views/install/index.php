<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Install</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-5" style="max-width:640px">
<h1 class="h3 fw-bold mb-3">Install Mziki Library</h1>
<div class="card p-4"><p>Database driver: <b><?= esc($driver) ?></b>. This creates all tables and the first Super Admin. It can run only once.</p>
<form method="post" action="<?= site_url('install') ?>"><?= csrf_field() ?><input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo" checked><label class="form-check-label" for="demo">Include sample songs (untick for a clean library)</label></div>
<button class="btn btn-primary">Run installation</button></form></div></main></body></html>
