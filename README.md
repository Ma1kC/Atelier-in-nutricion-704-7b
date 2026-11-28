# ATELIER IN · Nutrición

Sistema web para nutricionistas: fichas de pacientes, consultas con evolución (peso e IMC), **borradores de plan semanal generados con IA** que el profesional revisa y aprueba, y envío al paciente por email. El paciente ve solo sus planes aprobados y puede descargarlos en PDF.

PHP 8 + PDO + MySQL (XAMPP). Sin frameworks.

## Instalación

1. Copiar el proyecto a `C:\xampp\htdocs\` (o la carpeta que uses) y encender **Apache** y **MySQL** en XAMPP.
2. Crear la base en phpMyAdmin (`http://localhost/phpmyadmin`, pestaña **Importar**): importar `database/schema.sql` y después `database/datos_demo.sql` (usuarios iniciales).
   - **Si ya tenías la base creada de una versión anterior:** no hace falta hacer nada, el sistema agrega solo las columnas y tablas que falten.
3. Copiar `.env.example` a `.env` y completar lo que haga falta (ver *Configuración*). Con XAMPP por defecto la base funciona sin tocar nada.
4. Entrar a `http://localhost/<carpeta>/login.php`.

Las rutas se detectan solas: funciona en una subcarpeta o en la raíz.

### Usuarios de demostración (clave `demo1234`)
- Nutricionista: `nutri@demo.com`
- Paciente: `paciente@demo.com`

Los pacientes que da de alta el nutricionista reciben la clave inicial **paciente1234** y deben cambiarla en su primer ingreso.

## Configuración (`.env`)

El archivo `.env` **nunca se sube al repositorio** (está en `.gitignore`). Usar `.env.example` como plantilla.

| Variable | Para qué |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Conexión a MySQL |
| `AI_API_KEY`, `AI_URL`, `AI_MODEL` | IA generativa (obligatoria para generar planes). Viene configurada para Groq (gratis); también sirve Anthropic u otra API tipo OpenAI cambiando `AI_URL` y `AI_MODEL`. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SECURE`, `MAIL_USER`, `MAIL_PASS`, `MAIL_FROM` | Datos del servidor SMTP |

**Email real con Gmail:** activar verificación en dos pasos, crear una *contraseña de aplicación* y usar `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_SECURE=tls`, `MAIL_USER` = tu email, `MAIL_PASS` = la contraseña de aplicación. Si en XAMPP aparece un error de certificado SSL, poné `MAIL_VERIFY_SSL=0`.

Desde **Configuración** (como nutricionista) hay un botón para *enviarte un email de verificación*.

## Qué hace

| Módulo | Detalle |
|---|---|
| Acceso | Login con email y contraseña (el sistema distingue nutricionista y paciente), recuperación de contraseña por email (token de un solo uso, vence en 1 h), cambio de clave obligatorio con clave temporal |
| Pacientes | Alta, ficha con altura, objetivo y alimentos excluidos |
| Consultas | Registro de peso y notas, IMC, gráfica de evolución, pantalla de detalle por consulta |
| Planes con IA | La IA genera un **borrador**; el sistema arma la consulta, valida el formato y rechaza respuestas con alimentos excluidos. Nada llega al paciente sin aprobación explícita |
| Envío | Email por SMTP (PHPMailer). "Aprobado" y "notificado" se registran por separado; pantalla de **estado de envío** con reintento |
| Portal del paciente | Plan vigente, historial de planes aprobados, evolución, impresión y descarga en PDF |

## Pruebas automatizadas

```
php tests/run.php
```

31 pruebas: lógica y validaciones, y (con MySQL encendido) aislamiento entre nutricionistas, aprobación y envío, falla de la API de IA, y recuperación de contraseña. Las pruebas con base de datos usan una base aparte (`atelier_nutricion_test`) que crean y borran solas; no tocan los datos reales.

## Seguridad

Contraseñas con `password_hash`; consultas preparadas (PDO); token CSRF en todos los formularios; salida escapada contra XSS; autorización por registro (un nutricionista solo accede a sus pacientes, planes y consultas); tokens de recuperación guardados hasheados; la clave de la IA y del SMTP viven solo en `.env` y no aparecen en mensajes ni logs; los datos del paciente viajan a la IA como datos delimitados, sin saltos de línea ni etiquetas, con la instrucción de ignorar órdenes dentro de ellos (mitigación de *prompt injection*).

## Estructura

```
config/        lectura de .env
src/           bootstrap, helpers/validaciones, auth, ai, mailer, recuperacion
nutricionista/ dashboard, paciente (pestañas), consulta, plan_editar, plan_generar, estado_envio, configuracion
paciente/      mi_plan, historial, evolucion
database/      schema.sql, datos_demo.sql, migracion_01.sql
vendor/        PHPMailer 6.9.3 (incluido, LGPL)
storage/       logs de ejecución (ignorados por git)
tests/         pruebas automatizadas
```

## Responsabilidades del equipo

_Completar: qué integración o módulo tiene a cargo cada integrante._

## Pendiente

Telegram y WhatsApp como canales adicionales; eliminación definitiva de pacientes; limitación de intentos de login.
