<?php
declare(strict_types=1);

/* ---------- Gasolina: portada, provincia, municipio, gasolinera, cerca de mí, búsqueda y avisos ---------- */

function fuel_require(): void
{
    if (!fuel_enabled()) {
        not_found();
    }
}

/** Última media de cada carburante en una zona y su cambio frente a hace 7 días. */
function fuel_today(int $province): array
{
    $day = (string) val('SELECT MAX(day) FROM fuel_stats WHERE province_id = ?', [$province]);
    $out = [];
    foreach (FUELS_MAIN as $f) {
        $now = $day ? fuel_avg_on($province, $f, substr($day, 0, 10)) : null;
        $week = $day ? fuel_avg_on($province, $f, date('Y-m-d', strtotime(substr($day, 0, 10)) - 7 * 86400)) : null;
        $out[$f] = ['avg' => $now, 'diff7' => $now !== null && $week !== null ? $now - $week : null];
    }
    return $out;
}

function fuel_home(): void
{
    fuel_require();
    $fuel = fuel_key((string) input('c', 'g95'));
    $day = substr((string) val('SELECT MAX(day) FROM fuel_stats WHERE province_id = 0'), 0, 10);
    $provinces = [];
    foreach (rows('SELECT province_id, avg, min, stations FROM fuel_stats WHERE day = ? AND fuel = ? AND province_id > 0 ORDER BY avg', [$day, $fuel]) as $r) {
        $provinces[] = $r + ['name' => FUEL_PROVINCES[(int) $r['province_id']] ?? ''];
    }
    $GLOBALS['track'] = ['fuel', 0];
    render('fuel-home', [
        'meta' => meta([
            'title' => 'Precio de la gasolina hoy en España, por provincia y gasolinera',
            'description' => 'Precio medio de la gasolina y el diésel hoy, las gasolineras más baratas de cada municipio y si es buen momento para repostar. Datos oficiales del Ministerio.',
            'canonical' => absolute_url('gasolina'),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina']])],
        ]),
        'fuel' => $fuel,
        'today' => fuel_today(0),
        'verdict' => fuel_verdict(0, $fuel),
        'chart' => fuel_series(0),
        'provinces' => $provinces,
        'cheapest' => fuel_cheapest_split($fuel, 10, 5),
        'updated' => setting('fuel_last_run'),
        'fuelChart' => true,
    ]);
}

function fuel_province(string $pslug): void
{
    fuel_require();
    $pid = fuel_province_by_slug($pslug);
    if (!$pid) {
        not_found();
    }
    $fuel = fuel_key((string) input('c', 'g95'));
    $name = FUEL_PROVINCES[$pid];
    $where = 's.province_id = ?';
    $today = fuel_today($pid);
    $national = fuel_today(0);
    $daily = fuel_stats_daily($pid);
    $best = [];
    foreach (['g95', 'diesel'] as $f) {
        $best[$f] = fuel_stations($where, [$pid], $f, 1)[0] ?? null;
    }
    $ranked = fuel_province_munis_ranked($pid, $fuel, 2);
    $x = [
        'best' => $best,
        'ranked' => $ranked,
        'position' => ['g95' => fuel_province_position($pid, 'g95'), 'diesel' => fuel_province_position($pid, 'diesel')],
        'monthly' => fuel_monthly(array_filter($daily, fn ($d) => substr($d, 0, 4) === substr(fuel_last_day(), 0, 4), ARRAY_FILTER_USE_KEY)),
        'extremes' => fuel_extremes(array_filter($daily, fn ($d) => substr($d, 0, 4) === substr(fuel_last_day(), 0, 4), ARRAY_FILTER_USE_KEY)),
        'weekdays' => fuel_weekday_pattern($daily),
        'brands' => fuel_area_brands($where, [$pid], $fuel, 3),
        'h24' => (int) val('SELECT COUNT(*) FROM fuel_stations s WHERE s.active = 1 AND ' . fuel_24h_sql() . ' AND s.province_id = ?', [$pid]),
        'first' => reset($daily) ?: null,
        'firstDay' => array_key_first($daily),
    ];
    $faqs = fuel_place_faqs('province', $name, $pid, null, $today, $national, $x);
    $GLOBALS['track'] = ['fprov', $pid];
    render('fuel-place', [
        'meta' => meta([
            'title' => "Gasolineras más baratas en $name hoy",
            'description' => "Precio medio de la gasolina y el diésel en $name hoy, las gasolineras y los municipios más baratos de la provincia y cómo ha cambiado el precio este año. Datos oficiales, cada hora.",
            'canonical' => absolute_url('gasolina/' . $pslug),
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], [$name, 'gasolina/' . $pslug]]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        'kind' => 'province',
        'placeName' => $name,
        'pid' => $pid,
        'muni' => null,
        'fuel' => $fuel,
        'today' => $today,
        'national' => $national,
        'verdict' => fuel_verdict($pid, $fuel),
        'chart' => fuel_series($pid),
        'stations' => fuel_stations($where, [$pid], $fuel, 25),
        'stats' => fuel_area_stats($where, [$pid], $fuel),
        'munis' => rows('SELECT * FROM fuel_munis WHERE province_id = ? AND stations > 0 ORDER BY name', [$pid]),
        'x' => $x,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
        'fuelChart' => true,
    ]);
}

/**
 * Preguntas frecuentes de una provincia o un municipio, con las respuestas calculadas con los datos de hoy.
 * Devuelve [[pregunta, respuesta], ...] para mostrarlas y para los datos estructurados.
 */
