<?php
/** @var string $ym @var string $title @var array $daily @var ?array $avg @var ?array $prevAvg @var ?string $prevYm @var ?string $nextYm @var array $ext @var array $provRows @var bool $current @var array $faqs @var array $chart */
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$weekday = fn (string $d) => fuel_weekday_name((int) date('N', strtotime($d)));
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / <a href="<?= e(url('gasolina/historico')) ?>">Histórico</a></nav>
    <h1><?= e($title) ?></h1>
    <p>Media de España de cada día<?= $current ? ', hasta hoy' : '' ?>, con los precios de todas las gasolineras de venta al público.</p>
  </div>
</div>

<div class="wrap page">
  <?php if ($avg): ?>
  <section class="fuel-now" aria-label="Media del mes">
    <?php foreach (FUELS_MAIN as $f): if ($avg[$f] === null) continue; $d = $prevAvg && $prevAvg[$f] !== null ? $avg[$f] - $prevAvg[$f] : null; ?>
      <div class="fuel-now__card">
        <span><?= e(fuel_name($f)) ?>, media del mes</span>
        <strong><?= e(fuel_money($avg[$f])) ?></strong>
        <?php if ($d !== null): ?><em class="<?= $d < 0 ? 'is-down' : ($d > 0 ? 'is-up' : '') ?>"><?= e(fuel_cents($d)) ?> frente a <?= e(MONTHS_ES[(int) substr($prevYm, 5, 2) - 1]) ?></em><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <nav class="fuel-pager" aria-label="Otros meses">
    <?php if ($prevYm): ?><a href="<?= e(url('gasolina/historico/' . $prevYm)) ?>">← <?= e(fuel_month_text($prevYm, true)) ?></a><?php else: ?><span></span><?php endif; ?>
    <a href="<?= e(url('gasolina/historico')) ?>">Todos los meses</a>
    <?php if ($nextYm): ?><a href="<?= e(url('gasolina/historico/' . $nextYm)) ?>"><?= e(fuel_month_text($nextYm, true)) ?> →</a><?php else: ?><span></span><?php endif; ?>
  </nav>

  <?php if (count($chart['labels']) > 1): ?>
  <section class="chart-card" aria-labelledby="h-fuel-chart">
    <div class="chart-head"><h2 id="h-fuel-chart">Evolución durante el mes</h2></div>
    <div class="chart-box"><canvas id="fuel-chart" role="img" aria-label="Precio medio de cada día de <?= e(fuel_month_text($ym)) ?>"></canvas></div>
    <script type="application/json" id="fuel-data"><?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </section>
  <?php endif; ?>

  <section class="block" aria-labelledby="h-days">
    <h2 id="h-days">Precio medio de cada día</h2>
    <div class="table-scroll"><table class="fuel-prov fuel-days">
      <thead><tr><th>Día</th><?php foreach (FUELS_MAIN as $f): ?><th class="r"><?= e(fuel_name($f)) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php $prev = null; foreach ($daily as $day => $r): $isLo = !empty($ext['g95']) && $ext['g95']['lo'][0] === $day; $isHi = !empty($ext['g95']) && $ext['g95']['hi'][0] === $day; ?>
        <tr<?= $isLo ? ' class="is-best"' : '' ?>><td><?= (int) substr($day, 8, 2) ?> <span class="fuel-muted"><?= e($weekday($day)) ?></span><?= $isLo ? ' <span class="fw__tag">el más barato</span>' : ($isHi ? ' <span class="fw__tag fw__tag--hi">el más caro</span>' : '') ?></td>
          <?php foreach (FUELS_MAIN as $f): $d = $prev && $r[$f] !== null && $prev[$f] !== null ? $r[$f] - $prev[$f] : null; ?>
            <td class="r"><?= e($p3($r[$f])) ?><?php if ($d !== null && abs($d) >= 0.001): ?> <em class="<?= $d < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($d)) ?></em><?php endif; ?></td>
          <?php endforeach; ?></tr>
      <?php $prev = $r; endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Media de España en €/l y, al lado, el cambio frente al día anterior. «El más barato» y «el más caro» se refieren a la gasolina 95.</p>
  </section>

  <?php $pen = array_values(array_filter($provRows, fn ($r) => !$r['low'])); $low = array_values(array_filter($provRows, fn ($r) => $r['low'])); ?>
  <?php if ($pen): ?>
  <section class="block" aria-labelledby="h-provs">
    <h2 id="h-provs">Media del mes en cada provincia</h2>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>#</th><th>Provincia</th><th class="r">Gasolina 95</th><th class="r">Diésel</th></tr></thead>
      <tbody>
      <?php foreach ($pen as $i => $r): ?>
        <tr><td class="fuel-muted"><?= $i + 1 ?></td><td><a href="<?= e(fuel_province_url($r['id'])) ?>"><?= e($r['name']) ?></a></td><td class="r"><?= e($p3($r['g95'])) ?></td><td class="r"><?= e($p3($r['diesel'])) ?></td></tr>
      <?php endforeach; ?>
      <?php foreach ($low as $r): ?>
        <tr class="fuel-low-row"><td></td><td><a href="<?= e(fuel_province_url($r['id'])) ?>"><?= e($r['name']) ?></a> <span class="fuel-muted">(otros impuestos)</span></td><td class="r"><?= e($p3($r['g95'])) ?></td><td class="r"><?= e($p3($r['diesel'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Provincias de la península y Baleares, de la más barata a la más cara en gasolina 95. Al final, Canarias, Ceuta y Melilla.</p>
  </section>
  <?php endif; ?>

  <?php if ($faqs): ?>
  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php endif; ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. Media simple de todas las gasolineras de venta al público de España, incluidas Canarias, Ceuta y Melilla.</p>
</div>
