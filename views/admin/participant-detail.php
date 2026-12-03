<?php
$fullName = delegate_name($participant);
$balance = max(0, (int) $participant['amount_owed'] - (int) $participant['amount_paid']);
$isPresent = ($attendance['status'] ?? 'NOT_ARRIVED') === 'PRESENT';
$profileComplete = (int) ($participant['profile_completed'] ?? 0) === 1;
?>
<a class="admin-back" href="<?= e(url('admin/participants')) ?>">← Back to participants</a>
<div class="admin-page-head" style="margin-top:8px">
  <div>
    <p class="eyebrow">Participant record</p>
    <h1><?= e($fullName) ?></h1>
    <p class="sub"><span class="mono"><?= e($participant['registration_id']) ?></span> · <?= e($participant['category']) ?> · <?= e($participant['zone']) ?></p>
  </div>
  <div class="bulk-actions">
    <?php if (in_array($admin['role'], ['REGISTRATION_ADMIN', 'SUPER_ADMIN'], true)): ?>
      <a class="btn btn-gold btn-sm" href="#edit-delegate">Edit / swap details</a>
    <?php endif; ?>
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('id-card/' . $participant['token'])) ?>" target="_blank" rel="noopener">ID card ↗</a>
    <a class="btn btn-outline-green btn-sm" href="<?= e(url('portal/' . $participant['token'])) ?>" target="_blank" rel="noopener">Delegate portal ↗</a>
    <span class="<?= e(badge_class($participant['payment_status'])) ?>"><?= e(payment_status_label($participant['payment_status'])) ?></span>
    <span class="<?= e(badge_class($participant['attendance_status'])) ?>"><?= e($isPresent ? 'Present' : 'Not arrived') ?></span>
    <?php if (!$profileComplete): ?><span class="badge badge-amber">Details pending</span><?php endif; ?>
  </div>
</div>

<?php if (!$profileComplete): ?>
  <div class="notice notice-amber" style="margin-bottom:14px">This delegate has paid but has not completed the registration form. Their name, class/zone/phone fields and ID card will populate when they finish step 2. Check-in is blocked until then.</div>
<?php endif; ?>

