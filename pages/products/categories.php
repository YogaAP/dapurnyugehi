<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memverifikasi apakah pengguna sudah login
requireLogin();

// Proses formulir tambah kategori baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    
    // Validasi data
    if (empty($name)) {
        setAlert('error', 'Nama kategori tidak boleh kosong');
    } else {
        // Tambahkan kategori baru ke database
        $data = [
            'name' => $name,
            'description' => $description
        ];
        
        $result = insert('categories', $data);
        
        if ($result) {
            setAlert('success', 'Kategori baru berhasil ditambahkan');
        } else {
            setAlert('error', 'Gagal menambahkan kategori');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/products/categories.php');
}

// Proses formulir edit kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $id = intval($_POST['id']);
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    
    // Validasi data
    if (empty($name)) {
        setAlert('error', 'Nama kategori tidak boleh kosong');
    } else {
        // Update kategori di database
        $data = [
            'name' => $name,
            'description' => $description
        ];
        
        $result = update('categories', $data, "id = $id");
        
        if ($result) {
            setAlert('success', 'Kategori berhasil diperbarui');
        } else {
            setAlert('error', 'Gagal memperbarui kategori');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/products/categories.php');
}

// Proses hapus kategori
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Periksa apakah kategori digunakan oleh produk
    $products = fetchAll("SELECT id FROM products WHERE category_id = $id");
    
    if (!empty($products)) {
        setAlert('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh produk');
    } else {
        // Hapus kategori dari database
        $result = delete('categories', "id = $id");
        
        if ($result) {
            setAlert('success', 'Kategori berhasil dihapus');
        } else {
            setAlert('error', 'Gagal menghapus kategori');
        }
    }
    
    redirect('/pages/products/categories.php');
}

// Mengambil semua kategori
$categories = fetchAll("SELECT * FROM categories ORDER BY name");

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Manajemen Kategori</h1>
            <p class="text-gray-600 mt-2">Kelola kategori produk</p>
        </div>
        <div class="flex space-x-3">
            <a href="index.php" class="bg-gray-600 text-white py-3 px-6 rounded-lg hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-opacity-50 transition-all duration-200 shadow-md flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Produk
            </a>
            <button id="openAddCategoryModal" class="btn-modal-trigger bg-green-600 text-white py-3 px-6 rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-opacity-50 transition-all duration-200 shadow-md flex items-center">
                <i class="fas fa-plus-circle mr-2"></i> Tambah Kategori
            </button>
        </div>
    </div>
    
    <!-- Tabel Kategori -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8 border border-gray-100">
        <div class="p-5 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-800">Daftar Kategori</h2>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="searchCategory" class="pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Cari kategori...">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm uppercase">
                        <th class="py-4 px-6 text-left font-semibold">Nama</th>
                        <th class="py-4 px-6 text-left font-semibold">Deskripsi</th>
                        <th class="py-4 px-6 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="3" class="py-8 px-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-folder-open text-4xl text-gray-300 mb-3"></i>
                                <p>Tidak ada kategori yang terdaftar</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150" data-category-name="<?= strtolower($category['name']) ?>">
                            <td class="py-4 px-6 font-medium text-gray-800"><?= $category['name'] ?></td>
                            <td class="py-4 px-6 text-gray-600"><?= $category['description'] ?? '-' ?></td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center space-x-3">
                                    <button 
                                        onclick="openEditCategoryModal(<?= $category['id'] ?>, '<?= addslashes($category['name']) ?>', '<?= addslashes($category['description'] ?? '') ?>');"
                                        class="text-blue-600 hover:text-blue-800 focus:outline-none transition-colors duration-200 bg-blue-100 bg-opacity-20 hover:bg-opacity-30 p-2 rounded-lg" 
                                        title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="categories.php?action=delete&id=<?= $category['id'] ?>" 
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');"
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
    
    <!-- Modal Tambah Kategori -->
    <div id="addCategoryModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all duration-300 scale-95 opacity-0 modal-content-add">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Tambah Kategori Baru</h3>
                <button type="button" id="closeAddCategoryModal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST">
                <div class="p-5">
                    <input type="hidden" name="add_category" value="1">
                    
                    <div class="mb-4">
                        <label for="name" class="block text-gray-700 font-medium mb-2">Nama Kategori</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-folder text-gray-400"></i>
                            </div>
                            <input type="text" id="name" name="name" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent shadow-sm" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="block text-gray-700 font-medium mb-2">Deskripsi (opsional)</label>
                        <div class="relative">
                            <div class="absolute top-3 left-3">
                                <i class="fas fa-align-left text-gray-400"></i>
                            </div>
                            <textarea id="description" name="description" rows="3" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent shadow-sm" placeholder="Deskripsi kategori"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="p-5 bg-gray-50 flex justify-end rounded-b-xl gap-3">
                    <button type="button" id="cancelAddCategoryModal" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                        Batal
                    </button>
                    <button type="submit" class="bg-green-600 text-white py-3 px-5 rounded-lg hover:bg-green-700 transition-all duration-200 shadow-md flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit Kategori -->
    <div id="editCategoryModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all duration-300 scale-95 opacity-0 modal-content-edit">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Edit Kategori</h3>
                <button type="button" id="closeEditCategoryModal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="" method="POST">
                <div class="p-5">
                    <input type="hidden" name="edit_category" value="1">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div class="mb-4">
                        <label for="edit_name" class="block text-gray-700 font-medium mb-2">Nama Kategori</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-folder text-gray-400"></i>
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
                            <textarea id="edit_description" name="description" rows="3" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm" placeholder="Deskripsi kategori"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="p-5 bg-gray-50 flex justify-end rounded-b-xl gap-3">
                    <button type="button" id="cancelEditCategoryModal" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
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

<script>
    // Fungsi untuk modal tambah kategori
    const addCategoryModal = document.getElementById('addCategoryModal');
    const modalContentAdd = document.querySelector('.modal-content-add');
    const openAddCategoryModalBtn = document.getElementById('openAddCategoryModal');
    const closeAddCategoryModalBtn = document.getElementById('closeAddCategoryModal');
    const cancelAddCategoryModalBtn = document.getElementById('cancelAddCategoryModal');
    
    // Fungsi untuk modal edit kategori
    const editCategoryModal = document.getElementById('editCategoryModal');
    const modalContentEdit = document.querySelector('.modal-content-edit');
    const closeEditCategoryModalBtn = document.getElementById('closeEditCategoryModal');
    const cancelEditCategoryModalBtn = document.getElementById('cancelEditCategoryModal');
    
    // Fungsi untuk membuka modal tambah kategori dengan animasi
    function openAddCategoryModal() {
        addCategoryModal.classList.remove('hidden');
        setTimeout(() => {
            modalContentAdd.classList.add('scale-100', 'opacity-100');
            modalContentAdd.classList.remove('scale-95', 'opacity-0');
        }, 10);
    }
    
    // Fungsi untuk menutup modal tambah kategori dengan animasi
    function closeAddCategoryModal() {
        modalContentAdd.classList.remove('scale-100', 'opacity-100');
        modalContentAdd.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            addCategoryModal.classList.add('hidden');
        }, 300);
    }
    
    // Fungsi untuk membuka modal edit kategori dengan animasi
    function openEditCategoryModal(id, name, description) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_description').value = description || '';
        
        // Buka modal
        editCategoryModal.classList.remove('hidden');
        setTimeout(() => {
            modalContentEdit.classList.add('scale-100', 'opacity-100');
            modalContentEdit.classList.remove('scale-95', 'opacity-0');
        }, 10);
    }
    
    // Fungsi untuk menutup modal edit kategori dengan animasi
    function closeEditCategoryModal() {
        modalContentEdit.classList.remove('scale-100', 'opacity-100');
        modalContentEdit.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            editCategoryModal.classList.add('hidden');
        }, 300);
    }
    
    // Buka modal untuk tambah kategori baru
    openAddCategoryModalBtn.addEventListener('click', function(event) {
        // Reset form
        document.getElementById('name').value = '';
        document.getElementById('description').value = '';
        
        openAddCategoryModal();
        
        // Prevent event from bubbling up to global handlers
        event.stopPropagation();
    });
    
    // Tutup modal tambah kategori
    closeAddCategoryModalBtn.addEventListener('click', closeAddCategoryModal);
    cancelAddCategoryModalBtn.addEventListener('click', closeAddCategoryModal);
    
    // Tutup modal edit kategori
    closeEditCategoryModalBtn.addEventListener('click', closeEditCategoryModal);
    cancelEditCategoryModalBtn.addEventListener('click', closeEditCategoryModal);
    
    // Tutup modal saat mengklik di luar
    window.addEventListener('click', function(event) {
        if (event.target === addCategoryModal) {
            closeAddCategoryModal();
        }
        if (event.target === editCategoryModal) {
            closeEditCategoryModal();
        }
    });
    
    // Fungsi pencarian kategori
    const searchInput = document.getElementById('searchCategory');
    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr[data-category-name]');
        
        rows.forEach(row => {
            const categoryName = row.getAttribute('data-category-name');
            if (categoryName.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
</script>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>