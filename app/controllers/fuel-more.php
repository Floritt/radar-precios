<?php
declare(strict_types=1);

/* ---------- Gasolina: marcas, gasolineras 24 horas, histórico y calculadora ---------- */

/** Medias de hoy de España por carburante: [g95 => media, ...]. */
function fuel_today_avgs(int $province = 0): array
{
    $out = [];
    foreach (fuel_today($province) as $f => $t) {
        $out[$f] = $t['avg'];
    }
    return $out;
}

function fuel_brands_page(): void
{
    fuel_require();
    $brands = array_values(array_filter(fuel_brands(), fn ($b) => $b['g95'] !== null && $b['g95_n'] >= 20));
    $fuel = input('c', 'g95') === 'diesel' ? 'diesel' : 'g95';
    usort($brands, fn ($a, $b) => ($a[$fuel] ?? 9) <=> ($b[$fuel] ?? 9));
    $byN = fuel_brands();
    $big = reset($byN) ?: null;
    $cheap = $brands[0] ?? null;
    $faqs = [];
    if ($cheap && $big) {
        $faqs[] = ['¿Cuál es la marca de gasolinera más barata?', 'Hoy, entre las marcas con al menos 20 gasolineras en la península y Baleares, ' . $cheap['name'] . ' tiene la gasolina 95 más barata de media: ' . fuel_money($cheap['g95']) . ', ' . number_format(($cheap['g95_all'] - $cheap['g95']) * 100, 1, ',', '.') . ' céntimos por debajo de la media de todas las gasolineras (' . fuel_money($cheap['g95_all']) . ').'];
        $d = $big['g95'] - $big['g95_all'];
        $faqs[] = ['¿Es ' . $big['name'] . ' más cara que la media?', $big['name'] . ' es la marca con más gasolineras (' . number_format($big['n'], 0, ',', '.') . '). Su gasolina 95 cuesta de media ' . fuel_money($big['g95']) . ', '
            . (abs($d) < 0.005 ? 'en la media de España.' : number_format(abs($d) * 100, 1, ',', '.') . ' céntimos ' . ($d > 0 ? 'por encima' : 'por debajo') . ' de la media de todas las gasolineras.')
            . ' Llenar un depósito de 50 litros en una ' . $big['name'] . ' cuesta de media ' . fuel_tank_saving($big['g95'] - $cheap['g95']) . ' más que en una ' . $cheap['name'] . '.'];
        $faqs[] = ['¿Por qué unas marcas son más baratas que otras?', 'Las más baratas suelen ser gasolineras automáticas, sin tienda ni personal en la pista, o están junto a un supermercado que usa el carburante para atraer clientes. Las grandes marcas tienen más gasolineras en autovías y centros de ciudad, donde los precios son más altos, y gastan más en servicios. El carburante cumple la misma norma de calidad en todas.'];
        $faqs[] = ['¿Es igual de buena la gasolina de una low cost?', 'Toda la gasolina y el gasóleo que se venden en España deben cumplir las mismas especificaciones técnicas, vengan de la marca que vengan. Las diferencias están en los aditivos que algunas marcas añaden a sus carburantes de gama alta, no en el carburante normal.'];
    }
    $GLOBALS['track'] = ['fbrand', 0];
    render('fuel-brands', [
        'meta' => meta([
            'title' => 'Qué gasolinera es más barata: precio de la gasolina por marca hoy',
            'description' => 'Precio medio de la gasolina y el diésel hoy en cada marca: Repsol, Cepsa, Moeve, BP, Galp, Shell, Ballenoil, Plenergy, Petroprix y más, con cuánto se ahorra en cada una. Datos oficiales.',
            'canonical' => absolute_url('gasolina/marcas'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Marcas', 'gasolina/marcas']]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        'brands' => $brands,
        'fuel' => $fuel,
        'cheap' => $cheap,
        'big' => $big,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
    ]);
}

function fuel_brand_page(string $slug): void
{
    fuel_require();
    $b = fuel_brands()[$slug] ?? null;
    if (!$b || !fuel_brand_has_page($b)) {
        not_found();
    }
    $onlyLow = $b['g95_n'] + $b['diesel_n'] === 0;
    $fuel = fuel_key((string) input('c', 'g95'));
    [$bw, $bp] = fuel_brand_where($b['key']);
    $stations = rows("SELECT s.province_id, s.g95, s.diesel, s.g98, s.schedule FROM fuel_stations s WHERE s.active = 1 AND $bw", $bp);
    $byProv = [];
    foreach ($stations as $s) {
        $p = (int) $s['province_id'];
        $byProv[$p]['n'] = ($byProv[$p]['n'] ?? 0) + 1;
        foreach (['g95', 'diesel'] as $f) {
            if ($s[$f] !== null) {
                $byProv[$p][$f][] = (float) $s[$f];
            }
        }
    }
    $day = fuel_last_day();
    $provAvg = [];
    foreach (rows("SELECT province_id, fuel, avg FROM fuel_stats WHERE day = ? AND province_id > 0 AND fuel IN ('g95', 'diesel')", [$day]) as $r) {
        $provAvg[(int) $r['province_id']][$r['fuel']] = (float) $r['avg'];
    }
    $provRows = [];
    foreach ($byProv as $p => $v) {
        $row = ['id' => $p, 'name' => FUEL_PROVINCES[$p] ?? '', 'n' => $v['n'], 'low' => in_array($p, FUEL_LOW_TAX, true)];
        foreach (['g95', 'diesel'] as $f) {
            $row[$f] = !empty($v[$f]) ? round(array_sum($v[$f]) / count($v[$f]), 3) : null;
            $row[$f . '_vs'] = $row[$f] !== null && isset($provAvg[$p][$f]) ? $row[$f] - $provAvg[$p][$f] : null;
        }
        $provRows[] = $row;
    }
    usort($provRows, fn ($a, $c) => $c['n'] <=> $a['n'] ?: strcmp($a['name'], $c['name']));
    $cheapest = fuel_stations($bw . ($onlyLow ? '' : ' AND ' . fuel_low_tax_where(false)), $bp, $fuel, 20);
    // Cuántas de sus gasolineras están por debajo de la media de su provincia.
    $below = 0;
    $cmp = 0;
    foreach (rows("SELECT s.province_id, s.g95 FROM fuel_stations s WHERE s.active = 1 AND s.g95 IS NOT NULL AND $bw", $bp) as $s) {
        if (isset($provAvg[(int) $s['province_id']]['g95'])) {
            $cmp++;
            $below += (float) $s['g95'] < $provAvg[(int) $s['province_id']]['g95'] ? 1 : 0;
        }
    }
    $all = array_values(array_filter(fuel_brands(), fn ($x) => $x['g95'] !== null && $x['g95_n'] >= 20));
    usort($all, fn ($a, $c) => $a['g95'] <=> $c['g95']);
    $pos = array_search($slug, array_column($all, 'slug'), true);
    $faqs = [];
    if ($b['g95'] !== null) {
        $d = $b['g95'] - $b['g95_all'];
        $faqs[] = ['¿Cuánto cuesta la gasolina en ' . $b['name'] . ' hoy?', 'De media, las gasolineras ' . $b['name'] . ' de la península y Baleares tienen la gasolina 95 a ' . fuel_money($b['g95']) . ($b['diesel'] !== null ? ' y el diésel a ' . fuel_money($b['diesel']) : '') . '. Cada gasolinera pone su precio, así que entre una ' . $b['name'] . ' y otra puede haber bastante diferencia: abajo tienes las más baratas.'];
        $faqs[] = ['¿Es ' . $b['name'] . ' más cara o más barata que la media?', (abs($d) < 0.005 ? 'Está en la media: ' : ($d < 0 ? 'Más barata: ' : 'Más cara: ')) . 'su gasolina 95 cuesta de media ' . fuel_money($b['g95']) . ', frente a ' . fuel_money($b['g95_all']) . ' en el conjunto de gasolineras de la península y Baleares'
            . (abs($d) < 0.005 ? '.' : ', ' . number_format(abs($d) * 100, 1, ',', '.') . ' céntimos por litro ' . ($d < 0 ? 'menos' : 'más') . '.')
            . ($cmp >= 10 ? ' Comparada con la media de su propia provincia, el ' . round($below / $cmp * 100) . ' % de sus gasolineras está por debajo.' : '')
            . ($pos !== false ? ' Es la ' . fuel_ord($pos + 1) . ' más barata de las ' . count($all) . ' marcas con al menos 20 gasolineras.' : '')];
    }
    if ($cheapest) {
        $c = $cheapest[0];
        $faqs[] = ['¿Dónde está la ' . $b['name'] . ' más barata?', 'Hoy, la gasolinera ' . $b['name'] . ' con ' . fuel_the($fuel) . ' más barata' . ($onlyLow ? '' : ' de la península y Baleares') . ' está en ' . $c['muni_name'] . ' (' . (FUEL_PROVINCES[(int) $c['province_id']] ?? '') . '), ' . $c['address'] . ', a ' . fuel_money($c[$fuel]) . '.'];
    }
    $faqs[] = ['¿Cuántas gasolineras tiene ' . $b['name'] . '?', 'En los datos oficiales del Ministerio aparecen ' . number_format($b['n'], 0, ',', '.') . ' gasolineras con el rótulo ' . $b['name'] . ' abiertas al público, en ' . $b['provs'] . ' ' . ($b['provs'] === 1 ? 'provincia' : 'provincias') . '. ' . ($b['h24'] > 0 ? number_format($b['h24'], 0, ',', '.') . ' de ellas abren las 24 horas todos los días.' : '')];
    $GLOBALS['track'] = ['fbrand', 0];
    render('fuel-brand', [
        'meta' => meta([
            'title' => 'Precio de la gasolina en ' . $b['name'] . ' hoy: sus gasolineras más baratas',
            'description' => 'Precio medio de la gasolina y el diésel hoy en las ' . number_format($b['n'], 0, ',', '.') . ' gasolineras ' . $b['name'] . ', frente a la media de España y de cada provincia, y las más baratas de la marca. Datos oficiales.',
            'canonical' => absolute_url('gasolina/marca/' . $slug),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Marcas', 'gasolina/marcas'], [$b['name'], 'gasolina/marca/' . $slug]]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        'b' => $b,
        'fuel' => $fuel,
        'provRows' => $provRows,
        'cheapest' => $cheapest,
        'pos' => $pos === false ? null : $pos + 1,
        'brandsN' => count($all),
        'below' => $cmp >= 10 ? round($below / $cmp * 100) : null,
        'onlyLow' => $onlyLow,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
    ]);
}

function fuel_24h_page(string $pslug): void
{
    fuel_require();
    $pid = fuel_province_by_slug($pslug);
    if (!$pid) {
        not_found();
    }
    $fuel = fuel_key((string) input('c', 'g95'));
    $name = FUEL_PROVINCES[$pid];
    $where = 's.province_id = ? AND ' . fuel_24h_sql();
    $stations = fuel_stations($where, [$pid], $fuel, 60);
    $total = (int) val('SELECT COUNT(*) FROM fuel_stations s WHERE s.active = 1 AND s.province_id = ?', [$pid]);
    $n24 = (int) val('SELECT COUNT(*) FROM fuel_stations s WHERE s.active = 1 AND ' . $where, [$pid]);
    $munis = rows('SELECT m.id, m.province_id, m.name, m.slug, COUNT(*) AS n FROM fuel_stations s JOIN fuel_munis m ON m.id = s.muni_id WHERE s.active = 1 AND ' . $where . ' GROUP BY m.id, m.province_id, m.name, m.slug ORDER BY m.name', [$pid]);
    $stats = fuel_area_stats($where, [$pid], $fuel);
    $all = fuel_area_stats('s.province_id = ?', [$pid], $fuel);
    $faqs = [];
    if ($stations) {
        $c = $stations[0];
        $faqs[] = ['¿Cuál es la gasolinera 24 horas más barata de ' . $name . '?', 'Hoy, la gasolinera abierta las 24 horas con ' . fuel_the($fuel) . ' más barata de ' . $name . ' es ' . $c['name'] . ', en ' . $c['address'] . ' (' . $c['muni_name'] . '), a ' . fuel_money($c[$fuel]) . '.'];
    }
    $faqs[] = ['¿Cuántas gasolineras abren 24 horas en ' . $name . '?', $n24 . ' de las ' . $total . ' gasolineras de ' . $name . ' (el ' . ($total ? round($n24 / $total * 100) : 0) . ' %) abren las 24 horas todos los días, según el horario que comunican al Ministerio. Hay ' . count($munis) . ' ' . (count($munis) === 1 ? 'municipio' : 'municipios') . ' con al menos una.'];
    if ($stats['avg'] !== null && $all['avg'] !== null) {
        $d = $stats['avg'] - $all['avg'];
        $faqs[] = ['¿Son más caras las gasolineras 24 horas?', abs($d) < 0.005 ? 'En ' . $name . ', no: su media de ' . mb_strtolower(fuel_name($fuel)) . ' (' . fuel_money($stats['avg']) . ') es prácticamente la misma que la del resto de gasolineras de la provincia.'
            : 'En ' . $name . ', las que abren 24 horas tienen ' . fuel_the($fuel) . ' a ' . fuel_money($stats['avg']) . ' de media, ' . number_format(abs($d) * 100, 1, ',', '.') . ' céntimos ' . ($d < 0 ? 'menos' : 'más') . ' que el conjunto de la provincia (' . fuel_money($all['avg']) . '). '
            . ($d < 0 ? 'Muchas son automáticas, sin personal, y por eso pueden abrir siempre y cobrar menos.' : 'Las de autovía, que suelen abrir siempre, tiran de la media hacia arriba.')];
    }
    $GLOBALS['track'] = ['f24', $pid];
    render('fuel-24h', [
        'meta' => meta([
            'title' => "Gasolineras 24 horas en $name: las más baratas hoy",
            'description' => "Las $n24 gasolineras abiertas las 24 horas en $name, ordenadas por el precio de hoy de la gasolina y el diésel, y los municipios donde hay alguna. Datos oficiales.",
            'canonical' => absolute_url('gasolina/' . $pslug . '/24-horas'),
            'noindex' => $n24 === 0,
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], [$name, 'gasolina/' . $pslug], ['24 horas', 'gasolina/' . $pslug . '/24-horas']]), jsonld_faq($faqs)],
        ]),
        'pid' => $pid,
        'pslug' => $pslug,
        'pname' => $name,
        'fuel' => $fuel,
        'stations' => $stations,
        'n24' => $n24,
        'total' => $total,
        'munis' => $munis,
        'stats' => $stats,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
    ]);
}

function fuel_24h_index_page(): void
{
    fuel_require();
    $fuel = fuel_key((string) input('c', 'g95'));
    $col = $fuel;
    $rows = [];
    foreach (rows('SELECT s.province_id, COUNT(*) AS n, MIN(s.' . $col . ') AS min, AVG(s.' . $col . ') AS avg FROM fuel_stations s WHERE s.active = 1 AND ' . fuel_24h_sql() . ' GROUP BY s.province_id') as $r) {
        $rows[(int) $r['province_id']] = $r;
    }
    $totals = [];
    foreach (rows('SELECT province_id, COUNT(*) AS n FROM fuel_stations WHERE active = 1 GROUP BY province_id') as $r) {
        $totals[(int) $r['province_id']] = (int) $r['n'];
    }
    $list = [];
    foreach (FUEL_PROVINCES as $pid => $pname) {
        $r = $rows[$pid] ?? null;
        $list[] = ['id' => $pid, 'name' => $pname, 'n' => (int) ($r['n'] ?? 0), 'total' => $totals[$pid] ?? 0, 'min' => $r['min'] ?? null, 'avg' => $r['avg'] ?? null];
    }
    usort($list, fn ($a, $b) => strcmp(slugify($a['name']), slugify($b['name'])));
    $n24 = array_sum(array_column($list, 'n'));
    $total = array_sum(array_column($list, 'total'));
    $GLOBALS['track'] = ['f24', 0];
    render('fuel-24h-index', [
        'meta' => meta([
            'title' => 'Gasolineras 24 horas en España: las más baratas por provincia',
            'description' => 'Las ' . number_format($n24, 0, ',', '.') . ' gasolineras abiertas las 24 horas en España, por provincia y ordenadas por el precio de hoy de la gasolina y el diésel. Datos oficiales.',
            'canonical' => absolute_url('gasolina/24-horas'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['24 horas', 'gasolina/24-horas']])],
        ]),
        'fuel' => $fuel,
        'list' => $list,
        'n24' => $n24,
        'total' => $total,
        'cheapest' => fuel_stations(fuel_24h_sql() . ' AND ' . fuel_low_tax_where(false), [], $fuel, 15),
        'updated' => setting('fuel_last_run'),
    ]);
}

