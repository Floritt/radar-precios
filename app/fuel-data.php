<?php
declare(strict_types=1);

/**
 * Cálculos de gasolina para las páginas de municipio, provincia, gasolinera, marca, 24 horas e histórico.
 * Los agregados de toda España (municipios, marcas) se guardan en storage/cache y se rehacen tras cada importación.
 */

/** Resultado de $fn guardado en disco hasta la siguiente importación de precios. */
function fuel_cache(string $key, callable $fn)
{
    static $mem = [];
    $ver = (string) setting('fuel_last_run');
    if (isset($mem[$key]) && $mem[$key][0] === $ver) {
        return $mem[$key][1];
    }
    $dir = ROOT . '/storage/cache';
    $file = $dir . '/fuel-' . preg_replace('/[^a-z0-9\-]/', '-', $key) . '.json';
    if (is_file($file) && ($raw = @file_get_contents($file)) !== false) {
        $j = json_decode($raw, true);
        if (is_array($j) && ($j['v'] ?? null) === $ver) {
            $mem[$key] = [$ver, $j['d']];
            return $j['d'];
        }
    }
    $data = $fn();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode(['v' => $ver, 'd' => $data], JSON_UNESCAPED_UNICODE)) !== false) {
        @rename($tmp, $file);
    }
    $mem[$key] = [$ver, $data];
    return $data;
}

/** Abierta las 24 horas todos los días. */
function fuel_is_24h(?string $schedule): bool
{
    return (bool) preg_match('/^L-D:\s*(24H|00:00-23:59|00:00-24:00)$/i', trim((string) $schedule));
}

/** Condición SQL de gasolinera abierta las 24 horas todos los días. */
function fuel_24h_sql(string $alias = 's'): string
{
    return "$alias.schedule IN ('L-D: 24H', 'L-D: 00:00-23:59', 'L-D: 00:00-24:00')";
}

/** «L-V: 06:00-22:00; S-D: 07:00-22:00» → «De lunes a viernes, de 6:00 a 22:00. Sábado y domingo, de 7:00 a 22:00.» */
function fuel_schedule_text(?string $schedule): string
{
    $schedule = trim((string) $schedule);
    if ($schedule === '') {
        return '';
    }
    if (fuel_is_24h($schedule)) {
        return 'Abierta las 24 horas, todos los días.';
    }
    $days = ['L' => 'lunes', 'M' => 'martes', 'X' => 'miércoles', 'J' => 'jueves', 'V' => 'viernes', 'S' => 'sábado', 'D' => 'domingo'];
    $out = [];
    foreach (preg_split('/\s*;\s*/', $schedule) as $part) {
        if (!preg_match('/^([LMXJVSD])(?:-([LMXJVSD]))?:\s*(.+)$/u', $part, $m)) {
            return $schedule;
        }
        $from = $m[1];
        $to = $m[2] ?? '';
        if ($from === 'L' && $to === 'D') {
            $when = 'Todos los días';
        } elseif ($from === 'S' && $to === 'D') {
            $when = 'Sábado y domingo';
        } elseif ($to !== '') {
            $when = 'De ' . $days[$from] . ' a ' . $days[$to];
        } else {
            $when = mb_strtoupper(mb_substr($days[$from], 0, 1)) . mb_substr($days[$from], 1);
        }
        $hours = trim($m[3]);
        if (preg_match('/^(24H|00:00-23:59)$/i', $hours)) {
            $hours = 'las 24 horas';
        } else {
            $hours = preg_replace_callback('/(\d{2}):(\d{2})-(\d{2}):(\d{2})/', fn ($t) => 'de ' . (int) $t[1] . ':' . $t[2] . ' a ' . (int) $t[3] . ':' . $t[4], $hours) ?? $hours;
        }
        $out[] = $when . ', ' . $hours . '.';
    }
    return implode(' ', $out);
}

/* ---------- Marcas ---------- */

