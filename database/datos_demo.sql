USE atelier_nutricion;
INSERT INTO usuarios(id,nombre,email,password_hash,rol) VALUES
(1,'Dra. Demo','nutri@demo.com','$2y$10$QtgA5x5lX80U3tkl/rTcs.7MMzK8RAxsMP8qFmCbl5dbUngCCc9bi','nutricionista'),
(2,'Paciente Ficticio','paciente@demo.com','$2y$10$QtgA5x5lX80U3tkl/rTcs.7MMzK8RAxsMP8qFmCbl5dbUngCCc9bi','paciente');
INSERT INTO pacientes(id,usuario_id,nutricionista_id,altura_cm,objetivo,lineamientos) VALUES (1,2,1,170,'Bajar de peso de forma gradual','Priorizar proteínas magras, 5 comidas diarias, evitar ultraprocesados y bebidas azucaradas.');
INSERT INTO alimentos_excluidos(paciente_id,alimento) VALUES (1,'maní'),(1,'mariscos');
INSERT INTO consultas(paciente_id,fecha,peso_kg,notas) VALUES (1,'2026-09-01',82.5,'Primera consulta'),(1,'2026-10-01',80.9,'Buena adherencia'),(1,'2026-11-01',79.2,'Mejor energía');
INSERT INTO lineamientos(nutricionista_id,texto) VALUES (1,'Priorizar proteínas magras, 5 comidas diarias, evitar ultraprocesados y bebidas azucaradas.');
