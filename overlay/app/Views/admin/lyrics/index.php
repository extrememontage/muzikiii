<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 mb-3" method="get"><input class="form-control" style="width:280px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search title or lyrics text"><button class="btn btn-outline-primary">Search</button></form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Song</th><th>Language</th><th class="text-end">Words</th><th>Status</th><th>Updated</th><th class="text-end"></th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="6" class="text-center text-body-secondary py-4">No lyrics found.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><td><b><?= esc($r['title']) ?></b></td><td><?= esc($r['language']) ?></td><td class="text-end"><?= number_format((int) $r['words']) ?></td><td><?= status_badge($r['status']) ?></td>
    <td class="small"><?= date('M j, Y', strtotime($r['updated_at'])) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/music/' . $r['music_id'] . '/edit') ?>"><i class="bi bi-pencil"></i> Edit lyrics</a></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
