<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memverifikasi apakah pengguna sudah login
requireLogin();

// Proses formulir tambah produk baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    // Validasi data
    if (empty($name) || $price <= 0) {
        setAlert('error', 'Silakan lengkapi semua kolom dengan benar');
    } else {
        // Proses upload gambar jika ada
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = ROOT_PATH . '/assets/img/products/';
            
            // Buat direktori jika belum ada
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            // Pindahkan file yang diupload
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image = 'assets/img/products/' . $file_name;
            } else {
                setAlert('error', 'Gagal mengupload gambar');
            }
        }
        
        // Tambahkan produk baru ke database
        $data = [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id ?: null,
            'is_available' => $is_available
        ];
        
        if (!empty($image)) {
            $data['image'] = $image;
        }
        
        $result = insert('products', $data);
        
        if ($result) {
            setAlert('success', 'Produk baru berhasil ditambahkan');
        } else {
            setAlert('error', 'Gagal menambahkan produk');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/products/index.php');
}

// Proses formulir edit produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $id = intval($_POST['id']);
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    // Validasi data
    if (empty($name) || $price <= 0) {
        setAlert('error', 'Silakan lengkapi semua kolom dengan benar');
    } else {
        // Ambil data produk yang ada
        $product = fetchOne("SELECT * FROM products WHERE id = $id");
        
        if (!$product) {
            setAlert('error', 'Produk tidak ditemukan');
            redirect('/pages/products/index.php');
        }
        
        // Proses upload gambar jika ada
        $image = $product['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = ROOT_PATH . '/assets/img/products/';
            
            // Buat direktori jika belum ada
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            // Pindahkan file yang diupload
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                // Hapus gambar lama jika ada
                if (!empty($product['image']) && file_exists(ROOT_PATH . '/' . $product['image'])) {
                    unlink(ROOT_PATH . '/' . $product['image']);
                }
                
                $image = 'assets/img/products/' . $file_name;
            } else {
                setAlert('error', 'Gagal mengupload gambar');
            }
        }
        
        // Update produk di database
        $data = [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id ?: null,
            'is_available' => $is_available
        ];
        
        if (!empty($image)) {
            $data['image'] = $image;
        }
        
        $result = update('products', $data, "id = $id");
        
        if ($result) {
            setAlert('success', 'Produk berhasil diperbarui');
        } else {
            setAlert('error', 'Gagal memperbarui produk');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/products/index.php');
}

// Proses hapus produk
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Ambil data produk yang akan dihapus
    $product = fetchOne("SELECT * FROM products WHERE id = $id");
    
    if (!$product) {
        setAlert('error', 'Produk tidak ditemukan');
        redirect('/pages/products/index.php');
    }
    
    // Hapus gambar produk jika ada
    if (!empty($product['image']) && file_exists(ROOT_PATH . '/' . $product['image'])) {
        unlink(ROOT_PATH . '/' . $product['image']);
    }
    
    // Hapus produk dari database
    $result = delete('products', "id = $id");
    
    if ($result) {
        setAlert('success', 'Produk berhasil dihapus');
    } else {
        setAlert('error', 'Gagal menghapus produk');
    }
    
    redirect('/pages/products/index.php');
}

// Mengambil semua produk
$products = fetchAll("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name");

