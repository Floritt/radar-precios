<?php
/** @var array $chart @var array $monthly @var array $months @var array $ext @var ?array $first @var ?string $firstDay @var ?array $last @var string $year @var array $faqs @var string $updated */
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / Histórico</nav>
    <h1>Histórico del precio de la gasolina en España</h1>
    <p>La media de España de cada día, con los precios de todas las gasolineras de venta al público. <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
  </div>
</div>

<div class="wrap page">
  <?php if ($first && $last): ?>
  <section class="fuel-now" aria-label="El año en cifras">
    <?php foreach (FUELS_MAIN as $f): if (empty($ext[$f]) || $first[$f] === null || $last[$f] === null) continue; $d = $last[$f] - $first[$f]; ?>
      <div class="fuel-now__card">
        <span><?= e(fuel_name($f)) ?> en <?= e($year) ?></span>
        <strong><?= e(fuel_money($last[$f])) ?></strong>
        <em class="<?= $d < 0 ? 'is-down' : ($d > 0 ? 'is-up' : '') ?>"><?= e(fuel_cents($d)) ?> desde el <?= e(fuel_day_text($firstDay)) ?></em>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if (count($chart['labels']) > 1): ?>
  <section class="chart-card" aria-labelledby="h-fuel-chart">
    <div class="chart-head"><h2 id="h-fuel-chart">Precio medio de cada día</h2></div>
    <div class="chart-box"><canvas id="fuel-chart" role="img" aria-label="Precio medio de cada día de la gasolina 95, el diésel y la gasolina 98 en España"></canvas></div>
    <script type="application/json" id="fuel-data"><?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </section>
  <?php endif; ?>

  <section class="block" aria-labelledby="h-months">
    <h2 id="h-months">Media de cada mes</h2>
    <div class="table-scroll"><table class="fuel-prov fuel-months">
      <thead><tr><th>Mes</th><?php foreach (FUELS_MAIN as $f): ?><th class="r"><?= e(fuel_name($f)) ?></th><?php endforeach; ?><th class="r">Depósito de 50 l de gasolina 95</th></tr></thead>
      <tbody>
      <?php $prev = null; foreach ($monthly as $ym => $r): ?>
        <tr><td><a href="<?= e(url('gasolina/historico/' . $ym)) ?>"><?= e(fuel_month_text($ym, true)) ?></a><?= $ym === substr(fuel_last_day(), 0, 7) ? ' <span class="fuel-muted">(hasta hoy)</span>' : '' ?></td>
          <?php foreach (FUELS_MAIN as $f): $d = $prev && $r[$f] !== null && $prev[$f] !== null ? $r[$f] - $prev[$f] : null; ?>
            <td class="r"><?= e($p3($r[$f])) ?><?php if ($d !== null && abs($d) >= 0.001): ?> <em class="<?= $d < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($d)) ?></em><?php endif; ?></td>
          <?php endforeach; ?>
          <td class="r"><?= $r['g95'] !== null ? e(number_format($r['g95'] * 50, 2, ',', '.')) . ' €' : '–' ?></td></tr>
      <?php $prev = $r; endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Media de España en €/l y, al lado, el cambio frente al mes anterior. Pulsa un mes para ver el precio de cada día y de cada provincia.</p>
  </section>

  <?php if ($ext): ?>
  <section class="block" aria-labelledby="h-ext">
    <h2 id="h-ext">Los días más caros y más baratos de <?= e($year) ?></h2>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Carburante</th><th class="r">Día más barato</th><th class="r">Día más caro</th><th class="r">Diferencia</th></tr></thead>
      <tbody>
      <?php foreach ($ext as $f => $x): ?>
        <tr><td><?= e(fuel_name($f)) ?></td>
          <td class="r"><?= e($p3($x['lo'][1])) ?> <small class="fuel-muted"><?= e(fuel_day_text($x['lo'][0])) ?></small></td>
          <td class="r"><?= e($p3($x['hi'][1])) ?> <small class="fuel-muted"><?= e(fuel_day_text($x['hi'][0])) ?></small></td>
          <td class="r"><?= e(number_format(($x['hi'][1] - $x['lo'][1]) * 100, 1, ',', '.')) ?> cts</td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!empty($ext['g95'])): ?><p class="fuel-legend">Con la gasolina 95, llenar 50 litros el día más caro costó <?= e(fuel_tank_saving($ext['g95']['hi'][1] - $ext['g95']['lo'][1])) ?> más que el día más barato.</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php partial('fuel-reads', ['slugs' => ['cuanto-ha-subido-la-gasolina-en-2026', 'por-que-sube-y-baja-el-precio-de-la-gasolina', 'cuantos-impuestos-tiene-la-gasolina', 'es-mas-caro-el-diesel-que-la-gasolina', 'como-saber-cuando-baja-la-gasolina', 'que-dia-es-mas-barato-echar-gasolina']]); ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. Media simple de todas las gasolineras de venta al público de España, incluidas Canarias, Ceuta y Melilla.</p>
</div>
