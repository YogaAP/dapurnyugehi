<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memeriksa apakah pengguna sudah terautentikasi
requireLogin();

// Mendapatkan data pengguna saat ini
$user_id = $_SESSION['user_id'];
$user = fetchOne("SELECT * FROM users WHERE id = '$user_id'");

if (!$user) {
    setAlert('error', 'Pengguna tidak ditemukan');
    redirect('/pages/pos/index.php');
}

// Memproses formulir pembaruan profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $username = sanitize($_POST['username']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi data
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Nama wajib diisi";
    }
    
    if (empty($username)) {
        $errors[] = "Nama pengguna wajib diisi";
    } elseif ($username !== $user['username']) {
        // Memeriksa apakah nama pengguna baru sudah ada
        $user_exists = fetchOne("SELECT id FROM users WHERE username = '$username' AND id != '$user_id'");
        if ($user_exists) {
            $errors[] = "Nama pengguna sudah digunakan";
        }
    }
    
    // Jika kata sandi baru disediakan, validasi
    if (!empty($new_password)) {
        // Memeriksa kata sandi saat ini
        if (empty($current_password)) {
            $errors[] = "Anda harus memberikan kata sandi saat ini";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "Kata sandi saat ini salah";
        }
        
        // Validasi kata sandi baru
        if (strlen($new_password) < 6) {
            $errors[] = "Kata sandi baru harus memiliki minimal 6 karakter";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Kata sandi tidak cocok";
        }
    }
    
    // Jika tidak ada kesalahan, perbarui profil
    if (empty($errors)) {
        // Menyiapkan kueri SQL
        $sql = "UPDATE users SET name = '$name', username = '$username'";
        
        // Memperbarui kata sandi jika yang baru disediakan
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql .= ", password = '$hashed_password'";
        }
        
        $sql .= " WHERE id = '$user_id'";
        
        if (executeQuery($sql)) {
            setAlert('success', 'Profil berhasil diperbarui');
            redirect('/pages/auth/profile.php');
        } else {
            setAlert('error', 'Gagal memperbarui profil');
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

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden transition-all duration-300 hover:shadow-xl">
        <div class="p-6 bg-gradient-to-r from-indigo-50 to-blue-50 border-b">
            <div class="flex items-center">
                <div class="p-3 bg-indigo-100 rounded-full mr-4">
                    <i class="fas fa-user-circle text-3xl text-primary"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Profil Saya</h1>
                    <p class="text-sm text-gray-500">Perbarui informasi pribadi Anda</p>
                </div>
            </div>
        </div>
        
        <!-- Mostrar alertas si existen -->
        <?php $alert = getAlert(); ?>
        <?php if ($alert): ?>
        <div class="mx-6 mt-6 p-4 rounded-lg border <?= $alert['type'] == 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?> flex items-center">
            <i class="<?= $alert['type'] == 'success' ? 'fas fa-check-circle text-green-500' : 'fas fa-exclamation-circle text-red-500' ?> mr-3 text-lg"></i>
            <span class="text-sm font-medium"><?= $alert['message'] ?></span>
        </div>
        <?php endif; ?>
        
        <form action="" method="POST" class="p-6">
            <div class="grid grid-cols-1 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400"></i>
                        </div>
                        <input type="text" id="name" name="name" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" value="<?= $user['name'] ?>" required>
                    </div>
                </div>
                
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Nama Pengguna</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-at text-gray-400"></i>
                        </div>
                        <input type="text" id="username" name="username" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" value="<?= $user['username'] ?>" required>
                    </div>
                </div>
                
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700 mb-2">Peran</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user-tag text-gray-400"></i>
                        </div>
                        <input type="text" id="role" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-600" value="<?= ucfirst($user['role']) ?>" readonly>
                    </div>
                </div>
                
                <div class="border-t pt-6 mt-2">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-key text-primary mr-3"></i>
                        <h2 class="text-lg font-semibold text-gray-800">Ubah Kata Sandi</h2>
                    </div>
                    <p class="text-sm text-gray-600 mb-4 ml-1">Biarkan bidang ini kosong jika Anda tidak ingin mengubah kata sandi Anda</p>
                    
                    <div class="space-y-5">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Kata Sandi Saat Ini</label>
                            <div class="relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <input type="password" id="current_password" name="current_password" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Masukkan kata sandi Anda saat ini">
                            </div>
                        </div>
                        
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">Kata Sandi Baru</label>
                            <div class="relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-key text-gray-400"></i>
                                </div>
                                <input type="password" id="new_password" name="new_password" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Masukkan kata sandi baru Anda">
                            </div>
                            <p class="text-xs text-gray-500 mt-2 ml-1">Kata sandi harus memiliki minimal 6 karakter</p>
                        </div>
                        
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-check-circle text-gray-400"></i>
                                </div>
                                <input type="password" id="confirm_password" name="confirm_password" class="block w-full pl-10 pr-3 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:border-primary-light transition-all duration-200" placeholder="Konfirmasi kata sandi baru Anda">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-4">
                    <a href="<?= SITE_URL ?>/pages/pos/index.php" class="px-5 py-3 border border-gray-200 rounded-lg hover:bg-gray-50 focus:outline-none transition-all duration-200 flex items-center justify-center">
                        <i class="fas fa-times mr-2"></i> Batal
                    </a>
                    <button type="submit" class="px-5 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary-light focus:ring-opacity-50 transition-all duration-200 shadow-md hover:shadow-lg flex items-center justify-center">
                        <i class="fas fa-save mr-2"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>