<div class="admin-grid admin-grid-3">
  <section class="panel" style="grid-column:span 2">
    <h2>Delegate details</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 24px">
      <div class="kv"><span>Registration ID</span><span class="mono"><?= e($participant['registration_id']) ?></span></div>
      <div class="kv"><span>Gender</span><span><?= e($participant['gender'] === 'MALE' ? 'Brother (Male)' : 'Sister (Female)') ?></span></div>
      <div class="kv"><span>Age bracket</span><span><?= e($participant['age_group']) ?></span></div>
      <div class="kv"><span>Category</span><span><?= e($participant['category']) ?></span></div>
      <div class="kv"><span>Class</span><span><?= e($class['name'] ?? '—') ?></span></div>
      <div class="kv"><span>House</span><span><?= e($house['name'] ?? 'Not assigned') ?></span></div>
      <div class="kv"><span>Zone</span><span><?= e($participant['zone']) ?></span></div>
      <div class="kv"><span>Email</span><span><?= e($participant['email']) ?></span></div>
      <div class="kv"><span>Phone / WhatsApp</span><span><?= e($participant['phone']) ?></span></div>
      <div class="kv"><span>Next of kin</span><span><?= e($participant['nok_name'] ?: '—') ?></span></div>
      <div class="kv"><span>Next of kin phone</span><span><?= e($participant['nok_phone'] ?: '—') ?></span></div>
      <div class="kv"><span>Under 18</span><span><?= $participant['is_minor'] ? 'Yes' : 'No' ?></span></div>
      <?php if ($participant['is_minor']): ?>
        <div class="kv"><span>Guardian</span><span><?= e($participant['guardian_name']) ?></span></div>
        <div class="kv"><span>Guardian contact</span><span><?= e($participant['guardian_contact']) ?></span></div>
      <?php endif; ?>
      <div class="kv"><span>Registered</span><span><?= e(nice_datetime($participant['created_at'])) ?></span></div>
      <div class="kv"><span>Amount owed</span><span><?= money((int) $participant['amount_owed']) ?></span></div>
      <div class="kv"><span>Amount paid</span><span style="color:var(--green)"><?= money((int) $participant['amount_paid']) ?></span></div>
      <div class="kv"><span>Balance</span><span><?= money($balance) ?></span></div>
    </div>

    <div style="margin-top:16px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:14px">
      <p class="eyebrow" style="color:#92400e">Protected welfare information</p>
      <p style="font-size:12px;margin-top:5px"><strong>Allergies / existing ailment:</strong> <?= e($participant['allergies'] ?: 'None recorded') ?></p>
      <?php if ($participant['health_challenges']): ?><p style="font-size:12px;margin-top:4px"><strong>Health challenges:</strong> <?= e($participant['health_challenges']) ?></p><?php endif; ?>
      <p class="small" style="color:#92400e;margin-top:7px">Visible only to authorised staff. Never printed on ID cards, badges or public pages.</p>
    </div>
  </section>

  <aside style="display:flex;flex-direction:column;gap:14px">
    <section class="panel">
      <h2>Check-in</h2>
      <?php if (!$profileComplete): ?>
        <p class="notice notice-amber" style="margin-top:0">Not eligible yet — delegate details are incomplete.</p>
      <?php elseif ($isPresent): ?>
        <p class="notice notice-green" style="margin-top:0">✓ Checked in <?= e(nice_datetime($attendance['check_in_time'])) ?> by <?= e($attendance['checked_in_by'] ?: 'staff') ?>.</p>
        <?php if ($admin['role'] !== 'VIEWER'): ?>
        <form method="post" action="<?= e(url('admin/participants/' . $participant['id'] . '/action')) ?>" data-confirm="Reverse this check-in? This is logged in the audit trail." style="margin-top:10px">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="undo_check_in">
          <input class="input" name="reason" placeholder="Reason for correction (required)" required style="font-size:12px;padding:9px 11px">
          <button class="btn btn-outline-green btn-sm btn-block" type="submit" style="margin-top:7px">Undo check-in</button>
        </form>
        <?php endif; ?>
      <?php elseif ($participant['payment_status'] !== 'FULLY_PAID'): ?>
        <p class="notice notice-red" style="margin-top:0">Payment is not complete — this delegate cannot be checked in.</p>
      <?php elseif (admin_can(['ATTENDANCE_ADMIN', 'REGISTRATION_ADMIN'])): ?>
        <form method="post" action="<?= e(url('admin/participants/' . $participant['id'] . '/action')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="check_in">
          <button class="btn btn-gold btn-block" type="submit">Check in delegate</button>
        </form>
      <?php endif; ?>
      <?php if ($attendance && $attendance['corrected']): ?><p class="small muted" style="margin-top:8px">Last correction: <?= e($attendance['correction_reason']) ?></p><?php endif; ?>
    </section>

    <section class="panel">
      <h2>House assignment</h2>
      <?php if ($admin['role'] === 'VIEWER'): ?>
        <p class="small muted">Current house: <strong><?= e($house['name'] ?? 'Not assigned') ?></strong></p>
      <?php else: ?>
        <form method="post" action="<?= e(url('admin/participants/' . $participant['id'] . '/action')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="assign_house">
          <select class="select" name="house_id" required style="font-size:12px;padding:9px 11px">
            <option value="">Choose house…</option>
            <?php foreach ($houses as $h): ?>
              <option value="<?= (int) $h['id'] ?>" <?= (int) ($participant['house_id'] ?? 0) === (int) $h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?> · <?= e($h['gender'] === 'MALE' ? 'Male' : 'Female') ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-green btn-sm btn-block" type="submit" style="margin-top:7px">Save house</button>
        </form>
      <?php endif; ?>
    </section>

    <?php if ($admin['role'] === 'SUPER_ADMIN' || $admin['role'] === 'REGISTRATION_ADMIN'): ?>
    <section class="panel" style="border-color:#fecaca">
      <h2 style="color:var(--red)">Archive record</h2>
      <p class="small muted">Soft delete hides this record from reports and lists. It is never physically removed.</p>
      <form method="post" action="<?= e(url('admin/participants/' . $participant['id'] . '/action')) ?>" data-confirm="Archive this participant? The record is hidden but retained for audit.">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-sm btn-block" type="submit" style="background:#fee2e2;color:var(--red);border:1px solid #fecaca">Archive participant</button>
      </form>
    </section>
    <?php endif; ?>
  </aside>
</div>