/** Precio del AdBlue en las gasolineras que lo venden en surtidor y lo comunican al Ministerio. */
function fuel_adblue_page(): void
{
    fuel_require();
    $all = row('SELECT AVG(adblue) AS avg, MIN(adblue) AS min, MAX(adblue) AS max, COUNT(*) AS n FROM fuel_stations s WHERE s.active = 1 AND s.adblue IS NOT NULL');
    if (!$all || !(int) $all['n']) {
        not_found();
    }
    $cheapest = rows('SELECT s.*, m.name AS muni_name, m.slug AS muni_slug FROM fuel_stations s LEFT JOIN fuel_munis m ON m.id = s.muni_id
        WHERE s.active = 1 AND s.adblue IS NOT NULL ORDER BY s.adblue ASC, s.name LIMIT 20');
    $provs = [];
    foreach (rows('SELECT s.province_id, COUNT(*) AS n, AVG(s.adblue) AS avg, MIN(s.adblue) AS min FROM fuel_stations s WHERE s.active = 1 AND s.adblue IS NOT NULL GROUP BY s.province_id') as $r) {
        $provs[] = ['id' => (int) $r['province_id'], 'name' => FUEL_PROVINCES[(int) $r['province_id']] ?? '', 'n' => (int) $r['n'], 'avg' => (float) $r['avg'], 'min' => (float) $r['min']];
    }
    usort($provs, fn ($a, $b) => $a['avg'] <=> $b['avg']);
    $total = (int) val('SELECT COUNT(*) FROM fuel_stations WHERE active = 1');
    $avg = (float) $all['avg'];
    $faqs = [
        ['¿Cuánto cuesta el AdBlue en la gasolinera?', 'Hoy, el AdBlue de surtidor cuesta de media ' . fuel_money($avg) . ' en las ' . number_format((int) $all['n'], 0, ',', '.') . ' gasolineras que comunican su precio al Ministerio. El más barato está a ' . fuel_money($all['min']) . '. Rellenar 10 litros sale de media por ' . number_format($avg * 10, 2, ',', '.') . ' €.'],
        ['¿Es más barato el AdBlue en surtidor o en garrafa?', 'Por litro, el de surtidor suele salir más barato que el de garrafa, y no tienes que cargar ni tirar el envase. La garrafa es útil si tu gasolinera no tiene surtidor o para llevar en el coche en un viaje largo.'],
        ['¿Dónde está el AdBlue más barato?', $cheapest ? 'Hoy, en ' . $cheapest[0]['name'] . ', ' . $cheapest[0]['address'] . ' (' . $cheapest[0]['muni_name'] . ', ' . (FUEL_PROVINCES[(int) $cheapest[0]['province_id']] ?? '') . '), a ' . fuel_money($cheapest[0]['adblue']) . '. En la tabla de provincias ves dónde sale más barato de media.' : ''],
        ['¿Todas las gasolineras venden AdBlue?', 'No. ' . number_format((int) $all['n'], 0, ',', '.') . ' de las ' . number_format($total, 0, ',', '.') . ' gasolineras comunican al Ministerio el precio de su AdBlue de surtidor. Otras lo venden solo en garrafa, en la tienda.'],
    ];
    $faqs = array_values(array_filter($faqs, fn ($f) => $f[1] !== ''));
    $GLOBALS['track'] = ['fbrand', 1];
    render('fuel-adblue', [
        'meta' => meta([
            'title' => 'Precio del AdBlue hoy: las gasolineras más baratas',
            'description' => 'Precio medio del AdBlue de surtidor hoy en España, las gasolineras donde está más barato y la media de cada provincia. Datos oficiales del Ministerio.',
            'canonical' => absolute_url('gasolina/adblue'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['AdBlue', 'gasolina/adblue']]), jsonld_faq($faqs)],
        ]),
        'all' => $all,
        'cheapest' => $cheapest,
        'provs' => $provs,
        'total' => $total,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
    ]);
}

