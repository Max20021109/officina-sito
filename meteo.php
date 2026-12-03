<?php
// Meteo per la TV della sala d'attesa (tv.html): temperatura e cielo a Saint-Marcel.
// Fonte principale: Open-Meteo (modelli ad alta risoluzione sulle Alpi). Se non risponde, ripiega su MET Norway (api.met.no, CC BY 4.0).
// Cache di 20 minuti per non interrogare il servizio a ogni giro.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$cache = sys_get_temp_dir() . '/autocar_tv_meteo2.json';
if (is_file($cache) && time() - filemtime($cache) < 1200) { readfile($cache); exit; }

$ua = 'AutocarServiceTV/1.0 https://autocar-service.it';
function scarica($url, $ua) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => $ua]);
        $raw = curl_exec($ch);
        $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        return $ok ? $raw : false;
    }
    return @file_get_contents($url, false, stream_context_create(['http' => ['header' => "User-Agent: $ua\r\n", 'timeout' => 8]]));
}

// codici WMO -> simboli usati dalla pagina
function simbolo($c, $giorno) {
    $suf = $giorno ? '_day' : '_night';
    if ($c === 0) $s = 'clearsky';
    elseif ($c === 1) $s = 'fair';
    elseif ($c === 2) $s = 'partlycloudy';
    elseif ($c === 3) $s = 'cloudy';
    elseif ($c === 45 || $c === 48) $s = 'fog';
    elseif (in_array($c, [51, 53, 61, 80])) $s = 'lightrain';
    elseif (in_array($c, [55, 63, 81])) $s = 'rain';
    elseif (in_array($c, [65, 82])) $s = 'heavyrain';
    elseif (in_array($c, [56, 57, 66, 67])) $s = 'sleet';
    elseif (in_array($c, [71, 85])) $s = 'lightsnow';
    elseif (in_array($c, [73, 77, 86])) $s = 'snow';
    elseif ($c === 75) $s = 'heavysnow';
    elseif ($c >= 95) $s = 'rainandthunder';
    else $s = 'cloudy';
    return in_array($s, ['clearsky', 'fair', 'partlycloudy']) ? $s . $suf : $s;
}

$out = null;

// 1) Open-Meteo
$raw = scarica('https://api.open-meteo.com/v1/forecast?latitude=45.73&longitude=7.45&current=temperature_2m,weather_code,is_day&timezone=Europe%2FRome', $ua);
if ($raw) {
    $j = json_decode($raw, true);
    $c = $j['current'] ?? null;
    if ($c && isset($c['temperature_2m'])) {
        $out = json_encode(['t' => round($c['temperature_2m']), 's' => simbolo((int)($c['weather_code'] ?? 3), !empty($c['is_day'])), 'f' => 'Open-Meteo']);
    }
}

// 2) ripiego: MET Norway
if ($out === null) {
    $raw = scarica('https://api.met.no/weatherapi/locationforecast/2.0/compact?lat=45.73&lon=7.45&altitude=540', $ua);
    if ($raw) {
        $j = json_decode($raw, true);
        $p = $j['properties']['timeseries'][0]['data'] ?? null;
        if ($p && isset($p['instant']['details']['air_temperature'])) {
            $out = json_encode([
                't' => round($p['instant']['details']['air_temperature']),
                's' => $p['next_1_hours']['summary']['symbol_code'] ?? ($p['next_6_hours']['summary']['symbol_code'] ?? ''),
                'f' => 'MET Norway',
            ]);
        }
    }
}

if ($out !== null) { @file_put_contents($cache, $out); }
else { $out = is_file($cache) ? file_get_contents($cache) : json_encode(['t' => null]); }
echo $out;
