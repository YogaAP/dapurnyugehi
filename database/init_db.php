<?php
// Script para inicializar la base de datos
require_once __DIR__ . '/../config/config.php';

// Función para ejecutar un archivo SQL
function executeSQLFile($filename) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    // Leer el archivo SQL
    $sql = file_get_contents($filename);
    
    // Ejecutar múltiples consultas
    if ($conn->multi_query($sql)) {
        echo "Archivo SQL ejecutado correctamente: $filename\n";
        
        // Consumir resultados para permitir más consultas
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
    } else {
        echo "Error al ejecutar el archivo SQL: " . $conn->error . "\n";
    }
    
    $conn->close();
}

// Ejecutar el archivo SQL principal
echo "Inicializando base de datos...\n";
executeSQLFile(__DIR__ . '/dapur_nyugehi.sql');

// Importar el menú
require_once __DIR__ . '/import_menu.php';

echo "\nBase de datos inicializada correctamente.\n";
?>