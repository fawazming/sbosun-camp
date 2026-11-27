<?php
$verdictBadge = static function (string $verdict): array {
    return match ($verdict) {
        'confirmed' => ['badge badge-green', 'Confirmed'],
        'mismatch' => ['badge badge-red', 'Mismatch'],
        'failed' => ['badge badge-red', 'Failed'],
        'pending' => ['badge badge-amber', 'Pending'],
        'amount_missing' => ['badge badge-amber', 'Amount missing'],
        'unverifiable' => ['badge badge-amber', 'Unverifiable'],
        'sandbox' => ['badge badge-slate', 'Sandbox'],
        'manual' => ['badge badge-slate', 'Manual'],
        'bulk' => ['badge badge-slate', 'Bulk'],
        default => ['badge badge-slate', ucfirst(str_replace('_', ' ', $verdict))],
    };
};
$cards = [
    ['Checked', count($results), ''],
    ['Confirmed', $counts['confirmed'], 'text-green'],
    ['Mismatch', $counts['mismatch'], 'text-red'],
    ['Pending', $counts['pending'], 'text-amber'],
    ['Failed', $counts['failed'], 'text-red'],
    ['Needs review', $counts['unverifiable'] + $counts['amount_missing'] + $counts['other'], 'text-amber'],
];
?>
<div class="admin-page-head">
  <div>
    <p class="eyebrow">Reconciliation · bulk · read-only</p>
    <h1>Bulk gateway confirmation</h1>
    <p class="sub">Up to 50 most recent verified gateway payments<?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?><?= ($from !== '' || $to !== '') ? ' · ' . e($from !== '' ? $from : 'start') . ' → ' . e($to !== '' ? $to : 'today') : '' ?>. No payment data was changed.</p>
  </div>
  <div class="bulk-actions">
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/payments')) ?>">Back to payments</a>
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/exceptions')) ?>">Exceptions</a>
  </div>
</div>

<div class="stat-grid">
  <?php foreach ($cards as [$label, $value, $accent]): ?>
    <div class="stat-card">
      <p class="sc-label"><?= e($label) ?></p>
      <p class="sc-value <?= e($accent) ?>"><?= number_format((int) $value) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<div class="panel" style="margin-top:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
  <p class="small muted" style="margin:0">This run is logged once as <span class="mono">BULK_CONFIRM_PAYMENTS</span> with the summary and affected references.</p>
  <form method="post" action="<?= e(url('admin/payments/bulk-confirm')) ?>" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <?= csrf_field() ?>
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Limit to search…" style="min-width:220px">
    <input class="input" type="date" name="from" value="<?= e($from) ?>" title="From">
    <input class="input" type="date" name="to" value="<?= e($to) ?>" title="To">
    <button class="btn btn-green btn-sm" type="submit">Run again</button>
  </form>
</div>

<div class="table-wrap" style="margin-top:16px">
  <?php if (!$results): ?>
    <p class="empty">No verified gateway payments matched this search.</p>
  <?php else: ?>
    <table class="table" style="min-width:1150px">
      <thead><tr><th>Reference</th><th>Who</th><th>Provider ref</th><th>Local</th><th>Gateway</th><th>Verdict</th><th>Analysis</th></tr></thead>
      <tbody>
      <?php foreach ($results as $r): $p = $r['payment']; $a = $r['analysis']; [$badge, $label] = $verdictBadge((string) $a['verdict']); ?>
        <tr>
          <td class="mono small"><?= e((string) $p['reference']) ?><?php if (!empty($p['provider_reference'])): ?><div class="sub"><?= e((string) $p['provider_reference']) ?></div><?php endif; ?></td>
          <td>
            <?php if (!empty($p['bulk_order_id'])): ?>
              <div class="name">Bulk order</div><div class="sub"><?= e((string) ($p['buyer_email'] ?: 'Bulk buyer')) ?> · <?= (int) ($p['bulk_seats'] ?? 0) ?> seats</div>
            <?php else: ?>
              <div class="name"><?= e(delegate_name($p)) ?></div><div class="sub"><?= e((string) ($p['registration_id'] ?: '—')) ?></div>
            <?php endif; ?>
          </td>
          <td class="mono small"><?= e((string) ($a['provider_reference'] ?: '—')) ?></td>
          <td class="small"><div style="font-weight:800"><?= money((int) $a['local_amount']) ?></div><div class="sub"><?= e((string) $a['local_status']) ?></div></td>
          <td class="small"><div><?= e((string) ($a['gateway_status'] ?: '—')) ?></div><div class="sub"><?= $a['gateway_amount'] === null ? '—' : money((int) $a['gateway_amount']) ?></div></td>
          <td><span class="<?= e($badge) ?>"><?= e($label) ?></span></td>
          <td class="small" style="max-width:360px"><?= e(implode(' ', array_slice($a['notes'], 0, 2))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<p class="small muted" style="margin-top:10px">For a single payment result page, open a specific payment from the Payments list and use its Confirm/Audit button. Bulk results are also written to the audit log.</p>
