<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $menus = ['music.edit' => 'Manage Music, Lyrics', 'documents.manage' => 'Documents', 'submissions.review' => 'Submissions', 'music.feature' => 'Featured', 'categories.manage' => 'Categories',
  'catalog.manage' => 'Genres, Artists, Composers', 'reports.view' => 'Downloads, Reports', 'donations.manage' => 'Donations', 'logs.view' => 'Activity Logs', 'users.manage' => 'Users',
  'roles.manage' => 'Roles & Permissions (Super Admin only)', 'settings.manage' => 'Pages, Website Settings']; ?>
<p class="text-body-secondary">Tick the permissions each role should have. Each permission also decides which admin menu items appear (shown under its name). Super Admin always has everything, and <b>System Settings</b> is for Super Admin only. Changes apply to signed-in users within a minute. Give a role to a user on the Users page.</p>
<div class="card mb-3"><div class="card-body">
  <form action="<?= site_url('admin/roles/new') ?>" method="post" data-admin-form novalidate class="row g-2 align-items-start"><?= csrf_field() ?>
    <div class="col-md-4"><input class="form-control" name="name" placeholder="New role name, e.g. Moderator" maxlength="60" required><div class="invalid-feedback"></div></div>
    <div class="col-md-5"><input class="form-control" name="description" placeholder="Description (optional)" maxlength="200"></div>
    <div class="col-md-3"><button class="btn btn-outline-success w-100" type="submit"><i class="bi bi-plus-lg"></i> Add role</button></div>
  </form></div></div>
<form action="<?= site_url('admin/roles') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <?php foreach ($roles as $r) : if ($r['slug'] !== 'super_admin') : ?><input type="hidden" name="shown[]" value="<?= esc($r['slug'], 'attr') ?>"><?php endif; endforeach ?>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0 perm-table">
    <thead><tr><th>Permission</th><?php foreach ($roles as $r) : ?><th class="text-center"><?= esc($r['name']) ?><div class="small fw-normal text-body-secondary"><?= (int) $r['members'] ?> user<?= (int) $r['members'] === 1 ? '' : 's' ?></div><?php if (! in_array($r['slug'], $builtIn, true)) : ?><button type="button" class="btn btn-sm btn-link text-danger p-0 js-act" data-url="<?= site_url('admin/roles/' . $r['id'] . '/delete') ?>" data-confirm="Delete the role <?= esc($r['name'], 'attr') ?>?">Delete</button><?php endif ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($perms as $p) : ?><tr><td><b><?= esc($p['name']) ?></b><div class="small text-body-secondary"><?= esc($p['slug']) ?></div><div class="small text-success"><?= isset($menus[$p['slug']]) ? '<i class="bi bi-list"></i> Menu: ' . esc($menus[$p['slug']]) : 'Action only (no menu item)' ?></div></td>
      <?php foreach ($roles as $r) : $super = $r['slug'] === 'super_admin'; ?><td class="text-center"><input class="form-check-input" type="checkbox" <?= $super ? 'checked disabled title="Always granted"' : 'name="perms[' . esc($r['slug'], 'attr') . '][]" value="' . esc($p['slug'], 'attr') . '"' . (! empty($granted[$r['slug']][$p['slug']]) ? ' checked' : '') ?>></td><?php endforeach ?></tr><?php endforeach ?>
  </tbody></table></div></div>
  <div class="mt-3"><button class="btn btn-success" type="submit" data-confirm="Save permission changes for all roles?"><i class="bi bi-check2"></i> Save permissions</button></div>
</form>
<?= $this->endSection() ?>
