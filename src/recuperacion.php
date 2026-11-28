<?php
// Recuperación de contraseña: el token se guarda hasheado (sha256), vence en 1 hora y es de un solo uso.
function crear_token_recuperacion($pdo, $userId) {
    $pdo->prepare('DELETE FROM tokens_recuperacion WHERE usuario_id=?')->execute([$userId]);
    $token = bin2hex(random_bytes(24));
    $pdo->prepare('INSERT INTO tokens_recuperacion(usuario_id,token_hash,expira_en) VALUES(?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))')->execute([$userId, hash('sha256', $token)]);
    return $token;
}
function usuario_por_token($pdo, $token) {
    $s = $pdo->prepare('SELECT usuario_id FROM tokens_recuperacion WHERE token_hash=? AND usado=0 AND expira_en > NOW()');
    $s->execute([hash('sha256', (string)$token)]);
    return $s->fetchColumn() ?: null;
}
function consumir_token($pdo, $token, $nuevaClave) {
    $uid = usuario_por_token($pdo, $token);
    if (!$uid || !validar_clave($nuevaClave)) return false;
    $pdo->prepare('UPDATE usuarios SET password_hash=?, debe_cambiar_clave=0 WHERE id=?')->execute([password_hash($nuevaClave, PASSWORD_DEFAULT), $uid]);
    $pdo->prepare('UPDATE tokens_recuperacion SET usado=1 WHERE usuario_id=?')->execute([$uid]);
    return true;
}
