<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

// Public site (Phase 5)
$routes->get('/', 'Home::index');
$routes->get('health', 'Home::health');
$routes->get('music', 'Music::index');
$routes->get('music/(:segment)/cover', 'Music::cover/$1');
$routes->get('music/(:segment)/download-all', 'Documents::downloadAll/$1');
$routes->get('lyrics/(:segment)', 'Lyrics::show/$1');
$routes->get('lyrics/(:segment)/pdf', 'Lyrics::pdf/$1');
$routes->get('documents/(:segment)/download', 'Documents::download/$1');
$routes->get('documents/(:segment)/preview', 'Documents::preview/$1');
$routes->get('music/(:segment)', 'Music::show/$1');
$routes->post('music/(:segment)/favorite', 'Music::favorite/$1', ['filter' => 'auth']);
$routes->get('categories/(:segment)', 'Music::category/$1');
$routes->get('category-image/(:segment)', 'Music::categoryImage/$1');
$routes->get('favorites', 'Music::favorites', ['filter' => 'auth']);
$routes->get('about', 'Pages::show/about');
$routes->get('terms', 'Pages::show/terms');
$routes->get('privacy', 'Pages::show/privacy');
$routes->get('page/(:segment)', 'Pages::show/$1');
$routes->get('donate', 'Donations::index');
$routes->post('donate', 'Donations::submit');
$routes->get('donate/status/(:segment)', 'Donations::status/$1');
$routes->post('donations/callback/(:segment)', 'Donations::callback/$1');
$routes->get('sitemap.xml', 'Seo::sitemap');
$routes->get('robots.txt', 'Seo::robots');

// One-time browser installer (needs INSTALL_TOKEN in .env; locks itself afterwards)
$routes->get('install/(:segment)', 'Install::index/$1');
$routes->post('install', 'Install::run');

// Authentication (Phase 4)
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('register', 'Auth::register');
    $routes->post('register', 'Auth::attemptRegister');
    $routes->get('forgot-password', 'Auth::forgot');
    $routes->post('forgot-password', 'Auth::attemptForgot');
});
$routes->get('reset-password/(:segment)', 'Auth::reset/$1');
$routes->post('reset-password', 'Auth::attemptReset');
$routes->get('verify-email/(:segment)', 'Auth::verifyEmail/$1');
$routes->post('logout', 'Auth::logout', ['filter' => 'auth']);
$routes->post('resend-verification', 'Auth::resendVerification', ['filter' => 'auth']);

// Uploads (Phase 7), signed-in users with a verified email
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('upload', 'Upload::create');
    $routes->post('upload', 'Upload::store');
    $routes->get('my-uploads', 'Upload::mine');
    $routes->post('upload/documents/(:segment)/delete', 'Upload::deleteDocument/$1');
    $routes->get('upload/(:segment)/edit', 'Upload::edit/$1');
    $routes->post('upload/(:segment)/submit', 'Upload::submit/$1');
    $routes->post('upload/(:segment)/delete', 'Upload::delete/$1');
    $routes->post('upload/(:segment)', 'Upload::update/$1');

    // Profile
    $routes->get('profile', 'Profile::index');
    $routes->post('profile', 'Profile::update');
    $routes->post('profile/avatar', 'Profile::avatar');
    $routes->post('profile/avatar/remove', 'Profile::removeAvatar');
    $routes->post('profile/email', 'Profile::email');
    $routes->post('profile/password', 'Profile::password');
    $routes->post('profile/sign-out-others', 'Profile::signOutOthers');
    $routes->get('avatar/(:segment)', 'Profile::avatarImage/$1');
});

// Admin panel: every group is guarded by a permission (editable under Roles & Permissions), so custom roles work too.
// Built-in roles keep their old access: Editor and Administrator hold these permissions by default; Super Admin always passes.
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'perm:music.edit,documents.manage,submissions.review,music.feature,categories.manage,catalog.manage,reports.view,donations.manage,logs.view,users.manage,roles.manage,settings.manage'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');
});
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'perm:music.edit'], static function ($routes) {
    $routes->get('uploads', 'Uploads::index');
    $routes->get('music', 'Music::index');
    $routes->get('music/new', 'Music::create');
    $routes->post('music', 'Music::store');
    $routes->get('music/(:segment)/edit', 'Music::edit/$1');
    $routes->post('music/(:segment)/(publish|unpublish|feature|delete)', 'Music::action/$1/$2');
    $routes->post('music/(:segment)', 'Music::update/$1');
    $routes->post('documents/(:segment)/replace', 'Music::replaceDocument/$1');
    $routes->post('documents/(:segment)/delete', 'Music::deleteDocument/$1');
});
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'perm:submissions.review'], static function ($routes) {
    $routes->get('approvals', static fn () => redirect()->to(site_url('admin/submissions')));
    $routes->get('submissions', 'Submissions::index');
    $routes->post('submissions/bulk', 'Submissions::bulk');
    $routes->get('submissions/(:segment)', 'Submissions::review/$1');
    $routes->post('submissions/(:segment)/decide', 'Submissions::decide/$1');
});
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'perm:categories.manage'], static function ($routes) {
    $routes->get('categories', 'Categories::index');
    $routes->get('categories/new', 'Categories::create');
    $routes->post('categories', 'Categories::store');
    $routes->get('categories/(:segment)/edit', 'Categories::edit/$1');
    $routes->post('categories/(:segment)/toggle', 'Categories::toggle/$1');
    $routes->post('categories/(:segment)/delete', 'Categories::delete/$1');
    $routes->post('categories/(:segment)', 'Categories::update/$1');
});