/** Nombre con el que se muestra cada marca: el rótulo del Ministerio en mayúsculas => cómo se escribe. */
const FUEL_BRAND_NAMES = [
    'BP' => 'BP', 'Q8' => 'Q8', 'HAM' => 'HAM', 'AVIA' => 'AVIA', 'ENI' => 'Eni', 'BONAREA' => 'bonÀrea', 'DISA' => 'DISA',
    'PCAN' => 'PCAN', 'AGLA' => 'AGLA', 'TGAS' => 'TGAS', 'GASEXPRESS' => 'GasExpress', 'AUTONETOIL' => 'AutoNetOil',
];

/** Rótulos que no son una marca. */
const FUEL_NOT_BRANDS = ['GASOLINERA', 'SIN ROTULO', 'SIN RÓTULO', 'S/R', 'ESTACION DE SERVICIO', 'ESTACIÓN DE SERVICIO', 'E.S.', 'ES', 'N/A', 'NINGUNO', 'INDEPENDIENTE', 'COOPERATIVA'];

/** Rótulos del Ministerio con al menos 25 gasolineras: los que se tratan como marca. [rótulo en mayúsculas => true]. */
function fuel_brand_keys(): array
{
    return fuel_cache('marcas-claves', function () {
        $out = [];
        foreach (rows('SELECT UPPER(TRIM(name)) AS b FROM fuel_stations WHERE active = 1 GROUP BY UPPER(TRIM(name)) HAVING COUNT(*) >= 25') as $r) {
            if (!in_array((string) $r['b'], FUEL_NOT_BRANDS, true) && mb_strlen((string) $r['b']) >= 2) {
                $out[(string) $r['b']] = true;
            }
        }
        return $out;
    });
}

/** La marca de un rótulo: el rótulo exacto («REPSOL») o su primera palabra («BP SABADELL» → «BP»), si es una marca. */
function fuel_brand_key_of(string $stationName): ?string
{
    $keys = fuel_brand_keys();
    $up = mb_strtoupper(trim($stationName));
    if (isset($keys[$up])) {
        return $up;
    }
    $first = preg_split('/[\s\-]+/u', $up)[0] ?? '';
    return $first !== '' && isset($keys[$first]) ? $first : null;
}

/** Condición SQL de las gasolineras de una marca (rótulo exacto o que empieza por la marca). */
function fuel_brand_where(string $key, string $alias = 's'): array
{
    return ["(UPPER(TRIM($alias.name)) = ? OR UPPER(TRIM($alias.name)) LIKE ? OR UPPER(TRIM($alias.name)) LIKE ?)", [$key, $key . ' %', $key . '-%']];
}

function fuel_brand_display(string $key): string
{
    return FUEL_BRAND_NAMES[$key] ?? (mb_strlen($key) <= 3 ? $key : mb_convert_case(mb_strtolower($key), MB_CASE_TITLE));
}

/**
 * Las marcas con su número de gasolineras y sus medias de la península y Baleares, de la más grande a la más pequeña:
 * [slug => nombre, rótulo, gasolineras, en Canarias, Ceuta y Melilla, provincias, abiertas 24 horas, medias].
 */
