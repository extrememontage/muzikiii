<?php

namespace App\Controllers;

use App\Libraries\AuthMailer;
use App\Libraries\AuthTokens;
use App\Libraries\AvatarStorage;
use App\Libraries\Dialect;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;

/** The signed-in person's own profile: details, photo, email, password and "sign out other devices". */
class Profile extends BaseController
{
    private const VERIFY_TTL = 172800;

    public function index(): string
    {
        $db  = Database::connect();
        $uid = (string) session()->get('user_id');
        $u   = $db->table('users')->select('id, name, email, phone, bio, email_verified_at, last_login_at, created_at')->where('id', $uid)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
        $roles = $db->query('SELECT r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.name', [$uid])->getResultArray();
        $stats = $db->query("SELECT (SELECT count(*) FROM music WHERE uploaded_by = ? AND deleted_at IS NULL) AS uploads,
                                    (SELECT count(*) FROM favorites WHERE user_id = ?) AS favourites", [$uid, $uid])->getRowArray();

        return view('profile/index', ['title' => 'My profile', 'u' => $u, 'roles' => array_column($roles, 'name'), 'stats' => $stats, 'avatarV' => session()->get('avatar_v')]);
    }

    public function update(): ResponseInterface
    {
        if ($r = $this->limit()) { return $r; }
        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]|regex_match[/^\+?[0-9 ()\-]{7,30}$/]',
            'bio'   => 'permit_empty|max_length[500]',
        ], ['phone' => ['regex_match' => 'Use digits, spaces and + ( ) - only, for example +254 712 345 678.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $uid  = (string) session()->get('user_id');
        $name = trim((string) $this->request->getPost('name'));
        (new UserModel())->update($uid, ['name' => $name, 'phone' => trim((string) $this->request->getPost('phone')) ?: null, 'bio' => trim((string) $this->request->getPost('bio')) ?: null]);
        session()->set('name', $name);
        $this->log('profile.updated');

        return $this->done(true, 'Profile saved.');
    }

    public function avatar(): ResponseInterface
    {
        if ($r = $this->limit()) { return $r; }
        $file = $this->request->getFile('avatar');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->done(false, 'Choose a photo to upload.', null, ['avatar' => 'No photo received.'], 422);
        }
        if ($file->getSize() > AvatarStorage::MAX_BYTES || ! in_array(strtolower($file->getClientExtension()), AvatarStorage::EXT, true)) {
            return $this->done(false, 'Use a JPG, PNG or WebP photo up to 2 MB.', null, ['avatar' => 'Use a JPG, PNG or WebP photo up to 2 MB.'], 422);
        }
        $uid = (string) session()->get('user_id');
        try {
            AvatarStorage::save($uid, AvatarStorage::process($file->getTempName()));
        } catch (RuntimeException $e) {
            return $this->done(false, $e->getMessage(), null, ['avatar' => $e->getMessage()], 422);
        }
        $v = AvatarStorage::version($uid) ?? time();
        session()->set('avatar_v', $v);
        $this->log('profile.photo_changed');

        return $this->response->setJSON(['ok' => true, 'message' => 'Photo updated.', 'url' => site_url('avatar/' . $uid) . '?v=' . $v]);
    }

    public function removeAvatar(): ResponseInterface
    {
        AvatarStorage::remove((string) session()->get('user_id'));
        session()->remove('avatar_v');
        $this->log('profile.photo_removed');

        return $this->done(true, 'Photo removed.');
    }

