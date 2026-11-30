<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista'); csrf_check();
$id = (int)$_POST['paciente_id']; $p = paciente_de($pdo, $id, $u['id']);
$ex = $pdo->prepare('SELECT alimento FROM alimentos_excluidos WHERE paciente_id=?'); $ex->execute([$id]);
$l = $pdo->prepare('SELECT texto FROM lineamientos WHERE nutricionista_id=?'); $l->execute([$u['id']]);
$c = $pdo->prepare('SELECT peso_kg FROM consultas WHERE paciente_id=? ORDER BY fecha DESC LIMIT 1'); $c->execute([$id]);
$peso = $c->fetchColumn();
try {
    $plan = generar_plan(['objetivo' => $p['objetivo'], 'imc' => $peso ? imc($peso, $p['altura_cm']) : 'n/d',
        'excluidos' => array_column($ex->fetchAll(), 'alimento'), 'lineamientos' => $l->fetchColumn() ?: 'Sin lineamientos']);
    $pdo->prepare("INSERT INTO planes(paciente_id,estado,contenido) VALUES(?,'borrador',?)")->execute([$id, json_encode($plan, JSON_UNESCAPED_UNICODE)]);
    if (!empty($GLOBALS['ia_reemplazos'])) flash('ok', 'Se reemplazaron ' . $GLOBALS['ia_reemplazos'] . ' comida(s) que incluían alimentos excluidos del paciente. Revisalas antes de aprobar.');
    header('Location: plan_editar.php?id=' . $pdo->lastInsertId());
} catch (Exception $e) {
    header("Location: paciente.php?id=$id&error=" . urlencode($e->getMessage()) . '#planes');
}
