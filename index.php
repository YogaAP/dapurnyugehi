<?php
// Incluir archivo de configuración
require_once 'config/config.php';

// Mengatasi masalah pengalihan URL yang salah
$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
if (strpos($current_url, 'aichatbot/dapurnyugehi') !== false) {
    $correct_url = str_replace('aichatbot/dapurnyugehi', 'dapurnyugehi', $current_url);
    header("Location: " . $correct_url);
    exit;
}

// Redireccionar a la página principal del POS si el usuario está autenticado
if (isLoggedIn()) {
    redirect('/pages/pos/index.php');
} else {
    redirect('/pages/auth/login.php');
}
?>