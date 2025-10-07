<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Mengalihkan jika pengguna sudah terautentikasi
if (isLoggedIn()) {
    redirect('/pages/pos/index.php');
}

// Memproses formulir pendaftaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = sanitize($_POST['role']);
    
    // Validasi data
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Nama wajib diisi";
    }
    
    if (empty($username)) {
        $errors[] = "Nama pengguna wajib diisi";
    } else {
        // Memeriksa apakah nama pengguna sudah ada
        $user_exists = fetchOne("SELECT id FROM users WHERE username = '$username'");
        if ($user_exists) {
            $errors[] = "Nama pengguna sudah digunakan";
        }
    }
    
    if (empty($password)) {
        $errors[] = "Kata sandi wajib diisi";
    } elseif (strlen($password) < 6) {
        $errors[] = "Kata sandi harus memiliki minimal 6 karakter";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Kata sandi tidak cocok";
    }
    
    if (empty($role) || !in_array($role, ['admin', 'cashier'])) {
        $errors[] = "Peran tidak valid";
    }
    
    // Si no hay errores, registrar al usuario
    if (empty($errors)) {
        $id = generateUniqueId();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (id, name, username, password, role, created_at) 
                VALUES ('$id', '$name', '$username', '$hashed_password', '$role', NOW())";
        
        if (executeQuery($sql)) {
            setAlert('success', 'Pengguna berhasil terdaftar');
            redirect('/pages/auth/login.php');
        } else {
            setAlert('error', 'Gagal mendaftarkan pengguna');
        }
    } else {
        // Mostrar errores
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
}

// Incluir header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="flex items-center justify-center min-h-screen bg-gradient-to-br from-indigo-50 to-blue-50 p-4 font-sans">
    <div class="w-full max-w-md p-8 bg-white rounded-xl shadow-lg border border-gray-100 transition-all duration-300 hover:shadow-xl">
        <div class="text-center mb-8">
            <div class="inline-block p-4 bg-indigo-100 rounded-full mb-4">
                <i class="fas fa-user-plus text-4xl text-primary"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Pendaftaran Pengguna</h1>
            <p class="text-gray-500 text-sm">Buat akun baru di sistem</p>
        </div>
        
        <!-- Mostrar alertas si existen -->
        <?php $alert = getAlert(); ?>
        <?php if ($alert): ?>
        <div class="mb-6 p-4 rounded-lg border <?= $alert['type'] == 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?> flex items-center">
            <i class="<?= $alert['type'] == 'success' ? 'fas fa-check-circle text-green-500' : 'fas fa-exclamation-circle text-red-500' ?> mr-3 text-lg"></i>
            <span class="text-sm font-medium"><?= $alert['message'] ?></span>
        </div>
        <?php endif; ?>
        
        <form action="" method="POST" class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="name" name="name" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" value="<?= $_POST['name'] ?? '' ?>" placeholder="Masukkan nama lengkap Anda" required>
                </div>
            </div>
            
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Nama Pengguna</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-at text-gray-400"></i>
                    </div>
                    <input type="text" id="username" name="username" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" value="<?= $_POST['username'] ?? '' ?>" placeholder="Masukkan nama pengguna Anda" required>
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
                <p class="text-xs text-gray-500 mt-2 ml-1">Kata sandi harus memiliki minimal 6 karakter</p>
            </div>
            
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Kata Sandi</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-check-circle text-gray-400"></i>
                    </div>
                    <input type="password" id="confirm_password" name="confirm_password" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Konfirmasi kata sandi Anda" required>
                </div>
            </div>
            
            <div>
                <label for="role" class="block text-sm font-medium text-gray-700 mb-2">Peran</label>
                <div class="relative rounded-md shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-user-tag text-gray-400"></i>
                    </div>
                    <select id="role" name="role" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200 appearance-none" required>
                        <option value="">Pilih peran</option>
                        <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
                        <option value="cashier" <?= (isset($_POST['role']) && $_POST['role'] === 'cashier') ? 'selected' : '' ?>>Kasir</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <button type="submit" class="w-full bg-primary text-white py-3 px-4 rounded-lg hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary-light focus:ring-opacity-50 transition-all duration-200 font-medium shadow-md hover:shadow-lg flex items-center justify-center">
                    <i class="fas fa-user-plus mr-2"></i> Daftar Pengguna
                </button>
            </div>
            
            <div class="text-center mt-6">
                <p class="text-sm text-gray-600">
                    Sudah memiliki akun? <a href="login.php" class="text-primary-light font-medium hover:text-primary transition-colors duration-200">Masuk</a>
                </p>
            </div>
        </form>
        
        <div class="mt-8 text-center text-sm text-gray-500">
            <p>&copy; <?= date('Y') ?> Dapur Nyugehi. Semua hak dilindungi undang-undang.</p>
        </div>
    </div>
</div>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>