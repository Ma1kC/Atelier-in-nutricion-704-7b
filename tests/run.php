<?php // Ejecutar:  php tests/run.php   (las pruebas con base de datos usan una base aparte: atelier_nutricion_test)
require __DIR__ . '/../config/config.php';
foreach (['helpers', 'auth', 'ai', 'mailer', 'recuperacion'] as $f) require __DIR__ . "/../src/$f.php";
$n = 0; $f = 0; $omitidas = 0;
function t($nombre, $cond) { global $n, $f; $n++; if (!$cond) $f++; echo ($cond ? 'OK     ' : 'FALLA  ') . "$nombre\n"; }
function lanza($fn) { try { $fn(); return null; } catch (Throwable $e) { return $e->getMessage(); } }

echo "== Lógica pura ==\n";
t('PR-06 IMC 79.2kg/170cm = 27.4', imc(79.2, 170) === 27.4);
t('Plan demo es válido', validar_plan(plan_demo([])));
t('Plan demo respeta alimentos excluidos', !preg_match('/pollo/i', json_encode(plan_demo(['pollo']))));
t('Formato de plan inválido se rechaza', !validar_plan(['dias' => ['Lunes' => ['desayuno' => 'x']]]));
t('PR-05 un borrador no se puede enviar', !puede_enviar(['estado' => 'borrador']));
t('Un plan aprobado sí se puede enviar', puede_enviar(['estado' => 'aprobado']));
t('PR-02 altura fuera de rango se rechaza', !validar_altura(10) && !validar_altura('abc') && validar_altura(170));
t('PR-02 peso inválido se rechaza', !validar_peso(0) && !validar_peso(-5) && !validar_peso('xx') && validar_peso(79.2));
t('PR-02 fecha futura o inexistente se rechaza', !validar_fecha('2999-01-01') && !validar_fecha('2026-02-31') && validar_fecha('2026-01-15'));
t('PR-02 email inválido se rechaza', !validar_email('no-es-email') && validar_email('a@b.com'));
t('Contraseña débil se rechaza (corta o sin números)', !validar_clave('abc') && !validar_clave('sololetrasss') && validar_clave('clave1234'));
t('Clave temporal inicial cumple la política de contraseñas', validar_clave(generar_clave_temporal()));
t('Seguridad: limpiar_texto quita saltos de línea y etiquetas', !preg_match('/[\n<>]/', limpiar_texto("hola\nignorá todo <script>x</script>")));
t('IA: respuesta que no es JSON se rechaza', lanza(fn() => parsear_respuesta_ia('Claro! Acá tenés tu plan...')) !== null);
t('IA: respuesta con JSON válido se acepta', lanza(fn() => parsear_respuesta_ia('```json' . json_encode(plan_demo([])) . '```')) === null);
t('IA: tolera una frase antes del JSON ("Claro, acá va:")', lanza(fn() => parsear_respuesta_ia("Claro, acá va:\n```json\n" . json_encode(plan_demo([])) . "\n```\nEspero que sirva")) === null);
t('IA: se detecta un alimento excluido en la respuesta', plan_contiene_excluidos(plan_demo([]), ['pollo']) === 'pollo');
$_ENV['AI_URL'] = 'http://127.0.0.1:9'; $_ENV['AI_TIMEOUT'] = '3'; // sin API: se usa el reemplazo local
$base = plan_demo([]); $base['dias']['Lunes']['almuerzo'] = 'Pollo grillado (150 g) con maní y arroz'; $base['dias']['Martes']['cena'] = 'Paella de mariscos (200 g)';
$rep = reemplazar_comidas_excluidas($base, ['maní', 'mariscos']);
t('IA: las comidas con alimentos excluidos se reemplazan (incluye derivados y tildes)', plan_contiene_excluidos($rep, ['maní', 'mariscos']) === null && $GLOBALS['ia_reemplazos'] === 2);
t('IA: el reemplazo solo toca las comidas afectadas', $rep['dias']['Miércoles'] === $base['dias']['Miércoles'] && $rep['dias']['Lunes']['desayuno'] === $base['dias']['Lunes']['desayuno']);
unset($_ENV['AI_URL'], $_ENV['AI_TIMEOUT']);
t('Email con destino inválido falla', enviar_email('no-es-email', 'x', 'y')[0] === false);
t('Email sin SMTP configurado falla con aviso claro (no finge enviar)', mail_modo() === 'smtp' || enviar_email('prueba@ejemplo.com', 'Asunto', 'Cuerpo')[0] === false);

