<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="pt-4">
  <h1 class="h2 fw-bold"><?= esc($title) ?></h1>
  <?php if (! empty($desc)) : ?><p class="text-body-secondary"><?= esc($desc) ?></p><?php endif ?>
  <?php if (empty($bare)) : ?>
  <form id="libform" action="<?= esc(current_url(), 'attr') ?>" method="get" class="row g-2 my-3">
    <div class="col-12 col-md-6"><input class="form-control" type="search" name="q" value="<?= esc($f['q'], 'attr') ?>" placeholder="Search title, lyrics, composer, artist, category…" aria-label="Search"></div>
    <?php if (! $fixedCategory) : ?>
    <div class="col-6 col-md-2"><select class="form-select" name="category" aria-label="Category"><option value="">All categories</option>
      <?php foreach ($categories as $c) : ?><option value="<?= esc($c['slug'], 'attr') ?>" <?= $f['category'] === $c['slug'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <?php endif ?>
    <div class="col-6 col-md-2"><select class="form-select" name="language" aria-label="Language"><option value="">Any language</option>
      <?php foreach ($languages as $l) : ?><option <?= $f['language'] === $l ? 'selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select></div>
    <div class="col-12 col-md-2"><select class="form-select" name="sort" aria-label="Sort"><option value="new" <?= $f['sort'] === 'new' ? 'selected' : '' ?>>Latest uploads</option><option value="pop" <?= $f['sort'] === 'pop' ? 'selected' : '' ?>>Most popular</option><option value="az" <?= $f['sort'] === 'az' ? 'selected' : '' ?>>Title A–Z</option></select></div>
  </form>
  <div class="chips mb-3">
    <a class="chip <?= ! $f['category'] ? 'on' : '' ?>" href="<?= site_url('music') ?>">All</a>
    <?php foreach ($categories as $c) : ?><a class="chip <?= $f['category'] === $c['slug'] ? 'on' : '' ?>" href="<?= site_url('categories/' . $c['slug']) ?>"><?= esc($c['name']) ?></a><?php endforeach ?>
  </div>
  <?php endif ?>
  <div id="results"><?= view('music/_grid', ['items' => $items, 'pager' => $pager, 'favs' => $favs]) ?></div>
</div>
<?= $this->endSection() ?>