function fuel_place_faqs(string $kind, string $place, int $pid, ?array $m, array $today, array $national, array $x): array
{
    $faqs = [];
    $prov = FUEL_PROVINCES[$pid];
    $low = in_array($pid, FUEL_LOW_TAX, true);
    $in = $kind === 'province' && !in_array($pid, [7, 26, 33, 39, 31, 30], true) ? 'la provincia de ' . $place : $place;
    $money = fn ($v) => fuel_money($v);
    // La gasolinera más barata.
    $b95 = $x['best']['g95'] ?? null;
    $bd = $x['best']['diesel'] ?? null;
    if ($kind === 'muni' && $m && $m['n'] === 1 && ($b95 || $bd)) {
        $s = $b95 ?: $bd;
        $faqs[] = ['¿Cuánto cuesta la gasolina en ' . $place . '?', $place . ' tiene una sola gasolinera, ' . $s['name'] . ' (' . $s['address'] . '). Hoy pone ' . implode(' y ', array_filter([
            $s['g95'] !== null ? 'la gasolina 95 a ' . $money($s['g95']) : null,
            $s['diesel'] !== null ? 'el diésel a ' . $money($s['diesel']) : null,
        ])) . '. Los precios cambian a lo largo del día; el válido es el del surtidor.'];
    } elseif ($b95 || $bd) {
        $a = [];
        if ($b95) {
            $a[] = 'La gasolina 95 más barata de ' . $in . ' está hoy en ' . $b95['name'] . ' (' . $b95['address'] . ($kind === 'province' ? ', ' . $b95['muni_name'] : '') . '), a ' . $money($b95['g95']) . '.';
        }
        if ($bd) {
            $a[] = $b95 && (int) $bd['id'] === (int) $b95['id']
                ? 'Esa misma gasolinera tiene también el diésel más barato, a ' . $money($bd['diesel']) . '.'
                : 'El diésel más barato está en ' . $bd['name'] . ' (' . $bd['address'] . ($kind === 'province' ? ', ' . $bd['muni_name'] : '') . '), a ' . $money($bd['diesel']) . '.';
        }
        $a[] = 'Los precios cambian a lo largo del día; el válido es el del surtidor.';
        $faqs[] = ['¿Cuál es la gasolinera más barata de ' . $place . '?', implode(' ', $a)];
    }
    // Llenar el depósito.
    $g = $today['g95']['avg'] ?? null;
    $dz = $today['diesel']['avg'] ?? null;
    if ($kind === 'muni' && $m) {
        $g = $m['g95'];
        $dz = $m['diesel'];
    }
    if ($g !== null || $dz !== null) {
        $a = 'Con el precio medio de hoy, llenar un depósito de 50 litros cuesta ' . implode(' y ', array_filter([
            $g !== null ? number_format($g * 50, 2, ',', '.') . ' € con gasolina 95' : null,
            $dz !== null ? number_format($dz * 50, 2, ',', '.') . ' € con diésel' : null,
        ])) . '.';
        $lo = $kind === 'muni' && $m ? $m['g95_min'] : ($b95['g95'] ?? null);
        $hi = $kind === 'muni' && $m ? $m['g95_max'] : null;
        if ($lo !== null && $hi !== null && $hi - $lo >= 0.01 && $g !== null && $hi - $g <= 0.25) {
            $a .= ' Elegir la gasolinera importa: con gasolina 95, entre la más barata y la más cara de ' . $place . ' hay ' . fuel_tank_saving($hi - $lo) . ' de diferencia en un depósito.';
        } elseif ($lo !== null && $g !== null && $g - $lo >= 0.01) {
            $a .= ' En la gasolinera más barata, el mismo depósito de gasolina 95 te sale ' . fuel_tank_saving($g - $lo) . ' más barato que a precio medio.';
        }
        $faqs[] = ['¿Cuánto cuesta llenar el depósito en ' . $place . '?', $a];
    }
    // Comparación con la zona de arriba.
    if ($kind === 'muni' && $m && $m['g95'] !== null && ($today['g95']['avg'] ?? null) !== null) {
        $diff = $m['g95'] - $today['g95']['avg'];
        $q = '¿Es más barata la gasolina en ' . $place . ' que en el resto de ' . $prov . '?';
        if (abs($diff) < 0.005) {
            $a = 'Está prácticamente igual: la gasolina 95 cuesta de media ' . $money($m['g95']) . ' en ' . $place . ' y ' . $money($today['g95']['avg']) . ' en la provincia.';
        } else {
            $a = ($diff < 0 ? 'Sí. ' : 'No. ') . 'La gasolina 95 cuesta de media ' . $money($m['g95']) . ' en ' . $place . ', ' . number_format(abs($diff) * 100, 1, ',', '.') . ' céntimos por litro ' . ($diff < 0 ? 'menos' : 'más') . ' que la media de la provincia (' . $money($today['g95']['avg']) . ').';
        }
        if ($m['diesel'] !== null && ($today['diesel']['avg'] ?? null) !== null) {
            $dd = $m['diesel'] - $today['diesel']['avg'];
            $a .= abs($dd) < 0.005 ? ' El diésel está en la media de la provincia.' : ' El diésel, ' . number_format(abs($dd) * 100, 1, ',', '.') . ' céntimos ' . ($dd < 0 ? 'por debajo' : 'por encima') . ' de la media provincial.';
        }
        $faqs[] = [$q, $a];
    }
    if ($kind === 'province') {
        $r = $x['ranked'] ?? [];
        if (count($r) >= 3) {
            $c = $r[0];
            $faqs[] = ['¿En qué municipio de ' . $place . ' está más barata la gasolina?', 'Entre los municipios con al menos dos gasolineras, ' . $c['name'] . ' tiene hoy la media más baja de gasolina 95: ' . $money($c['g95']) . ', frente a ' . $money($today['g95']['avg']) . ' de media en la provincia. Le siguen ' . $r[1]['name'] . ' (' . $money($r[1]['g95']) . ') y ' . $r[2]['name'] . ' (' . $money($r[2]['g95']) . ').'];
        }
        $pos = $x['position']['g95'] ?? null;
        if ($low) {
            $faqs[] = ['¿Por qué la gasolina es más barata en ' . $place . '?', ($pid === 35 || $pid === 38 ? 'En Canarias' : 'En ' . $place) . ' los carburantes no pagan el IVA ni el impuesto de hidrocarburos de la península: tienen sus propios impuestos, más bajos. Por eso su precio no se compara con el de las provincias peninsulares y Baleares.'];
        } elseif ($pos && ($today['g95']['avg'] ?? null) !== null && ($national['g95']['avg'] ?? null) !== null) {
            $dn = $today['g95']['avg'] - $national['g95']['avg'];
            $faqs[] = ['¿Es ' . $place . ' de las provincias más baratas para repostar?', 'Con la gasolina 95 a ' . $money($today['g95']['avg']) . ' de media, ' . $place . ' es la ' . fuel_ord($pos['pos']) . ' provincia más barata de las ' . $pos['of'] . ' de la península y Baleares, '
                . (abs($dn) < 0.005 ? 'en la media de España.' : number_format(abs($dn) * 100, 1, ',', '.') . ' céntimos ' . ($dn < 0 ? 'por debajo' : 'por encima') . ' de la media de España.')
                . (($p2 = $x['position']['diesel'] ?? null) ? ' Con el diésel ocupa el puesto ' . $p2['pos'] . '.' : '')];
        }
        $w = $x['weekdays'] ?? null;
        if ($w) {
            $best = array_keys($w['g95'], min($w['g95']))[0];
            $worst = array_keys($w['g95'], max($w['g95']))[0];
            $gap = ($w['g95'][$worst] - $w['g95'][$best]) * 100;
            $faqs[] = ['¿Qué día de la semana es más barato repostar en ' . $place . '?', 'En las últimas ' . $w['weeks'] . ' semanas, el ' . fuel_weekday_name($best) . ' ha sido de media el día más barato para la gasolina 95 y el ' . fuel_weekday_name($worst) . ' el más caro, con '
                . number_format($gap, 1, ',', '.') . ' céntimos por litro de diferencia. ' . ($gap < 0.6 ? 'Es tan poco que importa mucho más elegir bien la gasolinera que el día.' : 'Aun así, elegir bien la gasolinera ahorra bastante más que esperar al día bueno.')];
        }
        $ext = $x['extremes']['g95'] ?? null;
        if ($ext) {
            $faqs[] = ['¿Cuándo estuvo más cara y más barata la gasolina en ' . $place . ' este año?', 'La media de la gasolina 95 tocó su máximo de ' . substr(fuel_last_day(), 0, 4) . ' el ' . fuel_day_text($ext['hi'][0]) . ', a ' . $money($ext['hi'][1]) . ', y su mínimo el ' . fuel_day_text($ext['lo'][0]) . ', a ' . $money($ext['lo'][1]) . '.'
                . (($ed = $x['extremes']['diesel'] ?? null) ? ' El diésel llegó a ' . $money($ed['hi'][1]) . ' el ' . fuel_day_text($ed['hi'][0]) . ' y bajó a ' . $money($ed['lo'][1]) . ' el ' . fuel_day_text($ed['lo'][0]) . '.' : '')];
        }
    }
    // Gasolineras 24 horas.
    $h24 = (int) ($kind === 'muni' && $m ? $m['h24'] : ($x['h24'] ?? 0));
    $total = $kind === 'muni' && $m ? $m['n'] : (int) val('SELECT COUNT(*) FROM fuel_stations s WHERE s.active = 1 AND s.province_id = ?', [$pid]);
    if ($total > 0) {
        if ($kind === 'muni') {
            $names = array_map(fn ($s) => $s['name'] . ' (' . $s['address'] . ')', array_slice($x['h24list'] ?? [], 0, 3));
            $a = $h24 > 0
                ? 'Sí. ' . ($h24 === $total ? ($total === 1 ? 'Su única gasolinera abre' : 'Las ' . $total . ' gasolineras abren') : $h24 . ' de las ' . $total . ' gasolineras ' . ($h24 === 1 ? 'abre' : 'abren')) . ' las 24 horas todos los días' . ($names ? ': ' . implode(', ', $names) . (count($x['h24list'] ?? []) > 3 ? ' y otras' : '') : '') . '.'
                : 'No. Según los horarios que comunican al Ministerio, ninguna gasolinera de ' . $place . ' abre las 24 horas todos los días.';
            $a .= ' Muchas gasolineras automáticas funcionan sin personal y se paga en el propio surtidor.';
        } else {
            $a = $h24 . ' de las ' . $total . ' gasolineras de ' . $in . ' abren las 24 horas todos los días, según los horarios que comunican al Ministerio. En la página de gasolineras 24 horas de ' . $place . ' las tienes ordenadas por precio.';
        }
        $faqs[] = ['¿Hay gasolineras abiertas 24 horas en ' . $place . '?', $a];
    }
    // Más barato cerca.
    if ($kind === 'muni' && $m && $m['g95'] !== null && !empty($x['nearby'])) {
        $cheaper = array_values(array_filter($x['nearby'], fn ($n) => $n['g95'] !== null && $n['g95'] < $m['g95'] - 0.01));
        if ($cheaper) {
            usort($cheaper, fn ($a, $b) => $a['g95'] <=> $b['g95']);
            $c = $cheaper[0];
            $faqs[] = ['¿Dónde es más barato repostar cerca de ' . $place . '?', 'A unos ' . number_format($c['km'], 0, ',', '.') . ' km, en ' . $c['name'] . ', la gasolina 95 cuesta de media ' . $money($c['g95']) . ', ' . number_format(($m['g95'] - $c['g95']) * 100, 1, ',', '.') . ' céntimos menos por litro que en ' . $place . '. Solo compensa si te pilla de camino: ir expresamente gasta parte de lo que ahorras.'];
        }
    }
    return $faqs;
}

