<?php helper('ui'); $uid = session()->get('user_id'); $metaDesc ??= 'Discover, read and download music lyrics, sheet music and chord sheets.'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <title><?= esc($title ?? 'Mziki Library') ?> · <?= esc(setting('site_name', 'Mziki Library')) ?></title>
  <meta name="description" content="<?= esc($metaDesc, 'attr') ?>">
  <link rel="canonical" href="<?= esc(current_url(), 'attr') ?>">
  <meta property="og:title" content="<?= esc($title ?? 'Mziki Library', 'attr') ?>"><meta property="og:description" content="<?= esc($metaDesc, 'attr') ?>"><meta property="og:type" content="website">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/site.css') ?>" rel="stylesheet">
  <script>
    document.documentElement.dataset.bsTheme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    try { document.documentElement.dataset.design = localStorage.getItem('design') || 'glass'; } catch (e) { document.documentElement.dataset.design = 'glass'; }
  </script>
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav container mt-2">
  <a class="navbar-brand logo" href="<?= site_url('/') ?>">♪ Mziki<b>Library</b></a>
  <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nv" aria-label="Menu"><i class="bi bi-list fs-3"></i></button>
  <div class="collapse navbar-collapse" id="nv">
    <ul class="navbar-nav me-auto">
      <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>">Home</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= site_url('music') ?>">Browse Music</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>#categories">Categories</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= site_url('music?sort=new') ?>">Recently Added</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= site_url('about') ?>">About</a></li>
      <?php if (setting('donations_enabled', true)) : ?><li class="nav-item"><a class="nav-link" href="<?= site_url('donate') ?>">Donate</a></li><?php endif ?>
    </ul>
    <div class="d-flex gap-2 align-items-center flex-wrap">
      <button class="btn btn-sm btn-outline-primary" id="designBtn" type="button" title="Switch design"><i class="bi bi-palette"></i> <span>Design</span></button>
      <?php if ($uid) : helper('admin'); if (has_admin_access()) : ?>
        <a class="btn btn-sm btn-dark" href="<?= site_url('admin') ?>"><i class="bi bi-speedometer2"></i> Admin</a>
      <?php endif ?>
        <a class="btn btn-sm btn-success" href="<?= site_url('upload') ?>"><i class="bi bi-cloud-arrow-up"></i> Upload Music</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('my-uploads') ?>">My Uploads</a>
        <a class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2" href="<?= site_url('profile') ?>" title="My profile"><?= my_avatar(22) ?> <span class="d-none d-xl-inline">Profile</span></a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('favorites') ?>" title="Favourites"><i class="bi bi-heart"></i></a>
        <form id="logoutForm" action="<?= site_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" title="<?= esc(session()->get('name'), 'attr') ?>">Logout</button></form>
      <?php else : ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('login') ?>">Login</a>
        <?php if (setting('allow_registration', true)) : ?><a class="btn btn-sm btn-success" href="<?= site_url('register') ?>">Sign Up</a><?php endif ?>
      <?php endif ?>
    </div>
  </div>
</nav>

<?php if ($uid && ! session()->get('verified')) : ?>
  <div class="container mt-3"><div class="alert alert-info d-flex flex-wrap gap-2 justify-content-between align-items-center mb-0">
    <span><i class="bi bi-envelope"></i> Please verify your email address to unlock uploads.</span>
    <button class="btn btn-sm btn-primary" id="resendBtn" type="button">Resend email</button></div></div>
<?php endif ?>

<main class="container pb-5"><?= $this->renderSection('content') ?></main>

<footer class="site-foot text-center py-4">
  <div class="container">
    <a href="<?= site_url('about') ?>">About</a><a href="mailto:<?= esc(setting('contact_email') ?: env('CONTACT_EMAIL', 'hello@example.org'), 'attr') ?>">Contact</a><a href="<?= site_url('terms') ?>">Terms</a><a href="<?= site_url('privacy') ?>">Privacy Policy</a>
    <p class="mb-0 mt-2 small"><?= esc(setting('footer_text') ?: '© ' . date('Y') . ' ' . setting('site_name', 'Mziki Library') . '. All rights reserved.') ?></p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
<?= view('partials/notify') ?>
<script src="<?= base_url('assets/js/notify.js') ?>"></script>
<script src="<?= base_url('assets/js/site.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
