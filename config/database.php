<?php
// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Ubah sesuai konfigurasi lokal
define('DB_PASS', ''); // Ubah sesuai konfigurasi lokal
define('DB_NAME', 'dapur_nyugehi');

// Inisialisasi variabel global koneksi database
global $db;
$db = null;

// Koneksi ke database
function connectDB() {
    global $db;
    
    // Jika koneksi sudah ada, gunakan yang sudah ada
    if ($db !== null && !$db->connect_error) {
        return $db;
    }
    
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Verifikasi koneksi
    if ($db->connect_error) {
        die("Kesalahan koneksi: " . $db->connect_error);
    }
    
    // Mengatur charset
    $db->set_charset("utf8");
    
    return $db;
}

// Fungsi untuk menjalankan query
function query($sql) {
    global $db;
    $db = connectDB();
    $result = $db->query($sql);
    return $result;
}

// Función para obtener un solo registro
function fetchOne($sql) {
    $result = query($sql);
    return $result->fetch_assoc();
}

// Función para obtener múltiples registros
function fetchAll($sql) {
    $result = query($sql);
    $rows = [];
    
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    
    return $rows;
}

// Fungsi untuk menyisipkan data
function insert($table, $data) {
    global $db;
    $db = connectDB();
    
    $columns = implode(", ", array_keys($data));
    $values = "'" . implode("', '", array_map([$db, 'real_escape_string'], array_values($data))) . "'";
    
    $sql = "INSERT INTO $table ($columns) VALUES ($values)";
    $result = $db->query($sql);
    
    $insertId = $db->insert_id;
    
    return $insertId;
}

// Fungsi untuk memperbarui data
function update($table, $data, $where) {
    global $db;
    $db = connectDB();
    
    $set = [];
    foreach ($data as $column => $value) {
        $set[] = "$column = '" . $db->real_escape_string($value) . "'";
    }
    
    $sql = "UPDATE $table SET " . implode(", ", $set) . " WHERE $where";
    $result = $db->query($sql);
    
    $affectedRows = $db->affected_rows;
    
    return $affectedRows;
}

// Fungsi untuk menghapus data
function delete($table, $where) {
    global $db;
    $db = connectDB();
    
    $sql = "DELETE FROM $table WHERE $where";
    $result = $db->query($sql);
    
    $affectedRows = $db->affected_rows;
    
    return $affectedRows;
}
?>