function fuel_muni(string $pslug, string $mslug): void
{
    fuel_require();
    $pid = fuel_province_by_slug($pslug);
    $m = $pid ? row('SELECT * FROM fuel_munis WHERE province_id = ? AND slug = ?', [$pid, $mslug]) : null;
    if (!$m) {
        not_found();
    }
    $fuel = fuel_key((string) input('c', 'g95'));
    $prov = FUEL_PROVINCES[$pid];
    $mid = (int) $m['id'];
    $stations = fuel_stations('s.muni_id = ?', [$mid], $fuel, 300);
    $today = fuel_today($pid);
    $national = fuel_today(0);
    $info = fuel_muni_index()[$mid] ?? null;
    $daily = $info ? fuel_zone_daily('s.muni_id = ?', [$mid]) : [];
    $year = substr(fuel_last_day(), 0, 4);
    $thisYear = array_filter($daily, fn ($d) => substr($d, 0, 4) === $year, ARRAY_FILTER_USE_KEY);
    $best = [];
    foreach (['g95', 'diesel'] as $f) {
        $best[$f] = $f === $fuel ? ($stations[0] ?? null) : (fuel_stations('s.muni_id = ?', [$mid], $f, 1)[0] ?? null);
        if ($best[$f] && $best[$f][$f] === null) {
            $best[$f] = null;
        }
    }
    $x = [
        'info' => $info,
        'best' => $best,
        'nearby' => $info ? fuel_nearby_munis($mid, 25, 8) : [],
        'monthly' => fuel_monthly($thisYear),
        'extremes' => fuel_extremes($thisYear),
        'brands' => count($stations) >= 4 ? fuel_area_brands('s.muni_id = ?', [$mid], $fuel, 1) : [],
        'h24list' => array_values(array_filter($stations, fn ($s) => fuel_is_24h($s['schedule']))),
    ];
    $faqs = $info ? fuel_place_faqs('muni', (string) $m['name'], $pid, $info, $today, $national, $x) : [];
    $GLOBALS['track'] = ['fmuni', $mid];
    render('fuel-place', [
        'meta' => meta([
            'title' => "Gasolineras más baratas en {$m['name']} hoy",
            'description' => "Precio de la gasolina y el diésel hoy en " . ((int) $m['stations'] === 1 ? 'la gasolinera' : 'las ' . (int) $m['stations'] . ' gasolineras') . " de {$m['name']} ($prov), de la más barata a la más cara, su evolución este año y dónde sale más barato cerca. Datos oficiales cada hora.",
            'canonical' => absolute_url('gasolina/' . $pslug . '/' . $mslug),
            'noindex' => (int) $m['stations'] === 0,
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], [$prov, 'gasolina/' . $pslug], [$m['name'], 'gasolina/' . $pslug . '/' . $mslug]]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        'kind' => 'muni',
        'placeName' => $m['name'],
        'pid' => $pid,
        'muni' => $m,
        'fuel' => $fuel,
        'today' => $today,
        'national' => $national,
        'verdict' => fuel_verdict($pid, $fuel),
        'chart' => count($daily) > 1 ? fuel_daily_chart($daily) : null,
        'stations' => $stations,
        'stats' => fuel_area_stats('s.muni_id = ?', [$mid], $fuel),
        'munis' => [],
        'x' => $x,
        'faqs' => $faqs,
        'updated' => setting('fuel_last_run'),
        'fuelChart' => count($daily) > 1,
    ]);
}

