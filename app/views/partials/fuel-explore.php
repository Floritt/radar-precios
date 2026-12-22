<?php /** Accesos a las páginas de datos de gasolina. */ ?>
<nav class="fuel-explore" aria-label="Más datos de gasolina">
  <a href="<?= e(url('gasolina/marcas')) ?>"><?= icon('storefront') ?><strong>Precio por marca</strong><span>Qué marca sale más barata hoy y cuánto se ahorra.</span></a>
  <a href="<?= e(url('gasolina/historico')) ?>"><?= icon('chart-line') ?><strong>Histórico</strong><span>La media de cada día y de cada mes desde enero.</span></a>
  <a href="<?= e(url('gasolina/calculadora')) ?>"><?= icon('calculator') ?><strong>Calculadora de viajes</strong><span>Cuánto cuesta tu viaje con el precio de hoy.</span></a>
  <a href="<?= e(url('gasolina/24-horas')) ?>"><?= icon('clock') ?><strong>Gasolineras 24 horas</strong><span>Las que abren siempre, por provincia y por precio.</span></a>
  <a href="<?= e(url('gasolina/adblue')) ?>"><?= icon('drop') ?><strong>Precio del AdBlue</strong><span>Dónde está más barato el AdBlue de surtidor.</span></a>
</nav>
