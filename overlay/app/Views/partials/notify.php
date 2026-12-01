<?php helper('notify'); $queue = session()->getFlashdata('notify') ?? []; ?>
<script>
  window.__flash = <?= json_encode($queue, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
