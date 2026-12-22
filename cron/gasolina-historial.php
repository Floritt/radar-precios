<?php
/**
 * Rellena el historial de precios con los datos históricos del Ministerio (EstacionesTerrestresHist/dd-mm-aaaa):
 * el precio de cada gasolinera cada día y las medias por provincia y de España. No toca el listado de hoy.
 * php cron/gasolina-historial.php [--desde=2026-01-01] [--hasta=AAAA-MM-DD] [--dias=5] [--carpeta=ruta] [--reiniciar]
 * Cada pasada procesa --dias días a partir del siguiente pendiente (se guarda en fuel_hist_next), así que se puede
 * programar cada pocos minutos hasta que diga «Historial completo». Los días que ya tienen medias se saltan.
 * --carpeta lee AAAA-MM-DD.json de una carpeta en lugar de descargarlos (pruebas).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(dirname(__DIR__));
require 'app/bootstrap.php';
ensure_schema();
ini_set('memory_limit', '768M');
set_time_limit(900);

$from = date('Y') . '-01-01';
$to = date('Y-m-d', strtotime('yesterday'));
$perRun = 5;
$dir = null;
foreach ($argv as $arg) {
    if (preg_match('/^--desde=(\d{4}-\d{2}-\d{2})$/', $arg, $m)) {
        $from = $m[1];
    }
    if (preg_match('/^--hasta=(\d{4}-\d{2}-\d{2})$/', $arg, $m)) {
        $to = $m[1];
    }
    if (preg_match('/^--dias=(\d{1,2})$/', $arg, $m)) {
        $perRun = max(1, (int) $m[1]);
    }
    if (str_starts_with($arg, '--carpeta=')) {
        $dir = rtrim(substr($arg, 10), '/');
    }
}

$lock = fopen(ROOT . '/storage/gasolina-historial.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Ya hay una pasada en marcha\n";
    exit;
}

$next = (string) setting('fuel_hist_next', '');
// --reiniciar empieza en --desde aunque una pasada anterior ya hubiera llegado más lejos.
if ($next === '' || $next < $from || in_array('--reiniciar', $argv, true)) {
    $next = $from;
}
$done = 0;
while ($done < $perRun && $next <= $to) {
    $day = $next;
    if (val('SELECT 1 FROM fuel_stats WHERE day = ? AND province_id = 0 LIMIT 1', [$day])) {
        echo "$day ya estaba\n";
    } else {
        [$ok, $msg] = fuel_hist_import_day($day, $dir);
        if (!$ok) {
            // Se reintenta en la siguiente pasada; a los 3 fallos seguidos el día se salta.
            $fails = (int) setting('fuel_hist_fail', '0') + 1;
            echo "$day: error ($msg), intento $fails\n";
            if ($fails < 3) {
                save_setting('fuel_hist_fail', (string) $fails);
                break;
            }
            echo "$day: se salta\n";
        } else {
            echo "$day: $msg\n";
        }
    }
    save_setting('fuel_hist_fail', '0');
    $next = date('Y-m-d', strtotime($day . ' +1 day'));
    save_setting('fuel_hist_next', $next);
    $done++;
}
if ($next > $to) {
    echo "Historial completo hasta $to\n";
}
