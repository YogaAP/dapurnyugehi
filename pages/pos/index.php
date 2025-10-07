<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memeriksa apakah pengguna sudah terautentikasi
requireLogin();

// Mendapatkan kategori
$categories = fetchAll("SELECT * FROM categories ORDER BY name");

// Mendapatkan produk dari kategori yang dipilih atau semua produk
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;

$products_sql = "SELECT * FROM products WHERE is_available = 1";
if ($category_id > 0) {
    $products_sql .= " AND category_id = $category_id";
}
$products_sql .= " ORDER BY name";
$products = fetchAll($products_sql);

// Menginisialisasi keranjang jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Memproses tindakan keranjang
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Menambahkan produk ke keranjang
    if ($action == 'add_to_cart' && isset($_POST['product_id'])) {
        $product_id = intval($_POST['product_id']);
        $product = fetchOne("SELECT * FROM products WHERE id = $product_id");
        
        if ($product) {
            // Memeriksa apakah produk sudah ada di keranjang
            $found = false;
            foreach ($_SESSION['cart'] as $key => $item) {
                if ($item['id'] == $product_id) {
                    $_SESSION['cart'][$key]['quantity'] += 1;
                    $found = true;
                    break;
                }
            }
            
            // Jika belum ada di keranjang, tambahkan
            if (!$found) {
                $_SESSION['cart'][] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => 1
                ];
            }
            
            setAlert('success', 'Produk ditambahkan ke keranjang');
        }
    }
    
    // Memperbarui jumlah
    if ($action == 'update_quantity' && isset($_POST['item_index']) && isset($_POST['quantity'])) {
        $index = intval($_POST['item_index']);
        $quantity = intval($_POST['quantity']);
        
        if (isset($_SESSION['cart'][$index])) {
            if ($quantity > 0) {
                $_SESSION['cart'][$index]['quantity'] = $quantity;
            } else {
                // Menghapus jika jumlahnya 0
                unset($_SESSION['cart'][$index]);
                $_SESSION['cart'] = array_values($_SESSION['cart']); // Mengindeks ulang
            }
        }
    }
    
    // Menghapus produk
    if ($action == 'remove_item' && isset($_POST['item_index'])) {
        $index = intval($_POST['item_index']);
        
        if (isset($_SESSION['cart'][$index])) {
            unset($_SESSION['cart'][$index]);
            $_SESSION['cart'] = array_values($_SESSION['cart']); // Mengindeks ulang
            setAlert('success', 'Produk dihapus dari keranjang');
        }
    }
    
    // Mengosongkan keranjang
    if ($action == 'clear_cart') {
        $_SESSION['cart'] = [];
        setAlert('success', 'Keranjang dikosongkan');
    }
    
    // Memproses penjualan
    if ($action == 'process_sale' && !empty($_SESSION['cart'])) {
        $customer_name = isset($_POST['customer_name']) ? sanitize($_POST['customer_name']) : '';
        $payment_method = isset($_POST['payment_method']) ? sanitize($_POST['payment_method']) : 'cash';
        $notes = isset($_POST['notes']) ? sanitize($_POST['notes']) : '';
        
        // Menghitung total
        $total_amount = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_amount += $item['price'] * $item['quantity'];
        }
        
        // Menghasilkan nomor faktur
        $invoice_number = generateInvoiceNumber();
        
        // Memasukkan penjualan
        $sale_data = [
            'invoice_number' => $invoice_number,
            'customer_name' => $customer_name,
            'total_amount' => $total_amount,
            'payment_method' => $payment_method,
            'payment_status' => 'paid',
            'notes' => $notes,
            'user_id' => $_SESSION['user_id']
        ];
        
        $sale_id = insert('sales', $sale_data);
        
        if ($sale_id) {
            // Memasukkan detail penjualan
            foreach ($_SESSION['cart'] as $item) {
                $detail_data = [
                    'sale_id' => $sale_id,
                    'product_id' => $item['id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
                ];
                
                insert('sale_details', $detail_data);
                
                // Kurangi stok bahan berdasarkan resep
                $recipes = getRecipeByProductId($item['id']);
                if (!empty($recipes)) {
                    // Jika produk memiliki resep, kurangi stok bahan sesuai resep
                    reduceIngredientsStockByRecipe($recipes, $item['quantity'], $sale_id);
                }
            }
            
            // Mengosongkan keranjang
            $_SESSION['cart'] = [];
            
            setAlert('success', 'Penjualan berhasil diproses. Faktur: ' . $invoice_number);
            redirect('/pages/pos/receipt.php?id=' . $sale_id);
        } else {
            setAlert('error', 'Terjadi kesalahan saat memproses penjualan');
        }
    }
    
    // Mengalihkan untuk menghindari pengiriman ulang formulir
    redirect('/pages/pos/index.php' . ($category_id > 0 ? '?category=' . $category_id : ''));
}

