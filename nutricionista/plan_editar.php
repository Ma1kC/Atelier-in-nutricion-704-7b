<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$s = $pdo->prepare('SELECT * FROM planes WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $plan = $s->fetch();
if (!$plan) { http_response_code(404); exit('Plan no encontrado'); }
$p = paciente_de($pdo, $plan['paciente_id'], $u['id']);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $plan['estado'] === 'borrador') { csrf_check();
    $nuevo = ['dias' => []];
    foreach (DIAS as $d) foreach (COMIDAS as $c) $nuevo['dias'][$d][$c] = trim($_POST['m'][$d][$c] ?? '');
    foreach (DIAS as $d) if (($_POST['m'][$d]['kcal'] ?? '') !== '') $nuevo['dias'][$d]['kcal'] = max(0, (int)$_POST['m'][$d]['kcal']);
    $json = json_encode($nuevo, JSON_UNESCAPED_UNICODE);
    $pdo->prepare('UPDATE planes SET contenido=? WHERE id=?')->execute([$json, $plan['id']]);
    if (($_POST['accion'] ?? '') === 'aprobar') {
        $pdo->prepare("UPDATE planes SET estado='aprobado', aprobado_por=?, aprobado_en=NOW() WHERE id=?")->execute([$u['id'], $plan['id']]);
        $plan['estado'] = 'aprobado';
        // Notificación por email: "aprobado" y "notificado" se registran por separado
        $ok = @mail($p['email'], 'Tu nuevo plan alimentario', 'Tu nutricionista aprobó tu plan. Ingresá al portal para verlo.');
        $pdo->prepare('INSERT INTO notificaciones(plan_id,canal,estado,detalle) VALUES(?,?,?,?)')
            ->execute([$plan['id'], 'email', $ok ? 'enviado' : 'fallido', $ok ? 'OK' : 'mail() falló: configurar SMTP/PHPMailer']);
        $msg = $ok ? 'Plan aprobado y enviado por email.' : 'Plan aprobado, pero el envío por email FALLÓ (ver notificaciones).';
    } else $msg = 'Borrador guardado.';
    $plan['contenido'] = $json;
}
$data = json_decode($plan['contenido'], true); $ed = $plan['estado'] === 'borrador';
cabecera("Plan #{$plan['id']} · {$p['nombre']}", 'nutricionista'); ?>
<?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
<p><a class="btn btn-ghost" href="paciente.php?id=<?= (int)$p['id'] ?>#planes">Volver a la ficha</a></p>
<form method="post"><?= csrf_field() ?><div class="plan-layout">
<div><?php plan_cards($data, $ed); ?></div>
<aside class="card review"><h3>Revisión</h3>
<?php if ($ed): ?><p class="muted">Editá lo que quieras. Sin aprobación explícita no se envía nada.</p>
<button class="block" name="accion" value="aprobar" onclick="return confirm('¿Aprobar y enviar al paciente?')">Aprobar y enviar</button>
<button class="block btn-ghost" name="accion" value="guardar">Guardar borrador</button>
<button class="block btn-ghost" formaction="plan_generar.php" name="paciente_id" value="<?= (int)$p['id'] ?>" onclick="return confirm('Se creará un nuevo borrador. ¿Continuar?')">Regenerar</button>
<?php else: ?><p class="muted">Este plan ya fue aprobado el <?= h($plan['aprobado_en'] ?? '') ?> y no se puede editar. Para cambiarlo, generá un nuevo borrador desde la ficha.</p><?php endif; ?>
</aside></div></form>
<?php pie();
