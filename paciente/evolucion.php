<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('paciente');
$s = $pdo->prepare('SELECT id,altura_cm FROM pacientes WHERE usuario_id=?'); $s->execute([$u['id']]); $p = $s->fetch();
$c = $pdo->prepare('SELECT fecha,peso_kg FROM consultas WHERE paciente_id=? ORDER BY fecha'); $c->execute([$p['id']]); $cons = $c->fetchAll();
cabecera('Mi evolución', 'paciente'); if ($cons) grafico($cons, $p['altura_cm']); else echo '<p class="muted">Sin consultas.</p>'; pie();