function fuel_station(string $id): void
{
    fuel_require();
    $s = row('SELECT s.*, m.name AS muni_name, m.slug AS muni_slug FROM fuel_stations s LEFT JOIN fuel_munis m ON m.id = s.muni_id WHERE s.id = ?', [(int) $id]);
    if (!$s) {
        not_found();
    }
    $path = fuel_station_path($s);
    if (ltrim(request_path(), '/') !== $path) {
        header('Location: ' . url($path), true, 301);
        exit;
    }
    $history = ['labels' => [], 'series' => []];
    $vals = [];
    $daily = [];
    foreach (rows('SELECT day, g95, diesel, g98 FROM fuel_daily WHERE station_id = ? AND day >= ? ORDER BY day', [(int) $s['id'], date('Y-m-d', time() - 366 * 86400)]) as $r) {
        $d = substr((string) $r['day'], 0, 10);
        $history['labels'][] = $d;
        foreach (FUELS_MAIN as $f) {
            $vals[$f][] = $r[$f] === null ? null : (float) $r[$f];
            $daily[$d][$f] = $r[$f] === null ? null : (float) $r[$f];
        }
    }
    foreach (FUELS_MAIN as $f) {
        if (!empty($vals[$f]) && array_filter($vals[$f], fn ($v) => $v !== null)) {
            $history['series'][] = ['key' => $f, 'name' => fuel_name($f), 'values' => $vals[$f]];
        }
    }
    // Posición en su municipio para cada carburante: «la 2.ª más barata de 7».
    $rank = [];
    foreach (FUELS_MAIN as $f) {
        if ($s[$f] === null) {
            continue;
        }
        $r = row("SELECT SUM(CASE WHEN $f < ? THEN 1 ELSE 0 END) AS below, COUNT(*) AS n, AVG($f) AS avg FROM fuel_stations WHERE muni_id = ? AND active = 1 AND $f IS NOT NULL", [$s[$f], (int) $s['muni_id']]);
        $rank[$f] = ['pos' => (int) $r['below'] + 1, 'n' => (int) $r['n'], 'avg' => (float) $r['avg']];
    }
    $pslug = fuel_province_slug((int) $s['province_id']);
    $pid = (int) $s['province_id'];
    $year = substr(fuel_last_day(), 0, 4);
    $thisYear = array_filter($daily, fn ($d) => substr($d, 0, 4) === $year, ARRAY_FILTER_USE_KEY);
    // Media de los últimos 30 días y posición del precio de hoy entre el mínimo y el máximo de 90 días.
    $own = [];
    foreach (FUELS_MAIN as $f) {
        if ($s[$f] === null) {
            continue;
        }
        $last30 = array_filter(array_map(fn ($d) => $d[$f] ?? null, array_slice($daily, -30, 30, true)), fn ($v) => $v !== null);
        $last90 = array_filter(array_map(fn ($d) => $d[$f] ?? null, array_slice($daily, -90, 90, true)), fn ($v) => $v !== null);
        $own[$f] = [
            'avg30' => count($last30) >= 7 ? array_sum($last30) / count($last30) : null,
            'min90' => $last90 ? min($last90) : null,
            'max90' => $last90 ? max($last90) : null,
            'days' => count($last90),
        ];
    }
    $near = $s['lat'] !== null && (int) $s['active'] ? fuel_stations_near((float) $s['lat'], (float) $s['lng'], 5, 8, (int) $s['id']) : [];
    $x = [
        'muni' => fuel_muni_index()[(int) $s['muni_id']] ?? null,
        'prov' => fuel_today($pid),
        'national' => fuel_today(0),
        'extremes' => fuel_extremes($thisYear),
        'own' => $own,
        'weekdays' => fuel_weekday_pattern($daily),
        'near' => $near,
        'brand' => fuel_brand_of((string) $s['name']),
        'h24' => fuel_is_24h((string) $s['schedule']),
    ];
    $faqs = (int) $s['active'] ? fuel_station_faqs($s, $rank, $x) : [];
    $ld = [
        '@context' => 'https://schema.org', '@type' => 'GasStation', 'name' => (string) $s['name'], 'url' => absolute_url($path),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string) $s['address'], 'postalCode' => (string) $s['cp'], 'addressLocality' => (string) $s['muni_name'], 'addressRegion' => FUEL_PROVINCES[$pid] ?? '', 'addressCountry' => 'ES'],
    ];
    if ($s['lat'] !== null) {
        $ld['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lng']];
    }
    if ($x['h24']) {
        $ld['openingHours'] = 'Mo-Su 00:00-23:59';
    }
    if ($x['brand']) {
        $ld['brand'] = ['@type' => 'Brand', 'name' => $x['brand']['name']];
    }
    $GLOBALS['track'] = ['fstat', (int) $s['id']];
    render('fuel-station', [
        'meta' => meta([
            'title' => fuel_station_label($s) . ': precio de la gasolina hoy',
            'description' => "Precio de hoy de la gasolina y el diésel en {$s['name']}, {$s['address']} ({$s['muni_name']}): su historial, su horario, cómo está frente a su zona y las gasolineras más baratas a menos de 5 km.",
            'canonical' => absolute_url($path),
            'noindex' => !(int) $s['active'],
            'jsonld' => [$ld, jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], [FUEL_PROVINCES[$pid] ?? '', 'gasolina/' . $pslug], [(string) $s['muni_name'], 'gasolina/' . $pslug . '/' . $s['muni_slug']], [(string) $s['name'], $path]]), ...($faqs ? [jsonld_faq($faqs)] : [])],
        ]),
        's' => $s,
        'pslug' => $pslug,
        'rank' => $rank,
        'chart' => $history,
        'x' => $x,
        'faqs' => $faqs,
        'mailOn' => mail_enabled(),
        'fuelChart' => count($history['labels']) > 1,
    ]);
}

