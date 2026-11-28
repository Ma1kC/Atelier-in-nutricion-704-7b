<?php require __DIR__ . '/src/bootstrap.php';
if (empty($_SESSION['user'])) { header('Location: ' . BASE . '/login.php'); exit; }
$me = $_SESSION['user']; $forzado = !empty($me['cambiar']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $row = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id=?'); $row->execute([$me['id']]); $hash = $row->fetchColumn();
    $c1 = $_POST['clave'] ?? ''; $c2 = $_POST['clave2'] ?? '';
    if (!$forzado && !password_verify($_POST['actual'] ?? '', $hash)) flash('error', 'La contraseña actual no es correcta.');
    elseif ($c1 !== $c2) flash('error', 'Las contraseñas no coinciden.');
    elseif (!validar_clave($c1)) flash('error', 'La contraseña debe tener al menos 8 caracteres, con letras y números.');
    elseif (password_verify($c1, $hash)) flash('error', 'La nueva contraseña tiene que ser distinta de la actual.');
    else {
        $pdo->prepare('UPDATE usuarios SET password_hash=?, debe_cambiar_clave=0 WHERE id=?')->execute([password_hash($c1, PASSWORD_DEFAULT), $me['id']]);
        $_SESSION['user']['cambiar'] = false; flash('ok', 'Contraseña actualizada.');
        header('Location: ' . BASE . ($me['rol'] === 'nutricionista' ? '/nutricionista/dashboard.php' : '/paciente/mi_plan.php')); exit;
    }
    header('Location: cambiar_clave.php'); exit; }
cabecera($forzado ? 'Elegí tu contraseña' : 'Cambiar contraseña'); ?>
<form method="post" class="card solo"><?= csrf_field() ?>
<?php if ($forzado): ?><p class="muted">Ingresaste con una clave temporal. Elegí una contraseña propia para continuar.</p>
<?php else: ?><label>Contraseña actual<input type="password" name="actual" required></label><?php endif; ?>
<label>Nueva contraseña<input type="password" name="clave" required minlength="8"></label>
<label>Repetí la contraseña<input type="password" name="clave2" required minlength="8"></label>
<p class="muted">Mínimo 8 caracteres, con letras y números.</p><button>Guardar contraseña</button></form>
<?php pie();
