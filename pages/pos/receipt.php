<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Verifikasi apakah pengguna sudah login
requireLogin();

// Verifikasi apakah ID penjualan disediakan
if (!isset($_GET['id'])) {
    setAlert('error', 'ID penjualan tidak disediakan');
    redirect('/pages/pos/index.php');
}

$sale_id = intval($_GET['id']);

// Mendapatkan data penjualan
$sale = fetchOne("SELECT s.*, u.name as user_name 
                 FROM sales s 
                 JOIN users u ON s.user_id = u.id 
                 WHERE s.id = $sale_id");

if (!$sale) {
    setAlert('error', 'Penjualan tidak ditemukan');
    redirect('/pages/pos/index.php');
}

// Mendapatkan detail penjualan
$sale_details = fetchAll("SELECT sd.*, p.name as product_name 
                         FROM sale_details sd 
                         JOIN products p ON sd.product_id = p.id 
                         WHERE sd.sale_id = $sale_id");

// Incluir header
include_once ROOT_PATH . '/includes/header.php';
?>
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Invoice Penjualan</h1>
            <div>
                <button onclick="window.print()" class="bg-primary text-white py-2 px-4 rounded-md hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50 transition duration-200">
                    <i class="fas fa-print mr-2"></i> Cetak
                </button>
                <a href="<?= SITE_URL ?>/pages/pos/index.php" class="ml-2 bg-gray-500 text-white py-2 px-4 rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-opacity-50 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
            </div>
        </div>
        
        <div class="print-section">
            <!-- Header invoice -->
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold">Dapur Nyugehi</h2>
                <p class="text-gray-600">Jl. Diponegoro No. 123, Ungaran Barat</p>
                <p class="text-gray-600">Telp: 081234567890</p>
            </div>
            
            <!-- Informasi penjualan -->
            <div class="grid grid-cols-2 gap-4 mb-6">
                <div>
                    <p><strong>Invoice:</strong> <?= $sale['invoice_number'] ?></p>
                    <p><strong>Tanggal:</strong> <?= formatDateTime($sale['created_at']) ?></p>
                </div>
                <div class="text-right">
                    <p><strong>Pelanggan:</strong> <?= $sale['customer_name'] ?: 'Pelanggan Umum' ?></p>
                    <p><strong>Kasir:</strong> <?= $sale['user_name'] ?></p>
                </div>
            </div>
            
            <!-- Detail penjualan -->
            <div class="mb-6">
                <table class="w-full">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="py-2 px-4 text-left">Produk</th>
                            <th class="py-2 px-4 text-right">Harga</th>
                            <th class="py-2 px-4 text-right">Jumlah</th>
                            <th class="py-2 px-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sale_details as $detail): ?>
                        <tr class="border-b">
                            <td class="py-2 px-4"><?= $detail['product_name'] ?></td>
                            <td class="py-2 px-4 text-right"><?= formatCurrency($detail['price']) ?></td>
                            <td class="py-2 px-4 text-right"><?= $detail['quantity'] ?></td>
                            <td class="py-2 px-4 text-right"><?= formatCurrency($detail['price'] * $detail['quantity']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="py-2 px-4 text-right font-bold">Total:</td>
                            <td class="py-2 px-4 text-right font-bold"><?= formatCurrency($sale['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Informasi tambahan -->
            <div class="mb-6">
                <p><strong>Metode pembayaran:</strong> 
                    <?php 
                    switch ($sale['payment_method']) {
                        case 'cash':
                            echo 'Tunai';
                            break;
                        case 'card':
                            echo 'Kartu';
                            break;
                        case 'transfer':
                            echo 'Transfer';
                            break;
                        default:
                            echo $sale['payment_method'];
                    }
                    ?>
                </p>
                <?php if (!empty($sale['notes'])): ?>
                <p><strong>Catatan:</strong> <?= $sale['notes'] ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Footer invoice -->
            <div class="text-center mt-8">
                <p>Terima kasih atas pembelian Anda!</p>
                <p class="text-sm text-gray-600">Kunjungi website kami: www.dapurnyugehi.com</p>
            </div>
        </div>
    </div>
</div>

<style>@media print {
    body * {
        visibility: hidden;
    }

    .print-section,
    .print-section * {
        visibility: visible;
    }

    .print-section {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding-left: 10mm;   /* jarak kiri */
        padding-right: 10mm;  /* jarak kanan */
        box-sizing: border-box; /* biar padding masuk hitungan lebar */
    }

    .no-print {
        display: none !important;
    }
}

</style>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>