// Admin part 2: each group is guarded by a permission (editable in Roles & Permissions); super_admin always passes
$adm = ['namespace' => 'App\Controllers\Admin'];
$routes->group('admin', $adm + ['filter' => 'perm:users.manage'], static function ($routes) {
    $routes->get('users', 'Users::index');
    $routes->get('users/online', 'Users::online');
    $routes->get('users/new', 'Users::create');
    $routes->post('users', 'Users::store');
    $routes->get('users/(:segment)/edit', 'Users::edit/$1');
    $routes->post('users/(:segment)/delete', 'Users::delete/$1');
    $routes->post('users/(:segment)/reset-link', 'Users::resetLink/$1');
    $routes->post('users/(:segment)/resend-verification', 'Users::resendVerification/$1');
    $routes->post('users/(:segment)/force-logout', 'Users::forceLogout/$1');
    $routes->post('users/(:segment)/password', 'Users::setPassword/$1');
    $routes->post('users/(:segment)', 'Users::update/$1');
});
$routes->group('admin', $adm + ['filter' => 'perm:catalog.manage'], static function ($routes) {
    $t = '(genres|artists|composers)';
    $routes->get("catalog/$t", 'Catalog::index/$1');
    $routes->get("catalog/$t/new", 'Catalog::create/$1');
    $routes->post("catalog/$t", 'Catalog::store/$1');
    $routes->get("catalog/$t/(:segment)/edit", 'Catalog::edit/$1/$2');
    $routes->post("catalog/$t/(:segment)/delete", 'Catalog::delete/$1/$2');
    $routes->post("catalog/$t/(:segment)", 'Catalog::update/$1/$2');
});
$routes->group('admin', $adm + ['filter' => 'perm:documents.manage'], static function ($routes) {
    $routes->get('documents', 'Documents::index');
    $routes->post('documents/(:segment)/visibility', 'Documents::visibility/$1');
});
$routes->group('admin', $adm + ['filter' => 'perm:music.edit'], static function ($routes) {
    $routes->get('lyrics', 'Lyrics::index');
});
$routes->group('admin', $adm + ['filter' => 'perm:music.feature'], static function ($routes) {
    $routes->get('featured', 'Featured::index');
    $routes->post('featured/add', 'Featured::add');
});
$routes->group('admin', $adm + ['filter' => 'perm:reports.view'], static function ($routes) {
    $routes->get('downloads', 'Downloads::index');
    $routes->get('downloads/export', 'Downloads::export');
    $routes->get('reports', 'Reports::index');
});
// Roles and permissions: Super Admin only. A role that could edit roles could grant itself everything.
$routes->group('admin', $adm + ['filter' => 'role:super_admin'], static function ($routes) {
    $routes->get('roles', 'Roles::index');
    $routes->post('roles', 'Roles::save');
    $routes->post('roles/new', 'Roles::create');
    $routes->post('roles/(:segment)/delete', 'Roles::delete/$1');
});
$routes->group('admin', $adm + ['filter' => 'perm:settings.manage'], static function ($routes) {
    $routes->get('settings', 'Settings::index');
    $routes->post('settings', 'Settings::save');
    $routes->get('pages', 'Pages::index');
    $routes->get('pages/new', 'Pages::create');
    $routes->post('pages', 'Pages::store');
    $routes->get('pages/(:segment)/edit', 'Pages::edit/$1');
    $routes->post('pages/(:segment)/delete', 'Pages::delete/$1');
    $routes->post('pages/(:segment)', 'Pages::update/$1');
});
$routes->group('admin', $adm + ['filter' => 'perm:donations.manage'], static function ($routes) {
    $routes->get('donations', 'Donations::index');
    $routes->get('donations/new', 'Donations::create');
    $routes->get('donations/export', 'Donations::export');
    $routes->post('donations', 'Donations::store');
    $routes->get('donations/(:segment)', 'Donations::show/$1');
    $routes->post('donations/(:segment)/verify', 'Donations::verify/$1');
    $routes->post('donations/(:segment)/cancel', 'Donations::cancel/$1');
});
$routes->group('admin', $adm + ['filter' => 'role:super_admin'], static function ($routes) {
    $routes->get('system', 'System::index');
    $routes->post('system/database', 'System::saveDatabase');
    $routes->post('system/email', 'System::saveEmail');
    $routes->post('system/mpesa', 'System::saveMpesa');
    $routes->post('system/test-database', 'System::testDatabase');
    $routes->post('system/test-email', 'System::testEmail');
    $routes->post('system/test-mpesa', 'System::testMpesa');
    $routes->post('system/test-stk', 'System::testStk');
    $routes->post('system/revert', 'System::revert');
});
$routes->group('admin', $adm + ['filter' => 'perm:logs.view'], static function ($routes) {
    $routes->get('logs', 'Logs::index');
});

// Donations: public donate page + M-Pesa STK Push callback above; admin screens in the donations.manage group
