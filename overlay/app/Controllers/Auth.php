<?php

namespace App\Controllers;

use App\Libraries\Dialect;
use App\Libraries\AuthMailer;
use App\Libraries\AuthTokens;
use App\Libraries\Presence;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Auth extends BaseController
{
    private const RESET_TTL  = 3600;    // 1 hour
    private const VERIFY_TTL = 172800;  // 2 days
    private const PW_RULES   = AuthTokens::PW_RULES;

    public function login(): string    { return view('auth/index', ['title' => 'Log in', 'mode' => 'login']); }
    public function register(): string { return view('auth/index', ['title' => 'Create account', 'mode' => 'signup']); }
    public function forgot(): string   { return view('auth/forgot', ['title' => 'Forgot password']); }

    public function attemptLogin(): ResponseInterface
    {
        if (! service('throttler')->check('login_' . md5($this->request->getIPAddress()), (int) env('auth.loginPerMinute', 8), MINUTE)) {
            return $this->done(false, 'Too many attempts. Please wait a minute and try again.', null, [], 429);
        }
        if (! $this->validate(['email' => 'required|valid_email|max_length[190]', 'password' => 'required|max_length[200]'])) {
            return $this->done(false, 'Enter a valid email and password.', null, $this->validator->getErrors(), 422);
        }
        if (! service('throttler')->check('loginacct_' . md5(mb_strtolower(trim((string) $this->request->getPost('email')))), (int) env('auth.accountAttempts', 6), 900)) {
            return $this->done(false, 'Too many attempts for this account. Please wait 15 minutes or reset your password.', null, [], 429);
        }
        $users = new UserModel();
        $user  = $users->findByEmail($this->request->getPost('email'));
        $pw    = (string) $this->request->getPost('password');
        // Always run a hash check so response time does not reveal whether the email exists.
        $valid = password_verify($pw, $user['password_hash'] ?? password_hash('timing-guard', PASSWORD_DEFAULT));

        if (! $user || ! $valid) {
            $this->log('login.failed', null, ['email' => mb_substr((string) $this->request->getPost('email'), 0, 190)]);

            return $this->done(false, 'Invalid email or password.', null, [], 401);
        }
        if ($user['status'] !== 'active') {
            return $this->done(false, 'This account is not active. Please contact support.', null, [], 403);
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->update($user['id'], ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
        }
        $this->startSession($user, $users);
        $users->update($user['id'], ['last_login_at' => Dialect::now()]);
        $this->log('login.success', $user['id']);

        return $this->done(true, 'Welcome back, ' . $user['name'] . '!', $this->intended());
    }

    public function attemptRegister(): ResponseInterface
    {
        helper('ui');
        if (! setting('allow_registration', true)) {
            return $this->done(false, 'Registration is currently closed.', null, [], 403);
        }
        if (! service('throttler')->check('reg_' . md5($this->request->getIPAddress()), 5, HOUR)) {
            return $this->done(false, 'Too many sign-ups from this network. Try again later.', null, [], 429);
        }
        $rules = ['name' => 'required|min_length[2]|max_length[120]', 'email' => 'required|valid_email|max_length[190]',
            'password' => self::PW_RULES, 'password_confirm' => 'required|matches[password]', 'terms' => 'required'];
        $msgs = ['password' => ['regex_match' => 'Use at least one letter and one number.'], 'terms' => ['required' => 'Please accept the terms.']];
        if (! $this->validate($rules, $msgs)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $users = new UserModel();
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        if ($users->findByEmail($email)) {
            return $this->done(false, 'Please fix the highlighted fields.', null, ['email' => 'This email is already registered.'], 422);
        }
        helper('uuid');
        $id = uuid_v4();
        $db = Database::connect();
        $db->transStart();
        $users->insert(['id' => $id, 'name' => trim((string) $this->request->getPost('name')), 'email' => $email,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT), 'status' => 'active']);
        $users->assignRole($id, 'user');
        $token = $this->issueToken('email_verifications', $id, self::VERIFY_TTL);
        $db->transComplete();
        if (! $db->transStatus()) {
            return $this->done(false, 'Could not create your account. Please try again.', null, [], 500);
        }
        $this->sendVerification($email, $token);
        $this->log('register', $id);
        $this->startSession($users->find($id), $users);

        return $this->done(true, 'Account created! Check your email to verify your address.', '/');
    }

    public function verifyEmail(string $token): ResponseInterface
    {
        helper('notify');
        $row = $this->consumeToken('email_verifications', $token);
        if (! $row) {
            notify_error('This verification link is invalid or has expired.');

            return redirect()->to(session()->get('user_id') ? '/' : '/login');
        }
        (new UserModel())->update($row['user_id'], ['email_verified_at' => Dialect::now()]);
        Database::connect()->table('email_verifications')->where('id', $row['id'])->update(['used_at' => Dialect::now()]);
        if (session()->get('user_id') === $row['user_id']) {
            session()->set('verified', true);
        }
        $this->log('email.verified', $row['user_id']);
        notify_success('Email verified. Thank you!');

        return redirect()->to(session()->get('user_id') ? '/' : '/login');
    }

    public function resendVerification(): ResponseInterface
    {
        $uid = session()->get('user_id');
        if (! service('throttler')->check('resend_' . $uid, 3, HOUR)) {
            return $this->done(false, 'Please wait before requesting another email.', null, [], 429);
        }
        $user = (new UserModel())->find($uid);
        if (! $user || $user['email_verified_at']) {
            return $this->done(true, 'Your email is already verified.');
        }
        $this->sendVerification($user['email'], $this->issueToken('email_verifications', $uid, self::VERIFY_TTL));

        return $this->done(true, 'Verification email sent.');
    }

    public function attemptForgot(): ResponseInterface
    {
        $ip = $this->request->getIPAddress();
        if (! service('throttler')->check('forgot_' . md5($ip), 5, HOUR)) {
            return $this->done(false, 'Too many requests. Please try again later.', null, [], 429);
        }
        if (! $this->validate(['email' => 'required|valid_email|max_length[190]'])) {
            return $this->done(false, 'Enter a valid email address.', null, $this->validator->getErrors(), 422);
        }
        $user = (new UserModel())->findByEmail($this->request->getPost('email'));
        if ($user && $user['status'] === 'active') {
            $token = $this->issueToken('password_resets', $user['id'], self::RESET_TTL, ['ip_address' => $ip]);
            $mail  = new AuthMailer();
            $mail->send($user['email'], 'Reset your Mziki Library password',
                $mail->template('Reset your password', 'We received a request to reset your password. This link works for 1 hour.', 'Choose a new password', site_url('reset-password/' . $token)));
            $this->log('password.reset_requested', $user['id']);
        }

        // Same response whether or not the account exists (prevents email enumeration).
        return $this->done(true, 'If that email is registered, a reset link is on its way.');
    }

    public function reset(string $token)
    {
        helper('notify');
        if (! $this->peekToken('password_resets', $token)) {
            notify_error('That reset link is invalid or has expired. Please request a new one.');

            return redirect()->to('/forgot-password');
        }

        return view('auth/reset', ['title' => 'Choose a new password', 'token' => $token]);
    }

    public function attemptReset(): ResponseInterface
    {
        if (! $this->validate(['token' => 'required|exact_length[64]|alpha_numeric', 'password' => self::PW_RULES, 'password_confirm' => 'required|matches[password]'],
            ['password' => ['regex_match' => 'Use at least one letter and one number.']])) {
            return $this->done(false, 'Please fix the highlighted fields.', null, $this->validator->getErrors(), 422);
        }
        $row = $this->consumeToken('password_resets', (string) $this->request->getPost('token'));
        if (! $row) {
            return $this->done(false, 'That reset link is invalid or has expired.', '/forgot-password', [], 400);
        }
        $db = Database::connect();
        $db->transStart();
        (new UserModel())->update($row['user_id'], ['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT), 'sessions_valid_after' => Dialect::now()]);
        $db->table('password_resets')->where('user_id', $row['user_id'])->where('used_at', null)->update(['used_at' => Dialect::now()]);
        $db->transComplete();
        $this->log('password.reset', $row['user_id']);
        helper('notify');
        notify_success('Password updated. You can log in now.');

        return $this->done(true, 'Password updated. Redirecting to login…', '/login');
    }

    public function logout(): ResponseInterface
    {
        $this->log('logout', session()->get('user_id'));
        if ($uid = session()->get('user_id')) { Presence::forget($uid); }
        session()->destroy();

        return redirect()->to('/login');
    }

    // ---- helpers ----------------------------------------------------------------

    private function done(bool $ok, string $msg, ?string $redirect = null, array $errors = [], int $code = 400): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($ok ? 200 : $code)->setJSON(['ok' => $ok, 'message' => $msg, 'redirect' => $redirect, 'errors' => $errors]);
        }
        helper('notify');
        notify($ok ? 'success' : 'failure', $msg);

        return $ok ? redirect()->to($redirect ?? '/') : redirect()->back()->withInput();
    }

    private function startSession(array $user, UserModel $users): void
    {
        session()->regenerate(true);
        session()->set(['user_id' => $user['id'], 'name' => $user['name'], 'email' => $user['email'],
            'roles' => $users->roleSlugs($user['id']), 'verified' => $user['email_verified_at'] !== null, 'guard_at' => 0, 'login_at' => time(), 'seen_at' => 0, 'avatar_v' => \App\Libraries\AvatarStorage::version($user['id'])]);
    }

    private function intended(): string
    {
        $to = session()->get('redirect_url');
        session()->remove('redirect_url');

        if (is_string($to) && str_starts_with($to, '/') && ! str_starts_with($to, '//')) {
            return $to;
        }

        // Staff land in the admin panel; everyone else on the home page.
        return array_intersect((array) session()->get('roles'), ['super_admin', 'administrator', 'editor']) ? '/admin' : '/';
    }

    private function issueToken(string $table, string $userId, int $ttl, array $extra = []): string
    {
        return AuthTokens::issue($table, $userId, $ttl, $extra);
    }

    private function peekToken(string $table, string $raw): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $raw)) {
            return null;
        }

        return Database::connect()->table($table)->where('token_hash', hash('sha256', $raw))->where('used_at', null)->where('expires_at >', Dialect::now())->get()->getRowArray();
    }

    private function consumeToken(string $table, string $raw): ?array
    {
        return $this->peekToken($table, $raw);
    }

    private function sendVerification(string $to, string $token): void
    {
        $mail = new AuthMailer();
        $mail->send($to, 'Verify your Mziki Library email',
            $mail->template('Verify your email', 'Welcome to Mziki Library! Please confirm your email address.', 'Verify email', site_url('verify-email/' . $token)));
    }

    private function log(string $action, ?string $userId, array $meta = []): void
    {
        Database::connect()->table('activity_logs')->insert(['user_id' => $userId, 'action' => $action,
            'ip_address' => $this->request->getIPAddress(), 'metadata' => json_encode($meta)]);
    }
}
