<?php
$query = $_GET;
unset($query['r'], $query['type']);
$registrationExport = url('admin/exceptions/export', array_merge($query, ['type' => 'registrations']));
$paymentExport = url('admin/exceptions/export', array_merge($query, ['type' => 'payments']));
?>
<div class="admin-page-head">
  <div>
    <p class="eyebrow">Exceptions · advanced query</p>
    <h1>Pending, partial &amp; incomplete</h1>
    <p class="sub">Everything that is not fully paid with completed details lives here.</p>
  </div>
  <div class="bulk-actions">
    <a class="btn btn-green btn-sm" href="<?= e($registrationExport) ?>">Export registrations</a>
    <a class="btn btn-outline-green btn-sm" href="<?= e($paymentExport) ?>">Export payments</a>
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/dashboard')) ?>">Back to dashboard</a>
  </div>
</div>

<div class="stat-grid">
  <?php foreach ([
      ['Incomplete profiles', $stats['incomplete'], 'text-amber'],
      ['Partially paid', $stats['partial'], 'text-amber'],
      ['Not paid', $stats['not_paid'], 'text-red'],
      ['Pending transactions', $stats['pending_tx'], 'text-amber'],
      ['Failed transactions', $stats['failed_tx'], 'text-red'],
      ['Pending value', money($stats['pending_amount']), ''],
  ] as [$label, $value, $accent]): ?>
    <div class="stat-card"><p class="sc-label"><?= e($label) ?></p><p class="sc-value <?= e($accent) ?>"><?= e((string) $value) ?></p></div>
  <?php endforeach; ?>
</div>

<form class="filters" method="get" action="<?= e(url('admin/exceptions')) ?>" style="margin-top:16px">
  <input type="hidden" name="r" value="admin/exceptions">
  <input class="input search" type="search" name="q" value="<?= e((string) request('q', '')) ?>" placeholder="Search name, registration, email, phone or reference…">
  <select class="select" name="payment_status">
    <option value="">Any participant payment</option>
    <?php foreach (['NOT_PAID', 'PARTIALLY_PAID', 'FULLY_PAID', 'REFUNDED'] as $s): ?>
      <option value="<?= e($s) ?>" <?= request('payment_status') === $s ? 'selected' : '' ?>><?= e(payment_status_label($s)) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="select" name="profile">
    <option value="">Any profile</option>
    <option value="incomplete" <?= request('profile') === 'incomplete' ? 'selected' : '' ?>>Details incomplete</option>
    <option value="complete" <?= request('profile') === 'complete' ? 'selected' : '' ?>>Details complete</option>
  </select>
  <select class="select" name="pay_status">
    <option value="">Any transaction status</option>
    <?php foreach (['PENDING', 'FAILED', 'REFUNDED'] as $s): ?>
      <option value="<?= e($s) ?>" <?= request('pay_status') === $s ? 'selected' : '' ?>><?= e(ucfirst(strtolower($s))) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="select" name="pay_type">
    <option value="">Any payment type</option>
    <?php foreach (['FULL', 'INSTALLMENT', 'BULK'] as $t): ?>
      <option value="<?= e($t) ?>" <?= request('pay_type') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
    <?php endforeach; ?>
  </select>
  <input class="input" type="text" name="zone" value="<?= e((string) request('zone', '')) ?>" placeholder="Zone" style="width:110px">
  <input class="input" type="date" name="from" value="<?= e((string) request('from', '')) ?>">
  <input class="input" type="date" name="to" value="<?= e((string) request('to', '')) ?>">
  <button class="btn btn-green btn-sm" type="submit">Query</button>
  <a class="btn btn-outline-green btn-sm" href="<?= e(url('admin/exceptions')) ?>">Reset</a>
</form>

