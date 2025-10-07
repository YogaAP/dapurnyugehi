<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Mengatasi masalah pengalihan URL yang salah
$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
if (strpos($current_url, 'aichatbot/dapurnyugehi') !== false) {
    $correct_url = str_replace('aichatbot/dapurnyugehi', 'dapurnyugehi', $current_url);
    header("Location: " . $correct_url);
    exit;
}

// Mengalihkan jika sudah terautentikasi
if (isLoggedIn()) {
    redirect('/pages/pos/index.php');
}

// Memproses formulir login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    // Validasi bidang
    if (empty($username) || empty($password)) {
        setAlert('error', 'Silakan lengkapi semua bidang');
    } else {
        // Mencari pengguna di database
        $sql = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
        $user = fetchOne($sql);
        
        if ($user && password_verify($password, $user['password'])) {
            // Memulai sesi
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            
            setAlert('success', 'Selamat datang ' . $user['name']);
            redirect('/pages/pos/index.php');
        } else {
            setAlert('error', 'Kredensial tidak valid');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?= SITE_NAME ?></title>
    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            light: '#4F46E5', /* indigo-600 */
                            DEFAULT: '#4338CA', /* indigo-700 */
                            dark: '#3730A3', /* indigo-800 */
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-indigo-50 to-blue-50 min-h-screen flex items-center justify-center p-4 font-sans">
    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md border border-gray-100 transition-all duration-300 hover:shadow-xl">
        <div class="text-center mb-8">
            <div class="inline-block p-4 bg-indigo-100 rounded-full mb-4">
                <i class="fas fa-utensils text-4xl text-primary"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Dapur Nyugehi</h1>
            <p class="text-gray-500 text-sm">Sistem POS & Manajemen Inventaris</p>
        </div>
        
        <!-- Mostrar alertas si existen -->
        <?php $alert = getAlert(); ?>
        <?php if ($alert): ?>
        <div class="mb-6 p-4 rounded-lg border <?= $alert['type'] == 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?> flex items-center">
            <i class="<?= $alert['type'] == 'success' ? 'fas fa-check-circle text-green-500' : 'fas fa-exclamation-circle text-red-500' ?> mr-3 text-lg"></i>
            <span class="text-sm font-medium"><?= $alert['message'] ?></span>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Nama Pengguna</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="username" name="username" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Masukkan nama pengguna Anda" required>
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Kata Sandi</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" id="password" name="password" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Masukkan kata sandi Anda" required>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-primary text-white py-3 px-4 rounded-lg hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary-light focus:ring-opacity-50 transition-all duration-200 font-medium shadow-md hover:shadow-lg flex items-center justify-center">
                <i class="fas fa-sign-in-alt mr-2"></i> Masuk
            </button>
        </form>
        
        <div class="mt-8 text-center text-sm text-gray-500">
            <p>&copy; <?= date('Y') ?> Dapur Nyugehi. Semua hak dilindungi undang-undang.</p>
        </div>
    </div>
</body>
</html>