<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $hasMpesa = in_array('mpesa', $methods, true); $hasManual = in_array('manual', $methods, true); ?>
<div class="pt-5 mx-auto" style="max-width:720px">
  <h1 class="h2 fw-bold">Support the Library</h1>
  <p class="text-body-secondary">Donations pay for hosting, digitising hymn collections and supporting contributors. Every shilling helps keep the music free.</p>

<?php if (! $open || ! $methods) : ?>
  <div class="card p-4 text-center text-body-secondary"><i class="bi bi-heart fs-1"></i><p class="mt-2 mb-0"><?= $open ? 'Donation methods are not available right now. Please check back soon.' : 'Donations are currently closed. Thank you for your interest!' ?></p></div>
<?php else : ?>
  <?php if ($hasMpesa && $hasManual) : ?>
    <ul class="nav nav-pills mb-3" id="methodTabs"><li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#pane-mpesa" type="button"><i class="bi bi-phone"></i> M-Pesa</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#pane-manual" type="button"><i class="bi bi-bank"></i> Pay by Paybill / Till</button></li></ul>
  <?php endif ?>
  <div class="tab-content">
  <?php if ($hasMpesa) : ?>
    <div class="tab-pane fade show active" id="pane-mpesa">
      <div class="card p-4" id="donateCard">
        <form id="donateForm" action="<?= site_url('donate') ?>" data-status-url="<?= site_url('donate/status') ?>" method="post" novalidate><?= csrf_field() ?>
          <label class="form-label fw-semibold">Choose an amount (KES)</label>
          <div class="chips mb-2" id="amountChips"><?php foreach ($amounts as $a) : ?><button type="button" class="chip" data-amt="<?= $a ?>"><?= number_format($a) ?></button><?php endforeach ?></div>
          <input class="form-control mb-1" type="number" inputmode="numeric" min="10" max="150000" step="1" name="amount" id="amount" placeholder="Or enter a custom amount" required><div class="invalid-feedback" data-for="amount"></div>
          <div class="row g-3 mt-1">
            <div class="col-md-6"><label class="form-label">M-Pesa phone number *</label><input class="form-control" type="tel" inputmode="tel" name="phone" placeholder="0712 345 678" autocomplete="tel" required><div class="invalid-feedback" data-for="phone"></div></div>
            <div class="col-md-6"><label class="form-label">Your name (optional)</label><input class="form-control" name="donor_name" maxlength="120" autocomplete="name"><div class="invalid-feedback" data-for="donor_name"></div></div>
            <div class="col-12"><label class="form-label">Email for a receipt (optional)</label><input class="form-control" type="email" name="donor_email" maxlength="190" autocomplete="email"><div class="invalid-feedback" data-for="donor_email"></div></div>
          </div>
          <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="anonymous" value="1" id="anon"><label class="form-check-label" for="anon">Donate anonymously (your name is not saved)</label></div>
          <button class="btn btn-success btn-lg w-100 mt-4" type="submit" id="donateBtn"><i class="bi bi-heart-pulse"></i> Donate Now</button>
          <p class="small text-body-secondary mt-2 mb-0"><i class="bi bi-shield-lock"></i> You will get an M-Pesa prompt on your phone. We never see your PIN.</p>
        </form>
      </div>
      <div class="card p-5 text-center d-none" id="waitCard"><div class="spinner-border text-success mx-auto mb-3" role="status"></div><h2 class="h5">Waiting for your payment…</h2><p class="text-body-secondary mb-1">Enter your M-Pesa PIN on your phone.</p><p class="small text-body-secondary mb-0">Reference <b id="waitRef"></b></p></div>
      <div class="card p-5 text-center d-none" id="okCard"><i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i><h2 class="h4 mt-2">Thank you!</h2><p class="mb-1">We received your donation of <b>KES <span id="okAmt"></span></b>.</p><p class="small text-body-secondary mb-3">M-Pesa receipt <b id="okRcpt">—</b></p><a class="btn btn-primary" href="<?= site_url('/') ?>">Back to the library</a></div>
      <div class="card p-5 text-center d-none" id="failCard"><i class="bi bi-x-circle-fill text-danger" style="font-size:3rem"></i><h2 class="h5 mt-2" id="failMsg">The payment was not completed.</h2><p class="small text-body-secondary">Nothing was charged unless you see an M-Pesa confirmation message.</p><button class="btn btn-success" id="retryBtn" type="button">Try again</button></div>
    </div>
  <?php endif ?>
  <?php if ($hasManual) : $sw = $pay['paybill'] !== '' && $pay['till'] !== ''; ?>
    <div class="tab-pane fade <?= $hasMpesa ? '' : 'show active' ?>" id="pane-manual">
      <?php if ($pay['paybill'] !== '' || $pay['till'] !== '') : $copy = fn (string $v) => '<button type="button" class="btn btn-sm btn-outline-secondary ms-2 py-0" data-copy="' . esc($v, 'attr') . '"><i class="bi bi-clipboard"></i> Copy</button>'; ?>
      <div class="card p-4 mb-3">
        <h2 class="h5 mb-1">Pay directly from your M-Pesa menu</h2>
        <p class="text-body-secondary small mb-3">No need to type your details here. Use the numbers below on your phone<?= $pay['name'] !== '' ? ' and check that the name shown before you confirm is <b>' . esc($pay['name']) . '</b>' : '' ?>.</p>
        <div class="row g-3">
          <?php if ($pay['paybill'] !== '') : ?>
          <div class="<?= $sw ? 'col-md-6' : 'col-12' ?>"><div class="border rounded p-3 h-100">
            <div class="fw-bold mb-2"><i class="bi bi-1-circle"></i> Paybill</div>
            <div class="mb-1">Business no. <b class="fs-5"><?= esc($pay['paybill']) ?></b><?= $copy($pay['paybill']) ?></div>
            <?php if ($pay['account'] !== '') : ?><div class="mb-2">Account no. <b class="fs-5"><?= esc($pay['account']) ?></b><?= $copy($pay['account']) ?></div><?php endif ?>
            <ol class="small ps-3 mb-0">
              <li>Open <b>M-Pesa</b> on your phone (or dial <b>*334#</b>).</li>
              <li>Choose <b>Lipa na M-Pesa</b>, then <b>Pay Bill</b>.</li>
              <li>Enter Business no. <b><?= esc($pay['paybill']) ?></b>.</li>
              <li>Enter Account no. <b><?= $pay['account'] !== '' ? esc($pay['account']) : 'as given to you' ?></b>.</li>
              <li>Enter the amount you wish to give, then your <b>M-Pesa PIN</b>.</li>
              <li>Check the name, confirm, and keep the SMS as your receipt.</li>
            </ol></div></div>
          <?php endif ?>
          <?php if ($pay['till'] !== '') : ?>
          <div class="<?= $sw ? 'col-md-6' : 'col-12' ?>"><div class="border rounded p-3 h-100">
            <div class="fw-bold mb-2"><i class="bi bi-2-circle"></i> Till number (Buy Goods)</div>
            <div class="mb-2">Till no. <b class="fs-5"><?= esc($pay['till']) ?></b><?= $copy($pay['till']) ?></div>
            <ol class="small ps-3 mb-0">
              <li>Open <b>M-Pesa</b> on your phone (or dial <b>*334#</b>).</li>
              <li>Choose <b>Lipa na M-Pesa</b>, then <b>Buy Goods and Services</b>.</li>
              <li>Enter Till no. <b><?= esc($pay['till']) ?></b>.</li>
              <li>Enter the amount you wish to give, then your <b>M-Pesa PIN</b>.</li>
              <li>Check the name, confirm, and keep the SMS as your receipt.</li>
            </ol></div></div>
          <?php endif ?>
        </div>
        <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-info-circle"></i> Payments made this way are confirmed by the library team and may not appear on this site straight away. A Till has no account number.</p>
      </div>
      <?php endif ?>
      <?php if (trim($manual) !== '') : ?><div class="card p-4"><h2 class="h5">Other ways to give</h2><div style="white-space:pre-line"><?= esc($manual) ?></div></div><?php endif ?>
    </div>
  <?php endif ?>
  </div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script src="<?= base_url('assets/js/donate.js') ?>"></script><?= $this->endSection() ?>