<section class="panel" style="margin-top:16px" id="edit-delegate">
  <?php if (in_array($admin['role'], ['REGISTRATION_ADMIN', 'SUPER_ADMIN'], true)): ?>
    <details>
      <summary style="cursor:pointer;font-weight:900;color:var(--green);font-size:15px">Edit / swap delegate details</summary>
      <p class="small muted" style="margin:8px 0 14px">Use this to replace one delegate with another in the same paid seat. The registration ID, token, payment history and amounts are not changed.</p>
      <form method="post" action="<?= e(url('admin/participants/' . $participant['id'] . '/action')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_details">
        <div class="form-grid">
          <div class="field span-6"><label>Surname *</label><input class="input" name="surname" value="<?= e((string) $participant['surname']) ?>" required></div>
          <div class="field span-6"><label>Other name *</label><input class="input" name="other_name" value="<?= e((string) $participant['other_name']) ?>" required></div>
          <div class="field span-6"><label>Gender *</label>
            <select class="select" name="gender" required>
              <option value="MALE" <?= $participant['gender'] === 'MALE' ? 'selected' : '' ?>>Brother (Male)</option>
              <option value="FEMALE" <?= $participant['gender'] === 'FEMALE' ? 'selected' : '' ?>>Sister (Female)</option>
            </select>
          </div>
          <div class="field span-6"><label>Age bracket *</label>
            <select class="select" name="age_group" required>
              <?php foreach (age_groups() as $g): ?><option value="<?= e($g) ?>" <?= $participant['age_group'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field span-6"><label>Category *</label>
            <select class="select" name="category" required>
              <?php foreach (categories() as $cat): ?><option value="<?= e($cat) ?>" <?= $participant['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?>
            </select>
            <span class="hint">The class is assigned automatically from the category.</span>
          </div>
          <div class="field span-6"><label>Zone *</label>
            <select class="select" name="zone" required>
              <?php foreach (zones() as $zone): ?><option value="<?= e($zone) ?>" <?= $participant['zone'] === $zone ? 'selected' : '' ?>><?= e($zone) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field span-6"><label>Phone / WhatsApp *</label><input class="input" name="phone" value="<?= e((string) $participant['phone']) ?>" required></div>
          <div class="field span-6"><label>Email *</label><input class="input" type="email" name="email" value="<?= e((string) $participant['email']) ?>" required></div>
          <div class="field span-6"><label>Next of kin name</label><input class="input" name="nok_name" value="<?= e((string) ($participant['nok_name'] ?? '')) ?>"></div>
          <div class="field span-6"><label>Next of kin phone *</label><input class="input" name="nok_phone" value="<?= e((string) ($participant['nok_phone'] ?? '')) ?>" required></div>
          <div class="field span-12"><label>Allergies / existing ailment *</label><textarea class="textarea" name="allergies" required style="min-height:70px"><?= e((string) ($participant['allergies'] ?? '')) ?></textarea><span class="hint">Type “None” if there are none.</span></div>
          <div class="field span-12"><label>Health challenges</label><textarea class="textarea" name="health_challenges" style="min-height:70px"><?= e((string) ($participant['health_challenges'] ?? '')) ?></textarea></div>
          <div class="span-12">
            <label class="check" style="margin-bottom:8px"><input type="checkbox" id="isMinor" name="is_minor" value="1" <?= !empty($participant['is_minor']) ? 'checked' : '' ?>> Delegate is under 18</label>
            <div id="guardianFields" <?= empty($participant['is_minor']) ? 'hidden' : '' ?> class="form-grid">
              <div class="field span-6"><label>Guardian name</label><input class="input" name="guardian_name" value="<?= e((string) ($participant['guardian_name'] ?? '')) ?>"></div>
              <div class="field span-6"><label>Guardian contact</label><input class="input" name="guardian_contact" value="<?= e((string) ($participant['guardian_contact'] ?? '')) ?>"></div>
            </div>
          </div>
          <div class="span-12">
            <label class="check"><input type="checkbox" name="profile_completed" value="1" <?= !empty($participant['profile_completed']) ? 'checked' : '' ?>> Registration details are complete (unlocks ID card and check-in)</label>
          </div>
          <div class="span-12" style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn btn-green" type="submit">Save delegate details</button>
            <a class="btn btn-outline-green" href="<?= e(url('admin/participants/' . $participant['id'])) ?>">Cancel</a>
          </div>
        </div>
      </form>
    </details>
  <?php else: ?>
    <h2>Edit / swap delegate details</h2>
    <p class="small muted">Only Registration Admins and Super Admins can edit delegate details.</p>
  <?php endif; ?>
</section>

<section class="panel" style="margin-top:16px">
  <h2>Payment history</h2>
  <?php if (!$payments): ?>
    <p class="empty">No payment attempts yet.</p>
  <?php else: ?>
    <div class="table-wrap" style="border:0">
      <table class="table" style="min-width:820px">
        <thead><tr><th>Reference</th><th>Type</th><th>Amount</th><th>Plan</th><th>Status</th><th>Provider</th><th>Created</th><th>Paid</th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td class="mono small"><?= e($p['reference']) ?><div class="sub"><?= e($p['provider_reference'] ?: '') ?></div></td>
              <td><?= e($p['payment_type'] === 'FULL' ? 'Full' : 'Instalment ' . $p['installment_number'] . '/' . installment_count()) ?></td>
              <td style="font-weight:800"><?= money((int) $p['amount']) ?></td>
              <td class="small"><?= e($p['plan_rate']) ?></td>
              <td><span class="<?= e(badge_class($p['status'])) ?>"><?= e($p['status']) ?></span></td>
              <td class="small"><?= e($p['provider']) ?></td>
              <td class="small muted"><?= e(nice_date($p['created_at'], 'j M, g:ia')) ?></td>
              <td class="small muted"><?= e($p['paid_at'] ? nice_date($p['paid_at'], 'j M, g:ia') : '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
