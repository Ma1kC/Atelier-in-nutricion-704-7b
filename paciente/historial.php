<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('paciente');
$s = $pdo->prepare("SELECT pl.id, pl.aprobado_en, pl.contenido FROM planes pl JOIN pacientes p ON p.id=pl.paciente_id WHERE p.usuario_id=? AND pl.estado='aprobado' ORDER BY pl.id DESC");
$s->execute([$u['id']]); $planes = $s->fetchAll();
cabecera('Historial de planes', 'paciente');
if (!$planes) echo '<p class="muted">Todavía no tenés planes aprobados.</p>'; else { ?>
<table><tr><th>Plan</th><th>Aprobado el</th><th>Calorías promedio</th><th></th></tr>
<?php foreach ($planes as $i => $pl):
    $d = json_decode($pl['contenido'], true);
    $ks = array_filter(array_map(fn($x) => $d['dias'][$x]['kcal'] ?? null, DIAS)); ?>
<tr><td>Plan #<?= (int)$pl['id'] ?><?= $i === 0 ? ' (vigente)' : '' ?></td><td><?= h(date('d/m/Y', strtotime($pl['aprobado_en']))) ?></td>
<td><?= $ks ? round(array_sum($ks) / count($ks)) . ' kcal' : '—' ?></td><td><a class="btn" href="mi_plan.php?id=<?= (int)$pl['id'] ?>">Ver plan</a></td></tr>
<?php endforeach; ?></table><?php }
pie();
