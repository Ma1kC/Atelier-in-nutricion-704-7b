<?php
$f = __DIR__ . '/../.env';
if (is_file($f)) foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l)
    if ($l[0] !== '#' && strpos($l, '=')) { [$k, $v] = explode('=', $l, 2); $_ENV[trim($k)] = trim($v); }
function env($k, $d = null) { return ($_ENV[$k] ?? getenv($k)) ?: $d; }
// Ruta base autodetectada (ej. /nutricion si el proyecto está en htdocs/nutricion)
$dr = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$pr = realpath(__DIR__ . '/..');
define('BASE', ($dr && $pr && strpos($pr, $dr) === 0) ? rtrim(str_replace('\\', '/', substr($pr, strlen($dr))), '/') : '');
