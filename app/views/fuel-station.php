<?php
/** @var array $s @var string $pslug @var array $rank @var array $chart @var bool $mailOn */
$prov = FUEL_PROVINCES[(int) $s['province_id']] ?? '';
$first = null;
foreach (FUELS_MAIN as $f) { if ($s[$f] !== null) { $first = $f; break; } }
?>
<div class="wrap page">
  <nav class="crumbs" aria-label="Migas de pan">
    <a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / <a href="<?= e(url('gasolina/' . $pslug)) ?>"><?= e($prov) ?></a>
    <?php if ($s['muni_slug']): ?> / <a href="<?= e(url('gasolina/' . $pslug . '/' . $s['muni_slug'])) ?>"><?= e($s['muni_name']) ?></a><?php endif; ?>
  </nav>

  <div class="pp<?= $mailOn && $first ? '' : ' pp--single' ?>">
    <div class="pp__main">
      <h1><?= e($s['name']) ?></h1>
      <p class="fuel-addr"><?= e($s['address']) ?>, <?= e($s['cp']) ?> <?= e($s['muni_name']) ?> (<?= e($prov) ?>)</p>
      <?php if (!(int) $s['active']): ?><p class="draft-note">Esta gasolinera ya no aparece en los datos oficiales. Los precios son los últimos que conocemos.</p><?php endif; ?>
      <ul class="fuel-meta">
        <?php if ($x['h24']): ?><li class="fuel-badge"><?= icon('clock') ?> Abierta 24 horas</li>
        <?php elseif ($s['schedule']): ?><li><strong>Horario:</strong> <?= e(fuel_schedule_text($s['schedule'])) ?></li><?php endif; ?>
        <?php if ($x['brand']): ?><li><strong>Marca:</strong> <a href="<?= e(fuel_brand_url($x['brand']['slug'])) ?>"><?= e($x['brand']['name']) ?></a></li><?php endif; ?>
        <?php if ($s['lat'] !== null): ?><li><a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($s['lat'] . ',' . $s['lng']) ?>" target="_blank" rel="noopener">Cómo llegar</a></li><?php endif; ?>
      </ul>

      <table class="fuel-prices">
        <thead><tr><th>Carburante</th><th class="r">Precio hoy</th><th>En su municipio</th></tr></thead>
        <tbody>
        <?php foreach (FUELS as $f => [$label]): if ($s[$f] === null) continue; $r = $rank[$f] ?? null; ?>
          <tr>
            <td><?= e($label) ?></td>
            <td class="r"><strong><?= e(fuel_money($s[$f])) ?></strong></td>
            <td><?php if ($r && $r['n'] > 1): ?>
              <?= $r['pos'] === 1 ? '<span class="is-down">La más barata</span>' : 'La ' . $r['pos'] . '.ª más barata' ?> de <?= $r['n'] ?>
              <span class="fuel-muted">(media <?= e(fuel_money($r['avg'], false)) ?>)</span>
            <?php elseif ($r): ?>Única del municipio<?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="fineprint">Precios comunicados por la gasolinera al Ministerio. Actualizado el <?= e(date_short($s['updated_at'])) ?>. El válido es el del surtidor.</p>

      <?php
      $low = in_array((int) $s['province_id'], FUEL_LOW_TAX, true);
      $zoneRows = [];
      foreach (FUELS_MAIN as $f) {
          if ($s[$f] === null) continue;
          $zoneRows[$f] = ['muni' => $x['muni'][$f] ?? null, 'prov' => $x['prov'][$f]['avg'] ?? null, 'es' => $low ? null : ($x['national'][$f]['avg'] ?? null)];
      }
      $cell = function ($v, $mine) {
          if ($v === null) return '<td class="r">–</td>';
          $d = $mine - $v;
          return '<td class="r">' . e(number_format((float) $v, 3, ',', '.')) . (abs($d) >= 0.001 ? ' <em class="' . ($d < 0 ? 'is-down' : 'is-up') . '">' . e(fuel_cents($d)) . '</em>' : '') . '</td>';
      };
      ?>
      <?php if ($zoneRows && (int) $s['active']): ?>
      <h2 class="fuel-sub" id="h-zona">Frente a su zona</h2>
      <div class="table-scroll"><table class="fuel-prov fuel-vs">
        <thead><tr><th>Carburante</th><th class="r">Aquí</th><th class="r">Media de <?= e($s['muni_name']) ?></th><th class="r">Media de la provincia</th><?php if (!$low): ?><th class="r hide-sm">Media de España</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($zoneRows as $f => $z): $mine = (float) $s[$f]; ?>
          <tr><td><?= e(fuel_name($f)) ?></td><td class="r"><strong><?= e(number_format($mine, 3, ',', '.')) ?></strong></td><?= $cell($z['muni'], $mine) ?><?= $cell($z['prov'], $mine) ?><?php if (!$low): ?><?= str_replace('<td class="r">', '<td class="r hide-sm">', $cell($z['es'], $mine)) ?><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="fuel-legend">Medias de hoy en €/l. Al lado, cuánto más cara (rojo) o más barata (verde) está esta gasolinera.</p>
      <?php endif; ?>
    </div>

    <?php if ($mailOn && $first): ?>
    <aside class="pp__side">
      <form class="alert-box" method="post" action="<?= e(url('gasolina/aviso')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="gasolinera" value="<?= (int) $s['id'] ?>">
        <p class="alert-box__title"><?= icon('bell') ?> Avísame si baja</p>
        <label for="fa-fuel">Carburante</label>
        <select id="fa-fuel" class="field fuel-select" name="c" required data-fuel-select>
          <option value="" selected disabled>Elige el carburante</option>
          <?php foreach (FUELS_MAIN as $f): if ($s[$f] === null) continue; ?><option value="<?= e($f) ?>" data-suggest="<?= e(number_format(max(0.5, (float) $s[$f] - 0.03), 3, ',', '')) ?>"><?= e(fuel_name($f)) ?> (hoy <?= e(fuel_money($s[$f], false)) ?>)</option><?php endforeach; ?>
        </select>
        <label for="fa-price">Cuando baje de</label>
        <div class="alert-box__row"><input id="fa-price" class="field" name="precio" inputmode="decimal" required placeholder="1,499" data-fuel-price> €/l</div>
        <label for="fa-mail">Tu correo</label>
        <input id="fa-mail" class="field" type="email" name="correo" required autocomplete="email" placeholder="tu@correo.es">
        <button class="btn btn--blue" type="submit">Crear aviso</button>
        <p class="fineprint">Te mandamos un correo para confirmarlo. Usamos tu correo solo para este aviso. <a href="<?= e(url('legal/privacidad')) ?>">Privacidad</a></p>
      </form>
      <?php if ($s['muni_id']): ?><p class="zone-hint">¿Te da igual la gasolinera? <a href="<?= e(url('gasolina/avisos?zona=m' . (int) $s['muni_id'])) ?>">Avísame cuando baje en todo <?= e($s['muni_name']) ?></a></p><?php endif; ?>
    </aside>
    <?php endif; ?>
  </div>

  <?php if (count($chart['labels']) > 1): ?>
  <section class="chart-card" aria-labelledby="h-fuel-chart">
    <div class="chart-head"><h2 id="h-fuel-chart">Historial de precios de esta gasolinera</h2></div>
    <div class="chart-box"><canvas id="fuel-chart" role="img" aria-label="Historial de precios de <?= e($s['name']) ?>"></canvas></div>
    <script type="application/json" id="fuel-data"><?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </section>
  <?php else: ?>
    <p class="fuel-note">Empezamos a guardar el precio de cada gasolinera día a día. En unos días verás aquí su historial.</p>
  <?php endif; ?>

  <?php
  $ownLines = [];
  foreach ($x['own'] as $f => $o) {
      if ($o['avg30'] === null) continue;
      $d = (float) $s[$f] - $o['avg30'];
      $ownLines[$f] = $o + ['diff' => $d];
  }
  $ext = $x['extremes'];
  ?>
  <?php if ($ownLines && (int) $s['active']): ?>
  <section class="block" aria-labelledby="h-own">
    <h2 id="h-own">Su precio en los últimos meses</h2>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Carburante</th><th class="r">Hoy</th><th class="r">Media de 30 días</th><th class="r hide-sm">Mínimo de 90 días</th><th class="r hide-sm">Máximo de 90 días</th><?php if ($ext): ?><th class="r">Mínimo de <?= e(substr(fuel_last_day(), 0, 4)) ?></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($ownLines as $f => $o): ?>
        <tr><td><?= e(fuel_name($f)) ?></td><td class="r"><strong><?= e(number_format((float) $s[$f], 3, ',', '.')) ?></strong></td>
          <td class="r"><?= e(number_format($o['avg30'], 3, ',', '.')) ?><?php if (abs($o['diff']) >= 0.001): ?> <em class="<?= $o['diff'] < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($o['diff'])) ?></em><?php endif; ?></td>
          <td class="r hide-sm"><?= e(number_format((float) $o['min90'], 3, ',', '.')) ?></td><td class="r hide-sm"><?= e(number_format((float) $o['max90'], 3, ',', '.')) ?></td>
          <?php if ($ext): ?><td class="r"><?php if (!empty($ext[$f])): ?><?= e(number_format($ext[$f]['lo'][1], 3, ',', '.')) ?> <small class="fuel-muted"><?= e(fuel_day_text($ext[$f]['lo'][0])) ?></small><?php else: ?>–<?php endif; ?></td><?php endif; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php $f0 = array_key_first($ownLines); $o0 = $ownLines[$f0]; $w = $x['weekdays']; ?>
    <p class="fuel-legend">
      <?php if (abs($o0['diff']) < 0.002): ?>Hoy <?= e(fuel_the($f0)) ?> está en su precio habitual del último mes.
      <?php elseif ($o0['diff'] < 0): ?>Hoy <?= e(fuel_the($f0)) ?> está <?= e(number_format(abs($o0['diff']) * 100, 1, ',', '.')) ?> céntimos por debajo de su media de los últimos 30 días.
      <?php else: ?>Hoy <?= e(fuel_the($f0)) ?> está <?= e(number_format($o0['diff'] * 100, 1, ',', '.')) ?> céntimos por encima de su media de los últimos 30 días.<?php endif; ?>
      <?php if ($w && isset($w[$f0 === 'g98' ? 'g95' : $f0])): $wf = $f0 === 'g98' ? 'g95' : $f0; $wb = array_keys($w[$wf], min($w[$wf]))[0]; $wg = (max($w[$wf]) - min($w[$wf])) * 100; ?>
        <?php if ($wg >= 0.5): ?>En las últimas <?= (int) $w['weeks'] ?> semanas, su día más barato ha sido de media el <?= e(fuel_weekday_name($wb)) ?> (<?= e(number_format($wg, 1, ',', '.')) ?> céntimos menos que su día más caro).
        <?php else: ?>Su precio apenas cambia según el día de la semana.<?php endif; ?>
      <?php endif; ?>
    </p>
  </section>
  <?php endif; ?>

  <?php if ($x['near']): $nf = $first ?: 'g95'; ?>
  <section class="block" aria-labelledby="h-near">
    <h2 id="h-near">Gasolineras cerca de esta</h2>
    <p class="fuel-note">Las <?= count($x['near']) ?> más cercanas, a menos de 5 km en línea recta. Al lado de cada precio, la diferencia con esta gasolinera.</p>
    <div class="table-scroll"><table class="fuel-prov fuel-near">
      <thead><tr><th>Gasolinera</th><th class="r">Distancia</th><?php foreach (FUELS_MAIN as $f): ?><th class="r<?= $f === 'g98' ? ' hide-sm' : '' ?>"><?= e(fuel_name($f)) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($x['near'] as $n): ?>
        <tr><td><a href="<?= e(fuel_station_url($n)) ?>"><?= e($n['name']) ?></a><span class="fuel-near__addr"><?= e($n['address']) ?><?= $n['muni_name'] !== $s['muni_name'] ? ', ' . e($n['muni_name']) : '' ?></span></td>
          <td class="r"><?= e(str_replace('a ', '', fuel_km_text((float) $n['km']))) ?></td>
          <?php foreach (FUELS_MAIN as $f): $v = $n[$f]; $d = $v !== null && $s[$f] !== null ? (float) $v - (float) $s[$f] : null; ?>
            <td class="r<?= $f === 'g98' ? ' hide-sm' : '' ?>"><?= $v === null ? '–' : e(number_format((float) $v, 3, ',', '.')) ?><?php if ($d !== null && abs($d) >= 0.001): ?> <em class="<?= $d < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($d)) ?></em><?php endif; ?></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
  <?php endif; ?>

  <?php if ($faqs): ?>
  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php endif; ?>

  <ul class="fuel-links">
    <?php if ($s['muni_slug']): ?><li><a href="<?= e(url('gasolina/' . $pslug . '/' . $s['muni_slug'])) ?>">Todas las gasolineras de <?= e($s['muni_name']) ?></a></li><?php endif; ?>
    <li><a href="<?= e(url('gasolina/' . $pslug)) ?>">Las más baratas de la provincia de <?= e(FUEL_PROVINCES[(int) $s['province_id']] ?? '') ?></a></li>
    <?php if ($x['h24']): ?><li><a href="<?= e(url('gasolina/' . $pslug . '/24-horas')) ?>">Gasolineras 24 horas en <?= e(FUEL_PROVINCES[(int) $s['province_id']] ?? '') ?></a></li><?php endif; ?>
    <?php if ($x['brand']): ?><li><a href="<?= e(fuel_brand_url($x['brand']['slug'])) ?>">Precio en las gasolineras <?= e($x['brand']['name']) ?></a></li><?php endif; ?>
  </ul>
  <?php partial('car-strip'); ?>
</div>
