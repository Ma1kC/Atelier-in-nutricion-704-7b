<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$s = $pdo->prepare('SELECT * FROM consultas WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $c = $s->fetch();
if (!$c) { http_response_code(404); exit('Consulta no encontrada'); }
$p = paciente_de($pdo, $c['paciente_id'], $u['id']);
$a = $pdo->prepare('SELECT peso_kg, fecha FROM consultas WHERE paciente_id=? AND (fecha < ? OR (fecha = ? AND id < ?)) ORDER BY fecha DESC, id DESC LIMIT 1');
$a->execute([$c['paciente_id'], $c['fecha'], $c['fecha'], $c['id']]); $ant = $a->fetch();
$f = $pdo->prepare('SELECT peso_kg FROM consultas WHERE paciente_id=? ORDER BY fecha, id LIMIT 1'); $f->execute([$c['paciente_id']]); $primero = (float)$f->fetchColumn();
$peso = (float)$c['peso_kg'];
cabecera('Consulta del ' . date('d/m/Y', strtotime($c['fecha'])), 'nutricionista'); ?>
<p><a class="btn btn-ghost" href="paciente.php?id=<?= (int)$p['id'] ?>#consultas">Volver a la ficha</a></p>
<section class="stats">
<div class="stat"><b><?= h(rtrim(rtrim(number_format($peso, 2, '.', ''), '0'), '.')) ?> kg</b><span>Peso en esta consulta</span></div>
<div class="stat"><b><?= imc($peso, $p['altura_cm']) ?></b><span>IMC</span></div>
<div class="stat"><b><?= $ant ? (($peso - $ant['peso_kg'] > 0 ? '+' : '') . round($peso - $ant['peso_kg'], 1)) . ' kg' : '—' ?></b><span><?= $ant ? 'Cambio vs. consulta del ' . h(date('d/m/Y', strtotime($ant['fecha']))) : 'Es la primera consulta' ?></span></div>
<div class="stat"><b><?= (($peso - $primero > 0 ? '+' : '') . round($peso - $primero, 1)) ?> kg</b><span>Cambio desde la primera consulta</span></div></section>
<div class="card"><h3>Notas de la consulta</h3><p><?= $c['notas'] !== '' && $c['notas'] !== null ? nl2br(h($c['notas'])) : '<span class="muted">Sin notas.</span>' ?></p>
<p class="muted">Paciente: <?= h($p['nombre']) ?> · Altura registrada: <?= (int)$p['altura_cm'] ?> cm</p></div>
<?php pie();
