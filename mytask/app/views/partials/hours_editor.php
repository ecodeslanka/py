<?php /** @var array $hours rows of business_hours */ $by = []; foreach ($hours as $h) $by[(int) $h['weekday']][] = $h; ?>
<p class="small muted">Leave a day empty to close. Add a second time range for split hours (e.g. lunch break).</p>
<div class="table-wrap"><table class="table">
<?php foreach (weekdays() as $d => $name): $r = $by[$d] ?? []; ?>
  <tr><td style="width:60px"><strong><?= $name ?></strong></td>
    <?php for ($i = 0; $i < 2; $i++): $h = $r[$i] ?? null; ?>
      <td><div class="flex" style="gap:.3rem;flex-wrap:nowrap">
        <input type="time" name="hours[<?= $d ?>][<?= $i ?>][open]" value="<?= e($h ? substr($h['open_time'], 0, 5) : '') ?>" style="margin:0">
        <span>–</span>
        <input type="time" name="hours[<?= $d ?>][<?= $i ?>][close]" value="<?= e($h ? substr($h['close_time'], 0, 5) : '') ?>" style="margin:0"></div></td>
    <?php endfor; ?></tr>
<?php endforeach; ?>
</table></div>
