# ATELIER IN · Nutrición (demo)
Sistema web de gestión nutricional con borradores de plan por IA. PHP + PDO + MySQL (XAMPP).

## Instalación
1. Copiar la carpeta a `C:\xampp\htdocs\nutricion` y activar Apache y MySQL.
2. Las rutas se detectan solas: funciona en `htdocs/nutricion` (http://localhost/nutricion/login.php) o en la raíz.
3. `.env` ya viene con valores XAMPP por defecto. `AI_API_KEY` es opcional (sin clave se usa un generador DEMO local).
4. Abrir `/setup.php` UNA vez (crea la base y datos ficticios), luego `/login.php`.

## Usuarios DEMO (clave `demo1234`)
- Nutricionista: nutri@demo.com · Paciente: paciente@demo.com

## Estado vs. documento
Implementado: login por roles (RF-10), fichas y alimentos excluidos (RF-01), consultas + IMC + gráficas (RF-02/07), lineamientos (RF-03), borrador IA validado (RF-04), edición y aprobación (RF-05), email con registro de resultado (RF-06), portal paciente solo con planes aprobados (RF-08), impresión (RF-09), CSRF, hash de claves, consultas preparadas.
Pendiente: recuperación de contraseña, PHPMailer/SMTP real, Telegram/WhatsApp, historial de planes del paciente, tests con base de datos (PR-01 a PR-04, PR-07).

## Pruebas
`php tests/run.php`