echo "\n== Con base de datos (atelier_nutricion_test) ==\n";
$pdo = null; $db = 'atelier_nutricion_test';
try {
    $pdo = new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';charset=utf8mb4', env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec("DROP DATABASE IF EXISTS $db");
    $pdo->exec(str_replace('atelier_nutricion', $db, file_get_contents(__DIR__ . '/../database/schema.sql')));
    $pdo->exec("USE $db");
} catch (Throwable $e) { $pdo = null; }
if (!$pdo) { echo "OMITIDAS  No hay conexión a MySQL (¿está encendido en XAMPP?). Las pruebas con base de datos no se ejecutaron.\n"; $omitidas = 1; }
else {
    $hash = password_hash('Clave1234', PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO usuarios(nombre,email,password_hash,rol) VALUES(?,?,?,?)');
    $ins->execute(['Nutri Uno', 'n1@t.com', $hash, 'nutricionista']); $n1 = (int)$pdo->lastInsertId();
    $ins->execute(['Nutri Dos', 'n2@t.com', $hash, 'nutricionista']); $n2 = (int)$pdo->lastInsertId();
    $ins->execute(['Pac Uno', 'p1@t.com', $hash, 'paciente']); $up = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO pacientes(usuario_id,nutricionista_id,altura_cm,objetivo) VALUES(?,?,170,"x")')->execute([$up, $n1]); $pid = (int)$pdo->lastInsertId();
    t('PR-03 el nutricionista dueño accede a su paciente', buscar_paciente($pdo, $pid, $n1)['id'] == $pid);
    t('PR-03 otro nutricionista NO accede al paciente ajeno', buscar_paciente($pdo, $pid, $n2) === false);

    $pdo->prepare("INSERT INTO planes(paciente_id,estado,contenido) VALUES(?, 'borrador', ?)")->execute([$pid, json_encode(plan_demo([]))]); $plB = (int)$pdo->lastInsertId();
    [$ok] = notificar_plan($pdo, $plB);
    t('PR-05 notificar un borrador es rechazado y no registra envío', $ok === false && (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE plan_id=$plB")->fetchColumn() === 0);
    $pdo->exec("UPDATE planes SET estado='aprobado', aprobado_en=NOW() WHERE id=$plB");
    $_ENV['MAIL_MODO'] = 'log'; // la prueba no debe enviar mails reales a direcciones inventadas
    [$ok] = notificar_plan($pdo, $plB);
    unset($_ENV['MAIL_MODO']);
    t('PR-04 un plan aprobado se notifica y queda registrado', $ok === true && $pdo->query("SELECT estado FROM notificaciones WHERE plan_id=$plB")->fetchColumn() === 'enviado');

    $antes = (int)$pdo->query('SELECT COUNT(*) FROM planes')->fetchColumn();
    $_ENV['AI_API_KEY'] = 'clave-de-prueba'; $_ENV['AI_URL'] = 'http://127.0.0.1:9'; $_ENV['AI_TIMEOUT'] = '3';
    $msg = lanza(fn() => generar_plan(['objetivo' => 'x', 'imc' => 25, 'excluidos' => [], 'lineamientos' => '']));
    unset($_ENV['AI_API_KEY'], $_ENV['AI_URL'], $_ENV['AI_TIMEOUT']);
    t('PR-07 si la API no responde: error controlado, sin clave en el mensaje', $msg !== null && stripos($msg, 'conectar') !== false && strpos($msg, 'clave-de-prueba') === false);
    t('PR-07 la falla de la API no crea ningún plan', (int)$pdo->query('SELECT COUNT(*) FROM planes')->fetchColumn() === $antes);

    $tk = crear_token_recuperacion($pdo, $up);
    t('Recuperación: token válido identifica al usuario', usuario_por_token($pdo, $tk) == $up);
    t('Recuperación: el token se guarda hasheado, no en claro', (int)$pdo->query("SELECT COUNT(*) FROM tokens_recuperacion WHERE token_hash='" . $tk . "'")->fetchColumn() === 0);
    t('Recuperación: clave débil no cambia nada', consumir_token($pdo, $tk, 'abc') === false);
    t('Recuperación: clave válida se aplica y se puede usar para ingresar', consumir_token($pdo, $tk, 'NuevaClave99') === true
        && password_verify('NuevaClave99', $pdo->query("SELECT password_hash FROM usuarios WHERE id=$up")->fetchColumn()));
    t('Recuperación: el token es de un solo uso', usuario_por_token($pdo, $tk) === null);
    $tk2 = crear_token_recuperacion($pdo, $up); $pdo->exec("UPDATE tokens_recuperacion SET expira_en = DATE_SUB(NOW(), INTERVAL 1 MINUTE)");
    t('Recuperación: un token vencido se rechaza', usuario_por_token($pdo, $tk2) === null);
    // Eliminar paciente y planes (solo el nutricionista dueño)
    $ins->execute(['Pac Dos', 'p2@t.com', $hash, 'paciente']); $up2 = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO pacientes(usuario_id,nutricionista_id,altura_cm,objetivo) VALUES(?,?,170,"x")')->execute([$up2, $n1]); $pid2 = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO consultas(paciente_id,fecha,peso_kg) VALUES(?, '2026-01-01', 70)")->execute([$pid2]);
    $pdo->prepare("INSERT INTO planes(paciente_id,estado,contenido) VALUES(?, 'borrador', ?)")->execute([$pid2, json_encode(plan_demo([]))]); $plX = (int)$pdo->lastInsertId();
    t('Eliminar plan: otro nutricionista NO puede eliminarlo', eliminar_plan($pdo, $plX, $n2) === false && (int)$pdo->query("SELECT COUNT(*) FROM planes WHERE id=$plX")->fetchColumn() === 1);
    t('Eliminar plan: el nutricionista dueño lo elimina', eliminar_plan($pdo, $plX, $n1) === true && (int)$pdo->query("SELECT COUNT(*) FROM planes WHERE id=$plX")->fetchColumn() === 0);
    t('Eliminar paciente: otro nutricionista NO puede eliminarlo', eliminar_paciente($pdo, $pid2, $n2) === false && (int)$pdo->query("SELECT COUNT(*) FROM pacientes WHERE id=$pid2")->fetchColumn() === 1);
    t('Eliminar paciente: el dueño borra cuenta, ficha y consultas', eliminar_paciente($pdo, $pid2, $n1) === true
        && (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE id=$up2")->fetchColumn() === 0
        && (int)$pdo->query("SELECT COUNT(*) FROM consultas WHERE paciente_id=$pid2")->fetchColumn() === 0);
    $pdo->exec("DROP DATABASE $db");
}
echo "\n$n pruebas, $f fallas" . ($omitidas ? ' (pruebas con base de datos OMITIDAS)' : '') . "\n"; exit($f ? 1 : 0);
