<?php
// Meteo per la TV della sala d'attesa (tv.html): temperatura e cielo a Saint-Marcel.
// Fonte: MET Norway (api.met.no), dati CC BY 4.0. Cache di 20 minuti per non interrogare il servizio a ogni giro.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$cache = sys_get_temp_dir() . '/autocar_tv_meteo.json';
if (is_file($cache) && time() - filemtime($cache) < 1200) { readfile($cache); exit; }

$url = 'https://api.met.no/weatherapi/locationforecast/2.0/compact?lat=45.73&lon=7.45&altitude=540';
$ua  = 'AutocarServiceTV/1.0 https://autocar-service.it';
$raw = false;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => $ua]);
    $raw = curl_exec($ch);
    if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $raw = false;
    curl_close($ch);
} else {
    $raw = @file_get_contents($url, false, stream_context_create(['http' => ['header' => "User-Agent: $ua\r\n", 'timeout' => 8]]));
}

$out = null;
if ($raw) {
    $j = json_decode($raw, true);
    $p = $j['properties']['timeseries'][0]['data'] ?? null;
    if ($p && isset($p['instant']['details']['air_temperature'])) {
        $out = json_encode([
            't' => round($p['instant']['details']['air_temperature']),
            's' => $p['next_1_hours']['summary']['symbol_code'] ?? ($p['next_6_hours']['summary']['symbol_code'] ?? ''),
        ]);
        @file_put_contents($cache, $out);
    }
}
if ($out === null) $out = is_file($cache) ? file_get_contents($cache) : json_encode(['t' => null]);
echo $out;