function fuel_brands(): array
{
    return fuel_cache('marcas', function () {
        $acc = [];
        $all = ['g95' => [0, 0], 'diesel' => [0, 0]];
        foreach (rows('SELECT name, province_id, g95, diesel, schedule FROM fuel_stations WHERE active = 1') as $s) {
            $low = in_array((int) $s['province_id'], FUEL_LOW_TAX, true);
            foreach (['g95', 'diesel'] as $f) {
                if (!$low && $s[$f] !== null) {
                    $all[$f][0] += (float) $s[$f];
                    $all[$f][1]++;
                }
            }
            $key = fuel_brand_key_of((string) $s['name']);
            if ($key === null) {
                continue;
            }
            $a = &$acc[$key];
            $a['n'] = ($a['n'] ?? 0) + 1;
            $a['low'] = ($a['low'] ?? 0) + ($low ? 1 : 0);
            $a['provs'][(int) $s['province_id']] = true;
            $a['h24'] = ($a['h24'] ?? 0) + (fuel_is_24h((string) $s['schedule']) ? 1 : 0);
            foreach (['g95', 'diesel'] as $f) {
                if (!$low && $s[$f] !== null) {
                    $a[$f][0] = ($a[$f][0] ?? 0) + (float) $s[$f];
                    $a[$f][1] = ($a[$f][1] ?? 0) + 1;
                }
            }
            unset($a);
        }
        uasort($acc, fn ($a, $b) => $b['n'] <=> $a['n']);
        $out = [];
        foreach ($acc as $key => $a) {
            $name = fuel_brand_display($key);
            $slug = slugify($name);
            if ($slug === '' || isset($out[$slug])) {
                continue;
            }
            $out[$slug] = [
                'slug' => $slug, 'name' => $name, 'key' => $key, 'n' => $a['n'], 'low' => $a['low'], 'provs' => count($a['provs']), 'h24' => $a['h24'],
                'g95' => !empty($a['g95'][1]) ? round($a['g95'][0] / $a['g95'][1], 3) : null, 'g95_n' => $a['g95'][1] ?? 0,
                'diesel' => !empty($a['diesel'][1]) ? round($a['diesel'][0] / $a['diesel'][1], 3) : null, 'diesel_n' => $a['diesel'][1] ?? 0,
                'g95_all' => $all['g95'][1] ? round($all['g95'][0] / $all['g95'][1], 3) : null, 'diesel_all' => $all['diesel'][1] ? round($all['diesel'][0] / $all['diesel'][1], 3) : null,
            ];
        }
        return $out;
    });
}

/** Si la marca tiene página: vende gasolina 95 o diésel en algún sitio. */
function fuel_brand_has_page(array $b): bool
{
    return $b['g95_n'] + $b['diesel_n'] > 0 || $b['low'] >= 10;
}

function fuel_brand_url(string $slug): string
{
    return url('gasolina/marca/' . $slug);
}

/** La marca de una gasolinera si es una de las que tienen página, o null. */
function fuel_brand_of(string $stationName): ?array
{
    $key = fuel_brand_key_of($stationName);
    if ($key === null) {
        return null;
    }
    foreach (fuel_brands() as $b) {
        if ($b['key'] === $key) {
            return fuel_brand_has_page($b) ? $b : null;
        }
    }
    return null;
}

/**
 * Marcas de una zona con su media y su número de gasolineras, de la más barata a la más cara. Las gasolineras sin
 * marca conocida se juntan en una fila «Otras e independientes» (marca null) si hay al menos $min.
 */
function fuel_area_brands(string $where, array $params, string $fuel, int $min = 1): array
{
    $col = fuel_key($fuel);
    $acc = [];
    foreach (rows("SELECT s.name, s.$col AS v FROM fuel_stations s WHERE s.active = 1 AND s.$col IS NOT NULL AND $where", $params) as $s) {
        $key = fuel_brand_key_of((string) $s['name']) ?? '';
        $acc[$key][] = (float) $s['v'];
    }
    $bySlug = [];
    foreach (fuel_brands() as $b) {
        if (fuel_brand_has_page($b)) {
            $bySlug[$b['key']] = $b;
        }
    }
    $out = [];
    foreach ($acc as $key => $vals) {
        if (count($vals) < $min) {
            continue;
        }
        $out[] = ['brand' => $key !== '' ? ($bySlug[$key] ?? null) : null, 'name' => $key !== '' ? fuel_brand_display($key) : 'Otras e independientes', 'other' => $key === '',
            'n' => count($vals), 'avg' => round(array_sum($vals) / count($vals), 3), 'min' => min($vals)];
    }
    usort($out, fn ($a, $b) => $a['avg'] <=> $b['avg']);
    return $out;
}

/* ---------- Municipios ---------- */