/** Preguntas frecuentes de una gasolinera, con las respuestas calculadas con sus datos. */
function fuel_station_faqs(array $s, array $rank, array $x): array
{
    $faqs = [];
    $name = (string) $s['name'];
    $label = fuel_station_label($s);
    $muni = (string) $s['muni_name'];
    $prices = [];
    foreach (FUELS as $f => [$fname]) {
        if ($s[$f] !== null) {
            $prices[] = mb_strtolower($fname) . ' a ' . fuel_money($s[$f]);
        }
    }
    if ($prices) {
        $last = array_pop($prices);
        $faqs[] = ['¿Cuánto cuesta la gasolina hoy en ' . $label . '?', 'Según el último precio que ha comunicado al Ministerio (' . date_short((string) $s['updated_at']) . '), ' . $name . ' tiene ' . ($prices ? implode(', ', $prices) . ' y ' : '') . $last . '. Puede cambiarlo durante el día: el válido es el que marca el surtidor.'];
    }
    $f = $s['g95'] !== null ? 'g95' : ($s['diesel'] !== null ? 'diesel' : null);
    if ($f) {
        $r = $rank[$f] ?? null;
        $pAvg = $x['prov'][$f]['avg'] ?? null;
        $parts = [];
        if ($r && $r['n'] > 1) {
            $parts[] = ($r['pos'] === 1 ? 'Es la gasolinera con ' . fuel_the($f) . ' más barata' : 'Con ' . fuel_the($f) . ', es la ' . fuel_ord($r['pos']) . ' más barata') . ' de las ' . $r['n'] . ' de ' . $muni . ', donde la media está a ' . fuel_money($r['avg']) . '.';
        }
        if ($pAvg !== null) {
            $d = (float) $s[$f] - $pAvg;
            $parts[] = abs($d) < 0.005 ? 'Está en la media de la provincia (' . fuel_money($pAvg) . ').' : 'Está ' . number_format(abs($d) * 100, 1, ',', '.') . ' céntimos por litro ' . ($d < 0 ? 'por debajo' : 'por encima') . ' de la media de la provincia (' . fuel_money($pAvg) . ').';
        }
        $cheaper = array_values(array_filter($x['near'], fn ($n) => $n[$f] !== null && (float) $n[$f] < (float) $s[$f] - 0.005));
        if ($cheaper) {
            usort($cheaper, fn ($a, $b) => $a[$f] <=> $b[$f]);
            $c = $cheaper[0];
            $parts[] = 'A menos de 5 km, la más barata es ' . $c['name'] . ' (' . $c['address'] . ', ' . fuel_km_text((float) $c['km']) . '), a ' . fuel_money($c[$f]) . '.';
        } elseif ($x['near']) {
            $parts[] = 'Ninguna gasolinera a menos de 5 km tiene ' . fuel_the($f) . ' más barata hoy.';
        }
        if ($parts) {
            $faqs[] = ['¿Es barata la gasolinera ' . $label . '?', implode(' ', $parts)];
        }
    }
    if (trim((string) $s['schedule']) !== '') {
        $faqs[] = ['¿Qué horario tiene ' . $label . '?', fuel_schedule_text((string) $s['schedule']) . ' Es el horario que la gasolinera comunica al Ministerio; en festivos puede cambiar.'];
    }
    $ext = $f ? ($x['extremes'][$f] ?? null) : null;
    if ($ext && $ext['hi'][1] - $ext['lo'][1] >= 0.01) {
        $faqs[] = ['¿Cuál ha sido el precio más bajo de ' . $label . ' este año?', 'Con ' . fuel_the($f) . ', su precio más bajo de ' . substr(fuel_last_day(), 0, 4) . ' fue ' . fuel_money($ext['lo'][1]) . ', el ' . fuel_day_text($ext['lo'][0]) . ', y el más alto, ' . fuel_money($ext['hi'][1]) . ', el ' . fuel_day_text($ext['hi'][0]) . '. Hoy está a ' . fuel_money($s[$f]) . '.'];
    }
    return $faqs;
}

/** «Cerca de mí»: el navegador manda la posición, se usa para esta búsqueda y no se guarda. */
function fuel_near(): void
{
    fuel_require();
    $lat = (float) input('lat', '0');
    $lng = (float) input('lng', '0');
    $fuel = fuel_key((string) input('c', 'g95'));
    $radius = in_array((int) input('km', '10'), [5, 10, 25], true) ? (int) input('km', '10') : 10;
    $list = [];
    if ($lat > 27 && $lat < 44.5 && $lng > -18.5 && $lng < 4.5) {
        $dLat = $radius / 111;
        $dLng = $radius / (111 * max(0.2, cos(deg2rad($lat))));
        foreach (fuel_stations('s.lat BETWEEN ? AND ? AND s.lng BETWEEN ? AND ?', [$lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng], $fuel, 600) as $s) {
            $km = fuel_km($lat, $lng, (float) $s['lat'], (float) $s['lng']);
            if ($km <= $radius) {
                $list[] = $s + ['km' => $km];
            }
        }
    }
    $GLOBALS['track'] = ['fnear', 0];
    header('X-Robots-Tag: noindex');
    render('fuel-near', [
        'meta' => meta(['title' => 'Gasolineras baratas cerca de ti', 'noindex' => true]),
        'stations' => array_slice($list, 0, 40),
        'fuel' => $fuel,
        'radius' => $radius,
        'lat' => $lat,
        'lng' => $lng,
        'valid' => $lat !== 0.0,
    ]);
}

function fuel_search(): void
{
    fuel_require();
    $q = trim(mb_substr((string) input('q', ''), 0, 80));
    record_search('gasolina', $q);
    $results = [];
    if (preg_match('/^\d{5}$/', $q)) {
        $m = row('SELECT m.* FROM fuel_stations s JOIN fuel_munis m ON m.id = s.muni_id WHERE s.cp = ? AND s.active = 1 LIMIT 1', [$q]);
        if ($m) {
            redirect(fuel_muni_path($m));
        }
    } elseif (mb_strlen($q) >= 2) {
        $slug = slugify($q);
        $exact = rows('SELECT * FROM fuel_munis WHERE slug = ? AND stations > 0', [$slug]);
        if (count($exact) === 1) {
            redirect(fuel_muni_path($exact[0]));
        }
        $results = rows('SELECT * FROM fuel_munis WHERE slug LIKE ? AND stations > 0 ORDER BY stations DESC, name LIMIT 30', ['%' . $slug . '%']);
        if (!$results && ($pid = fuel_province_by_slug($slug))) {
            redirect('gasolina/' . fuel_province_slug($pid));
        }
    }
    $GLOBALS['track'] = ['fsearch', 0];
    header('X-Robots-Tag: noindex');
    render('fuel-search', [
        'meta' => meta(['title' => 'Buscar gasolineras', 'noindex' => true]),
        'q' => $q,
        'results' => $results,
    ]);
}

