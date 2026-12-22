/* Calculadora de gasolina: coste de un viaje y de llenar el depósito con el precio medio de la zona elegida. */
(function () {
  var form = document.getElementById('calc');
  if (!form) return;
  var prices = {};
  try { prices = JSON.parse(form.getAttribute('data-prices') || '{}'); } catch (e) { prices = {}; }
  var $ = function (id) { return document.getElementById(id); };
  var num = function (el) { var v = parseFloat(String(el.value).replace(',', '.')); return isFinite(v) ? v : 0; };
  var eur = function (v) { return v.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; };
  var dec = function (v, d) { return v.toLocaleString('es-ES', { minimumFractionDigits: d, maximumFractionDigits: d }); };

  function setPrice() {
    var zone = prices[$('c-zone').value] || prices.es || {};
    var p = zone[$('c-fuel').value];
    if (p) $('c-price').value = Number(p).toFixed(3);
    update();
  }

  function update() {
    var km = num($('c-km')) * ($('c-round').checked ? 2 : 1);
    var cons = num($('c-cons'));
    var price = num($('c-price'));
    var people = Math.max(1, Math.round(num($('c-people'))));
    var ok = km > 0 && cons > 0 && price > 0;
    var litres = km * cons / 100;
    var total = litres * price;
    $('r-total').textContent = ok ? eur(total) : '–';
    $('r-litres').textContent = ok ? dec(litres, 1) + ' l' : '–';
    $('r-person').textContent = ok ? eur(total / people) : '–';
    $('r-100').textContent = cons > 0 && price > 0 ? eur(cons * price) : '–';
    $('r-note').textContent = ok ? dec(km, 0) + ' km en total. Solo el carburante: no incluye peajes ni aparcamiento.' : 'Escribe la distancia, el consumo y el precio.';
    var tank = num($('t-litres'));
    $('t-total').textContent = tank > 0 && price > 0 ? eur(tank * price) : '–';
  }

  ['c-km', 'c-cons', 'c-price', 'c-people', 't-litres'].forEach(function (id) { $(id).addEventListener('input', update); });
  $('c-round').addEventListener('change', update);
  $('c-fuel').addEventListener('change', setPrice);
  $('c-zone').addEventListener('change', setPrice);
  setPrice();
})();
