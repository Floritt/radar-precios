<?php
/** @var array $all @var array $cheapest @var array $provs @var int $total @var array $faqs @var string $updated */
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$avg = (float) $all['avg'];
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / AdBlue</nav>
    <h1>Precio del AdBlue hoy</h1>
    <p>AdBlue de surtidor en las <?= e(number_format((int) $all['n'], 0, ',', '.')) ?> gasolineras que comunican su precio al Ministerio. Media de hoy: <strong><?= e(fuel_money($avg)) ?></strong>. <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
  </div>
</div>

<div class="wrap page">
  <section class="fuel-now" aria-label="Precio del AdBlue hoy">
    <div class="fuel-now__card"><span>Precio medio</span><strong><?= e(fuel_money($avg)) ?></strong><em>en surtidor</em></div>
    <div class="fuel-now__card"><span>El más barato</span><strong><?= e(fuel_money($all['min'])) ?></strong><em>en toda España</em></div>
    <div class="fuel-now__card"><span>10 litros, de media</span><strong><?= e(number_format($avg * 10, 2, ',', '.')) ?> €</strong><em>con el precio medio</em></div>
  </section>

  <section class="block" aria-labelledby="h-cheap">
    <h2 id="h-cheap">Las gasolineras con el AdBlue más barato</h2>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>#</th><th>Gasolinera</th><th class="r">AdBlue</th><th class="r hide-sm">Diésel</th></tr></thead>
      <tbody>
      <?php foreach ($cheapest as $i => $s): ?>
        <tr><td class="fuel-muted"><?= $i + 1 ?></td><td><a href="<?= e(fuel_station_url($s)) ?>"><?= e($s['name']) ?></a><span class="fuel-near__addr"><?= e($s['address']) ?>, <?= e($s['muni_name']) ?> (<?= e(FUEL_PROVINCES[(int) $s['province_id']] ?? '') ?>)</span></td>
          <td class="r"><strong><?= e($p3($s['adblue'])) ?></strong></td><td class="r hide-sm"><?= e($p3($s['diesel'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Precios en €/l.</p>
  </section>

  <section class="block" aria-labelledby="h-provs">
    <h2 id="h-provs">AdBlue por provincia</h2>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Provincia</th><th class="r">Gasolineras</th><th class="r">Media</th><th class="r">El más barato</th></tr></thead>
      <tbody>
      <?php foreach ($provs as $r): ?>
        <tr><td><a href="<?= e(fuel_province_url($r['id'])) ?>"><?= e($r['name']) ?></a></td><td class="r"><?= (int) $r['n'] ?></td><td class="r"><?= e($p3($r['avg'])) ?></td><td class="r"><?= e($p3($r['min'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">De la provincia más barata a la más cara, en €/l. Solo cuentan las gasolineras que comunican el precio de su AdBlue de surtidor.</p>
  </section>

  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php partial('fuel-reads', ['slugs' => ['que-es-el-adblue', 'coche-diesel-o-gasolina-cual-comprar', 'es-mas-caro-el-diesel-que-la-gasolina', 'que-pasa-si-echo-gasolina-a-un-diesel']]); ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. El precio válido es el del surtidor.</p>
</div>
