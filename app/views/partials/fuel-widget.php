<?php
/**
 * Bloque de datos de gasolina dentro de un artículo. Los datos se calculan al abrir la página, así que siempre están al día.
 * @var string $type @var array $d
 */
$weekdays = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
$cents = fn (?float $v) => $v === null ? '–' : fuel_cents($v);
$price = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$updated = 'Datos del Ministerio a ' . fuel_day_text($d['day']) . '. Se actualizan solos cada día.';
?>
<figure class="fw fw--<?= e($type) ?>">
<?php if ($type === 'hoy'): ?>
  <figcaption class="fw__title">Precio medio en España <?= $d['day'] === date('Y-m-d') ? 'hoy' : 'el ' . e(fuel_day_text($d['day'])) ?></figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Carburante</th><th scope="col">Media</th><th scope="col">En 7 días</th><th scope="col">La más barata*</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): ?>
      <tr><th scope="row"><?= e(fuel_name($r['fuel'])) ?></th><td><b><?= e($price($r['avg'])) ?> €/l</b></td><td class="<?= ($r['diff7'] ?? 0) < 0 ? 'is-down' : 'is-up' ?>"><?= e($cents($r['diff7'])) ?></td><td><?= e($price($r['min'])) ?> €/l</td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">*Península y Baleares. <?= e($updated) ?> <a href="<?= e(url('gasolina')) ?>">Ver por provincia y gasolinera</a></p>

<?php elseif ($type === 'dias'): $best95 = array_keys($d['g95'], min($d['g95']))[0]; $bestD = array_keys($d['diesel'], min($d['diesel']))[0]; ?>
  <figcaption class="fw__title">Qué día de la semana sale más barato repostar</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Día</th><th scope="col">Gasolina 95</th><th scope="col">Diésel</th></tr></thead>
    <tbody>
    <?php foreach ($weekdays as $n => $name): ?>
      <tr<?= $n === $best95 || $n === $bestD ? ' class="is-best"' : '' ?>><th scope="row"><?= e($name) ?></th><td><?= e($cents($d['g95'][$n])) ?><?= $n === $best95 ? ' <span class="fw__tag">el más barato</span>' : '' ?></td><td><?= e($cents($d['diesel'][$n])) ?><?= $n === $bestD ? ' <span class="fw__tag">el más barato</span>' : '' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Diferencia media de cada día con el resto de su semana, en las últimas <?= (int) $d['weeks'] ?> semanas completas. Media de España. <?= e($updated) ?></p>

<?php elseif ($type === 'meses'): ?>
  <figcaption class="fw__title">Precio medio de cada mes en <?= e($d['year']) ?></figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Mes</th><?php foreach (FUELS_MAIN as $f): ?><th scope="col"><?= e(fuel_name($f)) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): ?>
      <tr><th scope="row"><?= e(mb_strtoupper(mb_substr(MONTHS_ES[$r['month'] - 1], 0, 1)) . mb_substr(MONTHS_ES[$r['month'] - 1], 1)) ?></th><?php foreach (FUELS_MAIN as $f): ?><td><?= e($price($r[$f])) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Media de España en €/l. El mes en curso, hasta hoy. <?= e($updated) ?></p>

<?php elseif ($type === 'anio'): ?>
  <figcaption class="fw__title">El año <?= e($d['year']) ?> en cifras</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Carburante</th><th scope="col">1 de enero</th><th scope="col">Más barato</th><th scope="col">Más caro</th><th scope="col">Hoy</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): ?>
      <tr><th scope="row"><?= e(fuel_name($r['fuel'])) ?></th>
        <td><?= e($price($r['first']['avg'])) ?></td>
        <td><?= e($price($r['lo']['avg'])) ?><small><?= e(fuel_day_text((string) $r['lo']['day'])) ?></small></td>
        <td><?= e($price($r['hi']['avg'])) ?><small><?= e(fuel_day_text((string) $r['hi']['day'])) ?></small></td>
        <td><b><?= e($price($r['now'])) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Media de España en €/l. <?= e($updated) ?></p>