/** Meses con datos: [AAAA-MM => días con medias]. */
function fuel_history_months(): array
{
    $out = [];
    foreach (rows("SELECT day FROM fuel_stats WHERE province_id = 0 AND fuel = 'g95' ORDER BY day") as $r) {
        $m = substr((string) $r['day'], 0, 7);
        $out[$m] = ($out[$m] ?? 0) + 1;
    }
    return $out;
}

function fuel_history_page(): void
{
    fuel_require();
    $daily = fuel_stats_daily(0, '2000-01-01');
    $monthly = fuel_monthly($daily);
    $year = substr(fuel_last_day(), 0, 4);
    $thisYear = array_filter($daily, fn ($d) => substr($d, 0, 4) === $year, ARRAY_FILTER_USE_KEY);
    $ext = fuel_extremes($thisYear);
    $first = reset($thisYear) ?: null;
    $firstDay = array_key_first($thisYear);
    $last = end($daily) ?: null;
    $faqs = [];
    if ($first && $last && !empty($ext['g95'])) {
        $d95 = $last['g95'] - $first['g95'];
        $faqs[] = ['¿Cuánto ha cambiado el precio de la gasolina en ' . $year . '?', 'La gasolina 95 empezó el año a ' . fuel_money($first['g95']) . ' de media en España y hoy está a ' . fuel_money($last['g95']) . ', ' . number_format(abs($d95) * 100, 1, ',', '.') . ' céntimos ' . ($d95 < 0 ? 'menos' : 'más') . '. '
            . ($first['diesel'] !== null && $last['diesel'] !== null ? 'El diésel ha pasado de ' . fuel_money($first['diesel']) . ' a ' . fuel_money($last['diesel']) . '.' : '')];
        $faqs[] = ['¿Cuándo estuvo más cara la gasolina este año?', 'La media de la gasolina 95 tocó su máximo de ' . $year . ' el ' . fuel_day_text($ext['g95']['hi'][0]) . ', a ' . fuel_money($ext['g95']['hi'][1]) . '. ' . (!empty($ext['diesel']) ? 'El diésel llegó a su precio más alto el ' . fuel_day_text($ext['diesel']['hi'][0]) . ', a ' . fuel_money($ext['diesel']['hi'][1]) . '.' : '')];
        $faqs[] = ['¿Cuándo estuvo más barata?', 'El día más barato de ' . $year . ' para la gasolina 95 fue el ' . fuel_day_text($ext['g95']['lo'][0]) . ', con una media de ' . fuel_money($ext['g95']['lo'][1]) . '. ' . (!empty($ext['diesel']) ? 'El diésel estuvo más barato el ' . fuel_day_text($ext['diesel']['lo'][0]) . ', a ' . fuel_money($ext['diesel']['lo'][1]) . '.' : '')];
    }
    $faqs[] = ['¿De dónde salen estos datos?', 'Del Ministerio para la Transición Ecológica y el Reto Demográfico: las gasolineras están obligadas a comunicarle sus precios. Cada día guardamos el precio de todas las de venta al público y calculamos la media de España y de cada provincia. Canarias, Ceuta y Melilla entran en la media de España, aunque sus impuestos son más bajos.'];
    $GLOBALS['track'] = ['fhist', 0];
    render('fuel-history', [
        'meta' => meta([
            'title' => 'Histórico del precio de la gasolina y el diésel en España, día a día',
            'description' => 'Evolución del precio medio de la gasolina 95, el diésel y la gasolina 98 en España en ' . $year . ': media de cada mes, día más caro y más barato, y el detalle de cada día. Datos oficiales.',
            'canonical' => absolute_url('gasolina/historico'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Histórico', 'gasolina/historico']]), jsonld_faq($faqs)],
        ]),
        'chart' => fuel_daily_chart($daily),
        'monthly' => $monthly,
        'months' => fuel_history_months(),
        'ext' => $ext,
        'first' => $first,
        'firstDay' => $firstDay,
        'last' => $last,
        'year' => $year,
        'faqs' => $faqs,
        'fuelChart' => count($daily) > 1,
        'updated' => setting('fuel_last_run'),
    ]);
}

function fuel_history_month_page(string $ym): void
{
    fuel_require();
    $months = fuel_history_months();
    if (!isset($months[$ym])) {
        not_found();
    }
    $from = $ym . '-01';
    $to = date('Y-m-t', strtotime($from));
    $daily = fuel_stats_daily(0, $from, $to);
    $prevYm = date('Y-m', strtotime($from . ' -1 month'));
    $nextYm = date('Y-m', strtotime($from . ' +1 month'));
    $prevDaily = isset($months[$prevYm]) ? fuel_stats_daily(0, $prevYm . '-01', date('Y-m-t', strtotime($prevYm . '-01'))) : [];
    $avg = fuel_monthly($daily)[$ym] ?? null;
    $prevAvg = $prevDaily ? (fuel_monthly($prevDaily)[$prevYm] ?? null) : null;
    $ext = fuel_extremes($daily);
    // Media del mes en cada provincia.
    $prov = [];
    foreach (rows("SELECT province_id, fuel, AVG(avg) AS a FROM fuel_stats WHERE day >= ? AND day <= ? AND province_id > 0 AND fuel IN ('g95', 'diesel') GROUP BY province_id, fuel", [$from, $to]) as $r) {
        $prov[(int) $r['province_id']][$r['fuel']] = round((float) $r['a'], 3);
    }
    $provRows = [];
    foreach ($prov as $p => $v) {
        $provRows[] = ['id' => $p, 'name' => FUEL_PROVINCES[$p] ?? '', 'g95' => $v['g95'] ?? null, 'diesel' => $v['diesel'] ?? null, 'low' => in_array($p, FUEL_LOW_TAX, true)];
    }
    usort($provRows, fn ($a, $b) => [$a['low'], $a['g95'] ?? 9] <=> [$b['low'], $b['g95'] ?? 9]);
    $title = 'Precio de la gasolina en ' . fuel_month_text($ym);
    $current = $ym === substr(fuel_last_day(), 0, 7);
    $faqs = [];
    if ($avg && $avg['g95'] !== null) {
        $faqs[] = ['¿Cuánto costó la gasolina en ' . fuel_month_text($ym) . '?', 'La gasolina 95 costó de media ' . fuel_money($avg['g95']) . ' en España' . ($current ? ' en lo que va de mes' : '') . ($avg['diesel'] !== null ? ', y el diésel, ' . fuel_money($avg['diesel']) : '') . ($avg['g98'] !== null ? '. La gasolina 98, ' . fuel_money($avg['g98']) : '') . '.'
            . ($prevAvg && $prevAvg['g95'] !== null ? ' Frente a ' . fuel_month_text($prevYm) . ', la gasolina 95 ' . ($avg['g95'] < $prevAvg['g95'] ? 'bajó' : 'subió') . ' ' . number_format(abs($avg['g95'] - $prevAvg['g95']) * 100, 1, ',', '.') . ' céntimos por litro de media.' : '')];
    }
    if (!empty($ext['g95'])) {
        $faqs[] = ['¿Qué día de ' . fuel_month_text($ym) . ' fue más barato repostar?', 'Con la media de España, el día más barato para la gasolina 95 fue el ' . fuel_day_text($ext['g95']['lo'][0]) . ' (' . fuel_money($ext['g95']['lo'][1]) . ') y el más caro, el ' . fuel_day_text($ext['g95']['hi'][0]) . ' (' . fuel_money($ext['g95']['hi'][1]) . ').'];
    }
    $peninsula = array_values(array_filter($provRows, fn ($r) => !$r['low'] && $r['g95'] !== null));
    if (count($peninsula) >= 2) {
        $faqs[] = ['¿Dónde estuvo más barata la gasolina en ' . fuel_month_text($ym) . '?', 'En la península y Baleares, la provincia con la gasolina 95 más barata fue ' . $peninsula[0]['name'] . ' (' . fuel_money($peninsula[0]['g95']) . ' de media) y la más cara, ' . end($peninsula)['name'] . ' (' . fuel_money(end($peninsula)['g95']) . '). Canarias, Ceuta y Melilla tienen impuestos más bajos y salen aparte.'];
    }
    $GLOBALS['track'] = ['fhist', (int) str_replace('-', '', $ym)];
    render('fuel-month', [
        'meta' => meta([
            'title' => $title . ': media y precio de cada día',
            'description' => 'Precio medio de la gasolina 95, el diésel y la gasolina 98 en España en ' . fuel_month_text($ym) . ', día a día, frente al mes anterior y por provincia. Datos oficiales del Ministerio.',
            'canonical' => absolute_url('gasolina/historico/' . $ym),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Histórico', 'gasolina/historico'], [fuel_month_text($ym, true), 'gasolina/historico/' . $ym]]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        'ym' => $ym,
        'title' => $title,
        'daily' => $daily,
        'avg' => $avg,
        'prevAvg' => $prevAvg,
        'prevYm' => isset($months[$prevYm]) ? $prevYm : null,
        'nextYm' => isset($months[$nextYm]) ? $nextYm : null,
        'ext' => $ext,
        'provRows' => $provRows,
        'current' => $current,
        'faqs' => $faqs,
        'chart' => fuel_daily_chart($daily),
        'fuelChart' => count($daily) > 1,
    ]);
}

function fuel_calc_page(): void
{
    fuel_require();
    // Medias del último día de todas las zonas de una vez.
    $prices = [];
    foreach (rows("SELECT province_id, fuel, avg FROM fuel_stats WHERE day = ? AND fuel IN ('g95', 'diesel', 'g98')", [fuel_last_day()]) as $r) {
        $prices[(int) $r['province_id'] === 0 ? 'es' : 'p' . (int) $r['province_id']][$r['fuel']] = round((float) $r['avg'], 3);
    }
    $prices += ['es' => []];
    $GLOBALS['track'] = ['fcalc', 0];
    render('fuel-calc', [
        'meta' => meta([
            'title' => 'Calculadora de gasolina: cuánto cuesta un viaje en coche',
            'description' => 'Calcula cuánto te cuesta un viaje en coche con el precio de hoy de la gasolina o el diésel en tu provincia, cuánto pagáis por persona y cuánto cuesta llenar el depósito.',
            'canonical' => absolute_url('gasolina/calculadora'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Calculadora', 'gasolina/calculadora']])],
        ]),
        'prices' => $prices,
        'updated' => setting('fuel_last_run'),
    ]);
}