    public function avatarImage(string $id): ResponseInterface
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $id)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $row = Database::connect()->query('SELECT mime_type, checksum, file_data FROM user_avatars WHERE user_id = ?', [$id])->getRowArray();
        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }
        $etag = '"' . $row['checksum'] . '"';
        $res  = $this->response->setHeader('ETag', $etag)->setHeader('Cache-Control', 'private, max-age=86400');
        if ($this->request->getHeaderLine('If-None-Match') === $etag) {
            return $res->setStatusCode(304);
        }

        return $res->setContentType('image/jpeg')->setHeader('X-Content-Type-Options', 'nosniff')->setBody(Dialect::blob($row['file_data']));
    }

    public function email(): ResponseInterface
    {
        if ($r = $this->limit('secret')) { return $r; }
        if (! $this->validate(['email' => 'required|valid_email|max_length[190]', 'current_password' => 'required|max_length[200]'])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $users = new UserModel();
        $uid   = (string) session()->get('user_id');
        $me    = $users->find($uid);
        if (! $me || ! password_verify((string) $this->request->getPost('current_password'), $me['password_hash'])) {
            return $this->done(false, 'Your current password is not correct.', null, ['current_password' => 'Wrong password.'], 422);
        }
        $new = mb_strtolower(trim((string) $this->request->getPost('email')));
        if ($new === mb_strtolower($me['email'])) {
            return $this->done(true, 'That is already your email address.');
        }
        if ($users->findByEmail($new)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['email' => 'This email is already registered.'], 422);
        }
        $users->update($uid, ['email' => $new, 'email_verified_at' => null]);
        session()->set(['email' => $new, 'verified' => false]);
        $mail = new AuthMailer();
        $mail->send($new, 'Verify your new Mziki Library email', $mail->template('Verify your new email', 'You changed the email address of your account. Please confirm this address.', 'Verify email',
            site_url('verify-email/' . AuthTokens::issue('email_verifications', $uid, self::VERIFY_TTL))));
        $mail->send($me['email'], 'Your Mziki Library email was changed', $mail->template('Email address changed', 'The email address of your account was changed to ' . $new . '. If this was not you, reset your password immediately.', 'Reset password', site_url('forgot-password')));
        $this->log('profile.email_changed');

        return $this->done(true, 'Email changed. We sent a verification link to the new address.', '/profile');
    }

    public function password(): ResponseInterface
    {
        if ($r = $this->limit('secret')) { return $r; }
        if (! $this->validate(['current_password' => 'required|max_length[200]', 'password' => AuthTokens::PW_RULES, 'password_confirm' => 'required|matches[password]'],
            ['password' => ['regex_match' => 'Use at least one letter and one number.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $users = new UserModel();
        $uid   = (string) session()->get('user_id');
        $me    = $users->find($uid);
        $new   = (string) $this->request->getPost('password');
        if (! $me || ! password_verify((string) $this->request->getPost('current_password'), $me['password_hash'])) {
            return $this->done(false, 'Your current password is not correct.', null, ['current_password' => 'Wrong password.'], 422);
        }
        if (hash_equals((string) $this->request->getPost('current_password'), $new)) {
            return $this->done(false, 'Choose a password different from the current one.', null, ['password' => 'The new password must be different.'], 422);
        }
        $users->update($uid, ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'sessions_valid_after' => Dialect::now()]);
        session()->set('login_at', time());        // this device stays signed in, every other device is signed out
        $mail = new AuthMailer();
        $mail->send($me['email'], 'Your Mziki Library password was changed', $mail->template('Password changed', 'The password of your account was just changed and other devices were signed out. If this was not you, reset your password now.', 'Reset password', site_url('forgot-password')));
        $this->log('profile.password_changed');

        return $this->done(true, 'Password changed. Other devices were signed out.');
    }

    public function signOutOthers(): ResponseInterface
    {
        if ($r = $this->limit('secret')) { return $r; }
        (new UserModel())->update((string) session()->get('user_id'), ['sessions_valid_after' => Dialect::now()]);
        session()->set('login_at', time());
        $this->log('profile.signed_out_others');

        return $this->done(true, 'All other devices were signed out.');
    }

    // ---- helpers ----------------------------------------------------------------

    /** $bucket 'edit' (ordinary changes, 30 per 15 min) or 'secret' (anything that asks for the current password, 10 per 15 min). */
    private function limit(string $bucket = 'edit'): ?ResponseInterface
    {
        $max = $bucket === 'secret' ? 10 : 30;
        if (! service('throttler')->check('profile_' . $bucket . '_' . session()->get('user_id'), $max, 900)) {
            return $this->done(false, 'Too many attempts. Please wait a few minutes.', null, [], 429);
        }

        return null;
    }

    private function log(string $action): void
    {
        Database::connect()->table('activity_logs')->insert(['user_id' => session()->get('user_id'), 'action' => $action, 'entity_type' => 'user',
            'entity_id' => session()->get('user_id'), 'ip_address' => $this->request->getIPAddress(), 'metadata' => '{}']);
    }

    private function done(bool $ok, string $msg, ?string $redirect = null, array $errors = [], int $code = 400): ResponseInterface
    {
        helper('notify');
        if ($redirect) {
            notify($ok ? 'success' : 'warning', $msg);
        }
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($ok ? 200 : $code)->setJSON(['ok' => $ok, 'message' => $msg, 'redirect' => $redirect, 'errors' => $errors]);
        }
        if (! $redirect) {
            notify($ok ? 'success' : 'failure', $msg);
        }

        return redirect()->to($redirect ?? '/profile');
    }
}
