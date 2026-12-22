<?php
/** @var string $kind @var string $placeName @var int $pid @var ?array $muni @var string $fuel @var array $today @var array $national @var ?array $verdict @var ?array $chart @var array $stations @var array $stats @var array $munis @var array $x @var array $faqs @var string $updated */
$base = $kind === 'muni' ? fuel_muni_url($muni) : fuel_province_url($pid);
$avg = $stats['avg'];
$natAvg = $national[$fuel]['avg'];
$prov = FUEL_PROVINCES[$pid];
$info = $x['info'] ?? null;
$low = in_array($pid, FUEL_LOW_TAX, true);
$fq = fn (string $f) => $f === 'g95' ? '' : '?c=' . $f;
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$year = substr(fuel_last_day(), 0, 4);
// Resumen por carburante: media, más barata y más cara de aquí, y diferencia con la zona de arriba.
$summary = [];
foreach (FUELS_MAIN as $f) {
    if ($kind === 'muni') {
        if (!$info || $info[$f] === null) continue;
        $up = $today[$f]['avg'];
        $summary[$f] = ['avg' => $info[$f], 'min' => $info[$f . '_min'], 'max' => $info[$f . '_max'], 'n' => $info[$f . '_n'], 'vs' => $up !== null ? $info[$f] - $up : null];
    } else {
        $st = fuel_area_stats('s.province_id = ?', [$pid], $f);
        if ($st['avg'] === null) continue;
        $up = $national[$f]['avg'];
        $summary[$f] = ['avg' => $st['avg'], 'min' => $st['min'], 'max' => $st['max'], 'n' => $st['n'], 'vs' => $up !== null && !$low ? $st['avg'] - $up : null];
    }
}
$vsLabel = $kind === 'muni' ? 'Frente a la provincia' : 'Frente a España';
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan">
      <a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a>
      <?php if ($kind === 'muni'): ?> / <a href="<?= e(fuel_province_url($pid)) ?>"><?= e($prov) ?></a><?php endif; ?>
    </nav>
    <h1>Gasolineras más baratas en <?= e($placeName) ?></h1>
    <p>
      <?= $stats['n'] ?> <?= $stats['n'] === 1 ? 'gasolinera' : 'gasolineras' ?> con <?= e(mb_strtolower(fuel_name($fuel))) ?><?php if ($avg !== null): ?>. Media de hoy: <strong><?= e(fuel_money($avg)) ?></strong><?php if ($natAvg !== null && !$low): ?>, <?= e(fuel_cents($avg - $natAvg)) ?> frente a la media de España<?php endif; ?><?php endif; ?>.
      <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?>
    </p>
    <?php partial('fuel-tools', ['fuel' => $fuel]); ?>
    <?php if (mail_enabled()): ?><p class="fuel-head__alert"><a href="#aviso"><?= icon('bell') ?> Avísame cuando baje o suba en <?= e($placeName) ?></a></p><?php endif; ?>
  </div>
</div>

