<?php
/** @var array $b @var string $fuel @var array $provRows @var array $cheapest @var ?int $pos @var int $brandsN @var ?int $below @var array $faqs @var string $updated */
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$base = fuel_brand_url($b['slug']);
$d = $b['g95'] !== null ? $b['g95'] - $b['g95_all'] : null;
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / <a href="<?= e(url('gasolina/marcas')) ?>">Marcas</a></nav>
    <h1>Precio de la gasolina en <?= e($b['name']) ?> hoy</h1>
    <p><?= e(number_format($b['n'], 0, ',', '.')) ?> gasolineras <?= e($b['name']) ?> en <?= (int) $b['provs'] ?> <?= $b['provs'] === 1 ? 'provincia' : 'provincias' ?>.<?php if ($d !== null): ?> Su gasolina 95 cuesta de media <strong><?= e(fuel_money($b['g95'])) ?></strong>, <?= abs($d) < 0.0005 ? 'igual que' : e(fuel_cents($d)) . ' frente a' ?> la media de todas las gasolineras.<?php endif; ?> <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
  </div>
</div>

<div class="wrap page">
  <section class="fuel-now" aria-label="Precio medio de <?= e($b['name']) ?>">
    <?php foreach (['g95', 'diesel'] as $f): if ($b[$f] === null) continue; $dd = $b[$f] - $b[$f . '_all']; ?>
      <div class="fuel-now__card">
        <span><?= e(fuel_name($f)) ?>, media de <?= e($b['name']) ?></span>
        <strong><?= e(fuel_money($b[$f])) ?></strong>
        <em class="<?= $dd < -0.0005 ? 'is-down' : ($dd > 0.0005 ? 'is-up' : '') ?>"><?= e(fuel_cents($dd)) ?> frente a la media</em>
      </div>
    <?php endforeach; ?>
    <div class="fuel-now__card">
      <span>Puesto entre <?= (int) $brandsN ?> marcas</span>
      <strong><?= $pos ? e(fuel_ord($pos)) : '–' ?></strong>
      <em>de la más barata a la más cara</em>
    </div>
  </section>

  <?php if ($cheapest): ?>
  <section class="block" aria-labelledby="h-cheap">
    <div class="fuel-sec-head">
      <h2 id="h-cheap">Las <?= e($b['name']) ?> más baratas hoy</h2>
      <?php partial('fuel-tabs', ['fuel' => $fuel, 'base' => $base, 'anchor' => 'h-cheap']); ?>
    </div>
    <?php partial('fuel-table', ['stations' => $cheapest, 'fuel' => $fuel, 'avg' => null, 'showMuni' => true, 'base' => $base]); ?>
    <?php if (empty($onlyLow)): ?><p class="fuel-legend">Península y Baleares.</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="block" aria-labelledby="h-prov">
    <h2 id="h-prov"><?= e($b['name']) ?> en cada provincia</h2>
    <p class="fuel-note">Media de hoy de las gasolineras <?= e($b['name']) ?> de cada provincia y su diferencia con la media de todas las gasolineras de esa provincia.<?php if ($below !== null): ?> El <?= (int) $below ?> % de sus gasolineras tiene la gasolina 95 por debajo de la media de su provincia.<?php endif; ?></p>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Provincia</th><th class="r">Gasolineras</th><th class="r">Gasolina 95</th><th class="r">Diésel</th></tr></thead>
      <tbody>
      <?php foreach ($provRows as $r): ?>
        <tr><td><a href="<?= e(fuel_province_url($r['id'])) ?>"><?= e($r['name']) ?></a></td><td class="r"><?= (int) $r['n'] ?></td>
          <?php foreach (['g95', 'diesel'] as $f): $v = $r[$f]; $vs = $r[$f . '_vs']; ?>
            <td class="r"><?= e($p3($v)) ?><?php if ($vs !== null && abs($vs) >= 0.001): ?> <em class="<?= $vs < 0 ? 'is-down' : 'is-up' ?>"><?= e(fuel_cents($vs)) ?></em><?php endif; ?></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Precios medios en €/l. Al lado, la diferencia con la media de la provincia: en verde, más barata.</p>
  </section>

  <?php if ($faqs): ?>
  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes sobre <?= e($b['name']) ?></h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php endif; ?>
  <p class="fuel-more"><a href="<?= e(url('gasolina/marcas')) ?>">Comparar con las demás marcas</a></p>
  <?php partial('fuel-reads'); ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. Contamos como <?= e($b['name']) ?> las gasolineras cuyo rótulo es <?= e($b['name']) ?> o empieza por esa palabra. Cuándo Comprar no tiene relación con ninguna marca de carburantes.</p>
</div>
