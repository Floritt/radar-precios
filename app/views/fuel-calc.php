<?php
/** @var array $prices @var string $updated */
$es = $prices['es'];
$routes = rows("SELECT slug, type, title FROM posts WHERE status = 'published' AND published_at <= ? AND slug LIKE 'cuanto-cuesta-ir-de-%' ORDER BY title", [now()]);
$examples = [100, 300, 500, 1000];
$loadCalc = true;
?>
<div class="page-head fuel-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Migas de pan"><a href="<?= e(url('')) ?>">Inicio</a> / <a href="<?= e(url('gasolina')) ?>">Gasolina</a> / Calculadora</nav>
    <div class="page-head__icon">
      <?= icon('calculator') ?>
      <div>
        <h1>Calculadora de gasolina para viajes</h1>
        <p>Cuánto cuesta un viaje en coche con el precio de hoy en tu provincia, y cuánto toca pagar a cada uno. <?php if ($updated): ?>Precios del <?= e(date_short($updated)) ?>.<?php endif; ?></p>
      </div>
    </div>
  </div>
</div>

<div class="wrap page">
  <form class="calc" id="calc" data-prices="<?= e(json_encode($prices)) ?>" onsubmit="return false">
    <div class="calc__fields">
      <div class="calc__f">
        <label for="c-km">Distancia</label>
        <div class="calc__unit"><input class="field" id="c-km" type="number" inputmode="decimal" min="1" max="20000" step="1" value="300"><span>km</span></div>
        <label class="calc__check"><input type="checkbox" id="c-round"> Ida y vuelta</label>
      </div>
      <div class="calc__f">
        <label for="c-cons">Consumo medio</label>
        <div class="calc__unit"><input class="field" id="c-cons" type="number" inputmode="decimal" min="1" max="40" step="0.1" value="6.5"><span>l/100 km</span></div>
        <p class="calc__hint">Míralo en el ordenador de a bordo. En carretera suele ser algo menor que en ciudad.</p>
      </div>
      <div class="calc__f">
        <label for="c-fuel">Carburante</label>
        <select class="field" id="c-fuel">
          <?php foreach (FUELS_MAIN as $f): ?><option value="<?= e($f) ?>"><?= e(fuel_name($f)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="calc__f">
        <label for="c-zone">Precio de</label>
        <select class="field" id="c-zone">
          <?php foreach (fuel_zone_options() as $k => $label): if (str_starts_with($k, 'p') && empty(array_filter($prices[$k] ?? []))) continue; ?><option value="<?= e($k) ?>"><?= e($k === 'es' ? 'Media de España' : $label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="calc__f">
        <label for="c-price">Precio por litro</label>
        <div class="calc__unit"><input class="field" id="c-price" type="number" inputmode="decimal" min="0.5" max="4" step="0.001" value="<?= e(number_format((float) ($es['g95'] ?? 1.5), 3, '.', '')) ?>"><span>€/l</span></div>
        <p class="calc__hint">Se rellena con la media de hoy. Cámbialo si sabes dónde vas a repostar.</p>
      </div>
      <div class="calc__f">
        <label for="c-people">Personas que pagan</label>
        <input class="field" id="c-people" type="number" inputmode="numeric" min="1" max="60" step="1" value="1">
      </div>
    </div>
    <div class="calc__out" aria-live="polite">
      <p class="calc__total"><span>Coste del viaje</span><strong id="r-total">–</strong></p>
      <dl class="calc__more">
        <div><dt>Litros</dt><dd id="r-litres">–</dd></div>
        <div><dt>Por persona</dt><dd id="r-person">–</dd></div>
        <div><dt>Cada 100 km</dt><dd id="r-100">–</dd></div>
      </dl>
      <p class="calc__note" id="r-note">Solo el carburante: no incluye peajes ni aparcamiento.</p>
    </div>
  </form>
  <noscript><p class="fuel-note">La calculadora necesita JavaScript. Abajo tienes ejemplos ya calculados.</p></noscript>

  <section class="block calc-tank" aria-labelledby="h-tank">
    <h2 id="h-tank">Cuánto cuesta llenar el depósito</h2>
    <div class="calc-tank__row">
      <label for="t-litres">Litros del depósito</label>
      <div class="calc__unit"><input class="field" id="t-litres" type="number" inputmode="numeric" min="5" max="200" step="1" value="50"><span>l</span></div>
      <p class="calc-tank__out" aria-live="polite">Con el precio elegido arriba, llenarlo cuesta <strong id="t-total">–</strong>.</p>
    </div>
  </section>

  <section class="block" aria-labelledby="h-ex">
    <h2 id="h-ex">Ejemplos con el precio de hoy</h2>
    <p class="fuel-note">Coche que gasta 6 litros cada 100 km, con la media de España de hoy.</p>
    <div class="table-scroll"><table class="fuel-prov">
      <thead><tr><th>Distancia</th><th class="r">Litros</th><?php foreach (['g95', 'diesel'] as $f): if (($es[$f] ?? null) === null) continue; ?><th class="r"><?= e(fuel_name($f)) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($examples as $km): $l = $km * 6 / 100; ?>
        <tr><td><?= e(number_format($km, 0, ',', '.')) ?> km</td><td class="r"><?= e(number_format($l, 1, ',', '.')) ?> l</td>
          <?php foreach (['g95', 'diesel'] as $f): if (($es[$f] ?? null) === null) continue; ?><td class="r"><?= e(number_format($l * $es[$f], 2, ',', '.')) ?> €</td><?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section class="block prose-block" aria-labelledby="h-how">
    <h2 id="h-how">Cómo se calcula</h2>
    <p>Los litros que gasta el viaje son los kilómetros por el consumo, dividido entre 100: 300 km con un coche que gasta 6,5 litros cada 100 km son 19,5 litros. El coste es esos litros por el precio del litro. Si vais varios, se divide entre los que pagan.</p>
    <p>El dato que más cambia el resultado es el consumo. El que anuncia el fabricante suele quedarse corto; el del ordenador de a bordo, o el que calculas tú al repostar, se acerca más a la realidad. A 120 km/h se gasta bastante más que a 100, y con el coche cargado o el aire acondicionado a tope, también.</p>
  </section>

  <?php if ($routes): ?>
  <section class="block fuel-reads" aria-labelledby="h-routes">
    <h2 id="h-routes">Cuánto cuesta ir en coche entre ciudades</h2>
    <ul>
      <?php foreach ($routes as $p): ?><li><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <?php partial('fuel-reads', ['slugs' => ['como-calcular-cuanto-cuesta-un-viaje-en-coche', 'como-calcular-el-consumo-de-mi-coche', 'a-que-velocidad-gasta-menos-un-coche', 'como-ahorrar-gasolina', 'gasta-mas-el-aire-acondicionado-o-las-ventanillas-bajadas', 'cuanto-cuesta-llenar-el-deposito']]); ?>
  <p class="fineprint">Precios medios del Ministerio para la Transición Ecológica y el Reto Demográfico. El resultado es orientativo: el consumo real depende del coche, la carretera y la forma de conducir.</p>
</div>
