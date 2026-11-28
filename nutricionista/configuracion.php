<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    $pdo->prepare('INSERT INTO lineamientos(nutricionista_id,texto) VALUES(?,?) ON DUPLICATE KEY UPDATE texto=VALUES(texto)')->execute([$u['id'], trim($_POST['texto'])]);
    $ok = true; }
$s = $pdo->prepare('SELECT texto FROM lineamientos WHERE nutricionista_id=?'); $s->execute([$u['id']]);
cabecera('Configuración', 'nutricionista'); ?>
<?php if (!empty($ok)): ?><p class="ok">Lineamientos guardados.</p><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?><label>Lineamientos permanentes (se envían a la IA)
<textarea name="texto" rows="6"><?= h($s->fetchColumn()) ?></textarea></label><button>Guardar</button></form>
<?php pie();
