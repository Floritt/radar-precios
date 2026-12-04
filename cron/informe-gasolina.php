<?php
/**
 * Resumen en texto de los datos de gasolina (los mismos de los bloques [gasolina:...] de los artículos).
 * php cron/informe-gasolina.php [hoy dias meses anio provincias marcas ciudades deposito]
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(dirname(__DIR__));
require 'app/bootstrap.php';

$types = array_values(array_intersect(array_slice($argv, 1), FUEL_WIDGETS)) ?: FUEL_WIDGETS;
$p = fn ($v) => $v === null ? '-' : number_format((float) $v, 3, ',', '');
foreach ($types as $t) {
    $d = fuel_widget_data($t);
    echo "== $t", $d ? ' (' . $d['day'] . ')' : ' sin datos', "\n";
    if (!$d) {
        continue;
    }
    if ($t === 'hoy') {
        foreach ($d['rows'] as $r) echo $r['fuel'], ' ', $p($r['avg']), ' 7d ', $p($r['diff7']), ' min ', $p($r['min']), "\n";
    } elseif ($t === 'dias') {
        echo 'semanas ', $d['weeks'], "\n";
        foreach (['g95', 'diesel'] as $f) echo $f, ' ', implode(' ', array_map(fn ($v) => number_format($v * 100, 2, ',', ''), $d[$f])), "\n";
    } elseif ($t === 'meses') {
        foreach ($d['rows'] as $r) echo $r['month'], ' ', $p($r['g95']), ' ', $p($r['diesel']), ' ', $p($r['g98']), "\n";
    } elseif ($t === 'anio') {
        foreach ($d['rows'] as $r) echo $r['fuel'], ' ini ', $p($r['first']['avg']), ' min ', $p($r['lo']['avg']), ' ', substr((string) $r['lo']['day'], 0, 10), ' max ', $p($r['hi']['avg']), ' ', substr((string) $r['hi']['day'], 0, 10), ' hoy ', $p($r['now']), "\n";
    } elseif ($t === 'provincias') {
        foreach ($d['rows'] as $r) echo $r['name'], ' ', $p($r['g95']), ' ', $p($r['diesel']), "\n";
    } elseif ($t === 'marcas') {
        echo 'media ', $p($d['all']['g95']), ' ', $p($d['all']['diesel']), "\n";
        foreach ($d['rows'] as $r) echo $r['brand'], ' ', $r['n'], ' ', $p($r['g95']), ' ', $p($r['diesel']), "\n";
    } elseif ($t === 'ciudades') {
        foreach ($d['rows'] as $r) echo $r['name'], ' ', $r['n'], ' ', $p($r['lo']), ' ', $p($r['avg']), ' ', $p($r['hi']), "\n";
    } elseif ($t === 'deposito') {
        foreach ($d['rows'] as $r) echo $r['fuel'], ' media ', $p($r['avg']), ' baratas ', $p($r['cheap']), ' caras ', $p($r['dear']), "\n";
    }
}
