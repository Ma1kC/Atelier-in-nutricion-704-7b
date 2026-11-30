<?php require __DIR__ . '/../src/bootstrap.php';
$u = require_role('nutricionista');
cabecera('Configuración', 'nutricionista'); ?>
<div class="card"><h3>Lineamientos de la IA</h3>
<p class="muted">Ahora se configuran por paciente: abrí la ficha del paciente, pestaña <b>Ficha clínica</b>, y completá "Lineamientos de la IA para este paciente".</p></div>
<div class="card"><h3>Email</h3>
<p class="muted"><?= mail_modo() === 'smtp' ? 'Los emails a pacientes se envían desde <b>' . h(env('MAIL_USER')) . '</b>.' : 'El envío de emails todavía no está configurado. Completá los datos MAIL_* en el archivo .env.' ?></p>
</div>
<?php pie();
