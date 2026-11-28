<?php
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function imc($peso, $altura_cm) { return round($peso / pow($altura_cm / 100, 2), 1); }
const DIAS = ['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
const COMIDAS = ['desayuno','almuerzo','merienda','cena'];
const HORARIOS = ['desayuno' => '8:00', 'almuerzo' => '13:00', 'merienda' => '17:00', 'cena' => '21:00'];
function validar_plan($p) {
    if (!is_array($p) || !isset($p['dias']) || !is_array($p['dias'])) return false;
    foreach (DIAS as $d) foreach (COMIDAS as $c)
        if (!isset($p['dias'][$d][$c]) || !is_string($p['dias'][$d][$c])) return false;
    foreach (DIAS as $d) if (isset($p['dias'][$d]['kcal']) && !is_numeric($p['dias'][$d]['kcal'])) return false;
    return true;
}
// Devuelve el primer alimento excluido que aparece en el plan, o null
function plan_contiene_excluidos($plan, $excluidos) {
    foreach ($plan['dias'] as $dia) foreach (COMIDAS as $c)
        foreach ($excluidos as $e) if ($e !== '' && stripos($dia[$c] ?? '', $e) !== false) return $e;
    return null;
}
function puede_enviar($plan) { return ($plan['estado'] ?? '') === 'aprobado'; }
// ---- Validaciones de entrada (RF-01/02, RNF-06)
function validar_altura($a) { return is_numeric($a) && $a >= 50 && $a <= 250; }
function validar_peso($p) { return is_numeric($p) && $p >= 20 && $p <= 400; }
function validar_fecha($f) { $d = DateTime::createFromFormat('Y-m-d', (string)$f); return $d && $d->format('Y-m-d') === $f && $f <= date('Y-m-d'); }
function validar_email($e) { return filter_var($e, FILTER_VALIDATE_EMAIL) !== false && strlen($e) <= 120; }
function validar_clave($c) { return strlen($c) >= 8 && preg_match('/[A-Za-z]/', $c) && preg_match('/\d/', $c); }
function limpiar_texto($t, $max = 300) { return mb_substr(trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags((string)$t))), 0, $max); }
// Clave inicial común para todo paciente nuevo; el sistema lo obliga a cambiarla en su primer ingreso
function generar_clave_temporal() { return 'paciente1234'; }
// ---- Mensajes flash y URLs
function flash($tipo = null, $msg = null) {
    if ($tipo !== null) { $_SESSION['flash'][] = [$tipo, $msg]; return ''; }
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $out .= '<p class="' . ($t === 'ok' ? 'ok' : 'error') . '">' . h($m) . '</p>';
    unset($_SESSION['flash']); return $out;
}
function url_base() {
    $esq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $esq . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . (defined('BASE') ? BASE : '');
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function csrf_check() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('CSRF inválido'); } }
