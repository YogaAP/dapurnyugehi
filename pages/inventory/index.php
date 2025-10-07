<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memverifikasi apakah pengguna sudah login
requireLogin();

// Proses formulir tambah bahan baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_ingredient'])) {
    $name = sanitize($_POST['name']);
    $unit = sanitize($_POST['unit']);
    $stock = floatval($_POST['stock']);
    $min_stock = floatval($_POST['min_stock']);
    $purchase_price = floatval($_POST['purchase_price']);
    
    // Validasi data
    if (empty($name) || empty($unit) || $min_stock < 0 || $purchase_price <= 0) {
        setAlert('error', 'Silakan lengkapi semua kolom dengan benar');
    } else {
        // Memulai transaksi
        $conn = connectDB();
        mysqli_begin_transaction($conn);
        
        try {
            // Tambahkan bahan baru ke database
            $sql = "INSERT INTO ingredients (name, unit, stock, min_stock, purchase_price) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssddd", $name, $unit, $stock, $min_stock, $purchase_price);
            mysqli_stmt_execute($stmt);
            
            // Konfirmasi transaksi
            mysqli_commit($conn);
            setAlert('success', 'Bahan baru berhasil ditambahkan');
            
        } catch (Exception $e) {
            // Membatalkan transaksi jika terjadi kesalahan
            mysqli_rollback($conn);
            setAlert('error', 'Kesalahan saat menambahkan bahan: ' . $e->getMessage());
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/inventory/index.php');
}