function fuel_alert_create(): void
{
    csrf_check();
    fuel_require();
    $s = row('SELECT s.*, m.name AS muni_name FROM fuel_stations s LEFT JOIN fuel_munis m ON m.id = s.muni_id WHERE s.id = ? AND s.active = 1', [(int) input('gasolinera', '0')]);
    if (!$s || !mail_enabled()) {
        not_found();
    }
    $chosen = (string) input('c', '');
    $fuel = fuel_key($chosen);
    $raw = str_replace([' ', '€', '/l'], '', (string) input('precio', ''));
    $raw = str_replace(',', '.', $raw);
    $target = is_numeric($raw) ? (float) $raw : 0.0;
    $email = mb_strtolower(trim(mb_substr((string) input('correo', ''), 0, 190)));
    $error = null;
    if (!in_array($chosen, FUELS_MAIN, true) || $s[$chosen] === null) {
        $error = 'Elige el carburante del aviso: gasolina 95, diésel o gasolina 98.';
    } elseif ($target < 0.5 || $target > 4) {
        $error = 'Escribe el precio por litro al que quieres repostar, por ejemplo 1,499.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe un correo válido para poder avisarte.';
    } elseif (rate_limited('fuelalert', 20, 86400)) {
        $error = 'Has creado muchos avisos hoy. Vuelve a intentarlo mañana.';
    } elseif ((int) val("SELECT COUNT(*) FROM fuel_alerts WHERE email = ? AND status IN ('pending', 'active')", [$email]) >= 20) {
        $error = 'Ese correo ya tiene muchos avisos activos. Borra alguno desde el enlace de nuestros correos.';
    } else {
        q("DELETE FROM fuel_alerts WHERE station_id = ? AND fuel = ? AND email = ? AND status IN ('pending', 'active')", [(int) $s['id'], $fuel, $email]);
        $code = bin2hex(random_bytes(16));
        // Un correo ya comprobado no tiene que volver a confirmar.
        $verified = fuel_subscriber_verified($email);
        fuel_subscriber($email);
        insert('fuel_alerts', ['station_id' => (int) $s['id'], 'fuel' => $fuel, 'target_price' => round($target, 3), 'email' => $email, 'code' => $code, 'status' => $verified ? 'active' : 'pending', 'created_at' => now(), 'activated_at' => $verified ? now() : null]);
        if (!$verified && !fuel_alert_mail_confirm($s, $fuel, $target, $email, $code)) {
            q('DELETE FROM fuel_alerts WHERE code = ?', [$code]);
            $error = 'No hemos podido enviarte el correo de confirmación. Vuelve a intentarlo en unos minutos.';
        }
    }
    header('X-Robots-Tag: noindex');
    render('fuel-alert', [
        'meta' => meta(['title' => 'Tu aviso de gasolina', 'noindex' => true]),
        'state' => $error ? 'error' : (!empty($verified) ? 'confirmed' : 'created'),
        'error' => $error,
        's' => $s,
        'fuel' => $fuel,
        'target' => $target,
        'email' => $email,
    ]);
}

function fuel_alert_confirm(string $code): void
{
    $a = row('SELECT a.*, s.name, s.id AS sid, m.name AS muni_name FROM fuel_alerts a JOIN fuel_stations s ON s.id = a.station_id LEFT JOIN fuel_munis m ON m.id = s.muni_id WHERE a.code = ?', [$code]);
    if ($a && $a['status'] === 'pending') {
        update('fuel_alerts', ['status' => 'active', 'activated_at' => now()], (int) $a['id']);
    }
    if ($a) {
        fuel_subscriber_verify((string) $a['email']);
    }
    header('X-Robots-Tag: noindex');
    render('fuel-alert', [
        'manage' => $a ? fuel_manage_url((string) $a['email']) : null,
        'meta' => meta(['title' => 'Aviso de gasolina', 'noindex' => true]),
        'state' => $a ? 'confirmed' : 'gone',
        'error' => null,
        's' => $a ? ['id' => $a['sid'], 'name' => $a['name'], 'muni_name' => $a['muni_name']] : null,
        'fuel' => $a ? fuel_key($a['fuel']) : 'g95',
        'target' => $a ? (float) $a['target_price'] : 0,
        'email' => null,
    ]);
}

function fuel_alert_unsubscribe(string $code): void
{
    $a = row('SELECT * FROM fuel_alerts WHERE code = ?', [$code]);
    $state = $a ? 'ask' : 'gone';
    if ($a && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (input('todos')) {
            q('DELETE FROM fuel_alerts WHERE email = ?', [$a['email']]);
            q('DELETE FROM zone_alerts WHERE email = ?', [$a['email']]);
        } else {
            q('DELETE FROM fuel_alerts WHERE code = ?', [$code]);
        }
        $state = 'removed';
    }
    header('X-Robots-Tag: noindex');
    render('fuel-alert', [
        'meta' => meta(['title' => 'Borrar aviso de gasolina', 'noindex' => true]),
        'state' => $state,
        'error' => null,
        's' => null,
        'fuel' => 'g95',
        'target' => 0,
        'email' => null,
        'code' => $code,
    ]);
}

/* ---------- Avisos por zona ---------- */

/** Zonas del formulario: las que se pasan primero (municipio, provincia) y después España y las provincias. */
function fuel_zone_choices(array $first = []): array
{
    $out = [];
    foreach ($first as $key) {
        if (str_starts_with($key, 'c')) {
            continue; // El código postal va en su propia casilla.
        }
        if ($z = fuel_zone($key)) {
            $out[$key] = str_starts_with($key, 'p') ? 'Provincia de ' . $z['name'] : ($key === 'es' ? 'Toda España' : $z['name']);
        }
    }
    return $out + fuel_zone_options();
}

function fuel_zone_form_defaults(): array
{
    return ['zone' => 'es', 'cp' => '', 'fuel' => '', 'mode' => 'change', 'down' => true, 'up' => true, 'step' => '0.02', 'target' => '', 'email' => ''];
}

/** El formulario relleno con un aviso guardado, para cambiarlo. */
function fuel_zone_form_from_alert(array $a): array
{
    $zone = (string) $a['zone'];
    return [
        'zone' => str_starts_with($zone, 'c') ? 'cp' : $zone,
        'cp' => str_starts_with($zone, 'c') ? substr($zone, 1) : '',
        'fuel' => fuel_key((string) $a['fuel']),
        'mode' => (string) ($a['mode'] ?: 'change'),
        'down' => $a['dir'] !== 'up',
        'up' => $a['dir'] !== 'down',
        'step' => number_format((float) $a['step'], 2, '.', ''),
        'target' => $a['target'] !== null ? number_format((float) $a['target'], 3, ',', '') : '',
        'email' => (string) $a['email'],
    ];
}

/**
 * Lee y comprueba el formulario de aviso por zona. Devuelve [error o null, formulario, datos del aviso, zona].
 * Sin $needEmail (página de gestión) el correo es el del enlace privado.
 */
