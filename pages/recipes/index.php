<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memeriksa apakah pengguna sudah login
requireLogin();

// Proses formulir tambah resep
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_recipe'])) {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $edit_mode = isset($_POST['edit_mode']) ? intval($_POST['edit_mode']) : 0;
    $product_id_hidden = isset($_POST['product_id_hidden']) ? intval($_POST['product_id_hidden']) : 0;
    $ingredients = isset($_POST['ingredients']) ? $_POST['ingredients'] : [];
    $quantities = isset($_POST['quantities']) ? $_POST['quantities'] : [];
    $units = isset($_POST['units']) ? $_POST['units'] : [];
    
    // Validasi data
    $errors = [];
    
    // Tentukan product_id yang akan digunakan
    if ($edit_mode == 1) {
        // Dalam mode edit, gunakan product_id dari hidden field
        $product_id = $product_id_hidden;
    }
    
    // Validasi product_id
    if ($product_id <= 0) {
        $errors[] = "Silakan pilih menu";
    } else {
        // Validasi apakah product_id ada di tabel products
        $check_product = fetchOne("SELECT id FROM products WHERE id = $product_id");
        if (!$check_product) {
            $errors[] = "Menu yang dipilih tidak valid";
        }
    }
    
    if (empty($ingredients)) {
        $errors[] = "Silakan pilih minimal satu bahan";
    }
    
    // Validasi jumlah bahan
    foreach ($quantities as $index => $quantity) {
        if (!is_numeric($quantity) || floatval($quantity) <= 0) {
            $errors[] = "Jumlah bahan harus berupa angka positif";
            break;
        }
    }
    
    // Validasi bahan
    foreach ($ingredients as $ingredient_id) {
        $ingredient_id = intval($ingredient_id);
        if ($ingredient_id > 0) {
            $check_ingredient = fetchOne("SELECT id FROM ingredients WHERE id = $ingredient_id");
            if (!$check_ingredient) {
                $errors[] = "Bahan yang dipilih tidak valid";
                break;
            }
        }
    }
    
    if (empty($errors)) {
        // Memulai transaksi
        $conn = connectDB();
        mysqli_begin_transaction($conn);
        
        try {
            // Hapus resep yang sudah ada untuk produk ini (jika ada)
            $sql = "DELETE FROM recipes WHERE product_id = $product_id";
            mysqli_query($conn, $sql);
            
            // Tambahkan resep baru
            for ($i = 0; $i < count($ingredients); $i++) {
                $ingredient_id = intval($ingredients[$i]);
                $quantity = floatval($quantities[$i]);
                $unit = mysqli_real_escape_string($conn, $units[$i]);
                
                if ($ingredient_id > 0 && $quantity > 0) {
                    $sql = "INSERT INTO recipes (product_id, ingredient_id, quantity, unit) 
                            VALUES ($product_id, $ingredient_id, $quantity, '$unit')";
                    mysqli_query($conn, $sql);
                }
            }
            
            // Konfirmasi transaksi
            mysqli_commit($conn);
            setAlert('success', 'Resep berhasil disimpan');
            
        } catch (Exception $e) {
            // Membatalkan transaksi jika terjadi kesalahan
            mysqli_rollback($conn);
            setAlert('error', 'Kesalahan saat menyimpan resep: ' . $e->getMessage());
        }
    } else {
        // Menampilkan pesan kesalahan
        foreach ($errors as $error) {
            setAlert('error', $error);
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/recipes/index.php');
}

// Proses hapus resep
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_recipe'])) {
    $product_id = intval($_POST['product_id']);
    
    if ($product_id > 0) {
        $sql = "DELETE FROM recipes WHERE product_id = $product_id";
        
        if (query($sql)) {
            setAlert('success', 'Resep berhasil dihapus');
        } else {
            setAlert('error', 'Gagal menghapus resep');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/recipes/index.php');
}

// Mengambil semua menu (produk)
$products = fetchAll("SELECT * FROM products ORDER BY name");

// Mengambil semua bahan
$ingredients = fetchAll("SELECT * FROM ingredients ORDER BY name");

// Mengambil semua resep dengan detail
$recipes_sql = "SELECT r.product_id, p.name as product_name, 
                GROUP_CONCAT(CONCAT(i.name, ' ', r.quantity, ' ', r.unit) SEPARATOR ', ') as ingredients_list
                FROM recipes r
                JOIN products p ON r.product_id = p.id
                JOIN ingredients i ON r.ingredient_id = i.id
                GROUP BY r.product_id
                ORDER BY p.name";
$recipes = fetchAll($recipes_sql);

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Manajemen Resep</h1>
        <button id="add-recipe-btn" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-primary-dark transition-all duration-200 flex items-center">
            <i class="fas fa-plus mr-2"></i> Tambah Resep
        </button>
    </div>
    
    <!-- Tabel Resep -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    <th class="py-3 px-4 text-left">Menu</th>
                    <th class="py-3 px-4 text-left">Bahan-bahan</th>
                    <th class="py-3 px-4 text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($recipes)): ?>
                <tr>
                    <td colspan="3" class="py-4 px-4 text-center text-gray-500">Belum ada resep yang ditambahkan</td>
                </tr>
                <?php else: ?>
                <?php foreach ($recipes as $recipe): ?>
                <tr class="hover:bg-gray-50 transition-colors duration-200">
                    <td class="py-3 px-4"><?= $recipe['product_name'] ?></td>
                    <td class="py-3 px-4"><?= $recipe['ingredients_list'] ?></td>
                    <td class="py-3 px-4 text-center">
                        <div class="flex justify-center space-x-2">
                            <button class="edit-recipe-btn text-blue-500 hover:text-blue-700" data-product-id="<?= $recipe['product_id'] ?>" data-modal-target="recipe-modal">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" action="" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus resep ini?')">
                                <input type="hidden" name="delete_recipe" value="1">
                                <input type="hidden" name="product_id" value="<?= $recipe['product_id'] ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah/Edit Resep -->
<div id="recipe-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
    <div class="modal-content bg-white rounded-xl shadow-xl p-6 w-full max-w-2xl transform transition-all duration-300 scale-95 opacity-0">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800" id="modal-title">Tambah Resep Baru</h3>
            <button type="button" id="close-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2" data-modal-close>
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" action="" id="recipe-form">
            <input type="hidden" name="add_recipe" value="1">
            <input type="hidden" name="edit_mode" id="edit_mode" value="0">
            <input type="hidden" name="product_id_hidden" id="product_id_hidden" value="0">
            
            <!-- Pilih Menu -->
            <div class="mb-5">
                <label for="product_id" class="block text-gray-700 font-medium mb-2">Pilih Menu</label>
                <select id="product_id" name="product_id" class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    <option value="">-- Pilih Menu --</option>
                    <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>"><?= $product['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Bahan-bahan -->
            <div class="mb-5">
                <label class="block text-gray-700 font-medium mb-2">Bahan-bahan</label>
                <div id="ingredients-container" class="space-y-3">
                    <div class="ingredient-row grid grid-cols-12 gap-3">
                        <div class="col-span-6">
                            <select name="ingredients[]" class="ingredient-select w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                                <option value="">-- Pilih Bahan --</option>
                                <?php foreach ($ingredients as $ingredient): ?>
                                <option value="<?= $ingredient['id'] ?>"><?= $ingredient['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="quantities[]" placeholder="Jumlah" step="0.01" min="0.01" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                        </div>
                        <div class="col-span-2">
                            <select name="units[]" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                                <option value="gram">gram</option>
                                <option value="ml">ml</option>
                                <option value="pcs">pcs</option>
                                <option value="sdm">sdm</option>
                                <option value="sdt">sdt</option>
                                <option value="butir">butir</option>
                                <option value="siung">siung</option>
                                <option value="batang">batang</option>
                                <option value="lembar">lembar</option>
                                <option value="bungkus">bungkus</option>
                            </select>
                        </div>
                        <div class="col-span-1 flex items-center justify-center">
                            <button type="button" class="remove-ingredient text-red-500 hover:text-red-700 hidden">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <button type="button" id="add-ingredient" class="mt-3 bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-all duration-200 flex items-center text-sm">
                    <i class="fas fa-plus mr-2"></i> Tambah Bahan Lain
                </button>
            </div>
            
            <!-- Tombol aksi -->
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" id="cancel-recipe" class="bg-gray-100 text-gray-700 py-2 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm" data-modal-close>
                    Batal
                </button>
                <button type="submit" class="bg-primary text-white py-2 px-5 rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md flex items-center">
                    <i class="fas fa-save mr-2"></i> Simpan Resep
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Script khusus halaman -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded');
    
    // Elemen modal
    const recipeModal = document.getElementById('recipe-modal');
    const modalContent = recipeModal.querySelector('.modal-content');
    const modalTitle = document.getElementById('modal-title');
    const recipeForm = document.getElementById('recipe-form');
    const editModeInput = document.getElementById('edit_mode');
    const productSelect = document.getElementById('product_id');
    
    console.log('Modal elements:', {
        recipeModal: recipeModal,
        modalContent: modalContent,
        productSelect: productSelect,
        productOptions: productSelect ? productSelect.options.length : 'not found'
    });
    
    // Tombol-tombol
    const addRecipeBtn = document.getElementById('add-recipe-btn');
    const addIngredientBtn = document.getElementById('add-ingredient');
    const editRecipeBtns = document.querySelectorAll('.edit-recipe-btn');
    
    console.log('Buttons:', {
        addRecipeBtn: addRecipeBtn,
        addIngredientBtn: addIngredientBtn,
        editRecipeBtns: editRecipeBtns.length
    });
    
    // Container bahan
    const ingredientsContainer = document.getElementById('ingredients-container');
    
    // Fungsi untuk membuka modal tambah resep
    function openAddRecipeModal() {
        modalTitle.textContent = 'Tambah Resep Baru';
        recipeForm.reset();
        editModeInput.value = '0';
        document.getElementById('product_id_hidden').value = '0'; // Reset hidden field
        productSelect.disabled = false; // Pastikan dropdown menu produk tidak disabled
        productSelect.value = ''; // Reset product selection
        
        // Reset container bahan ke satu baris
        ingredientsContainer.innerHTML = '';
        addIngredientRow();
        
        // Tampilkan modal dengan animasi
        recipeModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        console.log('Modal dibuka, produk:', productSelect.options.length);
        console.log('Bahan:', document.querySelector('select[name="ingredients[]"]').options.length);
    }
    
    // Fungsi untuk menutup modal
    function closeModal() {
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            recipeModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }, 300);
    }
    
    // Fungsi untuk menambahkan baris bahan
    function addIngredientRow() {
        const row = document.createElement('div');
        row.className = 'ingredient-row grid grid-cols-12 gap-3';
        
        // Dapatkan semua opsi bahan dari PHP
        let ingredientOptions = '';
        <?php foreach ($ingredients as $ingredient): ?>
            ingredientOptions += `<option value="<?= $ingredient['id'] ?>"><?= $ingredient['name'] ?></option>`;
        <?php endforeach; ?>
        
        row.innerHTML = `
            <div class="col-span-6">
                <select name="ingredients[]" class="ingredient-select w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    <option value="">-- Pilih Bahan --</option>
                    ${ingredientOptions}
                </select>
            </div>
            <div class="col-span-3">
                <input type="number" name="quantities[]" placeholder="Jumlah" step="0.01" min="0.01" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
            </div>
            <div class="col-span-2">
                <select name="units[]" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    <option value="gram">gram</option>
                    <option value="ml">ml</option>
                    <option value="pcs">pcs</option>
                    <option value="sdm">sdm</option>
                    <option value="sdt">sdt</option>
                    <option value="butir">butir</option>
                    <option value="siung">siung</option>
                    <option value="batang">batang</option>
                    <option value="lembar">lembar</option>
                    <option value="bungkus">bungkus</option>
                </select>
            </div>
            <div class="col-span-1 flex items-center justify-center">
                <button type="button" class="remove-ingredient text-red-500 hover:text-red-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        ingredientsContainer.appendChild(row);
        
        // Tambahkan event listener untuk tombol hapus
        row.querySelector('.remove-ingredient').addEventListener('click', function() {
            row.remove();
            updateRemoveButtons();
        });
        
        updateRemoveButtons();
    }
    
    // Fungsi untuk memperbarui tombol hapus (sembunyikan jika hanya ada satu baris)
    function updateRemoveButtons() {
        const rows = ingredientsContainer.querySelectorAll('.ingredient-row');
        rows.forEach(row => {
            const removeBtn = row.querySelector('.remove-ingredient');
            if (rows.length === 1) {
                removeBtn.classList.add('hidden');
            } else {
                removeBtn.classList.remove('hidden');
            }
        });
    }
    
    // Fungsi untuk mengambil data resep untuk diedit
    function loadRecipeData(productId) {
        // Reset form dan set mode edit
        recipeForm.reset();
        editModeInput.value = '1';
        productSelect.value = productId;
        document.getElementById('product_id_hidden').value = productId; // Set hidden field
        productSelect.disabled = true; // Disable pemilihan menu saat edit
        
        // Tampilkan modal dengan judul edit
        modalTitle.textContent = 'Edit Resep';
        
        // Tampilkan modal dengan animasi
        recipeModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        // Ambil data resep dengan AJAX
        fetch(`get_recipe.php?product_id=${productId}`)
            .then(response => response.json())
            .then(data => {
                // Reset container bahan
                ingredientsContainer.innerHTML = '';
                
                // Tambahkan baris untuk setiap bahan
                data.ingredients.forEach(ingredient => {
                    addIngredientRow();
                    const rows = ingredientsContainer.querySelectorAll('.ingredient-row');
                    const lastRow = rows[rows.length - 1];
                    
                    lastRow.querySelector('select[name="ingredients[]"]').value = ingredient.ingredient_id;
                    lastRow.querySelector('input[name="quantities[]"]').value = ingredient.quantity;
                    lastRow.querySelector('select[name="units[]"]').value = ingredient.unit;
                });
                
                updateRemoveButtons();
            })
            .catch(error => {
                console.error('Error:', error);
                // Jika gagal mengambil data, tambahkan satu baris kosong
                ingredientsContainer.innerHTML = '';
                addIngredientRow();
            });
    }
    
    // Event listener untuk tombol tambah resep
    console.log('Tombol tambah resep:', addRecipeBtn);
    if (addRecipeBtn) {
        addRecipeBtn.addEventListener('click', function(e) {
            console.log('Tombol tambah resep diklik');
            openAddRecipeModal();
        });
    }
    
    // Event listener untuk tombol edit resep
    editRecipeBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            loadRecipeData(productId);
        });
    });
    
    // Inisialisasi dengan satu baris bahan
    addIngredientRow();
    
    // Event listener untuk tombol tambah bahan
    if (addIngredientBtn) {
        addIngredientBtn.addEventListener('click', function(e) {
            console.log('Tombol tambah bahan diklik');
            addIngredientRow();
        });
    }
    
    // Event listener untuk form submit
    recipeForm.addEventListener('submit', function(e) {
        // Validasi form di sini jika diperlukan
        const productId = productSelect.value;
        const isEditMode = editModeInput.value === '1';
        
        // Hanya validasi product ID jika tidak dalam mode edit atau jika productSelect tidak disabled
        if (!isEditMode && !productId) {
            e.preventDefault();
            alert('Silakan pilih menu');
            return;
        }
        
        // Validasi bahan jika dalam mode edit atau jika ada product ID
        if (!isEditMode || productId) {
            const ingredients = document.querySelectorAll('select[name="ingredients[]"]');
            let valid = true;
            
            // Cek apakah ada baris bahan
            if (ingredients.length === 0) {
                valid = false;
            }
            
            // Validasi setiap bahan
            ingredients.forEach(select => {
                if (!select.value) {
                    valid = false;
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Silakan pilih semua bahan');
                return;
            }
            
            // Validasi jumlah bahan
            const quantities = document.querySelectorAll('input[name="quantities[]"]');
            quantities.forEach(input => {
                const value = parseFloat(input.value);
                if (isNaN(value) || value <= 0) {
                    valid = false;
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Jumlah bahan harus berupa angka positif');
                return;
            }
        }
    });
    
    // Event listener untuk tombol close modal (menggunakan event delegation)
    recipeModal.addEventListener('click', function(e) {
        // Close button (fas fa-times)
        if (e.target.closest('[data-modal-close]')) {
            closeModal();
        }
        
        // Cancel button
        if (e.target.closest('#cancel-recipe')) {
            closeModal();
        }
        
        // Click outside modal content to close
        if (e.target === recipeModal) {
            closeModal();
        }
    });
});
</script>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>