// Mengambil semua kategori untuk dropdown
$categories = fetchAll("SELECT * FROM categories ORDER BY name");

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Manajemen Produk</h1>
        <div class="flex space-x-3">
            <a href="categories.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-all duration-200 flex items-center">
                <i class="fas fa-folder mr-2"></i> Kelola Kategori
            </a>
            <button id="add-product-btn" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary-dark transition-all duration-200 flex items-center">
                <i class="fas fa-plus mr-2"></i> Tambah Produk
            </button>
        </div>
    </div>
    
    <!-- Tabel Produk -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8 border border-gray-100">
        <div class="p-5 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-800">Daftar Produk</h2>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="searchProduct" class="pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Cari produk...">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm uppercase">
                        <th class="py-4 px-6 text-left font-semibold">Gambar</th>
                        <th class="py-4 px-6 text-left font-semibold">Nama</th>
                        <th class="py-4 px-6 text-left font-semibold">Kategori</th>
                        <th class="py-4 px-6 text-left font-semibold">Harga</th>
                        <th class="py-4 px-6 text-left font-semibold">Status</th>
                        <th class="py-4 px-6 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" class="py-8 px-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-utensils text-4xl text-gray-300 mb-3"></i>
                                <p>Tidak ada produk yang terdaftar</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150" data-product-name="<?= strtolower($product['name']) ?>">
                            <td class="py-4 px-6">
                                <?php if (!empty($product['image']) && file_exists(ROOT_PATH . '/' . $product['image'])): ?>
                                <img src="<?= SITE_URL . '/' . $product['image'] ?>" alt="<?= $product['name'] ?>" class="w-16 h-16 object-cover rounded-lg shadow-sm">
                                <?php else: ?>
                                <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400 text-2xl"></i>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6 font-medium text-gray-800"><?= $product['name'] ?></td>
                            <td class="py-4 px-6 text-gray-600"><?= $product['category_name'] ?? '-' ?></td>
                            <td class="py-4 px-6 font-medium"><?= formatCurrency($product['price']) ?></td>
                            <td class="py-4 px-6">
                                <?php if ($product['is_available']): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-200 shadow-sm">
                                    <i class="fas fa-check-circle mr-1"></i> Tersedia
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 border border-red-200 shadow-sm">
                                    <i class="fas fa-times-circle mr-1"></i> Tidak Tersedia
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center space-x-3">
                                    <button 
                                        onclick="openEditProductModal(<?= $product['id'] ?>, '<?= addslashes($product['name']) ?>', '<?= addslashes($product['description'] ?? '') ?>', <?= $product['price'] ?>, <?= $product['category_id'] ?? 'null' ?>, <?= $product['is_available'] ? 'true' : 'false' ?>, '<?= $product['image'] ?? '' ?>');"
                                        class="text-blue-600 hover:text-blue-800 focus:outline-none transition-colors duration-200 bg-blue-100 bg-opacity-20 hover:bg-opacity-30 p-2 rounded-lg" 
                                        title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="index.php?action=delete&id=<?= $product['id'] ?>" 
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?');"
                                       class="text-red-600 hover:text-red-800 focus:outline-none transition-colors duration-200 bg-red-100 bg-opacity-20 hover:bg-opacity-30 p-2 rounded-lg" 
                                       title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal Tambah Produk -->
    <div id="product-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden" style="display: none;">
        <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="modal-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800" id="modal-title">Tambah Produk Baru</h3>
                <button type="button" id="close-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" id="product-form" enctype="multipart/form-data">
                <input type="hidden" name="add_product" value="1">
                
                <!-- Nama Produk -->
                <div class="mb-5">
                    <label for="name" class="block text-gray-700 font-medium mb-2">Nama Produk</label>
                    <input type="text" id="name" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
                </div>
                
                <!-- Deskripsi -->
                <div class="mb-5">
                    <label for="description" class="block text-gray-700 font-medium mb-2">Deskripsi (opsional)</label>
                    <textarea id="description" name="description" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" placeholder="Deskripsi produk"></textarea>
                </div>
                
                <!-- Harga dan Kategori -->
                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div>
                        <label for="price" class="block text-gray-700 font-medium mb-2">Harga</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
                    </div>
                    <div>
                        <label for="category_id" class="block text-gray-700 font-medium mb-2">Kategori</label>
                        <select id="category_id" name="category_id" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Gambar -->
                <div class="mb-5">
                    <label for="image" class="block text-gray-700 font-medium mb-2">Gambar Produk (opsional)</label>
                    <input type="file" id="image" name="image" accept="image/*" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Format yang didukung: JPG, PNG, GIF. Ukuran maksimal: 2MB</p>
                </div>
                
                <!-- Status Ketersediaan -->
                <div class="mb-5">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_available" class="form-checkbox h-5 w-5 text-green-600" checked>
                        <span class="ml-2 text-gray-700">Produk tersedia untuk dijual</span>
                    </label>
                </div>
                
                <!-- Tombol aksi -->
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" id="cancel-product" class="bg-gray-100 text-gray-700 py-2 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-green-600 text-white py-2 px-5 rounded-lg hover:bg-green-700 transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit Produk -->
    <div id="edit-product-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden" style="display: none;">
        <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="edit-modal-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800" id="edit-modal-title">Edit Produk</h3>
                <button type="button" id="close-edit-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="edit-product-form" enctype="multipart/form-data">
                <input type="hidden" name="edit_product" value="1">
                <input type="hidden" id="edit_id" name="id">
                
                <!-- Nama Produk -->
                <div class="mb-5">
                    <label for="edit_name" class="block text-gray-700 font-medium mb-2">Nama Produk</label>
                    <input type="text" id="edit_name" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                </div>
                
                <!-- Deskripsi -->
                <div class="mb-5">
                    <label for="edit_description" class="block text-gray-700 font-medium mb-2">Deskripsi (opsional)</label>
                    <textarea id="edit_description" name="description" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Deskripsi produk"></textarea>
                </div>
                
                <!-- Harga dan Kategori -->
                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div>
                        <label for="edit_price" class="block text-gray-700 font-medium mb-2">Harga</label>
                        <input type="number" id="edit_price" name="price" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                    </div>
                    <div>
                        <label for="edit_category_id" class="block text-gray-700 font-medium mb-2">Kategori</label>
                        <select id="edit_category_id" name="category_id" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Gambar -->
                <div class="mb-5">
                    <label for="edit_image" class="block text-gray-700 font-medium mb-2">Gambar Produk (opsional)</label>
                    <div id="current_image_container" class="mb-2 hidden">
                        <p class="text-sm text-gray-600 mb-1">Gambar saat ini:</p>
                        <div class="flex items-center">
                            <img id="current_image_preview" src="" alt="Current Image" class="w-16 h-16 object-cover rounded-lg shadow-sm mr-2">
                            <span id="current_image_name" class="text-sm text-gray-600"></span>
                        </div>
                    </div>
                    <input type="file" id="edit_image" name="image" accept="image/*" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Format yang didukung: JPG, PNG, GIF. Ukuran maksimal: 2MB</p>
                </div>
                
                <!-- Status Ketersediaan -->
                <div class="mb-5">
                    <label class="flex items-center">
                        <input type="checkbox" id="edit_is_available" name="is_available" class="form-checkbox h-5 w-5 text-blue-600">
                        <span class="ml-2 text-gray-700">Produk tersedia untuk dijual</span>
                    </label>
                </div>
                
                <!-- Tombol aksi -->
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" id="cancel-edit-product" class="bg-gray-100 text-gray-700 py-2 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-5 rounded-lg hover:bg-blue-700 transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit Produk (Lama - untuk dihapus) -->
    <div id="editProductModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all duration-300 scale-95 opacity-0 modal-content-edit">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Edit Produk</h3>
                <button type="button" id="closeEditProductModal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="p-5">
                    <input type="hidden" name="edit_product" value="1">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div class="mb-4">
                        <label for="edit_name" class="block text-gray-700 font-medium mb-2">Nama Produk</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-utensils text-gray-400"></i>
                            </div>
                            <input type="text" id="edit_name" name="name" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_description" class="block text-gray-700 font-medium mb-2">Deskripsi (opsional)</label>
                        <div class="relative">
                            <div class="absolute top-3 left-3">
                                <i class="fas fa-align-left text-gray-400"></i>
                            </div>
                            <textarea id="edit_description" name="description" rows="3" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm" placeholder="Deskripsi produk"></textarea>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="edit_price" class="block text-gray-700 font-medium mb-2">Harga</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-tag text-gray-400"></i>
                                </div>
                                <input type="number" id="edit_price" name="price" step="0.01" min="0" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm" required>
                            </div>
                        </div>
                        
                        <div>
                            <label for="edit_category_id" class="block text-gray-700 font-medium mb-2">Kategori</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-folder text-gray-400"></i>
                                </div>
                                <select id="edit_category_id" name="category_id" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm appearance-none">
                                    <option value="">Pilih kategori</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-chevron-down text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_image" class="block text-gray-700 font-medium mb-2">Gambar Produk (opsional)</label>
                        <div id="current_image_container" class="mb-2 hidden">
                            <p class="text-sm text-gray-600 mb-1">Gambar saat ini:</p>
                            <div class="flex items-center">
                                <img id="current_image_preview" src="" alt="Current Image" class="w-16 h-16 object-cover rounded-lg shadow-sm mr-2">
                                <span id="current_image_name" class="text-sm text-gray-600"></span>
                            </div>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-image text-gray-400"></i>
                            </div>
                            <input type="file" id="edit_image" name="image" accept="image/*" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm">
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Format yang didukung: JPG, PNG, GIF. Ukuran maksimal: 2MB</p>
                    </div>
                    
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" id="edit_is_available" name="is_available" class="form-checkbox h-5 w-5 text-blue-600">
                            <span class="ml-2 text-gray-700">Produk tersedia untuk dijual</span>
                        </label>
                    </div>
                </div>
                
                <div class="p-5 bg-gray-50 flex justify-end rounded-b-xl gap-3">
                    <button type="button" id="cancelEditProductModal" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-3 px-5 rounded-lg hover:bg-blue-700 transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script khusus halaman -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    
    // Elemen modal tambah produk
    const productModal = document.getElementById('product-modal');
    const productModalContent = document.getElementById('modal-content');
    const productForm = document.getElementById('product-form');
    
    // Elemen modal edit produk
    const editProductModal = document.getElementById('edit-product-modal');
    const editProductModalContent = document.getElementById('edit-modal-content');
    const editProductForm = document.getElementById('edit-product-form');
    
    console.log('Modal elements:', {
        productModal: productModal,
        productModalContent: productModalContent,
        editProductModal: editProductModal,
        editProductModalContent: editProductModalContent
    });
    
    // Tombol-tombol
    const addProductBtn = document.getElementById('add-product-btn');
    const closeProductModalBtn = document.getElementById('close-modal');
    const cancelProductBtn = document.getElementById('cancel-product');
    
    // Tombol-tombol edit
    const closeEditProductModalBtn = document.getElementById('close-edit-modal');
    const cancelEditProductBtn = document.getElementById('cancel-edit-product');
    
    console.log('Buttons:', {
        addProductBtn: addProductBtn
    });
    
    // Fungsi untuk membuka modal tambah produk
    function openAddProductModal() {
        productForm.reset();
        
        // Tampilkan modal dengan animasi dan style inline
        productModal.classList.remove('hidden');
        productModal.style.display = 'flex';
        setTimeout(() => {
            productModalContent.classList.remove('scale-95', 'opacity-0');
            productModalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        console.log('Modal tambah produk dibuka');
    }
    
    // Fungsi untuk menutup modal tambah produk
    function closeProductModal() {
        productModalContent.classList.remove('scale-100', 'opacity-100');
        productModalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            productModal.classList.add('hidden');
            productModal.style.display = 'none';
        }, 300);
    }
    
    // Fungsi untuk membuka modal edit produk (global)
    window.openEditProductModal = function(id, name, description, price, category_id, is_available, image) {
        // Set nilai form
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_description').value = description || '';
        document.getElementById('edit_price').value = price;
        
        // Set kategori
        const categorySelect = document.getElementById('edit_category_id');
        if (category_id) {
            categorySelect.value = category_id;
        } else {
            categorySelect.selectedIndex = 0;
        }
        
        // Set status ketersediaan
        document.getElementById('edit_is_available').checked = is_available;
        
        // Tampilkan gambar saat ini jika ada
        const currentImageContainer = document.getElementById('current_image_container');
        const currentImagePreview = document.getElementById('current_image_preview');
        const currentImageName = document.getElementById('current_image_name');
        
        if (image) {
            currentImageContainer.classList.remove('hidden');
            currentImagePreview.src = '<?= SITE_URL ?>/' + image;
            
            // Ambil nama file dari path
            const fileName = image.split('/').pop();
            currentImageName.textContent = fileName;
        } else {
            currentImageContainer.classList.add('hidden');
        }
        
        // Tampilkan modal dengan animasi
        editProductModal.classList.remove('hidden');
        editProductModal.style.display = 'flex';
        setTimeout(() => {
            editProductModalContent.classList.remove('scale-95', 'opacity-0');
            editProductModalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        console.log('Modal edit produk dibuka');
    }
    
    // Fungsi untuk menutup modal edit produk
    function closeEditProductModal() {
        editProductModalContent.classList.remove('scale-100', 'opacity-100');
        editProductModalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            editProductModal.classList.add('hidden');
            editProductModal.style.display = 'none';
        }, 300);
    }
    
    // Event listener untuk tombol tambah produk
    console.log('Tombol tambah produk:', addProductBtn);
    addProductBtn.addEventListener('click', function(e) {
        console.log('Tombol tambah produk diklik');
        openAddProductModal();
    });
    
    // Event listener untuk tombol tutup modal tambah produk
    closeProductModalBtn.addEventListener('click', closeProductModal);
    cancelProductBtn.addEventListener('click', closeProductModal);
    
    // Event listener untuk tombol tutup modal edit produk
    closeEditProductModalBtn.addEventListener('click', closeEditProductModal);
    cancelEditProductBtn.addEventListener('click', closeEditProductModal);
    
    // Menutup modal saat mengklik di luar
    window.addEventListener('click', function(event) {
        if (event.target === productModal) {
            closeProductModal();
        }
        if (event.target === editProductModal) {
            closeEditProductModal();
        }
    });
    
    // Event listener untuk form submit tambah produk
    productForm.addEventListener('submit', function(e) {
        // Validasi form di sini jika diperlukan
        const productName = document.getElementById('name').value;
        if (!productName) {
            e.preventDefault();
            alert('Silakan isi nama produk');
            return;
        }
    });
    
    // Event listener untuk form submit edit produk
    editProductForm.addEventListener('submit', function(e) {
        // Validasi form di sini jika diperlukan
        const productName = document.getElementById('edit_name').value;
        if (!productName) {
            e.preventDefault();
            alert('Silakan isi nama produk');
            return;
        }
    });
    
    // Fungsi pencarian produk
    const searchInput = document.getElementById('searchProduct');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr[data-product-name]');
            
            rows.forEach(row => {
                const productName = row.getAttribute('data-product-name');
                if (productName.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>