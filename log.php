<?php
// Registro diagnostico per la TV della sala d'attesa: la pagina scrive qui che cosa sta facendo, cosi' si capisce cosa succede quando la Fire Stick esce dal browser.
// Scrittura: log.php?k=autocar&m=testo   Lettura: log.php?k=autocar&leggi=1
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (($_GET['k'] ?? '') !== 'autocar') { http_response_code(404); exit; }
$f = sys_get_temp_dir() . '/autocar_tv_log.txt';
if (isset($_GET['leggi'])) { echo is_file($f) ? file_get_contents($f) : "(vuoto)\n"; exit; }
$m = substr(preg_replace('/[^\p{L}\p{N} _:.,\/=+-]/u', '', (string)($_GET['m'] ?? '')), 0, 140);
if ($m === '') { exit; }
if (is_file($f) && filesize($f) > 80000) { @rename($f, $f . '.old'); }
date_default_timezone_set('Europe/Rome');
@file_put_contents($f, date('d/m H:i:s') . ' ' . $m . "\n", FILE_APPEND | LOCK_EX);
echo 'ok';
