<?php
// Configuración general del sistema

// Información del sitio
define('SITE_NAME', 'Dapur Nyugehi - POS & Inventory');
define('SITE_URL', 'http://localhost/dapurnyugehi');

// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('ASSETS_URL', SITE_URL . '/assets');

// Configuración de zona horaria
date_default_timezone_set('Asia/Jakarta');

// Configuración de sesión
session_start();

// Incluir archivo de base de datos
require_once ROOT_PATH . '/config/database.php';

// Función para redireccionar
function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit;
}

// Función para mostrar mensajes de alerta
function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Función para obtener y limpiar mensajes de alerta
function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

// Fungsi untuk memeriksa apakah pengguna sudah terautentikasi
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk memeriksa apakah pengguna memiliki peran tertentu
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == $role;
}

// Fungsi untuk melindungi halaman yang memerlukan autentikasi
function requireLogin() {
    if (!isLoggedIn()) {
        setAlert('error', 'Anda harus masuk untuk mengakses halaman ini');
        redirect('/pages/auth/login.php');
    }
}

// Fungsi untuk melindungi halaman yang memerlukan peran tertentu
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        setAlert('error', 'Anda tidak memiliki izin untuk mengakses halaman ini');
        redirect('/');
    }
}

// Fungsi untuk memformat mata uang
function formatCurrency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Fungsi untuk memformat tanggal
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Fungsi untuk memformat tanggal dan waktu
function formatDateTime($datetime) {
    if ($datetime === null || $datetime === '') {
        return '-';
    }
    return date('d/m/Y H:i', strtotime($datetime));
}


?>