<div class="wrap page">
  <?php if ($verdict): ?>
  <div class="verdict verdict--<?= e($verdict[0]) ?>"><span class="verdict__dot"></span><div><strong><?= e($verdict[1]) ?><?= $kind === 'muni' ? ' en ' . e($prov) : '' ?></strong><?= e($verdict[2]) ?></div></div>
  <?php endif; ?>

  <?php if ($summary): ?>
  <section class="block" aria-labelledby="h-sum">
    <h2 id="h-sum">Precio hoy en <?= e($placeName) ?></h2>
    <div class="table-scroll"><table class="fuel-prov fuel-sum">
      <thead><tr><th>Carburante</th><th class="r">Media</th><th class="r">La más barata</th><th class="r">La más cara</th><?php if ($kind === 'muni' || !$low): ?><th class="r"><?= e($vsLabel) ?></th><?php endif; ?><th class="r">Depósito de 50 l*</th></tr></thead>
      <tbody>
      <?php foreach ($summary as $f => $r): ?>
        <tr<?= $f === $fuel ? ' class="is-current"' : '' ?>>
          <td><a href="<?= e($base . $fq($f)) ?>"><?= e(fuel_name($f)) ?></a></td>
          <td class="r" data-label="Media"><strong><?= e($p3($r['avg'])) ?></strong></td>
          <td class="r" data-label="La más barata"><?= e($p3($r['min'])) ?></td>
          <td class="r" data-label="La más cara"><?= e($p3($r['max'])) ?></td>
          <?php if ($kind === 'muni' || !$low): ?><td data-label="<?= e($vsLabel) ?>" class="r <?= $r['vs'] === null ? '' : ($r['vs'] < -0.0005 ? 'is-down' : ($r['vs'] > 0.0005 ? 'is-up' : '')) ?>"><?= $r['vs'] === null ? '–' : (abs($r['vs']) < 0.0005 ? 'igual' : e(fuel_cents($r['vs']))) ?></td><?php endif; ?>
          <td class="r" data-label="Depósito de 50 l"><?= e(number_format($r['avg'] * 50, 2, ',', '.')) ?> €</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Precios en €/l de las gasolineras de venta al público. *Con el precio medio.<?php
      $s95 = $summary['g95'] ?? null;
      if ($s95 && $s95['n'] >= 2 && $kind === 'muni' && $s95['max'] - $s95['min'] >= 0.01 && $s95['max'] - $s95['avg'] <= 0.25): ?> Con gasolina 95, entre la más barata y la más cara hay <?= e(fuel_tank_saving($s95['max'] - $s95['min'])) ?> de diferencia en un depósito de 50 litros.<?php
      elseif ($s95 && $s95['n'] >= 2 && $s95['avg'] - $s95['min'] >= 0.01): ?> En la más barata, un depósito de 50 litros de gasolina 95 sale <?= e(fuel_tank_saving($s95['avg'] - $s95['min'])) ?> más barato que a precio medio.<?php endif; ?></p>
  </section>
  <?php endif; ?>

  <section class="block">
    <h2><?= $kind === 'muni' ? ($stats['n'] === 1 ? 'La gasolinera de ' . e($placeName) : 'De la más barata a la más cara') : 'Las ' . count($stations) . ' más baratas de la provincia' ?></h2>
    <?php if ($stations): ?>
      <?php partial('fuel-table', ['stations' => $stations, 'fuel' => $fuel, 'avg' => $avg, 'showMuni' => $kind === 'province', 'base' => $base]); ?>
    <?php else: ?>
      <p class="empty">Ninguna gasolinera de aquí tiene <?= e(mb_strtolower(fuel_name($fuel))) ?> ahora mismo.</p>
    <?php endif; ?>
  </section>

  <?php
  $zoneKeys = $kind === 'muni' ? ['m' . (int) $muni['id'] => $muni['name'], 'p' . $pid => 'Provincia de ' . $prov] : ['p' . $pid => 'Provincia de ' . $prov, 'es' => 'Toda España'];
  partial('zone-band', ['zones' => $zoneKeys, 'title' => 'Avísame cuando cambie el precio en ' . $placeName, 'fuel' => $fuel === 'g95' && empty($_GET['c']) ? '' : $fuel]);
  ?>

  <?php if ($kind === 'muni' && !empty($x['nearby'])): $me = $info; ?>
  <section class="block" aria-labelledby="h-near">
    <h2 id="h-near">Precio en los municipios de alrededor</h2>
    <p class="fuel-note">Media de hoy en los municipios con gasolinera más cercanos a <?= e($placeName) ?>. La distancia es aproximada, de centro a centro.</p>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Municipio</th><th class="r">Distancia</th><th class="r">Gasolina 95</th><th class="r">Diésel</th><th class="r hide-sm">Gasolineras</th></tr></thead>
      <tbody>
      <?php foreach ($x['nearby'] as $n): $d95 = $n['g95'] !== null && $me['g95'] !== null ? $n['g95'] - $me['g95'] : null; $dd = $n['diesel'] !== null && $me['diesel'] !== null ? $n['diesel'] - $me['diesel'] : null; ?>
        <tr>
          <td><a href="<?= e(fuel_muni_url($n) . $fq($fuel)) ?>"><?= e($n['name']) ?></a><?php if ($n['province_id'] !== $pid): ?> <span class="fuel-muted">(<?= e(FUEL_PROVINCES[$n['province_id']] ?? '') ?>)</span><?php endif; ?></td>
          <td class="r"><?= e(number_format($n['km'], 0, ',', '.')) ?> km</td>
          <td class="r"><?= e($p3($n['g95'])) ?><?php if ($d95 !== null && abs($d95) >= 0.001): ?> <em class="<?= $d95 < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($d95)) ?></em><?php endif; ?></td>
          <td class="r"><?= e($p3($n['diesel'])) ?><?php if ($dd !== null && abs($dd) >= 0.001): ?> <em class="<?= $dd < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($dd)) ?></em><?php endif; ?></td>
          <td class="r hide-sm"><?= (int) $n['n'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Precios medios en €/l. Al lado, la diferencia con la media de <?= e($placeName) ?>.</p>
  </section>
  <?php endif; ?>

  <?php if ($kind === 'province' && count($x['ranked'] ?? []) >= 4): $r = $x['ranked']; $n = count($r); ?>
  <section class="block" aria-labelledby="h-rank">
    <div class="fuel-sec-head">
      <h2 id="h-rank">Municipios más baratos y más caros de <?= e($placeName) ?></h2>
      <?php partial('fuel-tabs', ['fuel' => $fuel, 'base' => $base, 'anchor' => 'h-rank']); ?>
    </div>
    <p class="fuel-note">Media de hoy de <?= e(mb_strtolower(fuel_name($fuel))) ?> en los municipios con al menos dos gasolineras que la venden.</p>
    <div class="fuel-duo">
      <div>
        <h3>Los más baratos</h3>
        <ol class="fuel-rank">
          <?php foreach (array_slice($r, 0, min(10, (int) ceil($n / 2))) as $m): ?>
            <li><a href="<?= e(fuel_muni_url($m) . $fq($fuel)) ?>"><?= e($m['name']) ?></a> <span><?= e($p3($m[$fuel])) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </div>
      <div>
        <h3>Los más caros</h3>
        <ol class="fuel-rank fuel-rank--dear">
          <?php foreach (array_slice(array_reverse($r), 0, min(10, (int) floor($n / 2))) as $m): ?>
            <li><a href="<?= e(fuel_muni_url($m) . $fq($fuel)) ?>"><?= e($m['name']) ?></a> <span><?= e($p3($m[$fuel])) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($chart && count($chart['labels']) > 1): ?>
  <section class="chart-card" aria-labelledby="h-fuel-chart">
    <div class="chart-head"><h2 id="h-fuel-chart">Evolución del precio medio en <?= e($placeName) ?></h2></div>
    <div class="chart-box"><canvas id="fuel-chart" role="img" aria-label="Evolución del precio medio en <?= e($placeName) ?>"></canvas></div>
    <script type="application/json" id="fuel-data"><?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <?php if ($kind === 'muni'): ?><p class="fuel-legend">Media diaria de las gasolineras de <?= e($placeName) ?> que hoy siguen abiertas, con el precio que comunicaron cada día.</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php $months = $x['monthly'] ?? []; if (count($months) >= 2): $ext = $x['extremes'] ?? []; ?>
  <section class="block" aria-labelledby="h-months">
    <h2 id="h-months">Precio medio de cada mes en <?= e($year) ?></h2>
    <div class="table-scroll"><table class="fuel-prov fuel-months">
      <thead><tr><th>Mes</th><?php foreach (FUELS_MAIN as $f): ?><th class="r"><?= e(fuel_name($f)) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php $prev = null; foreach ($months as $ym => $r): ?>
        <tr><td><?= e(mb_strtoupper(mb_substr(MONTHS_ES[(int) substr($ym, 5, 2) - 1], 0, 1)) . mb_substr(MONTHS_ES[(int) substr($ym, 5, 2) - 1], 1)) ?><?= $ym === substr(fuel_last_day(), 0, 7) ? ' <span class="fuel-muted">(hasta hoy)</span>' : '' ?></td>
          <?php foreach (FUELS_MAIN as $f): $d = $prev && $r[$f] !== null && $prev[$f] !== null ? $r[$f] - $prev[$f] : null; ?>
            <td class="r"><?= e($p3($r[$f])) ?><?php if ($d !== null && abs($d) >= 0.001): ?> <em class="<?= $d < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($d)) ?></em><?php endif; ?></td>
          <?php endforeach; ?>
        </tr>
      <?php $prev = $r; endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!empty($ext['g95'])): ?>
    <p class="fuel-legend">Media mensual en €/l y, al lado, el cambio frente al mes anterior. Este año, la gasolina 95 ha ido de <?= e(fuel_money($ext['g95']['lo'][1])) ?> (<?= e(fuel_day_text($ext['g95']['lo'][0])) ?>) a <?= e(fuel_money($ext['g95']['hi'][1])) ?> (<?= e(fuel_day_text($ext['g95']['hi'][0])) ?>)<?php if (!empty($ext['diesel'])): ?>, y el diésel, de <?= e(fuel_money($ext['diesel']['lo'][1])) ?> a <?= e(fuel_money($ext['diesel']['hi'][1])) ?><?php endif; ?>.</p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php $w = $x['weekdays'] ?? null; if ($kind === 'province' && $w): $b95 = array_keys($w['g95'], min($w['g95']))[0]; $bD = array_keys($w['diesel'], min($w['diesel']))[0]; ?>
  <section class="block" aria-labelledby="h-week">
    <h2 id="h-week">Qué día de la semana sale más barato en <?= e($placeName) ?></h2>
    <div class="table-scroll"><table class="fuel-prov fuel-week">
      <thead><tr><th>Día</th><th class="r">Gasolina 95</th><th class="r">Diésel</th></tr></thead>
      <tbody>
      <?php for ($d = 1; $d <= 7; $d++): ?>
        <tr<?= $d === $b95 || $d === $bD ? ' class="is-best"' : '' ?>><td><?= e(mb_strtoupper(mb_substr(fuel_weekday_name($d), 0, 1)) . mb_substr(fuel_weekday_name($d), 1)) ?></td>
          <td class="r"><?= e(fuel_cents($w['g95'][$d])) ?><?= $d === $b95 ? ' <span class="fw__tag">el más barato</span>' : '' ?></td>
          <td class="r"><?= e(fuel_cents($w['diesel'][$d])) ?><?= $d === $bD ? ' <span class="fw__tag">el más barato</span>' : '' ?></td></tr>
      <?php endfor; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Diferencia media de cada día con el resto de su semana, en las últimas <?= (int) $w['weeks'] ?> semanas completas. Son décimas de céntimo: elegir bien la gasolinera ahorra mucho más que elegir el día.</p>
  </section>
  <?php endif; ?>

  <?php $brands = $x['brands'] ?? []; if (count(array_filter($brands, fn ($b) => !$b['other'])) >= 2): $refAvg = $avg; ?>
  <section class="block" aria-labelledby="h-brands">
    <div class="fuel-sec-head">
      <h2 id="h-brands">Precio por marca en <?= e($placeName) ?></h2>
      <?php partial('fuel-tabs', ['fuel' => $fuel, 'base' => $base, 'anchor' => 'h-brands']); ?>
    </div>
    <p class="fuel-note">Media de hoy de <?= e(mb_strtolower(fuel_name($fuel))) ?> en cada marca<?= $kind === 'province' ? ' con al menos tres gasolineras en la provincia' : '' ?>, de la más barata a la más cara.</p>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Marca</th><th class="r">Gasolineras</th><th class="r">Media</th><th class="r hide-sm">La más barata</th><th class="r">Frente a la media</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($brands, 0, 15) as $b): $d = $refAvg !== null ? $b['avg'] - $refAvg : null; ?>
        <tr><td><?php if ($b['brand']): ?><a href="<?= e(fuel_brand_url($b['brand']['slug'])) ?>"><?= e($b['name']) ?></a><?php else: ?><span class="fuel-muted"><?= e($b['name']) ?></span><?php endif; ?></td>
          <td class="r"><?= (int) $b['n'] ?></td><td class="r"><strong><?= e($p3($b['avg'])) ?></strong></td><td class="r hide-sm"><?= e($p3($b['min'])) ?></td>
          <td class="r <?= $d === null ? '' : ($d < -0.0005 ? 'is-down' : ($d > 0.0005 ? 'is-up' : '')) ?>"><?= $d === null ? '–' : e(fuel_cents($d)) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">El rótulo es el que cada gasolinera comunica al Ministerio. Las automáticas y las de supermercado suelen salir más baratas.</p>
  </section>
  <?php endif; ?>

  <?php if ($kind === 'muni' && !empty($x['h24list']) && $stats['n'] > 1): ?>
  <section class="block" aria-labelledby="h-24">
    <h2 id="h-24">Gasolineras abiertas 24 horas en <?= e($placeName) ?></h2>
    <ul class="fuel-24">
      <?php foreach ($x['h24list'] as $s): ?>
        <li><a href="<?= e(fuel_station_url($s)) ?>"><?= e($s['name']) ?></a> <span><?= e($s['address']) ?></span> <strong><?= $s[$fuel] !== null ? e(fuel_money($s[$fuel])) : '' ?></strong></li>
      <?php endforeach; ?>
    </ul>
    <p class="fuel-legend">Abren todos los días a cualquier hora, según el horario que comunican al Ministerio. <a href="<?= e(url('gasolina/' . fuel_province_slug($pid) . '/24-horas')) ?>">Todas las de la provincia de <?= e($prov) ?></a></p>
  </section>
  <?php elseif ($kind === 'province' && ($x['h24'] ?? 0) > 0): ?>
  <p class="fuel-more"><?= icon('clock') ?> <a href="<?= e(url('gasolina/' . fuel_province_slug($pid) . '/24-horas')) ?>">Las <?= (int) $x['h24'] ?> gasolineras abiertas 24 horas en <?= e($placeName) ?>, por precio</a></p>
  <?php endif; ?>

  <?php if ($munis): ?>
  <section class="block">
    <h2>Municipios de <?= e($placeName) ?></h2>
    <ul class="fuel-munis">
      <?php foreach ($munis as $m): ?><li><a href="<?= e(fuel_muni_url($m) . $fq($fuel)) ?>"><?= e($m['name']) ?></a> <span><?= (int) $m['stations'] ?></span></li><?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($faqs): ?>
  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes sobre la gasolina en <?= e($placeName) ?></h2>
    <?php foreach ($faqs as [$q, $a]): ?>
      <h3><?= e($q) ?></h3>
      <p><?= e($a) ?></p>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($kind === 'muni'): ?>
    <p class="fuel-more"><a href="<?= e(fuel_province_url($pid)) ?>">Ver las más baratas de toda la provincia de <?= e($prov) ?></a></p>
  <?php endif; ?>
  <?php partial('fuel-reads'); ?>
  <?php partial('car-strip'); ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. Solo gasolineras de venta al público. El precio válido es el del surtidor.</p>
</div>
