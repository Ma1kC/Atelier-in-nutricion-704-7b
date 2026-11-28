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