function fuel_zone_read_form(bool $needEmail, string $email = ''): array
{
    $f = fuel_zone_form_defaults();
    $f['zone'] = (string) input('zona', 'es');
    $f['cp'] = (string) preg_replace('/\D/', '', (string) input('cp', ''));
    $f['fuel'] = (string) input('c', '');
    $f['mode'] = array_key_exists((string) input('modo', 'change'), ZONE_MODES) ? (string) input('modo', 'change') : 'change';
    $f['down'] = (bool) input('baja', '');
    $f['up'] = (bool) input('sube', '');
    $f['step'] = (string) input('paso', '0.02');
    $f['target'] = trim((string) input('precio', ''));
    $f['email'] = $needEmail ? mb_strtolower(trim(mb_substr((string) input('correo', ''), 0, 190))) : $email;
    $zone = $f['zone'] === 'cp' ? (preg_match('/^\d{5}$/', $f['cp']) ? fuel_zone('c' . $f['cp']) : null) : fuel_zone($f['zone']);
    $fuel = $f['fuel'];
    $step = round((float) $f['step'], 3);
    $t = str_replace(',', '.', $f['target']);
    $target = is_numeric($t) ? round((float) $t, 3) : null;
    $avg = $zone && in_array($fuel, FUELS_MAIN, true) ? fuel_zone_avg($zone, $fuel) : null;
    $error = null;
    if (!mail_enabled()) {
        $error = 'Los avisos por correo no están disponibles ahora mismo. Vuelve a intentarlo más tarde.';
    } elseif (!$zone && $f['zone'] === 'cp') {
        $error = preg_match('/^\d{5}$/', $f['cp']) ? 'No hay gasolineras con el código postal ' . $f['cp'] . '. Prueba con tu municipio o tu provincia.' : 'Escribe el código postal con sus 5 cifras, por ejemplo 08201.';
    } elseif (!$zone) {
        $error = 'Elige la zona del aviso.';
    } elseif (!in_array($fuel, FUELS_MAIN, true)) {
        $error = 'Elige el carburante del aviso: gasolina 95, diésel o gasolina 98.';
    } elseif ($avg === null) {
        $error = 'Ahora mismo no hay gasolineras con ' . mb_strtolower(fuel_name($fuel)) . ' ' . $zone['in'] . '. Elige otro carburante u otra zona.';
    } elseif ($f['mode'] === 'change' && !$f['down'] && !$f['up']) {
        $error = 'Marca si quieres el aviso cuando baje, cuando suba o en los dos casos.';
    } elseif ($f['mode'] === 'change' && !in_array($step, ZONE_STEPS, false)) {
        $error = 'Elige cuántos céntimos tiene que cambiar el precio.';
    } elseif ($f['mode'] === 'below' && ($target === null || $target < 0.5 || $target > 3)) {
        $error = 'Escribe el precio en euros por litro, por ejemplo 1,45.';
    } elseif ($needEmail && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe un correo válido para poder avisarte.';
    }
    $data = null;
    if (!$error) {
        $data = [
            'zone' => $zone['key'],
            'fuel' => $fuel,
            'mode' => $f['mode'],
            'dir' => $f['mode'] !== 'change' ? 'both' : ($f['down'] && $f['up'] ? 'both' : ($f['down'] ? 'down' : 'up')),
            'step' => in_array($step, ZONE_STEPS, false) ? $step : 0.02,
            'target' => $f['mode'] === 'below' ? $target : null,
            'ref_price' => $avg,
            'ref_at' => now(),
            'armed' => 1,
        ];
    }
    return [$error, $f, $data, $zone];
}

/** Página de avisos por zona: explica cómo funcionan, muestra el formulario y lo recibe. */
function fuel_zone_alerts_page(): void
{
    fuel_require();
    $form = fuel_zone_form_defaults();
    $form['zone'] = (string) input('zona', 'es');
    $form['cp'] = (string) preg_replace('/\D/', '', (string) input('cp', ''));
    $form['fuel'] = (string) input('c', '');
    if ($form['cp'] !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $form['zone'] = 'cp';
    }
    $first = [];
    if (preg_match('/^m\d+$/', $form['zone']) && ($z = row('SELECT province_id FROM fuel_munis WHERE id = ?', [(int) substr($form['zone'], 1)]))) {
        $first = [$form['zone'], 'p' . (int) $z['province_id']];
    }
    $state = 'form';
    $error = null;
    $zone = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        [$error, $form, $data, $zone] = fuel_zone_read_form(true);
        if (!$error && rate_limited('zonealert', 20, 86400)) {
            $error = 'Has creado muchos avisos hoy. Vuelve a intentarlo mañana.';
        }
        if (!$error && (int) val("SELECT COUNT(*) FROM zone_alerts WHERE email = ? AND status IN ('pending', 'active')", [$form['email']]) >= 10) {
            $error = 'Ese correo ya tiene 10 avisos por zona. Borra alguno con el enlace «Gestionar mis avisos» de nuestros correos.';
        }
        if (!$error) {
            q("DELETE FROM zone_alerts WHERE zone = ? AND fuel = ? AND mode = ? AND email = ? AND status IN ('pending', 'active')", [$data['zone'], $data['fuel'], $data['mode'], $form['email']]);
            $verified = fuel_subscriber_verified($form['email']);
            fuel_subscriber($form['email']);
            $a = $data + ['email' => $form['email'], 'code' => bin2hex(random_bytes(16)), 'status' => $verified ? 'active' : 'pending', 'created_at' => now(), 'activated_at' => $verified ? now() : null, 'sent_count' => 0];
            insert('zone_alerts', $a);
            if ($verified) {
                fuel_zone_alert_mail_created($a, $zone);
                $state = 'active';
            } elseif (fuel_zone_alert_mail_confirm($a, $zone)) {
                $state = 'created';
            } else {
                q('DELETE FROM zone_alerts WHERE code = ?', [$a['code']]);
                $error = 'No hemos podido enviarte el correo de confirmación. Vuelve a intentarlo en unos minutos.';
            }
        }
        if ($zone && str_starts_with($zone['key'], 'm') && !$first) {
            $first = [$zone['key']];
        }
    }
    $GLOBALS['track'] = ['falert', 0];
    render('fuel-avisos', [
        'meta' => meta([
            'title' => 'Avisos de precio de la gasolina por zona',
            'description' => 'Te avisamos por correo cuando la gasolina o el diésel bajen o suban en tu código postal, tu municipio, tu provincia o toda España, cuando alguna gasolinera baje de tu precio o cada lunes con un resumen. Gratis.',
            'canonical' => absolute_url('gasolina/avisos'),
            'noindex' => $_SERVER['REQUEST_METHOD'] === 'POST' || $first !== [] || $form['cp'] !== '',
            'jsonld' => [jsonld_breadcrumbs([['Inicio', ''], ['Gasolina', 'gasolina'], ['Avisos', 'gasolina/avisos']])],
        ]),
        'state' => $state,
        'error' => $error,
        'form' => $form,
        'zones' => fuel_zone_choices($first),
        'zone' => $zone,
        'mailOn' => mail_enabled(),
    ]);
}

