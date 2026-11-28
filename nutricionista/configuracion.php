<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $acc = $_POST['accion'] ?? '';
    if ($acc === 'lineamientos') {
        $t = trim($_POST['texto'] ?? '');
        if (mb_strlen($t) > 2000) flash('error', 'Los lineamientos no pueden superar los 2000 caracteres.');
        else { $pdo->prepare('INSERT INTO lineamientos(nutricionista_id,texto) VALUES(?,?) ON DUPLICATE KEY UPDATE texto=VALUES(texto)')->execute([$u['id'], $t]); flash('ok', 'Lineamientos guardados.'); }
    }
    header('Location: configuracion.php'); exit; }
$s = $pdo->prepare('SELECT texto FROM lineamientos WHERE nutricionista_id=?'); $s->execute([$u['id']]);
cabecera('Configuración', 'nutricionista'); ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="accion" value="lineamientos">
<label>Lineamientos permanentes (se envían a la IA)<textarea name="texto" rows="6" maxlength="2000"><?= h($s->fetchColumn()) ?></textarea></label><button>Guardar lineamientos</button></form>
<div class="card"><h3>Email</h3>
<p class="muted"><?= mail_modo() === 'smtp' ? 'Los emails a pacientes se envían desde <b>' . h(env('MAIL_USER')) . '</b>.' : 'El envío de emails todavía no está configurado. Completá los datos MAIL_* en el archivo .env.' ?></p>
</div>
<?php pie();
