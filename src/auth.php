<?php
function require_role($rol) {
    if (empty($_SESSION['user']) || $_SESSION['user']['rol'] !== $rol) { header('Location: ' . BASE . '/login.php'); exit; }
    if (!empty($_SESSION['user']['cambiar'])) { header('Location: ' . BASE . '/cambiar_clave.php'); exit; }
    return $_SESSION['user'];
}
// Devuelve el paciente SOLO si pertenece al nutricionista (autorización por registro)
function buscar_paciente($pdo, $id, $nutriId) {
    $s = $pdo->prepare('SELECT p.*, u.nombre, u.email FROM pacientes p JOIN usuarios u ON u.id=p.usuario_id WHERE p.id=? AND p.nutricionista_id=?');
    $s->execute([$id, $nutriId]);
    return $s->fetch() ?: false;
}
function paciente_de($pdo, $id, $nutriId) {
    $p = buscar_paciente($pdo, $id, $nutriId);
    if (!$p) { http_response_code(403); exit('Acceso denegado'); }
    return $p;
}

// Elimina al paciente y todo lo suyo (ficha, consultas, planes, notificaciones y su cuenta). Solo si es de este nutricionista.
function eliminar_paciente($pdo, $id, $nutriId) {
    $p = buscar_paciente($pdo, $id, $nutriId);
    if (!$p) return false;
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM pacientes WHERE id=?')->execute([$id]);
        $pdo->prepare("DELETE FROM usuarios WHERE id=? AND rol='paciente'")->execute([$p['usuario_id']]);
        $pdo->commit(); return true;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
// Elimina un plan (y sus notificaciones). Solo si el plan es de un paciente de este nutricionista.
function eliminar_plan($pdo, $planId, $nutriId) {
    $s = $pdo->prepare('SELECT pl.id FROM planes pl JOIN pacientes p ON p.id=pl.paciente_id WHERE pl.id=? AND p.nutricionista_id=?');
    $s->execute([$planId, $nutriId]);
    if (!$s->fetch()) return false;
    $pdo->prepare('DELETE FROM planes WHERE id=?')->execute([$planId]);
    return true;
}
