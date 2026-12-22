<?php
/** @var array $brands @var string $fuel @var ?array $cheap @var ?array $big @var array $faqs @var string $updated */
$p3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3, ',', '.');
$allAvg = $cheap[$fuel . '_all'] ?? null;
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / Marcas</nav>
    <h1>Qué gasolinera es más barata: precio por marca</h1>
    <p>Precio medio de hoy en las gasolineras de cada marca de la península y Baleares.<?php if ($cheap && $big && $cheap['slug'] !== $big['slug']): ?> Llenar 50 litros de gasolina 95 en una <?= e($cheap['name']) ?> cuesta de media <strong><?= e(fuel_tank_saving($big['g95'] - $cheap['g95'])) ?> menos</strong> que en una <?= e($big['name']) ?>.<?php endif; ?> <?php if ($updated): ?>Actualizado el <?= e(date_short($updated)) ?>.<?php endif; ?></p>
  </div>
</div>

<div class="wrap page">
  <section class="block" aria-labelledby="h-brands">
    <div class="fuel-sec-head">
      <h2 id="h-brands">Precio medio por marca hoy</h2>
      <nav class="fuel-tabs" aria-label="Carburante">
        <a href="<?= e(url('gasolina/marcas')) ?>"<?= $fuel === 'g95' ? ' aria-current="true"' : '' ?>>Gasolina 95</a>
        <a href="<?= e(url('gasolina/marcas?c=diesel')) ?>"<?= $fuel === 'diesel' ? ' aria-current="true"' : '' ?>>Diésel</a>
      </nav>
    </div>
    <p class="fuel-note">Marcas con al menos 20 gasolineras con precio, de la más barata a la más cara en <?= e(mb_strtolower(fuel_name($fuel))) ?>.</p>
    <div class="table-scroll"><table class="fuel-prov fuel-brands">
      <thead><tr><th class="hide-sm">#</th><th>Marca</th><th class="r hide-sm">Gasolineras</th><th class="r">Gasolina 95</th><th class="r">Diésel</th><th class="r">Frente a la media</th><th class="r hide-sm">Depósito de 50 l</th></tr></thead>
      <tbody>
      <?php foreach ($brands as $i => $b): $d = $allAvg !== null && $b[$fuel] !== null ? $b[$fuel] - $allAvg : null; ?>
        <tr>
          <td class="fuel-muted hide-sm"><?= $i + 1 ?></td>
          <td><a href="<?= e(fuel_brand_url($b['slug'])) ?>"><strong><?= e($b['name']) ?></strong></a></td>
          <td class="r hide-sm"><?= e(number_format($b['n'], 0, ',', '.')) ?></td>
          <td class="r<?= $fuel === 'g95' ? ' is-sorted' : '' ?>"><?= e($p3($b['g95'])) ?></td>
          <td class="r<?= $fuel === 'diesel' ? ' is-sorted' : '' ?>"><?= e($p3($b['diesel'])) ?></td>
          <td class="r <?= $d === null ? '' : ($d < -0.0005 ? 'is-down' : ($d > 0.0005 ? 'is-up' : '')) ?>"><?= $d === null ? '–' : e(fuel_cents($d)) ?></td>
          <td class="r hide-sm"><?= $b[$fuel] !== null ? e(number_format($b[$fuel] * 50, 2, ',', '.')) . ' €' : '–' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="fuel-legend">Precios medios en €/l de las gasolineras de la península y Baleares (Canarias, Ceuta y Melilla tienen otros impuestos). La media de todas las gasolineras es <?= e(fuel_money($allAvg)) ?>. Cada gasolinera pone su precio: dentro de una misma marca puede haber mucha diferencia.</p>
  </section>

  <section class="block prose-block" aria-labelledby="h-how">
    <h2 id="h-how">Cómo leer esta tabla</h2>
    <p>La media de una marca depende de dónde están sus gasolineras. Las grandes tienen muchas en autovías y en el centro de las ciudades, donde los precios son más altos; las automáticas y las de supermercado suelen estar en polígonos y a la entrada de los pueblos. Por eso una marca cara puede tener gasolineras baratas cerca de ti, y al revés.</p>
    <p>Para repostar, lo útil es comparar las gasolineras de tu zona: en la página de tu municipio salen todas, de la más barata a la más cara, sea cual sea su marca.</p>
  </section>

  <?php partial('zone-band', ['zones' => ['es' => 'Toda España'] + fuel_zone_options(), 'title' => 'Avísame cuando baje la gasolina en mi zona', 'fuel' => '']); ?>

  <?php if ($faqs): ?>
  <section class="block fuel-faq" aria-labelledby="h-faq">
    <h2 id="h-faq">Preguntas frecuentes</h2>
    <?php foreach ($faqs as [$q, $a]): ?><h3><?= e($q) ?></h3><p><?= e($a) ?></p><?php endforeach; ?>
  </section>
  <?php endif; ?>
  <?php partial('fuel-reads', ['slugs' => ['cuanto-se-ahorra-en-una-gasolinera-low-cost', 'cuanto-cambia-el-precio-de-una-gasolinera-a-otra', 'gasolina-95-o-98-cual-echar', 'como-ahorrar-gasolina', 'cuanto-cuesta-llenar-el-deposito', 'que-dia-es-mas-barato-echar-gasolina']]); ?>
  <p class="fineprint">Fuente: Ministerio para la Transición Ecológica y el Reto Demográfico. La marca es el rótulo que cada gasolinera comunica al Ministerio.</p>
</div>
