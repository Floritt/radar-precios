<?php
/** @var string $fuel @var array $list @var int $n24 @var int $total @var array $cheapest @var string $updated */
$base = url('gasolina/24-horas');
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / 24 horas</nav>
    <div class="page-head__icon">
      <?= icon('clock') ?>
      <div>
        <h1>Gasolineras 24 horas</h1>
        <p><?= e(number_format($n24, 0, ',', '.')) ?> de las <?= e(number_format($total, 0, ',', '.')) ?> gasolineras de España abren las 24 horas todos los días. Elige tu provincia para verlas por precio. <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
      </div>
    </div>
  </div>
</div>

<div class="wrap page">
  <section class="block" aria-labelledby="h-list">
    <h2 id="h-list">Por provincia</h2>
    <ul class="fuel-24prov">
      <?php foreach ($list as $p): if (!$p['n']) continue; ?>
        <li><a href="<?= e(url('gasolina/' . fuel_province_slug($p['id']) . '/24-horas')) ?>"><?= e($p['name']) ?></a> <span><?= (int) $p['n'] ?> de <?= (int) $p['total'] ?></span><?php if ($p['min'] !== null): ?> <strong>desde <?= e(number_format((float) $p['min'], 3, ',', '.')) ?></strong><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="fuel-legend">Gasolineras abiertas las 24 horas de cada provincia, del total, y el precio más bajo de <?= e(mb_strtolower(fuel_name($fuel))) ?> entre ellas, en €/l.</p>
  </section>

  <?php if ($cheapest): ?>
  <section class="block" aria-labelledby="h-cheap">
    <div class="fuel-sec-head">
      <h2 id="h-cheap">Las 24 horas más baratas de la península y Baleares</h2>
      <?php partial('fuel-tabs', ['fuel' => $fuel, 'base' => $base, 'anchor' => 'h-cheap']); ?>
    </div>
    <?php partial('fuel-table', ['stations' => $cheapest, 'fuel' => $fuel, 'avg' => null, 'showMuni' => true, 'base' => $base]); ?>
  </section>
  <?php endif; ?>
  <p class="fineprint">Fuente: horarios y precios comunicados por las gasolineras al Ministerio para la Transición Ecológica y el Reto Demográfico. Contamos como 24 horas las que abren a cualquier hora todos los días de la semana.</p>
</div>
