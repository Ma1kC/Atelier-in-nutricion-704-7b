<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $alt = $_POST['altura'] ?? ''; $email = trim($_POST['email'] ?? ''); $nombre = limpiar_texto($_POST['nombre'] ?? '', 100);
    $dup = $pdo->prepare('SELECT 1 FROM usuarios WHERE email=?'); $dup->execute([$email]);
    if (!validar_email($email) || !validar_altura($alt) || $nombre === '') $err = 'Revisá los datos: nombre, email válido y altura entre 50 y 250 cm.';
    elseif ($dup->fetch()) $err = 'Ya existe un usuario con ese email.';
    else { $tmp = generar_clave_temporal(); $creado = false;
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO usuarios(nombre,email,password_hash,rol,debe_cambiar_clave) VALUES(?,?,?,'paciente',1)")
                ->execute([$nombre, $email, password_hash($tmp, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO pacientes(usuario_id,nutricionista_id,altura_cm,objetivo) VALUES(?,?,?,?)')
                ->execute([$uid, $u['id'], (int)round((float)$alt), limpiar_texto($_POST['objetivo'] ?? '', 200)]);
            $pdo->commit(); $creado = true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            @file_put_contents(__DIR__ . '/../storage/errores.log', date('c') . ' ALTA PACIENTE: ' . $e->getMessage() . "\n", FILE_APPEND);
            $err = ($e instanceof PDOException && ($e->errorInfo[1] ?? 0) == 1062) ? 'Ya existe un usuario con ese email.' : 'No se pudo guardar el paciente. Probá de nuevo.';
        }
        if ($creado) {
            try { [$okm, $det] = enviar_email($email, 'Tu acceso a Atelier In Nutrición', "Hola $nombre,\n\nTu nutricionista creó tu cuenta.\nEmail: $email\nClave temporal: $tmp\n\nAl ingresar por primera vez tenés que cambiarla.\n" . url_base() . "/login.php\n"); }
            catch (Throwable $e) { $okm = false; $det = ''; }
            flash('ok', "Paciente creado. Clave inicial: $tmp (deberá cambiarla al ingresar). " . ($okm ? $det : 'No se pudo enviar el email, entregale la clave en persona.'));
            header('Location: dashboard.php'); exit;
        } } }
$s = $pdo->prepare('SELECT p.id,u.nombre,p.altura_cm,p.objetivo,
 (SELECT peso_kg FROM consultas c WHERE c.paciente_id=p.id ORDER BY fecha DESC LIMIT 1) peso,
 (SELECT fecha FROM consultas c WHERE c.paciente_id=p.id ORDER BY fecha DESC LIMIT 1) ultima,
 (SELECT COUNT(*) FROM planes pl WHERE pl.paciente_id=p.id AND pl.estado="borrador") pendientes
 FROM pacientes p JOIN usuarios u ON u.id=p.usuario_id WHERE p.nutricionista_id=? ORDER BY u.nombre');
$s->execute([$u['id']]); $pacs = $s->fetchAll();
$tot = count($pacs); $pend = array_sum(array_column($pacs, 'pendientes'));
$q = $pdo->prepare('SELECT COUNT(*) FROM planes pl JOIN pacientes p ON p.id=pl.paciente_id WHERE p.nutricionista_id=? AND pl.estado="aprobado"'); $q->execute([$u['id']]); $apr = (int)$q->fetchColumn();
$q = $pdo->prepare('SELECT COUNT(*) FROM consultas c JOIN pacientes p ON p.id=c.paciente_id WHERE p.nutricionista_id=? AND c.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)'); $q->execute([$u['id']]); $cons = (int)$q->fetchColumn();
$hora = (int)date('G'); $saludo = $hora < 12 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches');
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
$fecha = ucfirst($dias[(int)date('w')]) . ' ' . date('j') . ' de ' . $meses[(int)date('n') - 1];
cabecera('Inicio', 'nutricionista'); ?>
<section class="welcome"><div><p class="muted"><?= h($fecha) ?></p><h2><?= $saludo ?>, <?= h($u['nombre']) ?></h2>
<p class="lead"><?= $pend > 0 ? "Tenés $pend " . ($pend === 1 ? 'plan' : 'planes') . ' esperando tu revisión.' : 'No tenés planes pendientes de revisión.' ?></p></div>
<button type="button" id="abrir">Agregar paciente +</button></section>
<section class="stats">
<?php foreach ([['Pacientes', $tot], ['Planes por aprobar', $pend], ['Planes aprobados', $apr], ['Consultas en 30 días', $cons]] as $i => [$l, $n]): ?>
<div class="stat" style="--i:<?= $i ?>"><b data-n="<?= (int)$n ?>">0</b><span><?= h($l) ?></span></div><?php endforeach; ?></section>
<?php if ($tot): ?><div class="toolbar"><input id="buscar" type="search" placeholder="Buscar paciente por nombre"></div><?php endif; ?>
<section class="pgrid" id="lista">
<?php foreach ($pacs as $i => $p): ?>
<a class="pcard" style="--i:<?= $i ?>" data-n="<?= h(mb_strtolower($p['nombre'])) ?>" href="paciente.php?id=<?= (int)$p['id'] ?>">
<span class="avatar"><?= h(mb_strtoupper(mb_substr($p['nombre'], 0, 1))) ?></span>
<span class="pname"><?= h($p['nombre']) ?></span><span class="pgoal"><?= h($p['objetivo'] ?: 'Sin objetivo definido') ?></span>
<span class="pmetrics"><span><b><?= $p['peso'] ? h(rtrim(rtrim($p['peso'], '0'), '.')) . ' kg' : '—' ?></b>Último peso</span>
<span><b><?= $p['peso'] ? imc($p['peso'], $p['altura_cm']) : '—' ?></b>IMC</span>
<span><b><?= $p['ultima'] ? h(date('d/m', strtotime($p['ultima']))) : '—' ?></b>Última consulta</span></span>
<?php if ($p['pendientes']): ?><span class="alerta">Plan por revisar</span><?php endif; ?>
<span class="go">Abrir ficha</span></a>
<?php endforeach; ?></section>
<?php if (!$tot): ?><div class="card vacio"><h3>Todavía no tenés pacientes</h3><p class="muted">Agregá el primero para empezar a registrar consultas y generar planes.</p><button type="button" class="abrir2">Agregar paciente +</button></div><?php endif; ?>
<p class="muted none" id="nada" hidden>Ningún paciente coincide con la búsqueda.</p>
<dialog id="nuevo"><form method="post"><?= csrf_field() ?><h3>Nuevo paciente</h3>
<?php if ($err): ?><p class="error"><?= h($err) ?></p><?php endif; ?>
<label>Nombre completo<input name="nombre" required value="<?= h($_POST['nombre'] ?? '') ?>"></label>
<label>Email<input name="email" type="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
<div class="two"><label>Altura (cm)<input name="altura" type="number" required value="<?= h($_POST['altura'] ?? '') ?>"></label>
<label>Objetivo<input name="objetivo" value="<?= h($_POST['objetivo'] ?? '') ?>"></label></div>
<p class="muted">El paciente ingresa con la clave inicial <b>paciente1234</b> y deberá cambiarla en su primer ingreso.</p>
<div class="actions"><button>Guardar paciente</button><button type="button" class="btn-ghost" id="cerrar">Cancelar</button></div></form></dialog>
<script>
var dg=document.getElementById('nuevo');
document.querySelectorAll('#abrir,.abrir2').forEach(function(b){b.onclick=function(){dg.showModal()}});
document.getElementById('cerrar').onclick=function(){dg.close()};
dg.addEventListener('click',function(e){if(e.target===dg)dg.close()});
<?php if ($err): ?>dg.showModal();<?php endif; ?>
document.querySelectorAll('.stat b').forEach(function(b){var n=+b.dataset.n,t0=performance.now();
 (function f(t){var k=Math.min(1,(t-t0)/900);b.textContent=Math.round(n*(1-Math.pow(1-k,3)));if(k<1)requestAnimationFrame(f)})(t0)});
var bs=document.getElementById('buscar');
if(bs)bs.oninput=function(){var v=bs.value.toLowerCase().trim(),h=0;
 document.querySelectorAll('.pcard').forEach(function(c){var ok=c.dataset.n.indexOf(v)>-1;c.style.display=ok?'':'none';if(ok)h++});
 document.getElementById('nada').hidden=h>0};
</script>
<?php pie();
