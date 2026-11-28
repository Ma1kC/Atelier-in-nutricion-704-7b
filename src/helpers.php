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
function puede_enviar($plan) { return ($plan['estado'] ?? '') === 'aprobado'; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function csrf_check() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('CSRF inválido'); } }
