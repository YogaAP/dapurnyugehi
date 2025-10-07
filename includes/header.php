<?php 
require_once __DIR__ . '/../config/config.php'; 

// Mengatasi masalah pengalihan URL yang salah
$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
if (strpos($current_url, 'aichatbot/dapurnyugehi') !== false) {
    $correct_url = str_replace('aichatbot/dapurnyugehi', 'dapurnyugehi', $current_url);
    header("Location: " . $correct_url);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Configuración de Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#FF6B35',
                        'primary-dark': '#E85A2A',
                        secondary: '#2EC4B6',
                        'secondary-dark': '#20A99D',
                        accent: '#FFBF69',
                        danger: '#EF4444',
                        warning: '#F59E0B',
                        info: '#3B82F6',
                    },
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js para gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
    <!-- Script untuk mengatasi masalah pengalihan URL -->
    <script src="<?= SITE_URL ?>/fix_url.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Barra de navegación -->
    <?php if (isLoggedIn()): ?>
    <nav class="bg-primary text-white shadow-md">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-3">
                <div class="flex items-center">
                    <a href="<?= SITE_URL ?>" class="text-xl font-bold">Dapur Nyugehi</a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="<?= SITE_URL ?>/pages/pos/index.php" class="hover:text-gray-200">
                        <i class="fas fa-cash-register mr-1"></i> Kasir
                    </a>
                    <a href="<?= SITE_URL ?>/pages/inventory/index.php" class="hover:text-gray-200">
                        <i class="fas fa-boxes mr-1"></i> Inventory
                    </a>
                    <a href="<?= SITE_URL ?>/pages/products/index.php" class="hover:text-gray-200">
                        <i class="fas fa-hamburger mr-1"></i> Produk
                    </a>
                    <a href="<?= SITE_URL ?>/pages/recipes/index.php" class="hover:text-gray-200">
                        <i class="fas fa-utensils mr-1"></i> Resep
                    </a>
                    <a href="<?= SITE_URL ?>/pages/reports/index.php" class="hover:text-gray-200">
                        <i class="fas fa-chart-bar mr-1"></i> Laporan
                    </a>
                    <div class="relative group">
                        <button class="flex items-center hover:text-gray-200">
                            <i class="fas fa-user-circle mr-1"></i>
                            <?= $_SESSION['user_name'] ?? 'Pengguna' ?>
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-10 hidden group-hover:block">
                            <a href="<?= SITE_URL ?>/pages/auth/profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-user mr-2"></i> Profil
                            </a>
                            <a href="<?= SITE_URL ?>/pages/auth/logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Kontainer utama -->
    <div class="container mx-auto px-4 py-6">
        <!-- Menampilkan peringatan jika ada -->
        <?php $alert = getAlert(); ?>
        <?php if ($alert): ?>
        <div class="mb-4 p-4 rounded-md <?= $alert['type'] == 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
            <?= $alert['message'] ?>
        </div>
        <?php endif; ?>