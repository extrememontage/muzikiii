<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<p class="text-body-secondary">Tick the permissions each role should have. Super Admin always has everything. Changes apply to signed-in users within a minute.</p>
<form action="<?= site_url('admin/roles') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0 perm-table">
    <thead><tr><th>Permission</th><?php foreach ($roles as $r) : ?><th class="text-center"><?= esc($r['name']) ?><div class="small fw-normal text-body-secondary"><?= (int) $r['members'] ?> user<?= (int) $r['members'] === 1 ? '' : 's' ?></div></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($perms as $p) : ?><tr><td><b><?= esc($p['name']) ?></b><div class="small text-body-secondary"><?= esc($p['slug']) ?></div></td>
      <?php foreach ($roles as $r) : $super = $r['slug'] === 'super_admin'; ?><td class="text-center"><input class="form-check-input" type="checkbox" <?= $super ? 'checked disabled title="Always granted"' : 'name="perms[' . esc($r['slug'], 'attr') . '][]" value="' . esc($p['slug'], 'attr') . '"' . (! empty($granted[$r['slug']][$p['slug']]) ? ' checked' : '') ?>></td><?php endforeach ?></tr><?php endforeach ?>
  </tbody></table></div></div>
  <div class="mt-3"><button class="btn btn-success" type="submit" data-confirm="Save permission changes for all roles?"><i class="bi bi-check2"></i> Save permissions</button></div>
</form>
<?= $this->endSection() ?>
