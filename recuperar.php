<?php require __DIR__ . '/src/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $email = trim($_POST['email'] ?? '');
    if (!validar_email($email)) flash('error', 'Ingresá un email válido.');
    else {
        $s = $pdo->prepare('SELECT id,nombre FROM usuarios WHERE email=?'); $s->execute([$email]); $us = $s->fetch();
        if ($us) {
            // Límite simple: un pedido por minuto y usuario (el token vence en 1 h)
            $r = $pdo->prepare('SELECT 1 FROM tokens_recuperacion WHERE usuario_id=? AND expira_en > DATE_ADD(NOW(), INTERVAL 59 MINUTE)'); $r->execute([$us['id']]);
            if (!$r->fetch()) {
                $tk = crear_token_recuperacion($pdo, $us['id']);
                enviar_email($email, 'Recuperá tu contraseña', "Hola {$us['nombre']},\n\nPara elegir una nueva contraseña entrá a este enlace (vale 1 hora y se puede usar una sola vez):\n" . url_base() . "/restablecer.php?token=$tk\n\nSi no lo pediste vos, ignorá este mensaje.\n");
            }
        }
        // Misma respuesta exista o no el email: no se revela qué cuentas existen
        flash('ok', 'Si el email está registrado, te enviamos un enlace para elegir una nueva contraseña.');
    }
    header('Location: recuperar.php'); exit; }
cabecera('Recuperar contraseña'); ?>
<form method="post" class="card solo"><?= csrf_field() ?>
<p class="muted">Ingresá el email de tu cuenta y te enviaremos un enlace para elegir una nueva contraseña.</p>
<label>Email<input type="email" name="email" required></label><button>Enviar enlace</button>
<p class="muted"><a href="login.php">Volver al ingreso</a></p></form>
<?php pie();
