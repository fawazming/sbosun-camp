<?php
$verdict = (string) ($analysis['verdict'] ?? 'unverifiable');
$verdictMap = [
    'confirmed'      => ['badge badge-green', 'Confirmed by gateway', 'The gateway agrees with this fully paid payment.'],
    'mismatch'       => ['badge badge-red', 'Mismatch', 'The gateway response disagrees with local data. Investigate before reconciling.'],
    'failed'         => ['badge badge-red', 'Gateway says failed', 'The gateway did not confirm this payment as paid.'],
    'pending'        => ['badge badge-amber', 'Pending at gateway', 'The gateway has not settled this payment yet.'],
    'amount_missing' => ['badge badge-amber', 'Amount missing', 'The gateway reported paid but returned no amount.'],
    'unverifiable'   => ['badge badge-amber', 'Unable to verify', 'The gateway could not be queried or returned an error.'],
    'sandbox'        => ['badge badge-slate', 'Sandbox payment', 'No external gateway exists in mock mode.'],
    'manual'         => ['badge badge-slate', 'Manual transfer', 'No external gateway check exists for a bank transfer.'],
    'bulk'           => ['badge badge-slate', 'Bulk allocation', 'This row is a bulk seat allocation, not a gateway charge.'],
];
[$badge, $heading, $summary] = $verdictMap[$verdict] ?? $verdictMap['unverifiable'];
$checkRow = static function (string $label, mixed $value): string {
    if ($value === true) {
        return '<div class="kv"><span>' . e($label) . '</span><span style="color:var(--green);font-weight:800">✓ Pass</span></div>';
    }
    if ($value === false) {
        return '<div class="kv"><span>' . e($label) . '</span><span style="color:var(--red);font-weight:800">✕ Fail</span></div>';
    }
    return '<div class="kv"><span>' . e($label) . '</span><span class="muted">— Not available</span></div>';
};
$accessLabels = [
    'match' => 'Match', 'mismatch' => 'Mismatch', 'not_returned' => 'Gateway did not return one',
    'local_missing' => 'Not stored locally', 'not_stored' => 'Not stored', 'not_checked' => 'Not checked',
];
?>
<div class="admin-page-head">
  <div>
    <p class="eyebrow">Reconciliation · read-only</p>
    <h1>Payment confirmation</h1>
    <p class="sub">Independent check of the provider reference against the payment gateway. No payment data was changed.</p>
  </div>
  <div class="bulk-actions">
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/payments')) ?>">Back to payments</a>
    <?php if ($participant): ?><a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/participants/' . $participant['id'])) ?>">Open participant</a><?php endif; ?>
  </div>
</div>

<section class="panel" style="margin-bottom:16px">
  <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap">
    <div>
      <span class="<?= e($badge) ?>"><?= e($heading) ?></span>
      <h2 style="margin-top:10px"><?= e($summary) ?></h2>
      <p class="small muted">Reference <span class="mono"><?= e((string) $payment['reference']) ?></span></p>
    </div>
    <form method="post" action="<?= e(url('admin/payments/' . $payment['id'] . '/confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-green btn-sm" type="submit">Run confirmation again</button>
    </form>
  </div>
</section>

<div class="admin-grid admin-grid-2">
  <section class="panel">
    <h2>Payment</h2>
    <div class="kv"><span>Local status</span><span><span class="<?= e(badge_class((string) $payment['status'])) ?>"><?= e((string) $payment['status']) ?></span></span></div>
    <div class="kv"><span>Local amount</span><span style="font-weight:800"><?= money((int) $analysis['local_amount']) ?></span></div>
    <div class="kv"><span>Provider</span><span><?= e((string) $analysis['provider']) ?></span></div>
    <div class="kv"><span>Provider reference</span><span class="mono"><?= e((string) $analysis['provider_reference']) ?></span></div>
    <div class="kv"><span>Type</span><span><?= e((string) $payment['payment_type']) ?><?= $payment['installment_number'] !== null ? ' · instalment ' . (int) $payment['installment_number'] . '/' . installment_count() : '' ?></span></div>
    <div class="kv"><span>Created</span><span><?= e(nice_datetime((string) $payment['created_at'])) ?></span></div>
  </section>

  <section class="panel">
    <h2>Gateway response</h2>
    <div class="kv"><span>Gateway status</span><span><?= e((string) ($analysis['gateway_status'] ?: '—')) ?></span></div>
    <div class="kv"><span>Gateway amount</span><span><?= $analysis['gateway_amount'] === null ? '—' : money((int) $analysis['gateway_amount']) ?></span></div>
    <div class="kv"><span>Gateway reference</span><span class="mono"><?= e((string) ($analysis['gateway_reference'] ?: '—')) ?></span></div>
    <div class="kv"><span>Access code</span><span><?= e($accessLabels[$analysis['access_code_status']] ?? (string) $analysis['access_code_status']) ?></span></div>
    <div class="kv"><span>Gateway message</span><span class="small"><?= e((string) ($analysis['message'] ?: '—')) ?></span></div>
  </section>
</div>

<div class="admin-grid admin-grid-2" style="margin-top:16px">
  <section class="panel">
    <h2>Checks</h2>
    <?= $checkRow('Locally marked VERIFIED', $analysis['checks']['local_verified'] ?? null) ?>
    <?= $checkRow('Provider reference present', $analysis['checks']['provider_reference'] ?? null) ?>
    <?= $checkRow('Gateway reachable', $analysis['checks']['gateway_ok'] ?? null) ?>
    <?= $checkRow('Gateway reports paid', $analysis['checks']['gateway_paid'] ?? null) ?>
    <?= $checkRow('Amount returned', $analysis['checks']['amount_returned'] ?? null) ?>
    <?= $checkRow('Amount matches local', $analysis['checks']['amount_match'] ?? null) ?>
    <?= $checkRow('Access code matches local', $analysis['checks']['access_code_match'] ?? null) ?>
  </section>

  <section class="panel">
    <h2>Analysis</h2>
    <?php if (!$analysis['notes']): ?><p class="empty">No notes.</p><?php else: ?>
      <ul class="small" style="margin:0;padding-left:18px;line-height:1.8">
        <?php foreach ($analysis['notes'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($participant): ?>
      <h2 style="margin-top:16px">Delegate</h2>
      <div class="kv"><span>Name</span><span><?= e(delegate_name($participant)) ?></span></div>
      <div class="kv"><span>Registration</span><span class="mono"><?= e((string) $participant['registration_id']) ?></span></div>
      <div class="kv"><span>Payment status</span><span><span class="<?= e(badge_class((string) $participant['payment_status'])) ?>"><?= e((string) $participant['payment_status']) ?></span></span></div>
    <?php elseif ($bulkOrder): ?>
      <h2 style="margin-top:16px">Bulk order</h2>
      <div class="kv"><span>Buyer</span><span><?= e((string) $bulkOrder['buyer_email']) ?></span></div>
      <div class="kv"><span>Seats</span><span><?= (int) $bulkOrder['seats'] ?></span></div>
      <div class="kv"><span>Order status</span><span><?= e((string) $bulkOrder['status']) ?></span></div>
    <?php endif; ?>
  </section>
</div>

<p class="small muted" style="margin-top:14px">This confirmation is logged to the audit trail as <span class="mono">CONFIRM_PAYMENT</span>. It does not change the payment status.</p>
