-- Para quien YA tiene la base creada: agrega recuperación de contraseña y cambio de clave obligatorio.
USE atelier_nutricion;
ALTER TABLE usuarios ADD COLUMN debe_cambiar_clave TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS tokens_recuperacion(id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL, token_hash CHAR(64) NOT NULL, expira_en DATETIME NOT NULL, usado TINYINT(1) NOT NULL DEFAULT 0, INDEX(token_hash), FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE);