// Proses formulir restock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restock'])) {
    $ingredient_id = intval($_POST['ingredient_id']);
    $supplier_id = intval($_POST['supplier_id']);
    $quantity = floatval($_POST['quantity']);
    $purchase_price = floatval($_POST['purchase_price']);
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validasi data
    if ($ingredient_id <= 0 || $supplier_id <= 0 || $quantity <= 0 || $purchase_price <= 0) {
        setAlert('error', 'Silakan lengkapi semua kolom dengan benar');
    } else {
        // Memulai transaksi
        $conn = connectDB();
        mysqli_begin_transaction($conn);
        
        try {
            // Membuat catatan pembelian
            $purchase_id = generateUniqueId();
            $user_id = $_SESSION['user_id'];
            $total_amount = $quantity * $purchase_price;
            
            $sql = "INSERT INTO purchases (id, supplier_id, user_id, total_amount, notes, created_at) 
                    VALUES ('$purchase_id', $supplier_id, '$user_id', $total_amount, '$notes', NOW())";            
            mysqli_query($conn, $sql);
            
            // Membuat detail pembelian
            $purchase_detail_id = generateUniqueId();
            $sql = "INSERT INTO purchase_details (id, purchase_id, ingredient_id, quantity, purchase_price) 
                    VALUES ('$purchase_detail_id', '$purchase_id', $ingredient_id, $quantity, $purchase_price)";            
            mysqli_query($conn, $sql);
            
            // Memperbarui stok bahan
            $sql = "UPDATE ingredients SET stock = stock + $quantity, last_updated = NOW() WHERE id = $ingredient_id";
            mysqli_query($conn, $sql);
            
            // Mencatat di log inventaris
            logInventory($ingredient_id, $quantity, 'in', $purchase_id, "Restock dari supplier ID: $supplier_id");
            
            // Konfirmasi transaksi
            mysqli_commit($conn);
            setAlert('success', 'Restock berhasil dilakukan');
            
        } catch (Exception $e) {
            // Membatalkan transaksi jika terjadi kesalahan
            mysqli_rollback($conn);
            setAlert('error', 'Kesalahan saat memproses restock: ' . $e->getMessage());
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/inventory/index.php');
}

// Proses formulir edit bahan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_ingredient'])) {
    $id = intval($_POST['id']);
    $name = sanitize($_POST['name']);
    $unit = sanitize($_POST['unit']);
    $stock = floatval($_POST['stock']);
    $min_stock = floatval($_POST['min_stock']);
    $purchase_price = floatval($_POST['purchase_price']);
    
    // Validasi data
    if ($id <= 0 || empty($name) || empty($unit) || $min_stock < 0 || $purchase_price < 0 || $stock < 0) {
        setAlert('error', 'Silakan lengkapi semua kolom dengan benar');
    } else {
        // Memulai transaksi
        $conn = connectDB();
        mysqli_begin_transaction($conn);
        
        try {
            // Update data bahan
            $sql = "UPDATE ingredients SET 
                    name = ?, 
                    unit = ?, 
                    stock = ?, 
                    min_stock = ?, 
                    purchase_price = ? 
                    WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssdddi", $name, $unit, $stock, $min_stock, $purchase_price, $id);
            mysqli_stmt_execute($stmt);
            
            // Konfirmasi transaksi
            mysqli_commit($conn);
            setAlert('success', 'Data bahan berhasil diperbarui');
            
        } catch (Exception $e) {
            // Membatalkan transaksi jika terjadi kesalahan
            mysqli_rollback($conn);
            setAlert('error', 'Kesalahan saat memperbarui data bahan: ' . $e->getMessage());
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/inventory/index.php');
}

// Mengambil semua bahan
$ingredients = fetchAll("SELECT * FROM ingredients ORDER BY name");

// Mengambil semua pemasok untuk formulir restock
$suppliers = fetchAll("SELECT * FROM suppliers ORDER BY name");

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Manajemen Inventaris</h1>
        <button id="add-ingredient-btn" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary-dark transition-all duration-200 flex items-center">
            <i class="fas fa-plus mr-2"></i> Tambah Bahan
        </button>
    </div>
    
    <!-- Tabel Bahan -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8 border border-gray-100">
        <div class="p-5 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-800">Inventaris Bahan</h2>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="searchIngredient" class="pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Cari bahan...">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm uppercase">
                        <th class="py-4 px-6 text-left font-semibold">Nama</th>
                        <th class="py-4 px-6 text-left font-semibold">Stok</th>
                        <th class="py-4 px-6 text-left font-semibold">Satuan</th>
                        <th class="py-4 px-6 text-left font-semibold">Stok Minimum</th>
                        <th class="py-4 px-6 text-left font-semibold">Harga Beli</th>
                       
                        <th class="py-4 px-6 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($ingredients)): ?>
                    <tr>
                        <td colspan="7" class="py-8 px-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-box-open text-4xl text-gray-300 mb-3"></i>
                                <p>Tidak ada bahan yang terdaftar</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($ingredients as $ingredient): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150 <?= $ingredient['stock'] < $ingredient['min_stock'] ? 'bg-red-50' : '' ?>" data-ingredient-name="<?= strtolower($ingredient['name']) ?>">
                            <td class="py-4 px-6 font-medium text-gray-800"><?= $ingredient['name'] ?></td>
                            <td class="py-4 px-6">
                                <?php if ($ingredient['stock'] < $ingredient['min_stock']): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 border border-red-200 shadow-sm">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Rendah: <?= $ingredient['stock'] ?>
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-200 shadow-sm">
                                    <i class="fas fa-check-circle mr-1"></i> <?= $ingredient['stock'] ?>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6 text-gray-600"><?= $ingredient['unit'] ?></td>
                            <td class="py-4 px-6 text-gray-600"><?= $ingredient['min_stock'] ?></td>
                            <td class="py-4 px-6 font-medium"><?= formatCurrency($ingredient['purchase_price']) ?></td>
                         
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center space-x-3">
                                    <button 
                                        onclick="openEditIngredientModal(<?= $ingredient['id'] ?>, '<?= $ingredient['name'] ?>', '<?= $ingredient['description'] ?>', <?= $ingredient['purchase_price'] ?>, <?= $ingredient['stock'] ?>, '<?= $ingredient['unit'] ?>', <?= $ingredient['min_stock'] ?>); return false;"
                                        class="text-blue-600 hover:text-blue-800 focus:outline-none transition-colors duration-200 bg-blue-50 bg-opacity-20 hover:bg-opacity-30 p-2 rounded-lg" 
                                        title="Edit Bahan">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="inventory_logs.php?ingredient_id=<?= $ingredient['id'] ?>" class="text-gray-600 hover:text-gray-800 focus:outline-none transition-colors duration-200 bg-gray-100 hover:bg-gray-200 p-2 rounded-lg" title="Lihat riwayat">
                                        <i class="fas fa-history"></i>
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
    
    <!-- Modal Restock -->
    <div id="restockModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all duration-300 scale-95 opacity-0 modal-content">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Restock Bahan</h3>
                <button type="button" id="closeRestockModal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST">
                <div class="p-5">
                    <input type="hidden" name="restock" value="1">
                    <input type="hidden" id="ingredient_id" name="ingredient_id">
                    
                    <!-- Container untuk menampilkan bahan yang dipilih (untuk restock dari tabel) -->
                    <div id="ingredient_display_container" class="mb-4">
                        <label for="ingredient_name" class="block text-gray-700 font-medium mb-2">Bahan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-utensils text-gray-400"></i>
                            </div>
                            <input type="text" id="ingredient_name" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg bg-gray-50 shadow-sm" readonly>
                        </div>
                    </div>
                    
                    <!-- Container untuk memilih bahan (untuk restock baru) -->
                    <div id="ingredient_selection_container" class="mb-4 hidden">
                        <label for="ingredient_id_select" class="block text-gray-700 font-medium mb-2">Pilih Bahan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-utensils text-gray-400"></i>
                            </div>
                            <select id="ingredient_id_select" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm appearance-none" required>
                                <option value="">Pilih bahan</option>
                                <?php foreach ($ingredients as $ingredient): ?>
                                <option value="<?= $ingredient['id'] ?>" data-price="<?= $ingredient['purchase_price'] ?>" data-name="<?= $ingredient['name'] ?>"><?= $ingredient['name'] ?> (Stok: <?= $ingredient['stock'] ?> <?= $ingredient['unit'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="supplier_id" class="block text-gray-700 font-medium mb-2">Pemasok</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-truck text-gray-400"></i>
                            </div>
                            <select id="supplier_id" name="supplier_id" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm appearance-none" required>
                                <option value="">Pilih pemasok</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= $supplier['id'] ?>"><?= $supplier['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="quantity" class="block text-gray-700 font-medium mb-2">Jumlah</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-balance-scale text-gray-400"></i>
                                </div>
                                <input type="number" id="quantity" name="quantity" step="0.01" min="0.01" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" required>
                            </div>
                        </div>
                        
                        <div>
                            <label for="purchase_price" class="block text-gray-700 font-medium mb-2">Harga Satuan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                    <i class="fas fa-tag text-gray-400"></i>
                                </div>
                                <input type="number" id="purchase_price" name="purchase_price" step="0.01" min="0.01" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="notes" class="block text-gray-700 font-medium mb-2">Catatan (opsional)</label>
                        <div class="relative">
                            <div class="absolute top-3 left-3">
                                <i class="fas fa-sticky-note text-gray-400"></i>
                            </div>
                            <textarea id="notes" name="notes" rows="2" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Informasi tambahan tentang pembelian"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="p-5 bg-gray-50 flex justify-end rounded-b-xl gap-3">
                    <button type="button" id="cancelRestockModal" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-primary text-white py-3 px-5 rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Bahan -->
<div id="ingredient-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden" style="display: none;">
    <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="modal-content">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800" id="modal-title">Tambah Bahan Baru</h3>
            <button type="button" id="close-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" action="" id="ingredient-form">
            <input type="hidden" name="add_ingredient" value="1">
            
            <!-- Nama Bahan -->
            <div class="mb-5">
                <label for="ingredient_name" class="block text-gray-700 font-medium mb-2">Nama Bahan</label>
                <input type="text" id="ingredient_name" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
            </div>
            
            <!-- Satuan dan Stok Minimum -->
            <div class="grid grid-cols-2 gap-4 mb-5">
                <div>
                    <label for="unit" class="block text-gray-700 font-medium mb-2">Satuan</label>
                    <input type="text" id="unit" name="unit" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" placeholder="kg, g, liter, dll" required>
                </div>
                <div>
                    <label for="min_stock" class="block text-gray-700 font-medium mb-2">Stok Minimum</label>
                    <input type="number" id="min_stock" name="min_stock" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
                </div>
            </div>
            
            <!-- Stok Awal dan Harga Beli -->
            <div class="grid grid-cols-2 gap-4 mb-5">
                <div>
                    <label for="stock" class="block text-gray-700 font-medium mb-2">Stok Awal</label>
                    <input type="number" id="stock" name="stock" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" value="0" required>
                </div>
                <div>
                    <label for="purchase_price" class="block text-gray-700 font-medium mb-2">Harga Beli</label>
                    <input type="number" id="purchase_price" name="purchase_price" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" required>
                </div>
            </div>
            
            <!-- Tombol aksi -->
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" id="cancel-ingredient" class="bg-gray-100 text-gray-700 py-2 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                    Batal
                </button>
                <button type="submit" class="bg-green-600 text-white py-2 px-5 rounded-lg hover:bg-green-700 transition-all duration-200 shadow-md flex items-center">
                    <i class="fas fa-save mr-2"></i> Simpan Bahan
                </button>
            </div>
        </form>
        </div>
    </div>
    
    <!-- Modal Edit Bahan -->
    <div id="edit-ingredient-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden" style="display: none;">
        <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="edit-ingredient-modal-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800" id="edit-ingredient-modal-title">Restock Bahan</h3>
                <button type="button" id="close-edit-ingredient-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="edit-ingredient-form">
                <input type="hidden" name="edit_ingredient" value="1">
                <input type="hidden" id="edit_ingredient_id" name="id">
                
                <!-- Nama Bahan -->
                <div class="mb-5">
                    <label for="edit_ingredient_name" class="block text-gray-700 font-medium mb-2">Nama Bahan</label>
                    <input type="text" id="edit_ingredient_name" name="name" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                </div>
                
                <!-- Harga Beli dan Stok -->
                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div>
                        <label for="edit_ingredient_purchase_price" class="block text-gray-700 font-medium mb-2">Harga Beli</label>
                        <input type="number" id="edit_ingredient_purchase_price" name="purchase_price" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                    <div>
                        <label for="edit_ingredient_stock" class="block text-gray-700 font-medium mb-2">Stok Tersedia</label>
                        <input type="number" id="edit_ingredient_stock" name="stock" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                </div>
                
                <!-- Satuan dan Stok Minimum -->
                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div>
                        <label for="edit_ingredient_unit" class="block text-gray-700 font-medium mb-2">Satuan</label>
                        <select id="edit_ingredient_unit" name="unit" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                            <option value="">Pilih satuan</option>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="gram">Gram (g)</option>
                            <option value="liter">Liter (L)</option>
                            <option value="ml">Mililiter (ml)</option>
                            <option value="pcs">Pieces (pcs)</option>
                            <option value="pack">Pack</option>
                            <option value="box">Box</option>
                            <option value="bottle">Bottle</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_ingredient_min_stock" class="block text-gray-700 font-medium mb-2">Stok Minimum</label>
                        <input type="number" id="edit_ingredient_min_stock" name="min_stock" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    </div>
                </div>
                
                <!-- Tombol aksi -->
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" id="cancel-edit-ingredient" class="bg-gray-100 text-gray-700 py-2 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-5 rounded-lg hover:bg-blue-700 transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

<!-- Script khusus halaman -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    
    // Elemen modal tambah bahan
    const ingredientModal = document.getElementById('ingredient-modal');
    const ingredientModalContent = document.getElementById('modal-content');
    const ingredientForm = document.getElementById('ingredient-form');
    
    // Elemen modal restock
    const restockModal = document.getElementById('restock-modal');
    const restockModalContent = document.getElementById('restock-modal-content');
    const restockForm = document.getElementById('restock-form');
    
    // Elemen modal edit bahan
    const editIngredientModal = document.getElementById('edit-ingredient-modal');
    const editIngredientModalContent = document.getElementById('edit-ingredient-modal-content');
    const editIngredientForm = document.getElementById('edit-ingredient-form');
    
    console.log('Modal elements:', {
        ingredientModal: ingredientModal,
        ingredientModalContent: ingredientModalContent,
        restockModal: restockModal,
        restockModalContent: restockModalContent,
        editIngredientModal: editIngredientModal,
        editIngredientModalContent: editIngredientModalContent
    });
    
    // Tombol-tombol
    const addIngredientBtn = document.getElementById('add-ingredient-btn');
    const closeIngredientModalBtn = document.getElementById('close-modal');
    const cancelIngredientBtn = document.getElementById('cancel-ingredient');
    
    // Tombol-tombol edit bahan
    const closeEditIngredientModalBtn = document.getElementById('close-edit-ingredient-modal');
    const cancelEditIngredientBtn = document.getElementById('cancel-edit-ingredient');
    
    console.log('Buttons:', {
        addIngredientBtn: addIngredientBtn
    });
    
    // Fungsi untuk membuka modal tambah bahan
    function openAddIngredientModal() {
        ingredientForm.reset();
        
        // Tampilkan modal dengan animasi dan style inline
        ingredientModal.classList.remove('hidden');
        ingredientModal.style.display = 'flex';
        setTimeout(() => {
            ingredientModalContent.classList.remove('scale-95', 'opacity-0');
            ingredientModalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        console.log('Modal tambah bahan dibuka');
    }
    
    // Fungsi untuk menutup modal tambah bahan
    function closeIngredientModal() {
        ingredientModalContent.classList.remove('scale-100', 'opacity-100');
        ingredientModalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            ingredientModal.classList.add('hidden');
            ingredientModal.style.display = 'none';
        }, 300);
    }
    
    
    // Fungsi untuk membuka modal edit bahan (global)
    window.openEditIngredientModal = function(id, name, description, purchasePrice, stock, unit, minStock) {
        // Set nilai form
        document.getElementById('edit_ingredient_id').value = id;
        document.getElementById('edit_ingredient_name').value = name;
        document.getElementById('edit_ingredient_purchase_price').value = purchasePrice;
        document.getElementById('edit_ingredient_stock').value = stock;
        document.getElementById('edit_ingredient_min_stock').value = minStock;
        
        // Set satuan
        const unitSelect = document.getElementById('edit_ingredient_unit');
        if (unit) {
            unitSelect.value = unit;
        } else {
            unitSelect.selectedIndex = 0;
        }
        
        // Tampilkan modal dengan animasi
        editIngredientModal.classList.remove('hidden');
        editIngredientModal.style.display = 'flex';
        setTimeout(() => {
            editIngredientModalContent.classList.remove('scale-95', 'opacity-0');
            editIngredientModalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        // Focus ke field nama
        document.getElementById('edit_ingredient_name').focus();
        
        console.log('Modal edit bahan dibuka untuk:', name);
    }
    
    // Fungsi untuk menutup modal edit bahan
    function closeEditIngredientModal() {
        editIngredientModalContent.classList.remove('scale-100', 'opacity-100');
        editIngredientModalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            editIngredientModal.classList.add('hidden');
            editIngredientModal.style.display = 'none';
        }, 300);
    }
    
    // Event listener untuk tombol tambah bahan
    console.log('Tombol tambah bahan:', addIngredientBtn);
    addIngredientBtn.addEventListener('click', function(e) {
        console.log('Tombol tambah bahan diklik');
        openAddIngredientModal();
    });
    
    // Event listener untuk tombol tutup modal tambah bahan
    closeIngredientModalBtn.addEventListener('click', closeIngredientModal);
    cancelIngredientBtn.addEventListener('click', closeIngredientModal);
    
    // Event listener untuk tombol tutup modal edit bahan
    closeEditIngredientModalBtn.addEventListener('click', closeEditIngredientModal);
    cancelEditIngredientBtn.addEventListener('click', closeEditIngredientModal);
    
    // Menutup modal saat mengklik di luar
    window.addEventListener('click', function(event) {
        if (event.target === ingredientModal) {
            closeIngredientModal();
        }
        if (event.target === editIngredientModal) {
            closeEditIngredientModal();
        }
    });
    
    // Event listener untuk form submit tambah bahan
    ingredientForm.addEventListener('submit', function(e) {
        // Validasi form di sini jika diperlukan
        const ingredientName = document.getElementById('ingredient_name').value;
        if (!ingredientName) {
            e.preventDefault();
            alert('Silakan isi nama bahan');
            return;
        }
    });
    
    // Event listener untuk form submit edit bahan
    editIngredientForm.addEventListener('submit', function(e) {
        // Validasi form di sini jika diperlukan
        const ingredientName = document.getElementById('edit_ingredient_name').value;
        const purchasePrice = document.getElementById('edit_ingredient_purchase_price').value;
        const stock = document.getElementById('edit_ingredient_stock').value;
        const unit = document.getElementById('edit_ingredient_unit').value;
        const minStock = document.getElementById('edit_ingredient_min_stock').value;
        
        if (!ingredientName || !purchasePrice || !stock || !unit || !minStock) {
            e.preventDefault();
            alert('Silakan lengkapi semua kolom yang diperlukan');
            return;
        }
        
        if (parseFloat(purchasePrice) < 0 || parseFloat(stock) < 0 || parseFloat(minStock) < 0) {
            e.preventDefault();
            alert('Harga, stok, dan stok minimum tidak boleh negatif');
            return;
        }
    });
    
    // Fungsi pencarian bahan
    const searchInput = document.getElementById('searchIngredient');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr[data-ingredient-name]');
            
            rows.forEach(row => {
                const ingredientName = row.getAttribute('data-ingredient-name');
                if (ingredientName.includes(searchTerm)) {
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