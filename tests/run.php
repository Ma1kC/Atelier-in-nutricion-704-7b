<?php // php tests/run.php  — pruebas sin base de datos (lógica pura)
require __DIR__ . '/../config/config.php'; require __DIR__ . '/../src/helpers.php'; require __DIR__ . '/../src/ai.php';
$n = 0; $f = 0;
function t($nombre, $cond) { global $n, $f; $n++; if (!$cond) $f++; echo ($cond ? 'OK   ' : 'FALLA') . " $nombre\n"; }
t('PR-06 IMC 79.2kg/170cm = 27.4', imc(79.2, 170) === 27.4);
t('Plan demo es válido', validar_plan(plan_demo([])));
t('Plan demo respeta exclusiones', !preg_match('/pollo/i', json_encode(plan_demo(['pollo']))));
t('Formato inválido rechazado', !validar_plan(['dias' => ['Lunes' => ['desayuno' => 'x']]]));
t('PR-05 borrador no se puede enviar', !puede_enviar(['estado' => 'borrador']));
t('Plan aprobado sí se puede enviar', puede_enviar(['estado' => 'aprobado']));
echo "\n$n pruebas, $f fallas\n"; exit($f ? 1 : 0);
