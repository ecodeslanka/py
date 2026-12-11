<?php
/** @var array $rows @var int $missing @var array $branches @var array $officers */
$data = array_map(fn($r) => ['id' => (int)$r['id'], 'no' => $r['customer_no'], 'n' => $r['full_name'], 'm' => $r['mobile'], 'a' => $r['curr_address'], 'la' => (float)$r['lat'], 'lo' => (float)$r['lng'], 'l' => (int)$r['loans']], $rows);
?>
<div class="fc-page-head"><h1><?= e(t('menu.customer_map')) ?></h1><span class="fc-sub"><?= count($rows) ?> customers on the map<?= $missing ? ' · ' . $missing . ' active customers without a location' : '' ?></span>
  <form class="ms-auto d-flex gap-2 flex-wrap" method="get"><input type="hidden" name="r" value="customers/map">
    <select class="form-select form-select-sm" name="branch" onchange="this.form.submit()" style="width:auto"><option value="">All branches</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= get_int('branch') === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
    <select class="form-select form-select-sm" name="officer" onchange="this.form.submit()" style="width:auto"><option value="">All officers</option><?php foreach ($officers as $o): ?><option value="<?= (int)$o['id'] ?>" <?= get_int('officer') === (int)$o['id'] ? 'selected' : '' ?>><?= e($o['full_name']) ?></option><?php endforeach; ?></select>
  </form>
</div>
<div class="card"><div id="allMap" class="fc-geo-map fc-geo-big"></div></div>
<?php if (!$rows): ?><p class="text-muted mt-2 small">No customer has a location yet. Field officers set it in the FINCORE Field app (customer &gt; Set location), or open a customer here and paste a Google Maps link.</p><?php endif; ?>
<link rel="stylesheet" href="app/vendor/leaflet/leaflet.css">
<script src="app/vendor/leaflet/leaflet.js"></script>
<script>
(function () {
  var pts = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var el = document.getElementById('allMap'); if (!window.L) return;
  var m = L.map(el).setView([7.8731, 80.7718], 7);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); };
  var b = [];
  pts.forEach(function (p) {
    var ll = p.la + ',' + p.lo;
    L.circleMarker([p.la, p.lo], { radius: 7, weight: 2, color: '#fff', fillColor: p.l ? '#2F6FED' : '#8A94A6', fillOpacity: 1 }).addTo(m)
      .bindPopup('<strong><a href="index.php?r=customers/view&id=' + p.id + '">' + esc(p.n) + '</a></strong><br><span class="text-muted">' + esc(p.no) + (p.m ? ' · ' + esc(p.m) : '') + '</span>' + (p.a ? '<br>' + esc(p.a) : '') + '<br>' + p.l + ' active loan(s)<br><a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + ll + '">Directions</a>');
    b.push([p.la, p.lo]);
  });
  if (b.length === 1) m.setView(b[0], 15); else if (b.length) m.fitBounds(b, { padding: [30, 30], maxZoom: 16 });
})();
</script>
