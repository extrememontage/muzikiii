<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-name" content="<?= csrf_token() ?>">
  <meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <title><?= esc($title ?? 'Account') ?> · Mziki Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script>document.documentElement.dataset.bsTheme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';</script>
  <style>
    :root{--p:#1677D2;--s:#16A879;--navy:#0B2545}
    body{min-height:100vh;min-height:100dvh}
    .auth{min-height:100vh;min-height:100dvh;display:grid;grid-template-columns:1.05fr 1fr}
    .brand{position:relative;overflow:hidden;color:#fff;padding:48px;display:flex;flex-direction:column;justify-content:space-between;background:linear-gradient(135deg,var(--navy),var(--p) 58%,var(--s))}
    .brand:before,.brand:after{content:"";position:absolute;border-radius:50%;filter:blur(50px);opacity:.55}
    .brand:before{width:340px;height:340px;background:#16A879;right:-90px;top:-80px}
    .brand:after{width:300px;height:300px;background:#1677D2;left:-90px;bottom:-60px}
    .brand>*{position:relative;z-index:1}
    .logo{font-weight:800;font-size:1.4rem;color:#fff;text-decoration:none}.logo b{color:#9be7cd}
    .gcard{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-radius:18px;padding:14px 18px;max-width:300px;margin:12px 0;animation:fl 6s ease-in-out infinite}
    .gcard:nth-child(2){margin-left:48px;animation-delay:-2s}.gcard:nth-child(3){animation-delay:-4s}
    @keyframes fl{50%{transform:translateY(-8px)}}@media(prefers-reduced-motion:reduce){.gcard{animation:none}}
    .panel{display:grid;place-items:center;padding:32px 20px;padding-bottom:calc(32px + env(safe-area-inset-bottom,0px));background:var(--bs-body-bg)}
    .box{width:100%;max-width:430px}
    .seg{position:relative;display:grid;grid-template-columns:1fr 1fr;background:var(--bs-tertiary-bg);border-radius:14px;padding:4px}
    .seg .ind{position:absolute;top:4px;bottom:4px;left:4px;width:calc(50% - 4px);border-radius:10px;background:var(--bs-body-bg);box-shadow:0 2px 8px rgba(0,0,0,.12);transition:transform .3s}
    .seg[data-mode=signup] .ind{transform:translateX(100%)}
    .seg button{position:relative;background:none;border:0;padding:9px;font-weight:600;color:var(--bs-secondary-color)}
    .seg[data-mode=login] [data-tab=login],.seg[data-mode=signup] [data-tab=signup]{color:var(--p)}
    .box[data-mode=login] #f-signup,.box[data-mode=signup] #f-login{display:none}
    .btn-p{background:linear-gradient(120deg,var(--p),var(--s));border:0;color:#fff;font-weight:600;padding:12px;border-radius:12px;transition:transform .15s,box-shadow .15s}
    .btn-p:hover{color:#fff;transform:translateY(-2px);box-shadow:0 8px 20px rgba(22,119,210,.35)}.btn-p:disabled{opacity:.7;transform:none}
    .form-control{border-radius:12px}.pw{position:relative}
    .pw .tg{position:absolute;right:6px;top:50%;transform:translateY(-50%);z-index:5;background:none;border:0;color:var(--bs-secondary-color);padding:8px}
    .meter{height:5px;border-radius:5px;background:var(--bs-tertiary-bg);overflow:hidden;margin:-4px 0 4px}.meter i{display:block;height:100%;width:0;transition:width .25s,background .25s}
    .invalid-feedback{display:block}.invalid-feedback:empty{display:none}
    @media(max-width:900px){.auth{grid-template-columns:1fr}.brand{padding:22px 24px}.brand .tag,.gcards{display:none}}
  </style>
</head>
<body>
<div class="auth">
  <aside class="brand">
    <a class="logo" href="<?= site_url('/') ?>">♪ Mziki<b>Library</b></a>
    <div class="tag">
      <div class="gcards">
        <div class="gcard"><i class="bi bi-book"></i> Read lyrics in a booklet-style reader</div>
        <div class="gcard"><i class="bi bi-file-earmark-music"></i> Download sheet music &amp; chord sheets</div>
        <div class="gcard"><i class="bi bi-cloud-arrow-up"></i> Share your own songs with the world</div>
      </div>
      <h2 class="fw-bold mt-4">Your music, beautifully kept.</h2>
      <p class="opacity-75 mb-0">Join choirs, writers and worship teams building a free digital library.</p>
    </div>
    <small class="opacity-75">© 2026 Mziki Library</small>
  </aside>
  <main class="panel"><?= $this->renderSection('content') ?></main>
</div>
<script src="https://cdn.jsdelivr.net/npm/notiflix@3.2.7/dist/notiflix-aio-3.2.7.min.js"></script>
<?= view('partials/notify') ?>
<script src="<?= base_url('assets/js/notify.js') ?>"></script>
<script src="<?= base_url('assets/js/auth.js') ?>"></script>
</body>
</html>
