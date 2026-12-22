<?php
/** @var int $pid @var string $pslug @var string $pname @var string $fuel @var array $stations @var int $n24 @var int $total @var array $munis @var array $stats @var array $faqs @var string $updated */
$base = url('gasolina/' . $pslug . '/24-horas');
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / <a href="<?= e(fuel_province_url($pid)) ?>"><?= e($pname) ?></a></nav>
    <h1>Gasolineras 24 horas en <?= e($pname) ?></h1>
    <p><?= $n24 ?> de las <?= $total ?> gasolineras de <?= e($pname) ?> abren las 24 horas todos los días.<?php if ($stats['avg'] !== null): ?> Su media de <?= e(mb_strtolower(fuel_name($fuel))) ?> hoy: <strong><?= e(fuel_money($stats['avg'])) ?></strong>.<?php endif; ?> <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
    <?php partial('fuel-tools', ['fuel' => $fuel]); ?>
  </div>
</div>

<div class="wrap page">
  <section class="block">
    <div class="fuel-sec-head">
      <h2><?= count($stations) < $n24 ? 'Las ' . count($stations) . ' más baratas' : 'De la más barata a la más cara' ?></h2>
      <?php partial('fuel-tabs', ['fuel' => $fuel, 'base' => $base]); ?>
    </div>
    <?php if ($stations): ?>
      <?php partial('fuel-table', ['stations' => $stations, 'fuel' => $fuel, 'avg' => $stats['avg'], 'showMuni' => true, 'base' => $base]); ?>
    <?php else: ?>
      <p class="empty">Ninguna gasolinera de <?= e($pname) ?> abre las 24 horas todos los días según los datos del Ministerio.</p>
    <?php endif; ?>
  </section>

  <?php if ($munis): ?>
  <section class="block">
    <h2>Municipios con gasolineras 24 horas</h2>
    <ul class="fuel-munis">
      <?php foreach ($munis as $m): ?><li><a href="<?= e(fuel_muni_url($m)) ?>"><?= e($m['name']) ?></a> <span><?= (int) $m['n'] ?></span></li><?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
    <h3>¿Cómo se paga de noche en una gasolinera 24 horas?</h3>
    <p>En las automáticas se paga siempre en el terminal del surtidor, con tarjeta y a veces con billetes. En las que tienen personal, de noche es habitual atender por una ventanilla. Si vas a pagar en efectivo, mira antes la ficha de la gasolinera o llama.</p>
  </section>
  <p class="fuel-more"><a href="<?= e(fuel_province_url($pid)) ?>">Todas las gasolineras de <?= e($pname) ?>, abran o no de noche</a></p>
  <p class="fineprint">Fuente: horarios y precios comunicados por las gasolineras al Ministerio para la Transición Ecológica y el Reto Demográfico. Contamos como 24 horas las que abren a cualquier hora todos los días de la semana. En festivos el horario puede cambiar.</p>
</div>