function fuel_zone_alert_confirm(string $code): void
{
    $a = row('SELECT * FROM zone_alerts WHERE code = ?', [$code]);
    $zone = $a ? fuel_zone((string) $a['zone']) : null;
    if ($a && $zone && $a['status'] === 'pending') {
        $avg = fuel_zone_avg($zone, fuel_key((string) $a['fuel']));
        update('zone_alerts', ['status' => 'active', 'activated_at' => now(), 'ref_price' => $avg ?? $a['ref_price'], 'ref_at' => now()], (int) $a['id']);
        $a['ref_price'] = $avg ?? $a['ref_price'];
    }
    if ($a) {
        fuel_subscriber_verify((string) $a['email']);
    }
    header('X-Robots-Tag: noindex');
    render('fuel-zone-alert', [
        'meta' => meta(['title' => 'Aviso de gasolina', 'noindex' => true]),
        'state' => $a && $zone ? 'confirmed' : 'gone',
        'a' => $a,
        'zone' => $zone,
        'code' => $code,
        'manage' => $a ? fuel_manage_url((string) $a['email']) : null,
    ]);
}

function fuel_zone_alert_unsubscribe(string $code): void
{
    $a = row('SELECT * FROM zone_alerts WHERE code = ?', [$code]);
    $state = $a ? 'ask' : 'gone';
    if ($a && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (input('todos')) {
            q('DELETE FROM zone_alerts WHERE email = ?', [$a['email']]);
            q('DELETE FROM fuel_alerts WHERE email = ?', [$a['email']]);
        } else {
            q('DELETE FROM zone_alerts WHERE code = ?', [$code]);
        }
        $state = 'removed';
    }
    header('X-Robots-Tag: noindex');
    render('fuel-zone-alert', [
        'meta' => meta(['title' => 'Borrar aviso de gasolina', 'noindex' => true]),
        'state' => $state,
        'a' => $a,
        'zone' => $a ? fuel_zone((string) $a['zone']) : null,
        'code' => $code,
        'manage' => $a ? fuel_manage_url((string) $a['email']) : null,
    ]);
}

/**
 * «Mis avisos»: el enlace privado de cada correo. Lista sus avisos por zona y por gasolinera y permite cambiarlos,
 * borrarlos o añadir otros sin volver a confirmar (el enlace solo llega a ese buzón).
 */
function fuel_manage(string $token): void
{
    fuel_require();
    header('X-Robots-Tag: noindex');
    $sub = row('SELECT * FROM subscribers WHERE token = ?', [$token]);
    $meta = meta(['title' => 'Mis avisos de gasolina', 'noindex' => true]);
    if (!$sub) {
        http_response_code(404);
        render('fuel-manage', ['meta' => $meta, 'sub' => null]);
        return;
    }
    $email = (string) $sub['email'];
    $self = 'gasolina/mis-avisos/' . $token;
    if (!$sub['verified_at']) {
        fuel_subscriber_verify($email);
    }
    // Quien abre el enlace privado demuestra que el correo es suyo: los avisos pendientes quedan activos.
    q("UPDATE zone_alerts SET status = 'active', activated_at = ? WHERE email = ? AND status = 'pending'", [now(), $email]);
    q("UPDATE fuel_alerts SET status = 'active', activated_at = ? WHERE email = ? AND status = 'pending'", [now(), $email]);

    $error = null;
    $form = fuel_zone_form_defaults();
    $editId = 0;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = (string) input('accion', '');
        $id = (int) input('id', 0);
        if ($action === 'borrar-zona') {
            q('DELETE FROM zone_alerts WHERE id = ? AND email = ?', [$id, $email]);
            flash('Aviso borrado.');
            redirect($self);
        }
        if ($action === 'borrar-gasolinera') {
            q('DELETE FROM fuel_alerts WHERE id = ? AND email = ?', [$id, $email]);
            flash('Aviso borrado.');
            redirect($self);
        }
        if ($action === 'borrar-todo') {
            q('DELETE FROM zone_alerts WHERE email = ?', [$email]);
            q('DELETE FROM fuel_alerts WHERE email = ?', [$email]);
            flash('Hemos borrado todos tus avisos de gasolina. No te enviaremos más correos.');
            redirect($self);
        }
        if ($action === 'precio-gasolinera') {
            $t = str_replace(',', '.', trim((string) input('precio', '')));
            if (is_numeric($t) && (float) $t >= 0.5 && (float) $t <= 3 && row('SELECT id FROM fuel_alerts WHERE id = ? AND email = ?', [$id, $email])) {
                update('fuel_alerts', ['target_price' => round((float) $t, 3), 'status' => 'active', 'sent_at' => null], $id);
                flash('Aviso cambiado: te escribiremos cuando baje de ' . fuel_money(round((float) $t, 3)) . '.');
                redirect($self);
            }
            $error = 'Escribe el precio en euros por litro, por ejemplo 1,45.';
        }
        if ($action === 'nuevo' || $action === 'cambiar') {
            [$error, $form, $data, $zone] = fuel_zone_read_form(false, $email);
            $old = $action === 'cambiar' ? row('SELECT * FROM zone_alerts WHERE id = ? AND email = ?', [$id, $email]) : null;
            if (!$error && $action === 'nuevo' && (int) val("SELECT COUNT(*) FROM zone_alerts WHERE email = ? AND status IN ('pending', 'active')", [$email]) >= 10) {
                $error = 'Ya tienes 10 avisos por zona. Borra alguno para crear otro.';
            }
            if (!$error && $action === 'cambiar' && !$old) {
                $error = 'Ese aviso ya no existe.';
            }
            if (!$error) {
                if ($old) {
                    update('zone_alerts', $data + ['status' => 'active', 'sent_at' => null], (int) $old['id']);
                    flash('Aviso cambiado: te escribiremos ' . fuel_zone_rule($data, $zone) . '.');
                } else {
                    insert('zone_alerts', $data + ['email' => $email, 'code' => bin2hex(random_bytes(16)), 'status' => 'active', 'created_at' => now(), 'activated_at' => now(), 'sent_count' => 0]);
                    flash('Aviso creado: te escribiremos ' . fuel_zone_rule($data, $zone) . '.');
                }
                redirect($self);
            }
            $editId = $action === 'cambiar' ? $id : -1;
        }
    }
    $zoneAlerts = rows('SELECT * FROM zone_alerts WHERE email = ? ORDER BY created_at', [$email]);
    foreach ($zoneAlerts as &$za) {
        $za['zoneInfo'] = fuel_zone((string) $za['zone']);
    }
    unset($za);
    $stationAlerts = rows('SELECT a.*, s.name, s.address, s.g95, s.diesel, s.g98, s.id AS sid, m.name AS muni_name FROM fuel_alerts a
        JOIN fuel_stations s ON s.id = a.station_id LEFT JOIN fuel_munis m ON m.id = s.muni_id WHERE a.email = ? ORDER BY a.created_at', [$email]);
    render('fuel-manage', [
        'meta' => $meta,
        'sub' => $sub,
        'self' => $self,
        'flash' => flash(),
        'error' => $error,
        'form' => $form,
        'editId' => $editId,
        'zoneAlerts' => $zoneAlerts,
        'stationAlerts' => $stationAlerts,
    ]);
}
