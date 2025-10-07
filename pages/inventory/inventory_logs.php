<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memeriksa apakah pengguna sudah login
requireLogin();

// Mendapatkan ID bahan jika disediakan
$ingredient_id = isset($_GET['ingredient_id']) ? intval($_GET['ingredient_id']) : null;

// Mengatur filter
$filters = [];
$filter_sql = '';

// Memfilter berdasarkan bahan tertentu jika disediakan
if ($ingredient_id) {
    $filters[] = "ingredient_id = $ingredient_id";
    $ingredient = fetchOne("SELECT name FROM ingredients WHERE id = $ingredient_id");
}

// Memfilter berdasarkan jenis pergerakan jika disediakan
if (isset($_GET['type']) && in_array($_GET['type'], ['in', 'out'])) {
    $type = $_GET['type'];
    $filters[] = "type = '$type'";
}

// Memfilter berdasarkan tanggal jika disediakan
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $date_from = $_GET['date_from'];
    $filters[] = "DATE(created_at) >= '$date_from'";
}

if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $date_to = $_GET['date_to'];
    $filters[] = "DATE(created_at) <= '$date_to'";
}

// Membangun klausa WHERE
if (!empty($filters)) {
    $filter_sql = 'WHERE ' . implode(' AND ', $filters);
}

// Mendapatkan catatan pergerakan inventaris
$logs = fetchAll("SELECT il.*, i.name as ingredient_name, i.unit 
                 FROM inventory_logs il 
                 JOIN ingredients i ON il.ingredient_id = i.id 
                 $filter_sql 
                 ORDER BY il.created_at DESC 
                 LIMIT 100");

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">
            <?php if ($ingredient_id && isset($ingredient)): ?>
                Pergerakan Inventaris: <?= $ingredient['name'] ?>
            <?php else: ?>
                Pergerakan Inventaris
            <?php endif; ?>
        </h1>
        <div>
            <a href="<?= SITE_URL ?>/pages/inventory/index.php" class="bg-gray-500 text-white py-2 px-4 rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-opacity-50 transition duration-200">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
        </div>
    </div>
    
    <!-- Filter -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <form action="" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <?php if ($ingredient_id): ?>
                <input type="hidden" name="ingredient_id" value="<?= $ingredient_id ?>">
            <?php else: ?>
                <div>
                    <label for="ingredient_id" class="block text-sm font-medium text-gray-700 mb-1">Bahan</label>
                    <select name="ingredient_id" id="ingredient_id" class="w-full px-3 py-2 border rounded-md">
                        <option value="">Semua bahan</option>
                        <?php 
                        $ingredients = fetchAll("SELECT id, name FROM ingredients ORDER BY name");
                        foreach ($ingredients as $ing): 
                        ?>
                        <option value="<?= $ing['id'] ?>" <?= ($ingredient_id == $ing['id']) ? 'selected' : '' ?>>
                            <?= $ing['name'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <div>
                <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Jenis Pergerakan</label>
                <select name="type" id="type" class="w-full px-3 py-2 border rounded-md">
                    <option value="">Semua</option>
                    <option value="in" <?= (isset($_GET['type']) && $_GET['type'] == 'in') ? 'selected' : '' ?>>Masuk</option>
                    <option value="out" <?= (isset($_GET['type']) && $_GET['type'] == 'out') ? 'selected' : '' ?>>Keluar</option>
                </select>
            </div>
            
            <div>
                <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Dari</label>
                <input type="date" name="date_from" id="date_from" class="w-full px-3 py-2 border rounded-md" value="<?= $_GET['date_from'] ?? '' ?>">
            </div>
            
            <div>
                <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Sampai</label>
                <input type="date" name="date_to" id="date_to" class="w-full px-3 py-2 border rounded-md" value="<?= $_GET['date_to'] ?? '' ?>">
            </div>
            
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="bg-primary text-white py-2 px-4 rounded-md hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50 transition duration-200">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>
    
    <!-- Tabel Pergerakan -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 bg-gray-50 border-b">
            <h2 class="text-lg font-semibold">Riwayat Pergerakan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="py-3 px-4 text-left">Tanggal</th>
                        <th class="py-3 px-4 text-left">Bahan</th>
                        <th class="py-3 px-4 text-left">Jenis</th>
                        <th class="py-3 px-4 text-left">Jumlah</th>
                        <th class="py-3 px-4 text-left">Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="py-4 px-4 text-center text-gray-500">Tidak ada pergerakan yang tercatat</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="py-3 px-4"><?= formatDateTime($log['created_at']) ?></td>
                            <td class="py-3 px-4"><?= $log['ingredient_name'] ?></td>
                            <td class="py-3 px-4">
                                <?php if ($log['type'] == 'in'): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-arrow-down mr-1"></i> Masuk
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-arrow-up mr-1"></i> Keluar
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4"><?= $log['quantity'] ?> <?= $log['unit'] ?></td>
                            <td class="py-3 px-4"><?= $log['description'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>