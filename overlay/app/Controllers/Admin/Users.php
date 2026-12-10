<?php

namespace App\Controllers\Admin;

use App\Libraries\AuthMailer;
use App\Libraries\AuthTokens;
use App\Libraries\Dialect;
use App\Libraries\Presence;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Users extends AdminBase
{
    /** Roles seeded by the installer; custom roles created under Roles & Permissions are read from the database. */
    private const ALL_ROLES = ['super_admin', 'administrator', 'editor', 'contributor', 'user'];
    private const PROTECTED = ['super_admin', 'administrator'];

    public function index(): string
    {
        $q      = trim((string) $this->request->getGet('q'));
        $role   = in_array($this->request->getGet('role'), $this->roleSlugs(), true) ? $this->request->getGet('role') : '';
        $status = in_array($this->request->getGet('status'), ['active', 'suspended'], true) ? $this->request->getGet('status') : '';
        $flag   = in_array($this->request->getGet('show'), ['online', 'unverified'], true) ? $this->request->getGet('show') : '';
        $db = Database::connect();
        $cut = Presence::cutoffParam();
        $b  = $db->table('users u')->select('u.id, u.name, u.email, u.phone, u.status, u.email_verified_at, u.last_login_at, u.created_at, p.last_seen_at, a.updated_at AS avatar_at')
            ->select('(CASE WHEN p.last_seen_at >= ' . $db->escape($cut) . ' THEN 1 ELSE 0 END) AS is_online', false)
            ->join('user_presence p', 'p.user_id = u.id', 'left')->join('user_avatars a', 'a.user_id = u.id', 'left')->where('u.deleted_at', null);
        if ($q !== '') { $b->groupStart()->like('u.name', $q, 'both', null, true)->orLike('u.email', $q, 'both', null, true)->orLike('u.phone', $q, 'both', null, true)->groupEnd(); }
        if ($role !== '') { $b->where('EXISTS (SELECT 1 FROM user_roles x JOIN roles y ON y.id = x.role_id WHERE x.user_id = u.id AND y.slug = ' . $db->escape($role) . ')', null, false); }
        if ($status !== '') { $b->where('u.status', $status); }
        if ($flag === 'online') { $b->where('u.status', 'active')->where('p.last_seen_at >=', Presence::cutoffParam()); }
        if ($flag === 'unverified') { $b->where('u.email_verified_at', null); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy($flag === 'online' ? 'p.last_seen_at' : 'u.created_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        $names = [];
        if ($rows) {
            foreach ($db->table('user_roles ur')->select('ur.user_id, r.name')->join('roles r', 'r.id = ur.role_id')->whereIn('ur.user_id', array_column($rows, 'id'))->orderBy('r.name')->get()->getResultArray() as $x) {
                $names[$x['user_id']][] = $x['name'];
            }
        }
        foreach ($rows as &$r) {
            $r['roles']  = implode(', ', $names[$r['id']] ?? []);
            $r['online'] = $r['status'] === 'active' && (int) $r['is_online'] === 1;
        }
        unset($r);
        $counts = $db->query("SELECT count(*) AS total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended,
                              SUM(CASE WHEN email_verified_at IS NULL THEN 1 ELSE 0 END) AS unverified FROM users WHERE deleted_at IS NULL")->getRowArray();
        $counts['online'] = Presence::count();

        return view('admin/users/index', ['title' => 'Manage Users', 'rows' => $rows, 'q' => $q, 'role' => $role, 'status' => $status, 'flag' => $flag, 'roles' => $this->roleSlugs(),
            'counts' => $counts, 'online' => Presence::users(12), 'pager' => $this->pager($total), 'total' => $total]);
    }

    /** JSON for the live "online now" strip (refreshed every minute by the page). */
    public function online(): ResponseInterface
    {
        $users = array_map(static fn ($u) => ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'ago' => human_ago($u['last_seen_at'])], Presence::users(12));

        return $this->response->setJSON(['count' => Presence::count(), 'users' => $users, 'window_minutes' => intdiv(Presence::WINDOW, 60)]);
    }

    public function create(): string
    {
        return view('admin/users/form', ['title' => 'Add user', 'u' => null, 'allRoles' => Database::connect()->query('SELECT slug, name FROM roles ORDER BY name')->getResultArray(),
            'assignable' => $this->assignable(), 'self' => false, 'isSuper' => $this->isSuper()]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[120]', 'email' => 'required|valid_email|max_length[190]',
            'phone' => 'permit_empty|max_length[30]|regex_match[/^\+?[0-9 ()\-]{7,30}$/]', 'password' => 'permit_empty|min_length[10]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'status' => 'required|in_list[active,suspended]'], ['password' => ['regex_match' => 'Use at least one letter and one number.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $users = new UserModel();
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        if ($users->findByEmail($email)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['email' => 'This email is already registered.'], 422);
        }
        $roles = array_values(array_intersect((array) $this->request->getPost('roles'), $this->assignable())) ?: ['user'];
        $pw    = (string) $this->request->getPost('password');
        $id    = uuid_v4();
        $db    = Database::connect();
        $db->transStart();
        $users->insert(['id' => $id, 'name' => trim((string) $this->request->getPost('name')), 'email' => $email, 'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'password_hash' => password_hash($pw !== '' ? $pw : bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'status' => $this->request->getPost('status'),
            'email_verified_at' => $this->request->getPost('verified') === '1' ? Dialect::now() : null]);
        foreach ($roles as $slug) { $users->assignRole($id, $slug); }
        $db->transComplete();
        if (! $db->transStatus()) {
            return $this->done(false, 'Could not create the user.', null, [], 500);
        }
        $this->log('admin.user.created', 'user', $id, ['roles' => $roles]);
        $msg = 'User created.';
        if ($pw === '' || $this->request->getPost('invite') === '1') {
            $this->sendResetLink($id, $email, 259200, true);
            $msg = 'User created. A link to set a password was emailed to ' . $email . '.';
        }

        return $this->done(true, $msg, '/admin/users');
    }

    public function edit(string $id): string
    {
        $u = $this->find($id);
        $this->authorizeTarget($u);

        return view('admin/users/form', ['title' => 'Edit user', 'u' => $u, 'allRoles' => Database::connect()->query('SELECT slug, name FROM roles ORDER BY name')->getResultArray(),
            'assignable' => $this->assignable(), 'self' => $id === session()->get('user_id'), 'isSuper' => $this->isSuper()]);
    }

    public function update(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[120]', 'status' => 'required|in_list[active,suspended]',
            'phone' => 'permit_empty|max_length[30]|regex_match[/^\+?[0-9 ()\-]{7,30}$/]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        // Only a Super Admin may change an email address.
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        $emailChanged = $this->isSuper() && $email !== '' && $email !== mb_strtolower($u['email']);
        if ($emailChanged) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
                return $this->done(false, 'Please fix the highlighted fields.', null, ['email' => 'Enter a valid email address.'], 422);
            }
            if ((new UserModel())->findByEmail($email)) {
                return $this->done(false, 'Please fix the highlighted fields.', null, ['email' => 'This email is already registered.'], 422);
            }
        }
        $self   = $id === session()->get('user_id');
        $db     = Database::connect();
        $status = $this->request->getPost('status');
        $newRoles = array_values(array_intersect((array) $this->request->getPost('roles'), $this->assignable()));
        // Roles the actor is not allowed to touch are kept as they are.
        $keep = array_values(array_diff($u['role_slugs'], $this->assignable()));
        $final = array_values(array_unique([...$keep, ...$newRoles]));

        if ($self && ($status !== 'active' || array_diff($u['role_slugs'], $final))) {
            return $this->done(false, 'You cannot suspend yourself or remove your own roles.', null, [], 422);
        }
        if (in_array('super_admin', $u['role_slugs'], true) && ! in_array('super_admin', $final, true)) {
            $others = $db->query("SELECT count(*) AS n FROM user_roles ur JOIN roles r ON r.id = ur.role_id JOIN users x ON x.id = ur.user_id
                                  WHERE r.slug = 'super_admin' AND x.status = 'active' AND x.deleted_at IS NULL AND x.id <> ?", [$id])->getRow('n');
            if (! $others) { return $this->done(false, 'There must be at least one active Super Admin.', null, [], 422); }
        }
        $db->transStart();
        $db->query('UPDATE users SET name = ?, status = ?, phone = ? WHERE id = ?', [trim($this->request->getPost('name')), $status, trim((string) $this->request->getPost('phone')) ?: null, $id]);
        if ($emailChanged) {
            $db->query('UPDATE users SET email = ?, email_verified_at = NULL WHERE id = ?', [$email, $id]);
        }
        if ($this->request->getPost('verified') === '1') {
            $db->query('UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [Dialect::now(), $id]);
        }
        $db->query('DELETE FROM user_roles WHERE user_id = ?', [$id]);
        foreach ($final as $slug) {
            $rid = $db->table('roles')->select('id')->where('slug', $slug)->get()->getRow('id');
            if ($rid) { $db->query('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', [$id, $rid]); }
        }
        $db->transComplete();
        $this->log('admin.user.updated', 'user', $id, ['status' => $status, 'roles' => $final, 'email_changed' => $emailChanged]);

        return $this->done(true, 'User updated. Changes apply within a minute.', '/admin/users');
    }

    public function delete(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($id === session()->get('user_id')) { return $this->done(false, 'You cannot delete your own account.', null, [], 422); }
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        Database::connect()->query("UPDATE users SET deleted_at = now(), status = 'suspended' WHERE id = ?", [$id]);
        $this->log('admin.user.deleted', 'user', $id);

        return $this->done(true, 'User deleted.');
    }

    /** Emails the person a one-time link to choose a new password. */
    public function resetLink(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        if ($u['status'] !== 'active') { return $this->done(false, 'Activate the account first.', null, [], 422); }
        if (! service('throttler')->check('adm_reset_' . session()->get('user_id'), 20, 600)) { return $this->done(false, 'Too many requests. Wait a few minutes.', null, [], 429); }
        $this->sendResetLink($id, $u['email'], 3600, false);
        $this->log('admin.user.reset_link', 'user', $id);

        return $this->done(true, 'Password reset link sent to ' . $u['email'] . '.');
    }

    public function resendVerification(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        if ($u['email_verified_at']) { return $this->done(true, 'This email is already verified.'); }
        if (! service('throttler')->check('adm_ver_' . session()->get('user_id'), 20, 600)) { return $this->done(false, 'Too many requests. Wait a few minutes.', null, [], 429); }
        $mail = new AuthMailer();
        $mail->send($u['email'], 'Verify your Mziki Library email', $mail->template('Verify your email', 'Please confirm your email address.', 'Verify email',
            site_url('verify-email/' . AuthTokens::issue('email_verifications', $id, 172800))));
        $this->log('admin.user.verification_sent', 'user', $id);

        return $this->done(true, 'Verification email sent.');
    }

    /** Signs the person out on every device (their next request asks them to log in again). */
    public function forceLogout(string $id): ResponseInterface
    {
        $u = $this->find($id);
        if ($id === session()->get('user_id')) { return $this->done(false, 'Use Profile > Devices to sign out your other devices.', null, [], 422); }
        if ($resp = $this->authorizeTarget($u, true)) { return $resp; }
        Database::connect()->query('UPDATE users SET sessions_valid_after = ? WHERE id = ?', [Dialect::now(), $id]);
        Presence::forget($id);
        $this->log('admin.user.forced_logout', 'user', $id);

        return $this->done(true, 'The user will be signed out within a minute.');
    }

    /** Super Admin only: sets a new password directly (all the person\'s sessions end). Prefer the reset link. */
    public function setPassword(string $id): ResponseInterface
    {
        if (! $this->isSuper()) { return $this->done(false, 'Only a Super Admin can set a password.', null, [], 403); }
        $u = $this->find($id);
        if (! $this->validate(['password' => AuthTokens::PW_RULES], ['password' => ['regex_match' => 'Use at least one letter and one number.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        Database::connect()->query('UPDATE users SET password_hash = ?, sessions_valid_after = ? WHERE id = ?',
            [password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT), Dialect::now(), $id]);
        if ($id === session()->get('user_id')) { session()->set('login_at', time()); }
        $this->log('admin.user.password_set', 'user', $id);

        return $this->done(true, 'Password set. Tell ' . $u['name'] . ' to change it after signing in.');
    }

    private function sendResetLink(string $id, string $email, int $ttl, bool $welcome): void
    {
        $token = AuthTokens::issue('password_resets', $id, $ttl, ['ip_address' => $this->request->getIPAddress()]);
        $mail  = new AuthMailer();
        $mail->send($email, ($welcome ? 'Your Mziki Library account' : 'Reset your Mziki Library password'),
            $mail->template($welcome ? 'Your account is ready' : 'Reset your password',
                $welcome ? 'An account was created for you. Choose your password to get started. The link works for ' . intdiv($ttl, 3600) . ' hours.' : 'An administrator sent you this link to choose a new password. It works for 1 hour.',
                'Choose a password', site_url('reset-password/' . $token)));
    }

    /** Roles the current admin may grant: super admins everything, administrators only the lower roles. */
    private function assignable(): array
    {
        if ($this->isSuper()) {
            return $this->roleSlugs();
        }
        // Nobody can hand out more than they hold: a role is assignable only if every permission it carries is one the actor has.
        $mine = (array) session()->get('perms');
        $db   = Database::connect();
        $ok   = [];
        foreach (array_diff($this->roleSlugs(), self::PROTECTED) as $slug) {
            $perms = array_column($db->query('SELECT p.slug FROM roles r JOIN role_permissions rp ON rp.role_id = r.id JOIN permissions p ON p.id = rp.permission_id WHERE r.slug = ?', [$slug])->getResultArray(), 'slug');
            if (! array_diff($perms, $mine)) {
                $ok[] = $slug;
            }
        }

        return $ok;
    }

    /** Built-in roles first, then custom ones by name. */
    private function roleSlugs(): array
    {
        $all = array_column(Database::connect()->query('SELECT slug FROM roles ORDER BY name')->getResultArray(), 'slug');

        return array_values(array_unique(array_merge(array_intersect(self::ALL_ROLES, $all), $all)));
    }

    /** Administrators may not edit Super Admins or other Administrators. */
    private function authorizeTarget(array $u, bool $json = false): ?ResponseInterface
    {
        // Non-super admins cannot touch anyone who holds a role they could not assign themselves (Super Admin, Administrator, or a role with more power than theirs).
        if (! $this->isSuper() && array_diff($u['role_slugs'], $this->assignable()) && $u['id'] !== session()->get('user_id')) {
            if ($json) { return $this->done(false, 'Only a Super Admin can change this account.', null, [], 403); }
            throw PageNotFoundException::forPageNotFound();
        }

        return null;
    }

    private function find(string $id): array
    {
        $db = Database::connect();
        $u  = $db->table('users')->select('id, name, email, phone, status, email_verified_at, last_login_at, created_at')->where(['id' => $id, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $u['role_slugs'] = array_column($db->query('SELECT r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$id])->getResultArray(), 'slug');

        return $u;
    }
}
