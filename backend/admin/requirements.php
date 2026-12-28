<?php
/** Business Leads: requirements posted in the app — view, complete / reopen or remove. */
require __DIR__ . '/_bootstrap.php';
require_admin();
check_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    if (post('action') === 'close') { q("UPDATE requirements SET status = 'done', done_at = NOW() WHERE id = ?", [$id]); flash('Lead closed'); }
    elseif (post('action') === 'reopen') { q("UPDATE requirements SET status = 'open', done_at = NULL WHERE id = ?", [$id]); flash('Lead reopened'); }
    elseif (post('action') === 'remove') { q("DELETE FROM requirements WHERE id = ?", [$id]); flash('Lead removed'); }
    redirect('requirements.php' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}

$status = get('status') ?: 'open';
$where = $status === 'all' ? '1' : 'l.status = ' . db()->quote($status);
$rows = all("SELECT l.*, c.name city, cat.name category, u.mobile FROM requirements l LEFT JOIN cities c ON c.id = l.city_id LEFT JOIN categories cat ON cat.id = l.category_id JOIN users u ON u.id = l.user_id WHERE $where ORDER BY l.id DESC LIMIT 300");
$counts = ['open' => (int)val("SELECT COUNT(*) FROM requirements WHERE status = 'open'"), 'done' => (int)val("SELECT COUNT(*) FROM requirements WHERE status = 'done'")];
page_header('Business Leads', 'requirements', 'Requirements posted by buyers in the app. Shops and dealers see them under "Business Leads" and call / WhatsApp the buyer.');
?>
<div class="tabs" style="display:flex;gap:8px;margin-bottom:12px">
  <?php foreach (['open' => 'Open (' . $counts['open'] . ')', 'done' => 'Completed (' . $counts['done'] . ')', 'all' => 'All'] as $k => $t): ?>
  <a class="btn sm <?= $status === $k ? 'p' : '' ?>" href="?status=<?= $k ?>"><?= $t ?></a>
  <?php endforeach; ?>
</div>
<div class="card" style="padding:12px 8px">
<table class="t">
  <tr><th>Posted</th><th>Buyer</th><th>Requirement</th><th>City / Category</th><th>Sellers contacted</th><th>Status</th><th></th></tr>
  <?php if (!$rows): ?><tr><td colspan="7" style="color:var(--mute)">No leads here yet</td></tr><?php endif; ?>
  <?php foreach ($rows as $l): ?>
  <tr><td style="white-space:nowrap"><?= date('d M, h:i A', strtotime($l['created_at'])) ?></td>
    <td><b><?= h($l['name'] ?: '—') ?></b><br><small><?= h($l['role']) ?> · <a href="<?= h(wa_link($l['mobile'], '')) ?>" target="_blank">+91 <?= h($l['mobile']) ?></a></small></td>
    <td><?= h($l['requirement']) ?><?= $l['quantity'] ? '<br><small style="color:var(--mute)">Qty: ' . h($l['quantity']) . '</small>' : '' ?><?= $l['file'] ? '<br><a href="' . h(upload_url($l['file'])) . '" target="_blank">📎 Attachment</a>' : '' ?><?= $l['show_contact'] ? '' : '<br><small style="color:var(--mute)">number hidden</small>' ?></td>
    <td><?= h(trim(($l['area'] ? $l['area'] . ', ' : '') . ($l['city'] ?: '—'))) ?><br><small><?= h($l['category'] ?: '') ?></small></td><td><?= (int)$l['contacts'] ?></td>
    <td><?= status_badge($l['status'] === 'open' ? 'open' : 'closed') . ($l['status'] === 'done' ? ' <small>completed</small>' : '') ?></td>
    <td style="white-space:nowrap"><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $l['id'] ?>">
      <?php if ($l['status'] === 'open'): ?><button class="btn sm" name="action" value="close">Mark completed</button><?php else: ?><button class="btn sm" name="action" value="reopen">Reopen</button><?php endif; ?>
      <button class="btn sm r" name="action" value="remove" data-confirm="Remove this lead? (spam / wrong)">Remove</button></form></td></tr>
  <?php endforeach; ?>
</table>
</div>
<?php page_footer();