<section class="panel" style="margin-top:16px">
  <h2>Registration exceptions</h2>
  <p class="small muted">Showing up to 100 registrations that are not fully paid with completed details.</p>
  <div class="table-wrap">
    <?php if (!$participants): ?>
      <p class="empty">No registration exceptions match these filters.</p>
    <?php else: ?>
      <table class="table" style="min-width:1050px">
        <thead><tr><th>Reg. ID</th><th>Name</th><th>Profile</th><th>Payment</th><th>Owed</th><th>Paid</th><th>Category</th><th>Zone</th><th>Created</th></tr></thead>
        <tbody>
        <?php foreach ($participants as $p): ?>
          <tr data-row-href="<?= e(url('admin/participants/' . $p['id'])) ?>">
            <td class="mono small"><?= e($p['registration_id']) ?></td>
            <td><div class="name"><?= e(delegate_name($p)) ?></div><div class="sub"><?= e($p['email']) ?></div></td>
            <td><span class="<?= e((int) ($p['profile_completed'] ?? 0) === 1 ? 'badge badge-green' : 'badge badge-amber') ?>"><?= (int) ($p['profile_completed'] ?? 0) === 1 ? 'Complete' : 'Incomplete' ?></span></td>
            <td><span class="<?= e(badge_class($p['payment_status'])) ?>"><?= e(payment_status_label($p['payment_status'])) ?></span></td>
            <td class="small"><?= money((int) $p['amount_owed']) ?></td>
            <td class="small"><?= money((int) $p['amount_paid']) ?></td>
            <td class="small"><?= e($p['category']) ?></td>
            <td class="small"><?= e($p['zone']) ?></td>
            <td class="small muted"><?= e(nice_date($p['created_at'], 'j M Y')) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>

<section class="panel" style="margin-top:16px">
  <h2>Payment exceptions</h2>
  <p class="small muted">Pending, failed or refunded transaction attempts. Finance admins can approve or re-verify pending rows.</p>
  <div class="table-wrap">
    <?php if (!$payments): ?>
      <p class="empty">No payment exceptions match these filters.</p>
    <?php else: ?>
      <table class="table" style="min-width:1050px">
        <thead><tr><th>Reference</th><th>Who</th><th>Type</th><th>Amount</th><th>Status</th><th>Provider</th><th>Created</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="mono small"><?= e($p['reference']) ?><div class="sub"><?= e($p['provider_reference'] ?: '') ?></div></td>
            <td>
              <?php if (!empty($p['bulk_order_id'])): ?>
                <div class="name">Bulk order</div><div class="sub"><?= e($p['buyer_email'] ?: 'Bulk buyer') ?> · <?= (int) ($p['bulk_seats'] ?? 0) ?> seats</div>
              <?php else: ?>
                <div class="name"><?= e(delegate_name($p)) ?></div><div class="sub"><?= e($p['registration_id'] ?: 'Profile pending') ?></div>
              <?php endif; ?>
            </td>
            <td class="small"><?= e($p['payment_type'] === 'FULL' ? 'Full' : ($p['payment_type'] === 'BULK' ? 'Bulk' : 'Instalment ' . $p['installment_number'] . '/' . installment_count())) ?></td>
            <td class="small"><?= money((int) $p['amount']) ?></td>
            <td><span class="<?= e(badge_class($p['status'])) ?>"><?= e($p['status']) ?></span></td>
            <td class="small"><?= e($p['provider']) ?></td>
            <td class="small muted"><?= e(nice_date($p['created_at'], 'j M, g:ia')) ?></td>
            <td>
              <?php if ($p['status'] === 'PENDING' && admin_can(['FINANCE_ADMIN'])): ?>
                <form method="post" action="<?= e(url('admin/payments/' . $p['id'] . '/action')) ?>" style="margin-bottom:4px" data-confirm="Approve <?= e(money((int) $p['amount'])) ?>? Only after confirming the money in your bank account.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="approve">
                  <input type="hidden" name="return" value="exceptions">
                  <button class="btn btn-green btn-sm" type="submit">Approve</button>
                </form>
                <?php if (($p['provider'] ?? '') === 'payvessel'): ?>
                  <form method="post" action="<?= e(url('admin/payments/' . $p['id'] . '/action')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reverify">
                    <input type="hidden" name="return" value="exceptions">
                    <button class="btn btn-outline-green btn-sm" type="submit">Re-verify</button>
                  </form>
                <?php endif; ?>
              <?php else: ?>
                <span class="small muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section> 