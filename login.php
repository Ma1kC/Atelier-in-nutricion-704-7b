<?php require __DIR__ . '/src/bootstrap.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare('SELECT * FROM usuarios WHERE email=?'); $s->execute([trim($_POST['email'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $cambiar = !empty($u['debe_cambiar_clave']);
        $_SESSION['user'] = ['id' => $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol'], 'cambiar' => $cambiar];
        header('Location: ' . BASE . ($cambiar ? '/cambiar_clave.php' : ($u['rol'] === 'nutricionista' ? '/nutricionista/dashboard.php' : '/paciente/mi_plan.php'))); exit;
    } else $err = 'Email o contraseña incorrectos.';
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ingresar · Atelier In</title><?= fuentes() ?><link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css"></head><body>
<div class="auth">
<section class="hero"><div class="brand">Atelier In</div>
<div><h1>Gestión nutricional, simple y a tu medida.</h1><p>Planes semanales personalizados, revisados por vos y enviados a cada paciente.</p></div>
</section>
<section class="panel"><div class="card login"><?= flash() ?>
<form method="post"><?= csrf_field() ?><h2>Ingresar</h2><p class="muted">Usá tu email y contraseña.</p>
<?php if ($err): ?><p class="error"><?= h($err) ?></p><?php endif; ?>
<label>Email<input type="email" name="email" required autofocus autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label>
<button class="block">Entrar</button><p class="muted"><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p></form>
</div></section></div>
</body></html>
