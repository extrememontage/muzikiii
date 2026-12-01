<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card p-3 mb-3 d-flex flex-row flex-wrap gap-2 align-items-start" action="<?= site_url('admin/featured/add') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div><select class="form-select" name="music_id" style="min-width:280px"><option value="">Choose a published song to feature…</option><?php foreach ($available as $a) : ?><option value="<?= $a['id'] ?>"><?= esc($a['title']) ?></option><?php endforeach ?></select><div class="invalid-feedback" data-for="music_id"></div></div>
  <button class="btn btn-success" type="submit"><i class="bi bi-star"></i> Add to featured</button></form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Song</th><th>Composer</th><th class="text-end">Downloads</th><th class="text-end"></th></tr></thead><tbody>
  <?php if (! $featured) : ?><tr><td colspan="4" class="text-center text-body-secondary py-4">No featured songs. The home page shows this list in "Featured music".</td></tr><?php endif ?>
  <?php foreach ($featured as $f) : ?><tr><td><b><?= esc($f['title']) ?></b></td><td><?= esc($f['composer'] ?? '—') ?></td><td class="text-end"><?= number_format((int) $f['download_count']) ?></td>
    <td class="text-end"><button class="btn btn-sm btn-outline-secondary js-act" data-url="<?= site_url('admin/music/' . $f['id'] . '/feature') ?>"><i class="bi bi-star-fill text-warning"></i> Remove</button></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<?= $this->endSection() ?>
