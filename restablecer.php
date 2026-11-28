<?php require __DIR__ . '/src/bootstrap.php';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$valido = usuario_por_token($pdo, $token) !== null;
if ($valido && $_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $c1 = $_POST['clave'] ?? ''; $c2 = $_POST['clave2'] ?? '';
    if ($c1 !== $c2) flash('error', 'Las contraseñas no coinciden.');
    elseif (!validar_clave($c1)) flash('error', 'La contraseña debe tener al menos 8 caracteres, con letras y números.');
    elseif (consumir_token($pdo, $token, $c1)) { flash('ok', 'Contraseña actualizada. Ya podés ingresar.'); header('Location: login.php'); exit; }
    else flash('error', 'No se pudo actualizar la contraseña.');
}
cabecera('Nueva contraseña');
if (!$valido) echo '<div class="card solo"><p class="error">El enlace no es válido o venció.</p><p><a class="btn" href="recuperar.php">Pedir un enlace nuevo</a></p></div>'; else { ?>
<form method="post" class="card solo"><?= csrf_field() ?><input type="hidden" name="token" value="<?= h($token) ?>">
<label>Nueva contraseña<input type="password" name="clave" required minlength="8"></label>
<label>Repetí la contraseña<input type="password" name="clave2" required minlength="8"></label>
<p class="muted">Mínimo 8 caracteres, con letras y números.</p><button>Guardar contraseña</button></form>
<?php } pie();
