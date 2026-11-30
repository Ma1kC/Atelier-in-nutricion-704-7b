<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista'); csrf_check();
$planId = (int)($_POST['plan_id'] ?? 0);
$s = $pdo->prepare('SELECT paciente_id FROM planes WHERE id=?'); $s->execute([$planId]); $pid = (int)$s->fetchColumn();
if (!$pid) { http_response_code(404); exit('Plan no encontrado'); }
paciente_de($pdo, $pid, $u['id']); // 403 si el plan es de un paciente ajeno
try { if (eliminar_plan($pdo, $planId, $u['id'])) flash('ok', 'Plan eliminado.'); else flash('error', 'No se pudo eliminar el plan.'); }
catch (Throwable $e) { @file_put_contents(__DIR__ . '/../storage/errores.log', date('c') . ' ELIMINAR PLAN: ' . $e->getMessage() . "\n", FILE_APPEND); flash('error', 'No se pudo eliminar el plan.'); }
header("Location: paciente.php?id=$pid#planes");
