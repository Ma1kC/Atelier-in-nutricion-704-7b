<?php // Ejecutar UNA vez: http://localhost/nutricion/setup.php (crea tablas y datos FICTICIOS)
require __DIR__ . '/config/config.php';
$pdo = new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';charset=utf8mb4', env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(file_get_contents(__DIR__ . '/database/schema.sql'));
if ($pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) exit('Ya está instalado.');
$hash = password_hash('demo1234', PASSWORD_DEFAULT);
$ins = $pdo->prepare('INSERT INTO usuarios(nombre,email,password_hash,rol) VALUES(?,?,?,?)');
$ins->execute(['Dra. Demo', 'nutri@demo.com', $hash, 'nutricionista']);
$ins->execute(['Paciente Ficticio', 'paciente@demo.com', $hash, 'paciente']);
$pdo->exec("INSERT INTO pacientes(usuario_id,nutricionista_id,altura_cm,objetivo) VALUES(2,1,170,'Bajar de peso de forma gradual')");
$pdo->exec("INSERT INTO alimentos_excluidos(paciente_id,alimento) VALUES(1,'maní'),(1,'mariscos')");
$pdo->exec("INSERT INTO consultas(paciente_id,fecha,peso_kg,notas) VALUES(1,'2026-09-01',82.5,'Primera consulta'),(1,'2026-10-01',80.9,'Buena adherencia'),(1,'2026-11-01',79.2,'Mejor energía')");
$pdo->exec("INSERT INTO lineamientos(nutricionista_id,texto) VALUES(1,'Priorizar proteínas magras, 5 comidas diarias, evitar ultraprocesados y bebidas azucaradas.')");
echo 'Instalación OK. <a href="login.php">Ir al login</a>';
