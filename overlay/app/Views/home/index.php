<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php helper('ui');
$section = static function (string $h, array $items, array $favs = []) {
  if (! $items) return '';
  $out = '<h2 class="h4 fw-bold mt-5 mb-3">' . esc($h) . '</h2><div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">';
  foreach ($items as $m) $out .= view('music/_card', ['m' => $m, 'favs' => $favs]);
  return $out . '</div>';
}; ?>
<section class="hero text-center">
  <h1 class="display-5 fw-bold">Discover, Read &amp; Download <span class="text-primary">Music Lyrics</span></h1>
  <p class="lead text-body-secondary mx-auto" style="max-width:640px">A digital library of hymns, gospel and choir music. Read lyrics in a printed-booklet style and download lyrics, sheet music and chord sheets.</p>
  <form action="<?= site_url('music') ?>" method="get" class="searchbar mx-auto my-4"><input class="form-control border-0 bg-transparent" type="search" name="q" placeholder="Search title, composer, artist, lyrics…" aria-label="Search"><button class="btn btn-primary">Search</button></form>
  <div class="d-flex gap-2 justify-content-center flex-wrap"><a class="btn btn-primary btn-lg" href="<?= site_url('music') ?>">Browse Music</a><a class="btn btn-outline-primary btn-lg" href="<?= site_url('upload') ?>">Upload Lyrics</a></div>
</section>

<?= $section('Featured music', $featured) ?>
<?= $section('Popular downloads', $popular) ?>
<?= $section('Recently viewed by you', $viewed) ?>

<h2 class="h4 fw-bold mt-5 mb-3" id="categories">Categories</h2>
<div class="row row-cols-2 row-cols-md-4 g-3">
  <?php foreach ($categories as $c) : [$e, $g] = category_style($c['name']); ?>
    <div class="col"><a class="card text-decoration-none text-reset h-100 mcard" href="<?= site_url('categories/' . $c['slug']) ?>"><div class="cov sm" style="background:linear-gradient(135deg,<?= $g ?>)"><?php if (pg_bool($c['has_image'] ?? false)) : ?><img src="<?= site_url('category-image/' . $c['slug']) ?>" alt="" loading="lazy"><?php endif ?><span><?= $e ?></span></div><div class="p-3"><b><?= esc($c['name']) ?></b><div class="small text-body-secondary"><?= (int) $c['total'] ?> song<?= (int) $c['total'] === 1 ? '' : 's' ?></div></div></a></div>
  <?php endforeach ?>
</div>

<?= $section('Recently added', $recent) ?>

<?php if (setting('donations_enabled', true)) : ?><section class="card don text-center p-5 mt-5"><h2 class="fw-bold">Keep the music free</h2><p class="mb-3">Donations pay for hosting, digitising hymn collections and supporting contributors.</p><div><a class="btn btn-light btn-lg" href="<?= site_url('donate') ?>">Donate Now</a></div></section><?php endif ?>
<?= $this->endSection() ?>