/** Todos los municipios con gasolineras: medias de hoy, más barata y más cara, centro aproximado y cuántas abren 24 horas. */
function fuel_muni_index(): array
{
    return fuel_cache('municipios', function () {
        $out = [];
        foreach (rows("SELECT m.id, m.province_id, m.name, m.slug, COUNT(*) AS n, AVG(s.lat) AS lat, AVG(s.lng) AS lng,
                AVG(s.g95) AS g95, MIN(s.g95) AS g95_min, MAX(s.g95) AS g95_max, COUNT(s.g95) AS g95_n,
                AVG(s.diesel) AS diesel, MIN(s.diesel) AS diesel_min, MAX(s.diesel) AS diesel_max, COUNT(s.diesel) AS diesel_n,
                AVG(s.g98) AS g98, MIN(s.g98) AS g98_min, MAX(s.g98) AS g98_max, COUNT(s.g98) AS g98_n,
                SUM(CASE WHEN " . fuel_24h_sql() . " THEN 1 ELSE 0 END) AS h24
            FROM fuel_stations s JOIN fuel_munis m ON m.id = s.muni_id WHERE s.active = 1
            GROUP BY m.id, m.province_id, m.name, m.slug") as $r) {
            $row = ['id' => (int) $r['id'], 'province_id' => (int) $r['province_id'], 'name' => (string) $r['name'], 'slug' => (string) $r['slug'], 'n' => (int) $r['n'], 'h24' => (int) $r['h24'],
                'lat' => $r['lat'] !== null ? round((float) $r['lat'], 4) : null, 'lng' => $r['lng'] !== null ? round((float) $r['lng'], 4) : null];
            foreach (FUELS_MAIN as $f) {
                $row[$f] = $r[$f] !== null ? round((float) $r[$f], 3) : null;
                $row[$f . '_min'] = $r[$f . '_min'] !== null ? round((float) $r[$f . '_min'], 3) : null;
                $row[$f . '_max'] = $r[$f . '_max'] !== null ? round((float) $r[$f . '_max'], 3) : null;
                $row[$f . '_n'] = (int) $r[$f . '_n'];
            }
            $out[(int) $r['id']] = $row;
        }
        return $out;
    });
}

/** Municipios con gasolineras a menos de $radius km (de centro a centro), del más cercano al más lejano. */
function fuel_nearby_munis(int $muniId, float $radius = 25, int $limit = 8): array
{
    $idx = fuel_muni_index();
    $me = $idx[$muniId] ?? null;
    if (!$me || $me['lat'] === null) {
        return [];
    }
    $dLat = $radius / 111;
    $out = [];
    foreach ($idx as $id => $m) {
        if ((int) $id === $muniId || $m['lat'] === null || abs($m['lat'] - $me['lat']) > $dLat) {
            continue;
        }
        $km = fuel_km($me['lat'], $me['lng'], $m['lat'], $m['lng']);
        if ($km <= $radius) {
            $out[] = $m + ['km' => $km];
        }
    }
    usort($out, fn ($a, $b) => $a['km'] <=> $b['km']);
    return array_slice($out, 0, $limit);
}

/** Municipios de una provincia ordenados por la media de un carburante (solo los que tienen al menos $min gasolineras con él). */
function fuel_province_munis_ranked(int $pid, string $fuel, int $min = 2): array
{
    $list = array_values(array_filter(fuel_muni_index(), fn ($m) => $m['province_id'] === $pid && $m[$fuel] !== null && $m[$fuel . '_n'] >= $min));
    usort($list, fn ($a, $b) => $a[$fuel] <=> $b[$fuel]);
    return $list;
}

/* ---------- Historial ---------- */

/**
 * Media diaria de las gasolineras de una zona, con el historial de cada una (fuel_daily).
 * Devuelve [día => [g95, diesel, g98]] del último año.
 */
function fuel_zone_daily(string $where, array $params, int $days = 366): array
{
    $from = date('Y-m-d', time() - $days * 86400);
    $out = [];
    foreach (rows("SELECT d.day, AVG(d.g95) AS g95, AVG(d.diesel) AS diesel, AVG(d.g98) AS g98 FROM fuel_daily d JOIN fuel_stations s ON s.id = d.station_id
        WHERE $where AND d.day >= ? GROUP BY d.day ORDER BY d.day", array_merge($params, [$from])) as $r) {
        $out[substr((string) $r['day'], 0, 10)] = [
            'g95' => $r['g95'] !== null ? round((float) $r['g95'], 3) : null,
            'diesel' => $r['diesel'] !== null ? round((float) $r['diesel'], 3) : null,
            'g98' => $r['g98'] !== null ? round((float) $r['g98'], 3) : null,
        ];
    }
    return $out;
}

/** Medias diarias de una provincia (o España, 0) a partir de fuel_stats: [día => [g95, diesel, g98]]. */
function fuel_stats_daily(int $province, string $from = '', string $to = ''): array
{
    $from = $from ?: date('Y-m-d', time() - 400 * 86400);
    $to = $to ?: '9999-12-31';
    $out = [];
    foreach (rows('SELECT day, fuel, avg FROM fuel_stats WHERE province_id = ? AND day >= ? AND day <= ? ORDER BY day', [$province, $from, $to]) as $r) {
        if (in_array($r['fuel'], FUELS_MAIN, true)) {
            $out[substr((string) $r['day'], 0, 10)][$r['fuel']] = round((float) $r['avg'], 3);
        }
    }
    foreach ($out as &$d) {
        $d += ['g95' => null, 'diesel' => null, 'g98' => null];
    }
    unset($d);
    return $out;
}

/** [día => valores] en el formato del gráfico (etiquetas y una serie por carburante). */
function fuel_daily_chart(array $daily): array
{
    $out = ['labels' => array_keys($daily), 'series' => []];
    foreach (FUELS_MAIN as $f) {
        $vals = array_map(fn ($d) => $d[$f] ?? null, array_values($daily));
        if (array_filter($vals, fn ($v) => $v !== null)) {
            $out['series'][] = ['key' => $f, 'name' => fuel_name($f), 'values' => $vals];
        }
    }
    return $out;
}

/** Media de cada mes: [AAAA-MM => [g95, diesel, g98, días]]. */
function fuel_monthly(array $daily): array
{
    $acc = [];
    foreach ($daily as $day => $vals) {
        $m = substr($day, 0, 7);
        foreach (FUELS_MAIN as $f) {
            if (($vals[$f] ?? null) !== null) {
                $acc[$m][$f][] = $vals[$f];
            }
        }
        $acc[$m]['days'] = ($acc[$m]['days'] ?? 0) + 1;
    }
    $out = [];
    foreach ($acc as $m => $a) {
        $row = ['days' => $a['days']];
        foreach (FUELS_MAIN as $f) {
            $row[$f] = !empty($a[$f]) ? round(array_sum($a[$f]) / count($a[$f]), 3) : null;
        }
        $out[$m] = $row;
    }
    ksort($out);
    return $out;
}

/** Día más barato y más caro de cada carburante en una serie diaria: [carburante => ['lo' => [día, precio], 'hi' => [día, precio]]]. */
function fuel_extremes(array $daily): array
{
    $out = [];
    foreach (FUELS_MAIN as $f) {
        $lo = $hi = null;
        foreach ($daily as $day => $v) {
            if (($v[$f] ?? null) === null) {
                continue;
            }
            if ($lo === null || $v[$f] < $lo[1]) {
                $lo = [$day, $v[$f]];
            }
            if ($hi === null || $v[$f] > $hi[1]) {
                $hi = [$day, $v[$f]];
            }
        }
        if ($lo) {
            $out[$f] = ['lo' => $lo, 'hi' => $hi];
        }
    }
    return $out;
}

/**
 * Qué día de la semana sale más barato en una serie diaria: diferencia media de cada día con la media de su semana
 * (de lunes a domingo, solo semanas completas). Devuelve [carburante => [1..7 => diferencia], 'weeks' => n] o null.
 */
function fuel_weekday_pattern(array $daily, int $minWeeks = 8): ?array
{
    $out = ['weeks' => 0];
    foreach (['g95', 'diesel'] as $f) {
        $byWeek = [];
        foreach ($daily as $day => $v) {
            if (($v[$f] ?? null) === null) {
                continue;
            }
            $t = strtotime($day);
            $byWeek[date('o-W', $t)][(int) date('N', $t)] = $v[$f];
        }
        $sum = array_fill(1, 7, 0.0);
        $n = 0;
        foreach ($byWeek as $days) {
            if (count($days) < 7) {
                continue;
            }
            $mean = array_sum($days) / 7;
            foreach ($days as $d => $val) {
                $sum[$d] += $val - $mean;
            }
            $n++;
        }
        if ($n < $minWeeks) {
            return null;
        }
        $out[$f] = array_map(fn ($v) => $v / $n, $sum);
        $out['weeks'] = max($out['weeks'], $n);
    }
    return $out;
}

/** Nombre del día de la semana (1 = lunes). */
function fuel_weekday_name(int $n): string
{
    return [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'][$n] ?? '';
}

/** «noviembre de 2026» a partir de «2026-11». */
function fuel_month_text(string $ym, bool $capital = false): string
{
    $t = MONTHS_ES[(int) substr($ym, 5, 2) - 1] . ' de ' . substr($ym, 0, 4);
    return $capital ? mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1) : $t;
}

/* ---------- Provincias ---------- */

/** Medias de hoy de las provincias de la península y Baleares para un carburante, de la más barata a la más cara: [id => media]. */
function fuel_province_ranking(string $fuel): array
{
    $day = fuel_last_day();
    $out = [];
    foreach (rows('SELECT province_id, avg FROM fuel_stats WHERE day = ? AND fuel = ? AND province_id > 0 ORDER BY avg', [$day, fuel_key($fuel)]) as $r) {
        if (!in_array((int) $r['province_id'], FUEL_LOW_TAX, true)) {
            $out[(int) $r['province_id']] = round((float) $r['avg'], 3);
        }
    }
    return $out;
}

/** Puesto de una provincia entre las de la península y Baleares (1 = la más barata) y cuántas hay, o null. */
function fuel_province_position(int $pid, string $fuel): ?array
{
    $rank = array_keys(fuel_province_ranking($fuel));
    $pos = array_search($pid, $rank, true);
    return $pos === false ? null : ['pos' => $pos + 1, 'of' => count($rank)];
}

/* ---------- Gasolineras ---------- */

/** Gasolineras activas a menos de $radius km de un punto, de la más cercana a la más lejana. */
function fuel_stations_near(float $lat, float $lng, float $radius, int $limit, int $exceptId = 0): array
{
    $dLat = $radius / 111;
    $dLng = $radius / (111 * max(0.2, cos(deg2rad($lat))));
    $out = [];
    foreach (rows('SELECT s.*, m.name AS muni_name, m.slug AS muni_slug FROM fuel_stations s LEFT JOIN fuel_munis m ON m.id = s.muni_id
        WHERE s.active = 1 AND s.id <> ? AND s.lat BETWEEN ? AND ? AND s.lng BETWEEN ? AND ?', [$exceptId, $lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng]) as $s) {
        $km = fuel_km($lat, $lng, (float) $s['lat'], (float) $s['lng']);
        if ($km <= $radius) {
            $out[] = $s + ['km' => $km];
        }
    }
    usort($out, fn ($a, $b) => $a['km'] <=> $b['km']);
    return array_slice($out, 0, $limit);
}

/** Calle de la gasolinera, sin el número ni lo que va tras la primera coma, para distinguir las de la misma marca. */
function fuel_station_street(array $s): string
{
    $a = trim(explode(',', (string) $s['address'])[0]);
    $a = (string) preg_replace('/^(\p{L}+)\s+\1\b/iu', '$1', $a);
    $a = trim((string) preg_replace('/\s+(km\.?\s*[\d,.]+|s\/n|nº?\s*\d+.*)$/iu', '', $a));
    return mb_strlen($a) > 42 ? rtrim(mb_substr($a, 0, 40)) . '…' : $a;
}

/** «Repsol, Calle Prats Llusanes (Sabadell)». */
function fuel_station_label(array $s, bool $withMuni = true): string
{
    $street = fuel_station_street($s);
    return $s['name'] . ($street !== '' ? ', ' . $street : '') . ($withMuni && !empty($s['muni_name']) ? ' (' . $s['muni_name'] . ')' : '');
}

/**
 * Datos de gasolina dentro de un texto, calculados al mostrarlo, para que los artículos no se queden viejos:
 * [dato:fecha] «22 de diciembre» (último día con precios), [dato:media:g95] «1,433 €/l», [dato:provincia:28:diesel],
 * [dato:deposito:50:g95] «71,65 €», [dato:viaje:621:6:g95] «53,30 €». Con «:redondo» al final, en euros sin decimales.
 */
function fuel_inline(string $text): string
{
    if (!str_contains($text, '[dato:')) {
        return $text;
    }
    static $avg = [];
    $day = fuel_enabled() ? fuel_last_day() : '';
    $price = function (int $pid, string $f) use (&$avg, $day): ?float {
        $f = fuel_key($f);
        return $avg["$pid-$f"] ??= ($day !== '' ? fuel_avg_on($pid, $f, $day) : null);
    };
    $eur = fn (float $v, bool $round) => $round ? number_format(round($v), 0, ',', '.') . ' euros' : number_format($v, 2, ',', '.') . ' €';
    return preg_replace_callback('/\[dato:([a-z]+)((?::[a-z0-9.]+){0,4})\]/', function ($m) use ($price, $eur, $day) {
        $args = $m[2] === '' ? [] : explode(':', substr($m[2], 1));
        $round = end($args) === 'redondo';
        if ($round) {
            array_pop($args);
        }
        switch ($m[1]) {
            case 'fecha':
                return $day !== '' ? fuel_day_text($day) : 'hoy';
            case 'media':
                $p = $price(0, $args[0] ?? 'g95');
                return $p !== null ? fuel_money($p) : '';
            case 'provincia':
                $p = $price((int) ($args[0] ?? 0), $args[1] ?? 'g95');
                return $p !== null ? fuel_money($p) : '';
            case 'deposito':
                $p = $price(0, $args[1] ?? 'g95');
                return $p !== null ? $eur((float) ($args[0] ?? 50) * $p, $round) : '';
            case 'viaje':
                $p = $price(0, $args[2] ?? 'g95');
                return $p !== null ? $eur((float) ($args[0] ?? 100) * (float) ($args[1] ?? 6) / 100 * $p, $round) : '';
            case 'impuestos':
            case 'impuestospc':
                // Impuestos de un litro con la media de hoy de la península y Baleares: «52 céntimos» o «36 %».
                static $tax = null;
                $tax ??= fuel_widget_data('impuestos') ?? ['rows' => []];
                foreach ($tax['rows'] as $r) {
                    if ($r['fuel'] === fuel_key($args[0] ?? 'g95')) {
                        return $m[1] === 'impuestos' ? (int) round($r['taxes'] * 100) . ' céntimos' : (int) round($r['taxes'] / $r['price'] * 100) . ' %';
                    }
                }
                return '';
        }
        return '';
    }, $text) ?? $text;
}

/** «a 300 m» o «a 2,4 km». */
function fuel_km_text(float $km): string
{
    return $km < 1 ? 'a ' . max(100, (int) round($km * 10) * 100) . ' m' : 'a ' . number_format($km, 1, ',', '.') . ' km';
}

/** Lo que se ahorra en un depósito de $litres litros con una diferencia de precio por litro: «2,50 €». */
function fuel_tank_saving(float $diff, int $litres = 50): string
{
    return number_format(abs($diff) * $litres, 2, ',', '.') . ' €';
}

/** «ordinal femenino»: 1.ª, 2.ª… */
function fuel_ord(int $n): string
{
    return $n . '.ª';
}
