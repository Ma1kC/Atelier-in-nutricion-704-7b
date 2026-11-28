<?php
function require_role($rol) {
    if (empty($_SESSION['user']) || $_SESSION['user']['rol'] !== $rol) { header('Location: ' . BASE . '/login.php'); exit; }
    return $_SESSION['user'];
}
// Autorización por registro: el paciente debe pertenecer al nutricionista logueado
function paciente_de($pdo, $id, $nutriId) {
    $s = $pdo->prepare('SELECT p.*, u.nombre, u.email FROM pacientes p JOIN usuarios u ON u.id=p.usuario_id WHERE p.id=? AND p.nutricionista_id=?');
    $s->execute([$id, $nutriId]);
    $p = $s->fetch();
    if (!$p) { http_response_code(403); exit('Acceso denegado'); }
    return $p;
}
