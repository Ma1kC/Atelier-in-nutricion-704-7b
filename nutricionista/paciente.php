<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$id = (int)($_GET['id'] ?? 0); $p = paciente_de($pdo, $id, $u['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    if (($_POST['accion'] ?? '') === 'ficha') {
        $pdo->prepare('UPDATE pacientes SET altura_cm=?, objetivo=? WHERE id=?')->execute([(int)$_POST['altura'], trim($_POST['objetivo']), $id]);
        $pdo->prepare('DELETE FROM alimentos_excluidos WHERE paciente_id=?')->execute([$id]);
        foreach (array_filter(array_map('trim', explode(',', $_POST['excluidos']))) as $a)
            $pdo->prepare('INSERT INTO alimentos_excluidos(paciente_id,alimento) VALUES(?,?)')->execute([$id, $a]);
    } elseif ($_POST['accion'] === 'consulta') {
        $peso = (float)$_POST['peso'];
        if ($peso > 20 && $peso < 400) $pdo->prepare('INSERT INTO consultas(paciente_id,fecha,peso_kg,notas) VALUES(?,?,?,?)')
            ->execute([$id, $_POST['fecha'], $peso, trim($_POST['notas'])]);
    }
    header("Location: paciente.php?id=$id#" . (($_POST['accion'] ?? '') === 'consulta' ? 'consultas' : 'ficha')); exit; }
$ex = $pdo->prepare('SELECT alimento FROM alimentos_excluidos WHERE paciente_id=?'); $ex->execute([$id]);
$excl = implode(', ', array_column($ex->fetchAll(), 'alimento'));
$c = $pdo->prepare('SELECT * FROM consultas WHERE paciente_id=? ORDER BY fecha'); $c->execute([$id]); $cons = $c->fetchAll();
$pl = $pdo->prepare('SELECT id,estado,creado_en FROM planes WHERE paciente_id=? ORDER BY id DESC'); $pl->execute([$id]); $planes = $pl->fetchAll();
if ($cons) { $p0 = (float)$cons[0]['peso_kg']; $p1 = (float)end($cons)['peso_kg']; $dif = round($p1 - $p0, 1); }
cabecera($p['nombre'], 'nutricionista'); ?>
<nav class="tabs" role="tablist"><button type="button" class="tab" data-t="ficha">Ficha clínica</button><button type="button" class="tab" data-t="consultas">Consultas y evolución</button><button type="button" class="tab" data-t="planes">Planes</button><span class="ink"></span></nav>

<section class="pane" id="p-ficha">
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="accion" value="ficha">
<label>Altura (cm)<input name="altura" type="number" value="<?= (int)$p['altura_cm'] ?>"></label>
<label>Objetivo<input name="objetivo" value="<?= h($p['objetivo']) ?>"></label>
<label>Alimentos excluidos (separados por coma)<input name="excluidos" value="<?= h($excl) ?>"></label><button>Guardar ficha</button></form>
</section>

<section class="pane" id="p-consultas">
<?php if ($cons): ?><div class="stats">
<div class="stat"><b><?= h(rtrim(rtrim(number_format($p1, 1), '0'), '.')) ?> kg</b><span>Peso actual</span></div>
<div class="stat"><b><?= ($dif > 0 ? '+' : '') . h($dif) ?> kg</b><span>Cambio desde la primera consulta</span></div>
<div class="stat"><b><?= imc($p1, $p['altura_cm']) ?></b><span>IMC actual</span></div>
<div class="stat"><b><?= count($cons) ?></b><span>Consultas registradas</span></div></div>
<?php grafico($cons, $p['altura_cm']); else: ?><p class="muted">Todavía no hay consultas. Registrá la primera abajo.</p><?php endif; ?>
<table><tr><th>Fecha</th><th>Peso</th><th>IMC</th><th>Notas</th></tr>
<?php foreach (array_reverse($cons) as $r): ?><tr><td><?= h($r['fecha']) ?></td><td><?= h($r['peso_kg']) ?></td><td><?= imc($r['peso_kg'], $p['altura_cm']) ?></td><td><?= h($r['notas']) ?></td></tr><?php endforeach; ?></table>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="accion" value="consulta"><h3>Registrar consulta</h3>
<label>Fecha<input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required></label>
<label>Peso (kg)<input name="peso" type="number" step="0.1" required></label><label>Notas<input name="notas"></label><button>Registrar consulta</button></form>
</section>

<section class="pane" id="p-planes">
<?php if (!empty($_GET['error'])): ?><p class="error"><?= h($_GET['error']) ?></p><?php endif; ?>
<form method="post" action="plan_generar.php"><?= csrf_field() ?><input type="hidden" name="paciente_id" value="<?= $id ?>"><button>Generar borrador con IA</button></form>
<?php if ($planes): ?><table><tr><th>Plan</th><th>Creado</th><th>Estado</th><th></th></tr>
<?php foreach ($planes as $x): ?><tr><td>Plan #<?= (int)$x['id'] ?></td><td><?= h($x['creado_en']) ?></td><td class="est-<?= h($x['estado']) ?>"><?= h(ucfirst($x['estado'])) ?></td>
<td><a class="btn" href="plan_editar.php?id=<?= (int)$x['id'] ?>">Abrir</a></td></tr><?php endforeach; ?></table>
<?php else: ?><p class="muted">Todavía no hay planes para este paciente.</p><?php endif; ?>
</section>
<script>
var tabs=[].slice.call(document.querySelectorAll('.tab')),ink=document.querySelector('.ink'),cur='ficha';
function place(){var b=document.querySelector('.tab.on');if(b){ink.style.left=b.offsetLeft+'px';ink.style.width=b.offsetWidth+'px'}}
function show(t,push){cur=t;tabs.forEach(function(b){var on=b.dataset.t===t;b.classList.toggle('on',on);document.getElementById('p-'+b.dataset.t).classList.toggle('on',on)});
 place();if(push)history.replaceState(null,'','#'+t);window.dispatchEvent(new Event('resize'))}
tabs.forEach(function(b){b.onclick=function(){show(b.dataset.t,true)}});
var hh=location.hash.slice(1);show(['ficha','consultas','planes'].indexOf(hh)>-1?hh:'ficha');
window.addEventListener('load',place);document.fonts&&document.fonts.ready.then(place);
</script>
<?php pie();
