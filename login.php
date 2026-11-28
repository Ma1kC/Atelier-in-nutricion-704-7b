<?php require __DIR__ . '/src/bootstrap.php';
$err = ''; $perfil = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perfil = in_array($_POST['perfil'] ?? '', ['nutricionista', 'paciente'], true) ? $_POST['perfil'] : '';
    $s = $pdo->prepare('SELECT * FROM usuarios WHERE email=?'); $s->execute([trim($_POST['email'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        if ($perfil && $u['rol'] !== $perfil) $err = 'Esa cuenta no corresponde al perfil elegido.';
        else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
            header('Location: ' . BASE . ($u['rol'] === 'nutricionista' ? '/nutricionista/dashboard.php' : '/paciente/mi_plan.php')); exit;
        }
    } else $err = 'Email o contraseña incorrectos.';
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ingresar · Atelier In</title><?= fuentes() ?><link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css"></head><body>
<div class="auth">
<section class="hero"><div class="brand">Atelier In</div>
<div><h1>Nutrición con tu metodología, en minutos.</h1><p>Planes semanales personalizados, revisados por vos y enviados a cada paciente.</p></div>
<div class="chips"><span>Email</span><span>Telegram</span><span>WhatsApp</span></div></section>
<section class="panel"><div class="card login">
<div id="paso1" <?= $err ? 'hidden' : '' ?>><h2>Ingresar</h2><p class="muted">Elegí cómo querés entrar.</p>
<button type="button" class="role" data-rol="nutricionista" data-email="nutri@demo.com">Entrar como nutricionista</button>
<button type="button" class="role light" data-rol="paciente" data-email="paciente@demo.com">Entrar como paciente</button></div>
<form id="paso2" method="post" <?= $err ? '' : 'hidden' ?>><?= csrf_field() ?><input type="hidden" name="perfil" id="perfil" value="<?= h($perfil) ?>">
<button type="button" class="back" id="volver">Cambiar perfil</button>
<h2>Ingresar como <span id="rol"><?= h($perfil) ?></span></h2>
<?php if ($err): ?><p class="error"><?= h($err) ?></p><?php endif; ?>
<label>Email<input type="email" name="email" id="email" required></label>
<label>Contraseña<input type="password" name="password" required></label>
<button class="block">Entrar</button><p class="muted">Demo: clave demo1234</p></form>
</div></section></div>
<script>
var p1=document.getElementById('paso1'),p2=document.getElementById('paso2');
document.querySelectorAll('.role').forEach(function(b){b.onclick=function(){
 document.getElementById('perfil').value=b.dataset.rol;document.getElementById('rol').textContent=b.dataset.rol;
 document.getElementById('email').value=b.dataset.email;p1.hidden=true;p2.hidden=false;p2.querySelector('input[type=password]').focus();}});
document.getElementById('volver').onclick=function(){p2.hidden=true;p1.hidden=false;};
</script></body></html>
