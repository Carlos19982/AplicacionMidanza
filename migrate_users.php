<?php
require_once 'db.php';

try {
    echo "Iniciando migración...\n";

    // Add nombre column if it doesn't exist
    $sql = "SHOW COLUMNS FROM usuarios LIKE 'nombre'";
    $stmt = $pdo->query($sql);
    
    if ($stmt->rowCount() == 0) {
        echo "Agregando columna 'nombre' a la tabla 'usuarios'...\n";
        $pdo->exec("ALTER TABLE usuarios ADD COLUMN nombre VARCHAR(100) DEFAULT 'Usuario' AFTER password");
        echo "Columna agregada.\n";
    } else {
        echo "La columna 'nombre' ya existe.\n";
    }

    // Update existing admin user name
    echo "Actualizando nombre del administrador...\n";
    $pdo->exec("UPDATE usuarios SET nombre = 'Administrador' WHERE username = 'admin'");
    
    echo "Migración completada con éxito.\n";

} catch (PDOException $e) {
    echo "Error en la migración: " . $e->getMessage() . "\n";
}
?>
