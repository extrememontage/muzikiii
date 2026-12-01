<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-success" href="<?= site_url('admin/pages/new') ?>"><i class="bi bi-plus-lg"></i> Add page</a></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Title</th><th>URL</th><th>Status</th><th>Updated</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $p) : $pub = in_array($p['is_published'], [true, 't'], true); $url = in_array($p['slug'], ['about', 'terms', 'privacy'], true) ? '/' . $p['slug'] : '/page/' . $p['slug']; ?>
    <tr><td><b><?= esc($p['title']) ?></b></td><td class="small"><?= esc($url) ?></td><td><?= status_badge($pub ? 'published' : 'draft') ?></td><td class="small"><?= date('M j, Y', strtotime($p['updated_at'])) ?></td>
      <td class="text-end text-nowrap"><?php if ($pub) : ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= site_url(ltrim($url, '/')) ?>"><i class="bi bi-eye"></i></a><?php endif ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/pages/' . $p['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/pages/' . $p['id'] . '/delete') ?>" data-confirm="Delete this page?"><i class="bi bi-trash"></i></button></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<?= $this->endSection() ?>
