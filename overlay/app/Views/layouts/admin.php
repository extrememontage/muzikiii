<?php helper(['ui', 'admin']); $pending = admin_pending_count(); $uri = trim(service('request')->getUri()->getPath(), '/');
// [heading] or [path, icon, label, permission|null, badge?]
$nav = [['Overview'], ['admin', 'bi-speedometer2', 'Dashboard', null], ['Content'],
  ['admin/uploads', 'bi-cloud-upload', 'Uploads', 'music.edit'], ['admin/music', 'bi-music-note-list', 'Manage Music', 'music.edit'], ['admin/lyrics', 'bi-book', 'Lyrics', 'music.edit'], ['admin/documents', 'bi-file-earmark-text', 'Documents', 'documents.manage'],
  ['admin/submissions', 'bi-patch-check', 'Approvals', 'submissions.review', true], ['admin/featured', 'bi-star', 'Featured', 'music.feature'],
  ['Catalog'], ['admin/categories', 'bi-tags', 'Categories', 'categories.manage'], ['admin/catalog/genres', 'bi-vinyl', 'Genres', 'catalog.manage'],
  ['admin/catalog/artists', 'bi-mic', 'Artists', 'catalog.manage'], ['admin/catalog/composers', 'bi-pen', 'Composers', 'catalog.manage'],
  ['Insights'], ['admin/downloads', 'bi-download', 'Downloads', 'reports.view'], ['admin/reports', 'bi-graph-up', 'Reports', 'reports.view'], ['admin/donations', 'bi-heart-pulse', 'Donations', 'donations.manage'], ['admin/logs', 'bi-clock-history', 'Activity Logs', 'logs.view'],
  ['Administration'], ['admin/users', 'bi-people', 'Users', 'users.manage'], ['admin/roles', 'bi-shield-lock', 'Roles & Permissions', 'super_admin_only'],
  ['admin/pages', 'bi-file-richtext', 'Pages', 'settings.manage'], ['admin/settings', 'bi-gear', 'Website Settings', 'settings.manage'],
  ['admin/system', 'bi-key', 'System Settings', 'super_admin_only'],
  ['My account'], ['upload', 'bi-cloud-plus', 'Upload music', null], ['my-uploads', 'bi-folder2-open', 'My uploads', null], ['profile', 'bi-person-circle', 'My profile', null]]; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <meta name="robots" content="noindex,nofollow">
  <title><?= esc($title ?? 'Admin') ?> · Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/admin.css') ?>" rel="stylesheet">
  <script>document.documentElement.dataset.bsTheme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';</script>
</head>
<body>
<div class="adm">
  <aside class="side" id="side">
    <a class="brand" href="<?= site_url('admin') ?>">♪ Mziki<b>Admin</b></a>
    <nav class="nav flex-column side-nav">
      <?php $pendingHeading = null; foreach ($nav as $n) :
        if (count($n) === 1) { $pendingHeading = $n[0]; continue; }
        [$path, $icon, $label, $perm] = $n; $badge = $n[4] ?? false;
        if ($perm === 'super_admin_only' ? ! is_super_admin() : ($perm && ! user_can($perm))) { continue; }
        if ($pendingHeading) : ?><div class="side-h"><?= $pendingHeading ?></div><?php $pendingHeading = null; endif;
        $on = $path === 'admin' ? $uri === 'admin' : ($uri === $path || str_starts_with($uri, $path . '/')); ?>
        <a class="nav-link <?= $on ? 'active' : '' ?>" href="<?= site_url($path) ?>"><i class="bi <?= $icon ?>"></i> <?= esc($label) ?>
          <?php if ($badge && $pending) : ?><span class="badge rounded-pill text-bg-warning ms-auto"><?= $pending ?></span><?php endif ?></a>
      <?php endforeach ?>
    </nav>
    <div class="side-foot">
      <a class="nav-link" href="<?= site_url('/') ?>"><i class="bi bi-box-arrow-up-right"></i> View site</a>
      <form id="logoutForm" action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="nav-link w-100 text-start border-0 bg-transparent"><i class="bi bi-box-arrow-left"></i> Logout</button></form>
    </div>
  </aside>
  <div class="main">
    <header class="top"><button class="btn btn-sm btn-outline-secondary d-lg-none" id="sideBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
      <h1 class="h5 mb-0 fw-bold"><?= esc($title ?? 'Admin') ?></h1>
      <a class="ms-auto small text-body-secondary text-decoration-none d-inline-flex align-items-center gap-2" href="<?= site_url('profile') ?>" title="My profile"><?= my_avatar(28) ?> <?= esc(session()->get('name')) ?></a></header>
    <div class="content"><?= $this->renderSection('content') ?></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
<?= view('partials/notify') ?>
<script src="<?= base_url('assets/js/notify.js') ?>"></script>
<script src="<?= base_url('assets/js/admin.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
