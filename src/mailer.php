<?php
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailEx;

// 'smtp' = envío real; 'sin_config' = faltan datos en .env; 'log' solo si se pide expresamente (pruebas automáticas)
function mail_modo() {
    if (env('MAIL_MODO') === 'log') return 'log';
    return (env('MAIL_HOST') && env('MAIL_USER') && env('MAIL_PASS')) ? 'smtp' : 'sin_config';
}
// Devuelve [ok(bool), detalle(string)].
function enviar_email($to, $asunto, $cuerpo) {
    if (!validar_email($to)) return [false, 'Email de destino inválido'];
    if (mail_modo() === 'log') {
        @file_put_contents(__DIR__ . '/../storage/mail.log', date('c') . " PARA: $to | ASUNTO: $asunto\n$cuerpo\n---\n", FILE_APPEND);
        return [true, 'Registrado en el log'];
    }
    if (mail_modo() === 'sin_config') return [false, 'El envío de email no está configurado (completá MAIL_USER y MAIL_PASS en el archivo .env)'];
    $m = new PHPMailer(true);
    try {
        $m->isSMTP(); $m->Host = env('MAIL_HOST'); $m->Port = (int)env('MAIL_PORT', 587); $m->SMTPAuth = true;
        $m->Username = env('MAIL_USER'); $m->Password = str_replace(' ', '', (string)env('MAIL_PASS')); $m->Timeout = 10; $m->CharSet = 'UTF-8';
        $m->SMTPSecure = env('MAIL_SECURE', 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $m->setFrom(env('MAIL_FROM', env('MAIL_USER')), env('MAIL_FROM_NAME', 'Atelier In Nutrición'));
        if (env('MAIL_VERIFY_SSL') === '0') $m->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        $m->addAddress($to); $m->Subject = $asunto; $m->Body = $cuerpo;
        $m->send(); return [true, 'Enviado por SMTP'];
    } catch (MailEx $e) {
        @file_put_contents(__DIR__ . '/../storage/errores.log', date('c') . ' SMTP: ' . $e->getMessage() . "\n", FILE_APPEND);
        return [false, 'Fallo SMTP: ' . mb_substr($e->getMessage(), 0, 150)];
    }
}
// Notifica un plan al paciente. REGLA: solo planes APROBADOS. Registra el resultado en `notificaciones`.
function notificar_plan($pdo, $planId) {
    $s = $pdo->prepare('SELECT pl.estado, u.email, u.nombre FROM planes pl JOIN pacientes p ON p.id=pl.paciente_id JOIN usuarios u ON u.id=p.usuario_id WHERE pl.id=?');
    $s->execute([$planId]); $r = $s->fetch();
    if (!$r || !puede_enviar($r)) return [false, 'El plan no está aprobado: no se envía.'];
    [$ok, $det] = enviar_email($r['email'], 'Tu nuevo plan alimentario',
        "Hola {$r['nombre']},\n\nTu nutricionista aprobó tu nuevo plan alimentario. Ingresá al portal para verlo y descargarlo:\n" . url_base() . "/login.php\n");
    $pdo->prepare('INSERT INTO notificaciones(plan_id,canal,estado,detalle) VALUES(?,?,?,?)')->execute([$planId, 'email', $ok ? 'enviado' : 'fallido', $det]);
    return [$ok, $det];
}