// Menghitung total keranjang
$cart_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="flex flex-col md:flex-row gap-6">
    <!-- Bagian produk (sisi kiri) -->
    <div class="w-full md:w-2/3">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold mb-6">Kasir - Point of Sale</h1>
            
            <!-- Filter berdasarkan kategori -->
            <div class="mb-6">
                <div class="flex flex-wrap gap-2">
                    <a href="<?= SITE_URL ?>/pages/pos/index.php" class="px-4 py-2 rounded-full transition-all duration-200 <?= $category_id == 0 ? 'bg-primary text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                        Semua
                    </a>
                    <?php foreach ($categories as $category): ?>
                    <a href="<?= SITE_URL ?>/pages/pos/index.php?category=<?= $category['id'] ?>" class="px-4 py-2 rounded-full transition-all duration-200 <?= $category_id == $category['id'] ? 'bg-primary text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                        <?= $category['name'] ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Pencarian produk -->
            <div class="mb-6">
                <div class="relative">
                    <input type="text" id="search-product" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Cari produk...">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <!-- Grid produk -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4" id="products-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-item bg-white border border-gray-100 rounded-lg overflow-hidden shadow hover:shadow-md transition-all duration-300 transform hover:-translate-y-1" data-name="<?= strtolower($product['name']) ?>">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        
                        <div class="p-4">
                            <h3 class="font-semibold text-gray-800 mb-2 truncate"><?= $product['name'] ?></h3>
                            <p class="text-primary font-bold text-lg"><?= formatCurrency($product['price']) ?></p>
                            <?php if (!empty($product['description'])): ?>
                            <p class="text-gray-500 text-sm mt-1 truncate"><?= $product['description'] ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="px-4 py-3 bg-gray-50">
                            <button type="submit" class="w-full bg-primary text-white py-2 px-4 rounded-md hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50 transition duration-200 flex items-center justify-center">
                                <i class="fas fa-plus mr-2"></i> Tambah
                            </button>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pesan jika tidak ada produk -->
            <?php if (empty($products)): ?>
            <div class="text-center py-8">
                <p class="text-gray-500">Tidak ada produk yang tersedia dalam kategori ini.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Keranjang belanja (sisi kanan) -->
    <div class="w-full md:w-1/3">
        <div class="bg-white rounded-lg shadow-md p-6 sticky top-6 cart-sidebar">
            <h2 class="text-xl font-bold mb-4 flex items-center"><i class="fas fa-shopping-cart mr-2 text-primary"></i> Keranjang Belanja</h2>
            
            <!-- Daftar produk dalam keranjang -->
            <?php if (empty($_SESSION['cart'])): ?>
            <div class="text-center py-8">
                <p class="text-gray-500">Keranjang kosong</p>
                <i class="fas fa-shopping-basket text-gray-300 text-5xl mt-4"></i>
            </div>
            <?php else: ?>
            <div class="mb-4 max-h-96 overflow-y-auto cart-items">
                <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                <div class="flex items-center justify-between py-3 border-b cart-item">
                    <div class="flex-1">
                        <h4 class="font-medium text-gray-800"><?= $item['name'] ?></h4>
                        <p class="text-primary font-semibold"><?= formatCurrency($item['price']) ?> x <?= $item['quantity'] ?></p>
                    </div>
                    <div class="flex items-center">
                        <form method="POST" action="" class="flex items-center">
                            <input type="hidden" name="action" value="update_quantity">
                            <input type="hidden" name="item_index" value="<?= $index ?>">
                            <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="w-16 border border-gray-300 rounded-md px-2 py-1 text-center">
                            <button type="submit" class="ml-2 text-primary hover:text-primary-dark">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </form>
                        <form method="POST" action="" class="ml-2">
                            <input type="hidden" name="action" value="remove_item">
                            <input type="hidden" name="item_index" value="<?= $index ?>">
                            <button type="submit" class="text-red-500 hover:text-red-700 transition-colors duration-200">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Total dan tombol aksi -->
            <div class="border-t border-gray-200 pt-4 mt-2">
                <div class="flex justify-between mb-4">
                    <span class="text-lg font-bold">Total:</span>
                    <span class="text-xl font-bold text-primary"><?= formatCurrency($cart_total) ?></span>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <!-- Tombol untuk mengosongkan keranjang -->
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="w-full bg-gray-100 text-gray-700 py-3 px-4 rounded-lg hover:bg-gray-200 transition-all duration-200 flex items-center justify-center shadow-sm">
                            <i class="fas fa-trash-alt mr-2"></i> Kosongkan
                        </button>
                    </form>
                    
                    <!-- Tombol untuk menyelesaikan pembelian -->
                    <button type="button" id="checkout-btn" class="w-full bg-secondary text-white py-3 px-4 rounded-lg hover:bg-secondary-dark transition-all duration-200 flex items-center justify-center shadow-md">
                        <i class="fas fa-check-circle mr-2"></i> Proses
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal daftar pesanan -->
<div id="checkout-modal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="modal-content">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800">Daftar Pesanan</h3>
            <button type="button" id="close-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Daftar pesanan -->
        <div class="mb-6 max-h-60 overflow-y-auto">
            <table class="w-full">
                <thead class="bg-gray-50 sticky top-0">
                    <tr>
                        <th class="py-2 px-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Menu</th>
                        <th class="py-2 px-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                        <th class="py-2 px-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                        <th class="py-2 px-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                    <tr>
                        <td class="py-3 px-3">
                            <div class="font-medium text-gray-900"><?= $item['name'] ?></div>
                        </td>
                        <td class="py-3 px-3 text-right"><?= $item['quantity'] ?></td>
                        <td class="py-3 px-3 text-right"><?= formatCurrency($item['price']) ?></td>
                        <td class="py-3 px-3 text-right font-medium"><?= formatCurrency($item['price'] * $item['quantity']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="py-3 px-3 text-right font-bold">Total:</td>
                        <td class="py-3 px-3 text-right font-bold text-primary"><?= formatCurrency($cart_total) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <!-- Tombol aksi -->
        <div class="flex justify-end gap-3">
            <button type="button" id="cancel-checkout" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                Kembali
            </button>
            <button type="button" id="proceed-payment" class="bg-primary text-white py-3 px-5 rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md flex items-center">
                <i class="fas fa-credit-card mr-2"></i> Bayar
            </button>
        </div>
    </div>
</div>

<!-- Modal pembayaran -->
<div id="payment-modal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md transform transition-all duration-300 scale-95 opacity-0" id="payment-modal-content">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-gray-800">Selesaikan Pembayaran</h3>
            <button type="button" id="close-payment-modal" class="text-gray-500 hover:text-gray-700 transition-colors duration-200 rounded-full hover:bg-gray-100 p-2">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" action="" id="payment-form">
            <input type="hidden" name="action" value="process_sale">
            
            <!-- Informasi pelanggan -->
            <div class="mb-5">
                <label for="customer_name" class="block text-gray-700 font-medium mb-2">Nama Pelanggan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-user text-gray-400"></i>
                    </div>
                    <input type="text" id="customer_name" name="customer_name" class="w-full border border-gray-200 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Masukkan nama pelanggan">
                </div>
            </div>
            
            <!-- Metode pembayaran -->
            <div class="mb-5">
                <label class="block text-gray-700 font-medium mb-2">Metode Pembayaran</label>
                <div class="grid grid-cols-3 gap-3">
                    <label class="payment-method-option flex flex-col items-center border border-gray-200 rounded-lg p-3 cursor-pointer hover:bg-gray-50 transition-all duration-200">
                        <input type="radio" name="payment_method" value="cash" class="sr-only" checked>
                        <i class="fas fa-money-bill-wave text-2xl mb-2 text-green-500"></i>
                        <span>Tunai</span>
                    </label>
                    <label class="payment-method-option flex flex-col items-center border border-gray-200 rounded-lg p-3 cursor-pointer hover:bg-gray-50 transition-all duration-200">
                        <input type="radio" name="payment_method" value="card" class="sr-only">
                        <i class="fas fa-credit-card text-2xl mb-2 text-blue-500"></i>
                        <span>Kartu</span>
                    </label>
                    <label class="payment-method-option flex flex-col items-center border border-gray-200 rounded-lg p-3 cursor-pointer hover:bg-gray-50 transition-all duration-200">
                        <input type="radio" name="payment_method" value="transfer" class="sr-only">
                        <i class="fas fa-exchange-alt text-2xl mb-2 text-purple-500"></i>
                        <span>Transfer</span>
                    </label>
                </div>
            </div>
            
            <!-- Catatan -->
            <div class="mb-5">
                <label for="notes" class="block text-gray-700 font-medium mb-2">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" class="w-full border border-gray-200 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm" placeholder="Tambahkan catatan tentang penjualan"></textarea>
            </div>
            
            <!-- Ringkasan penjualan -->
            <div class="mb-6 bg-gray-50 p-4 rounded-lg border border-gray-100 shadow-sm">
                <h4 class="font-medium mb-3 text-gray-700">Ringkasan Penjualan</h4>
                <div class="flex justify-between mb-2 text-gray-600">
                    <span>Total Produk:</span>
                    <span class="font-medium"><?= array_sum(array_column($_SESSION['cart'], 'quantity')) ?></span>
                </div>
                <div class="flex justify-between font-bold text-lg pt-2 border-t border-gray-200 mt-2">
                    <span>Total Pembayaran:</span>
                    <span class="text-primary"><?= formatCurrency($cart_total) ?></span>
                </div>
            </div>
            
            <!-- Tombol aksi -->
            <div class="flex justify-end gap-3">
                <button type="button" id="back-to-order" class="bg-gray-100 text-gray-700 py-3 px-5 rounded-lg hover:bg-gray-200 transition-all duration-200 shadow-sm">
                    Kembali
                </button>
                <button type="submit" class="bg-primary text-white py-3 px-5 rounded-lg hover:bg-primary-dark transition-all duration-200 shadow-md flex items-center">
                    <i class="fas fa-check-circle mr-2"></i> Selesaikan Penjualan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Script khusus halaman -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Pencarian produk
        const searchInput = document.getElementById('search-product');
        const productsGrid = document.getElementById('products-grid');
        const productItems = productsGrid.querySelectorAll('.product-item');
        
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            
            productItems.forEach(function(item) {
                const productName = item.dataset.name;
                if (productName.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
        
        // Modal daftar pesanan
        const checkoutBtn = document.getElementById('checkout-btn');
        const checkoutModal = document.getElementById('checkout-modal');
        const closeModal = document.getElementById('close-modal');
        const modalContent = document.getElementById('modal-content');
        const cancelCheckoutBtn = document.getElementById('cancel-checkout');
        const proceedPaymentBtn = document.getElementById('proceed-payment');
        
        // Modal pembayaran
        const paymentModal = document.getElementById('payment-modal');
        const paymentModalContent = document.getElementById('payment-modal-content');
        const closePaymentModalBtn = document.getElementById('close-payment-modal');
        const backToOrderBtn = document.getElementById('back-to-order');
        
        function openCheckoutModal() {
            checkoutModal.classList.remove('hidden');
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        
        function closeCheckoutModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                checkoutModal.classList.add('hidden');
            }, 300);
        }
        
        function openPaymentModal() {
            // Tutup modal daftar pesanan
            closeCheckoutModal();
            
            // Buka modal pembayaran
            paymentModal.classList.remove('hidden');
            setTimeout(() => {
                paymentModalContent.classList.remove('scale-95', 'opacity-0');
                paymentModalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        
        function closePaymentModal() {
            paymentModalContent.classList.remove('scale-100', 'opacity-100');
            paymentModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                paymentModal.classList.add('hidden');
            }, 300);
        }
        
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', openCheckoutModal);
        }
        
        closeModal.addEventListener('click', closeCheckoutModal);
        
        if (cancelCheckoutBtn) {
            cancelCheckoutBtn.addEventListener('click', closeCheckoutModal);
        }
        
        if (proceedPaymentBtn) {
            proceedPaymentBtn.addEventListener('click', openPaymentModal);
        }
        
        if (closePaymentModalBtn) {
            closePaymentModalBtn.addEventListener('click', closePaymentModal);
        }
        
        if (backToOrderBtn) {
            backToOrderBtn.addEventListener('click', function() {
                closePaymentModal();
                setTimeout(() => {
                    openCheckoutModal();
                }, 350);
            });
        }
        
        // Menutup modal saat mengklik di luar
        window.addEventListener('click', function(event) {
            if (event.target === checkoutModal) {
                closeCheckoutModal();
            }
            if (event.target === paymentModal) {
                closePaymentModal();
            }
        });
    });
</script>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>