<?php elseif ($type === 'provincias'): ?>
  <figcaption class="fw__title">Precio medio por provincia hoy</figcaption>
  <div class="table-scroll"><table class="fw__table fw__table--long">
    <thead><tr><th scope="col">#</th><th scope="col">Provincia</th><th scope="col">Gasolina 95</th><th scope="col">Diésel</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><th scope="row"><a href="<?= e(fuel_province_url((int) $r['id'])) ?>"><?= e($r['name']) ?></a><?= $r['low'] ? '*' : '' ?></th><td><?= e($price($r['g95'])) ?></td><td><?= e($price($r['diesel'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Ordenadas por gasolina 95, en €/l. *Canarias, Ceuta y Melilla pagan menos impuestos por los carburantes. <?= e($updated) ?></p>

<?php elseif ($type === 'marcas'): ?>
  <figcaption class="fw__title">Precio medio por marca hoy</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Marca</th><th scope="col">Gasolineras</th><th scope="col">Gasolina 95</th><th scope="col">Diésel</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): $diff = $d['all']['g95'] !== null && $r['g95'] !== null ? (float) $r['g95'] - (float) $d['all']['g95'] : null; ?>
      <tr><th scope="row"><a href="<?= e(fuel_brand_url($r['slug'])) ?>"><?= e($r['name']) ?></a></th><td><?= (int) $r['n'] ?></td><td><?= e($price($r['g95'])) ?> <small class="<?= ($diff ?? 0) < 0 ? 'is-down' : 'is-up' ?>"><?= e($cents($diff)) ?></small></td><td><?= e($price($r['diesel'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Península y Baleares, marcas con 60 gasolineras o más, en €/l. Al lado, la diferencia con la media (<?= e($price($d['all']['g95'])) ?>). <a href="<?= e(url('gasolina/marcas')) ?>">Todas las marcas</a>. <?= e($updated) ?></p>

<?php elseif ($type === 'ciudades'): ?>
  <figcaption class="fw__title">Diferencia entre la gasolinera más barata y la más cara</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Municipio</th><th scope="col">Gasolineras</th><th scope="col">Más barata</th><th scope="col">Más cara</th><th scope="col">Diferencia</th><th scope="col">En 50 litros</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): $gap = (float) $r['hi'] - (float) $r['lo']; ?>
      <tr><th scope="row"><a href="<?= e(fuel_muni_url($r)) ?>"><?= e(fuel_pretty_place((string) $r['name'])) ?></a></th><td><?= (int) $r['n'] ?></td><td><?= e($price($r['lo'])) ?></td><td><?= e($price($r['hi'])) ?></td><td><?= e(fuel_cents($gap)) ?></td><td><b><?= e(number_format($gap * 50, 2, ',', '.')) ?> €</b></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Gasolina 95 en los municipios con más gasolineras, en €/l. <?= e($updated) ?></p>

<?php elseif ($type === 'deposito'): ?>
  <figcaption class="fw__title">Cuánto cuesta llenar el depósito hoy</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Litros</th><?php foreach ($d['rows'] as $r): ?><th scope="col"><?= e(fuel_name($r['fuel'])) ?>, media</th><th scope="col"><?= e(fuel_name($r['fuel'])) ?>, las más baratas</th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($d['litres'] as $l): ?>
      <tr><th scope="row"><?= (int) $l ?> l</th><?php foreach ($d['rows'] as $r): ?><td><?= $r['avg'] !== null ? e(number_format($r['avg'] * $l, 2, ',', '.')) . ' €' : '–' ?></td><td><?= $r['cheap'] !== null ? e(number_format($r['cheap'] * $l, 2, ',', '.')) . ' €' : '–' ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Media de España y media de las 100 gasolineras más baratas de la península y Baleares. <?= e($updated) ?></p>
<?php elseif ($type === 'viaje'): ?>
  <figcaption class="fw__title">Cuánto cuesta recorrer <?= e(number_format($d['km'], 0, ',', '.')) ?> km con el precio de hoy</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Si tu coche gasta</th><?php foreach ($d['rows'] as $r): ?><th scope="col"><?= e(fuel_name($r['fuel'])) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($d['cons'] as $c): ?>
      <tr><th scope="row"><?= (int) $c ?> l cada 100 km</th><?php foreach ($d['rows'] as $r): ?><td><?= $r['avg'] !== null ? e(number_format($d['km'] * $c / 100 * $r['avg'], 2, ',', '.')) . ' €' : '–' ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">Solo ida, con el precio medio en España (<?php foreach ($d['rows'] as $i => $r): ?><?= $i ? ' y ' : '' ?><?= e(mb_strtolower(fuel_name($r['fuel']))) ?> a <?= e($price($r['avg'])) ?> €/l<?php endforeach; ?>). Para ida y vuelta, multiplica por dos. <?= e($updated) ?></p>

<?php elseif ($type === 'impuestos'): $t = $d['tax']; $c2 = fn ($v) => number_format($v * 100, 1, ',', '.') . ' cts'; ?>
  <figcaption class="fw__title">Cuánto de cada litro son impuestos hoy</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col"></th><?php foreach ($d['rows'] as $r): ?><th scope="col"><?= e(fuel_name($r['fuel'])) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
      <tr><th scope="row">Precio medio</th><?php foreach ($d['rows'] as $r): ?><td><b><?= e($price($r['price'])) ?> €/l</b></td><?php endforeach; ?></tr>
      <tr><th scope="row">Impuesto sobre hidrocarburos</th><?php foreach ($d['rows'] as $r): ?><td><?= e($c2($r['ieh'])) ?></td><?php endforeach; ?></tr>
      <tr><th scope="row">IVA (<?= (int) $t['iva'] ?> %)</th><?php foreach ($d['rows'] as $r): ?><td><?= e($c2($r['iva'])) ?></td><?php endforeach; ?></tr>
      <tr><th scope="row">Total de impuestos</th><?php foreach ($d['rows'] as $r): ?><td><b><?= e($c2($r['taxes'])) ?></b> <small><?= e(number_format($r['taxes'] / $r['price'] * 100, 0, ',', '.')) ?> % del precio</small></td><?php endforeach; ?></tr>
      <tr><th scope="row">Producto, logística y margen</th><?php foreach ($d['rows'] as $r): ?><td><?= e($c2($r['rest'])) ?></td><?php endforeach; ?></tr>
    </tbody>
  </table></div>
  <p class="fw__note">Media de hoy de la península y Baleares. Impuestos en vigor desde el <?= e(fuel_day_text($t['from'])) ?><?php if ($t['next']): $dg = $t['next']['g95'] - $t['g95']; $dd = $t['next']['diesel'] - $t['diesel']; ?>. Desde el <?= e(fuel_day_text($t['next']['from'])) ?>, el impuesto de la gasolina <?= abs($dg) < 0.0005 ? 'no cambia' : ($dg > 0 ? 'sube ' : 'baja ') . e($c2(abs($dg))) . ' por litro' ?> y el del gasóleo <?= abs($dd) < 0.0005 ? 'no cambia' : ($dd > 0 ? 'sube ' : 'baja ') . e($c2(abs($dd))) . ' por litro' ?>, más el IVA<?php endif; ?>. <?= e($updated) ?></p>

<?php elseif ($type === 'ruta'): ?>
  <figcaption class="fw__title">Precio medio en las provincias del camino</figcaption>
  <div class="table-scroll"><table class="fw__table">
    <thead><tr><th scope="col">Provincia</th><th scope="col">Gasolina 95</th><th scope="col">Diésel</th></tr></thead>
    <tbody>
    <?php foreach ($d['rows'] as $r): ?>
      <tr<?= $r['id'] === $d['best']['g95'] || $r['id'] === $d['best']['diesel'] ? ' class="is-best"' : '' ?>><th scope="row"><a href="<?= e(fuel_province_url($r['id'])) ?>"><?= e($r['name']) ?></a></th><td><?= $r['g95'] !== null ? e($price($r['g95'])) . ' €/l' : '–' ?><?= $r['id'] === $d['best']['g95'] ? ' <span class="fw__tag">la más barata</span>' : '' ?></td><td><?= $r['diesel'] !== null ? e($price($r['diesel'])) . ' €/l' : '–' ?><?= $r['id'] === $d['best']['diesel'] ? ' <span class="fw__tag">la más barata</span>' : '' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="fw__note">En el orden en que las cruzas. Pulsa una provincia para ver sus gasolineras más baratas. <?= e($updated) ?></p>
<?php endif; ?>
</figure>
