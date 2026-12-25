<?php
/** Live Brand Ticker: brands that scroll right-to-left under the categories on the app home screen. */
require __DIR__ . '/_bootstrap.php';
require_admin();
check_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    try {
        if (post('action') === 'save') {
            $brand = (int)post('brand_id');
            if (!$brand) throw new Exception('Choose a brand');
            $start = post('start_date') ?: null; $end = post('end_date') ?: null;
            if ($start && $end && $end < $start) throw new Exception('End date is before the start date');
            $f = [$brand, $start, $end, (int)post('sort'), post('active') ? 1 : 0, trim((string)post('note')) ?: null];
            if ($id) {
                q("UPDATE brand_promos SET brand_id=?, start_date=?, end_date=?, sort=?, active=?, note=?, city_id=? WHERE id=?", array_merge($f, [(int)post('city_id') ?: null, $id]));
            } else {
                // All India, or one row per chosen city (metro / city-wise promotion)
                $cities = post('scope') === 'india' ? [null] : array_values(array_filter(array_map('intval', (array)($_POST['cities'] ?? []))));
                if (!$cities) throw new Exception('Choose All India or at least one city');
                foreach ($cities as $c) q("INSERT INTO brand_promos (brand_id, start_date, end_date, sort, active, note, city_id) VALUES (?,?,?,?,?,?,?)", array_merge($f, [$c]));
            }
            flash('Ticker saved');
        } elseif (post('action') === 'delete') { q("DELETE FROM brand_promos WHERE id = ?", [$id]); flash('Removed from ticker'); }
    } catch (Exception $e) { flash($e->getMessage(), 'err'); }
    redirect('ticker.php');
}

$rows = all("SELECT p.*, b.name brand, b.logo, c.name city FROM brand_promos p JOIN brands b ON b.id = p.brand_id LEFT JOIN cities c ON c.id = p.city_id
    ORDER BY (p.end_date IS NOT NULL AND p.end_date < CURDATE()), p.sort, p.id DESC");
$brands = all("SELECT id, name FROM brands WHERE active = 1 ORDER BY name");
$cities = all("SELECT id, name, state FROM cities WHERE active = 1 ORDER BY name");
$today = date('Y-m-d');
function promo_state($p, $today) {
    if (!$p['active']) return ['Paused', 'hidden'];
    if ($p['end_date'] && $p['end_date'] < $today) return ['Expired', 'expired'];
    if ($p['start_date'] && $p['start_date'] > $today) return ['Scheduled', 'pending'];
    return ['Live', 'active'];
}
page_header('Brand Ticker', 'ticker', 'Brand names that scroll right-to-left under Categories on the app home screen. Tapping a brand opens the shops that stock it.', '<a class="btn p" href="#" data-open="tNew">+ Add brand to ticker</a>');
?>
<div class="card" style="margin-bottom:14px">
  <b>Preview — what users see</b>
  <?php $live = array_filter($rows, fn($p) => promo_state($p, $today)[0] === 'Live'); ?>
  <div style="margin-top:10px;background:#F26A0B;border-radius:12px;padding:10px 14px;color:#fff;font-weight:700;white-space:nowrap;overflow:hidden">
    «&nbsp; <?= $live ? implode(' &nbsp;|&nbsp; ', array_map(fn($p) => h(strtoupper($p['brand'])) . ($p['city'] ? ' <small style="opacity:.75">(' . h($p['city']) . ')</small>' : ''), array_values($live))) : 'No live brands yet — the ticker stays hidden in the app' ?> &nbsp;»
  </div>
  <small style="color:var(--mute)">Brands without a city show everywhere (All India). City brands show only to users in that city. The ticker hides itself when nothing is live.</small>
</div>

<div class="card" style="padding:12px 8px">
<table class="t">
  <tr><th>Brand</th><th>Where</th><th>From</th><th>Till</th><th>Status</th><th>Note</th><th></th></tr>
  <?php if (!$rows): ?><tr><td colspan="7" style="color:var(--mute)">No brands in the ticker yet</td></tr><?php endif; ?>
  <?php foreach ($rows as $p): [$lbl, $cls] = promo_state($p, $today); ?>
  <tr><td><b><?= h($p['brand']) ?></b></td><td><?= $p['city'] ? h($p['city']) : 'All India' ?></td>
    <td><?= $p['start_date'] ? date('d M Y', strtotime($p['start_date'])) : '—' ?></td>
    <td><?= $p['end_date'] ? date('d M Y', strtotime($p['end_date'])) : 'No expiry' ?></td>
    <td><?= status_badge($cls) ?> <small><?= h($lbl) ?></small></td><td><small><?= h($p['note']) ?></small></td>
    <td style="white-space:nowrap"><a class="btn sm" href="#" data-open="t<?= $p['id'] ?>">Edit</a></td></tr>
  <?php endforeach; ?>
</table>
</div>

<?php foreach (array_merge([['id' => 0, 'brand_id' => 0, 'city_id' => null, 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+1 month -1 day')), 'sort' => 0, 'active' => 1, 'note' => '']], $rows) as $p): ?>
<div class="modal" id="<?= $p['id'] ? 't' . $p['id'] : 'tNew' ?>"><form class="box f" method="post"><button type="button" class="x">×</button>
<h3><?= $p['id'] ? 'Edit ticker brand' : 'Add brand to ticker' ?></h3><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
<label>Brand</label><select name="brand_id" required><option value="">— choose brand —</option><?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= $p['brand_id'] == $b['id'] ? 'selected' : '' ?>><?= h($b['name']) ?></option><?php endforeach; ?></select>
<small style="color:var(--mute)">Brand not in the list? Add it first in Categories &amp; Brands.</small>
<?php if ($p['id']): ?>
<label>Where</label><select name="city_id"><option value="">All India</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $p['city_id'] == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
<?php else: ?>
<label>Where</label>
<div class="chips"><label><input type="radio" name="scope" value="india" checked onchange="this.form.querySelector('.cpick').style.display='none'"> All India</label>
<label><input type="radio" name="scope" value="cities" onchange="this.form.querySelector('.cpick').style.display='block'"> Selected cities (metro / city-wise)</label></div>
<div class="cpick" style="display:none;max-height:180px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:8px;margin-top:6px">
  <?php foreach ($cities as $c): ?><label style="display:block;font-weight:400"><input type="checkbox" name="cities[]" value="<?= $c['id'] ?>"> <?= h($c['name']) ?> <small style="color:var(--mute)"><?= h($c['state']) ?></small></label><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="fr"><div><label>From</label><input type="date" name="start_date" value="<?= h($p['start_date']) ?>"></div><div><label>Till (expiry)</label><input type="date" name="end_date" value="<?= h($p['end_date']) ?>"></div></div>
<div class="fr"><div><label>Order (smaller first)</label><input type="number" name="sort" value="<?= (int)$p['sort'] ?>"></div><div><label>Note (e.g. paid ₹ / month)</label><input type="text" name="note" value="<?= h($p['note']) ?>"></div></div>
<label style="display:flex;gap:8px;align-items:center;font-weight:400"><input type="checkbox" name="active" value="1" <?= $p['active'] ? 'checked' : '' ?>> Show in the app</label>
<div style="display:flex;gap:8px;margin-top:12px"><button class="btn p" name="action" value="save">Save</button><?php if ($p['id']): ?><button class="btn r" name="action" value="delete" data-confirm="Remove this brand from the ticker?">Remove</button><?php endif; ?></div>
</form></div>
<?php endforeach; page_footer();
