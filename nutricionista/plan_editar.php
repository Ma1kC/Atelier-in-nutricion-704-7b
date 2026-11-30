<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$s = $pdo->prepare('SELECT * FROM planes WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $plan = $s->fetch();
if (!$plan) { http_response_code(404); exit('Plan no encontrado'); }
$p = paciente_de($pdo, $plan['paciente_id'], $u['id']);
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $plan['estado'] === 'borrador') { csrf_check();
    $nuevo = ['dias' => []]; $vacias = 0;
    foreach (DIAS as $d) foreach (COMIDAS as $c) { $v = limpiar_texto($_POST['m'][$d][$c] ?? '', 300); $nuevo['dias'][$d][$c] = $v; if ($v === '') $vacias++; }
    foreach (DIAS as $d) if (($_POST['m'][$d]['kcal'] ?? '') !== '') $nuevo['dias'][$d]['kcal'] = min(6000, max(0, (int)$_POST['m'][$d]['kcal']));
    $json = json_encode($nuevo, JSON_UNESCAPED_UNICODE);
    $pdo->prepare("UPDATE planes SET contenido=? WHERE id=? AND estado='borrador'")->execute([$json, $plan['id']]);
    $plan['contenido'] = $json;
    if (($_POST['accion'] ?? '') === 'aprobar') {
        if ($vacias) $err = "No se puede aprobar: hay $vacias comida(s) vacía(s). Completalas o guardá como borrador.";
        else {
            $pdo->prepare("UPDATE planes SET estado='aprobado', aprobado_por=?, aprobado_en=NOW() WHERE id=? AND estado='borrador'")->execute([$u['id'], $plan['id']]);
            $plan['estado'] = 'aprobado';
            // "Aprobado" y "notificado" se registran por separado: un fallo de email no deshace la aprobación
            [$ok, $det] = notificar_plan($pdo, $plan['id']);
            $msg = $ok ? 'Plan aprobado. ' . $det : 'Plan aprobado, pero el envío por email FALLÓ: ' . $det . ' Podés reintentarlo desde el estado de envío.';
        }
    } else $msg = 'Borrador guardado.';
}
$data = json_decode($plan['contenido'], true); $ed = $plan['estado'] === 'borrador';
cabecera("Plan #{$plan['id']} · {$p['nombre']}", 'nutricionista'); ?>
<?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?><?php if ($err): ?><p class="error"><?= h($err) ?></p><?php endif; ?>
<p><a class="btn btn-ghost" href="paciente.php?id=<?= (int)$p['id'] ?>#planes">Volver a la ficha</a></p>
<form method="post"><?= csrf_field() ?><div class="plan-layout">
<div><?php plan_cards($data, $ed); ?></div>
<aside class="card review"><h3>Revisión</h3>
<?php if ($ed): ?><p class="muted">Editá lo que quieras. Sin aprobación explícita no se envía nada.</p>
<button class="block" name="accion" value="aprobar" onclick="return confirm('¿Aprobar y enviar al paciente?')">Aprobar y enviar</button>
<button class="block btn-ghost" name="accion" value="guardar">Guardar borrador</button>
<button class="block btn-ghost" formaction="plan_generar.php" name="paciente_id" value="<?= (int)$p['id'] ?>" onclick="return confirm('Se creará un nuevo borrador. ¿Continuar?')">Regenerar</button>
<?php else: ?><a class="btn btn-ghost block" href="estado_envio.php?plan=<?= (int)$plan['id'] ?>">Ver estado de envío</a><p class="muted">Este plan ya fue aprobado el <?= h($plan['aprobado_en'] ?? '') ?> y no se puede editar. Para cambiarlo, generá un nuevo borrador desde la ficha.</p><?php endif; ?>
<button class="block btn-danger" formaction="plan_eliminar.php" name="plan_id" value="<?= (int)$plan['id'] ?>" onclick="return confirm('<?= $ed ? 'Se eliminará este borrador.' : 'Este plan ya fue aprobado y enviado al paciente. Se eliminará definitivamente.' ?> ¿Continuar?')">Eliminar plan</button>
</aside></div></form>
<?php pie();
