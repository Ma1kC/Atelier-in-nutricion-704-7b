<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$s = $pdo->prepare('SELECT * FROM planes WHERE id=?'); $s->execute([(int)($_GET['plan'] ?? 0)]); $plan = $s->fetch();
if (!$plan) { http_response_code(404); exit('Plan no encontrado'); }
$p = paciente_de($pdo, $plan['paciente_id'], $u['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    [$ok, $det] = notificar_plan($pdo, $plan['id']);
    flash($ok ? 'ok' : 'error', $ok ? "Reenviado. $det" : "No se pudo enviar: $det");
    header('Location: estado_envio.php?plan=' . (int)$plan['id']); exit; }
$n = $pdo->prepare('SELECT * FROM notificaciones WHERE plan_id=? ORDER BY id DESC'); $n->execute([$plan['id']]); $envios = $n->fetchAll();
cabecera("Estado de envío · Plan #{$plan['id']}", 'nutricionista'); ?>
<p><a class="btn btn-ghost" href="paciente.php?id=<?= (int)$p['id'] ?>#planes">Volver a la ficha</a></p>
<div class="card"><h3><?= h($p['nombre']) ?></h3>
<p class="muted">Plan <?= h($plan['estado']) ?><?= $plan['aprobado_en'] ? ' · aprobado el ' . h($plan['aprobado_en']) : '' ?> · Destino: <?= h($p['email']) ?></p>
<?php if (puede_enviar($plan)): ?><form method="post"><?= csrf_field() ?><button><?= $envios ? 'Reintentar envío' : 'Enviar al paciente' ?></button></form>
<?php else: ?><p class="muted">Solo se pueden enviar planes aprobados.</p><?php endif; ?></div>
<?php if ($envios): ?><table><tr><th>Fecha</th><th>Canal</th><th>Resultado</th><th>Detalle</th></tr>
<?php foreach ($envios as $e): ?><tr><td><?= h($e['creado_en']) ?></td><td><?= h($e['canal']) ?></td><td class="<?= $e['estado'] === 'enviado' ? 'est-aprobado' : 'est-borrador' ?>"><?= h(ucfirst($e['estado'])) ?></td><td><?= h($e['detalle']) ?></td></tr><?php endforeach; ?></table>
<?php else: ?><p class="muted">Todavía no se registró ningún intento de envío para este plan.</p><?php endif; ?>
<?php pie();
