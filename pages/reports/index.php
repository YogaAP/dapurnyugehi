<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Verifikasi apakah pengguna sudah login
requireLogin();

// Konfigurasi filter tanggal
$today = date('Y-m-d');
$start_of_month = date('Y-m-01');
$end_of_month = date('Y-m-t');

$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : $start_of_month;
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : $today;

// Mendapatkan statistik umum
$total_sales = fetchOne("SELECT COUNT(*) as count, SUM(total_amount) as total 
                        FROM sales 
                        WHERE DATE(created_at) BETWEEN '$date_from' AND '$date_to'");

$total_products_sold = fetchOne("SELECT SUM(quantity) as total 
                                FROM sale_details sd 
                                JOIN sales s ON sd.sale_id = s.id 
                                WHERE DATE(s.created_at) BETWEEN '$date_from' AND '$date_to'");

$avg_sale_value = $total_sales['count'] > 0 ? $total_sales['total'] / $total_sales['count'] : 0;

// Mendapatkan penjualan harian untuk grafik
$daily_sales = fetchAll("SELECT DATE(created_at) as date, SUM(total_amount) as total 
                        FROM sales 
                        WHERE DATE(created_at) BETWEEN '$date_from' AND '$date_to' 
                        GROUP BY DATE(created_at) 
                        ORDER BY date");

// Mendapatkan produk terlaris
$top_products = fetchAll("SELECT p.name, SUM(sd.quantity) as total_quantity, SUM(sd.quantity * sd.price) as total_amount 
                         FROM sale_details sd 
                         JOIN products p ON sd.product_id = p.id 
                         JOIN sales s ON sd.sale_id = s.id 
                         WHERE DATE(s.created_at) BETWEEN '$date_from' AND '$date_to' 
                         GROUP BY p.id 
                         ORDER BY total_quantity DESC 
                         LIMIT 10");

// Mendapatkan penjualan berdasarkan kategori
$sales_by_category = fetchAll("SELECT c.name, SUM(sd.quantity * sd.price) as total_amount 
                              FROM sale_details sd 
                              JOIN products p ON sd.product_id = p.id 
                              JOIN categories c ON p.category_id = c.id 
                              JOIN sales s ON sd.sale_id = s.id 
                              WHERE DATE(s.created_at) BETWEEN '$date_from' AND '$date_to' 
                              GROUP BY c.id 
                              ORDER BY total_amount DESC");

// Mendapatkan bahan dengan stok rendah
$low_stock_ingredients = fetchAll("SELECT * FROM ingredients WHERE stock < min_stock ORDER BY (stock/min_stock) ASC LIMIT 5");

// Menyertakan header
include_once ROOT_PATH . '/includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Laporan dan Statistik</h1>
            <p class="text-gray-600 mt-2">Analisis penjualan dan kinerja bisnis</p>
        </div>
        <div class="flex items-center">
            <span class="text-gray-500 mr-2">Periode:</span>
            <span class="font-medium text-primary"><?= date('d M', strtotime($date_from)) ?> - <?= date('d M Y', strtotime($date_to)) ?></span>
        </div>
    </div>
    
    <!-- Filtros de fecha -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 border border-gray-100">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Filter berdasarkan periode</h2>
        <form action="" method="GET" class="flex flex-col md:flex-row flex-wrap items-end gap-4">
            <div class="w-full md:w-auto">
                <label for="date_from" class="block text-gray-700 font-medium mb-2">Tanggal Dari</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-calendar-alt text-gray-400"></i>
                    </div>
                    <input type="date" name="date_from" id="date_from" class="pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm w-full" value="<?= $date_from ?>">
                </div>
            </div>
            
            <div class="w-full md:w-auto">
                <label for="date_to" class="block text-gray-700 font-medium mb-2">Tanggal Sampai</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <i class="fas fa-calendar-alt text-gray-400"></i>
                    </div>
                    <input type="date" name="date_to" id="date_to" class="pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm w-full" value="<?= $date_to ?>">
                </div>
            </div>
            
            <div class="w-full md:w-auto">
                <button type="submit" class="bg-primary text-white py-3 px-6 rounded-lg hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-opacity-50 transition-all duration-200 shadow-md flex items-center w-full md:w-auto justify-center">
                    <i class="fas fa-filter mr-2"></i> Terapkan Filter
                </button>
            </div>
            
            <!-- Pintasan tanggal -->
            <div class="ml-auto flex flex-wrap gap-2 mt-4 md:mt-0">
                <a href="?date_from=<?= date('Y-m-d') ?>&date_to=<?= date('Y-m-d') ?>" class="text-sm px-4 py-2 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200 shadow-sm flex items-center">
                    <i class="fas fa-calendar-day mr-2 text-gray-500"></i> Hari Ini
                </a>
                <a href="?date_from=<?= date('Y-m-d', strtotime('-7 days')) ?>&date_to=<?= date('Y-m-d') ?>" class="text-sm px-4 py-2 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200 shadow-sm flex items-center">
                    <i class="fas fa-calendar-week mr-2 text-gray-500"></i> Minggu Terakhir
                </a>
                <a href="?date_from=<?= date('Y-m-01') ?>&date_to=<?= date('Y-m-t') ?>" class="text-sm px-4 py-2 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200 shadow-sm flex items-center">
                    <i class="fas fa-calendar-alt mr-2 text-gray-500"></i> Bulan Ini
                </a>
                <a href="?date_from=<?= date('Y-m-01', strtotime('-1 month')) ?>&date_to=<?= date('Y-m-t', strtotime('-1 month')) ?>" class="text-sm px-4 py-2 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200 shadow-sm flex items-center">
                    <i class="fas fa-calendar-minus mr-2 text-gray-500"></i> Bulan Sebelumnya
                </a>
            </div>
        </form>
    </div>
    
    <!-- Kartu statistik -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow duration-300 transform hover:-translate-y-1">
            <div class="flex items-center">
                <div class="p-4 rounded-full bg-primary bg-opacity-10 text-primary shadow-sm">
                    <i class="fas fa-shopping-cart text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">Total Penjualan</h3>
                    <div class="flex items-end">
                        <span class="text-3xl font-bold text-gray-800"><?= formatCurrency($total_sales['total'] ?? 0) ?></span>
                    </div>
                    <span class="text-sm text-gray-500 mt-1 block"><?= $total_sales['count'] ?? 0 ?> pesanan total</span>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100">
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500">Rata-rata per penjualan</span>
                    <span class="text-sm font-medium text-gray-800"><?= formatCurrency($avg_sale_value) ?></span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow duration-300 transform hover:-translate-y-1">
            <div class="flex items-center">
                <div class="p-4 rounded-full bg-green-500 bg-opacity-10 text-green-500 shadow-sm">
                    <i class="fas fa-utensils text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">Produk Terjual</h3>
                    <div class="flex items-end">
                        <span class="text-3xl font-bold text-gray-800"><?= $total_products_sold['total'] ?? 0 ?></span>
                    </div>
                    <span class="text-sm text-gray-500 mt-1 block">unit total</span>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100">
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500">Rata-rata harian</span>
                    <span class="text-sm font-medium text-gray-800"><?= round(($total_products_sold['total'] ?? 0) / max(1, count($daily_sales))) ?> unit</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-shadow duration-300 transform hover:-translate-y-1">
            <div class="flex items-center">
                <div class="p-4 rounded-full bg-blue-500 bg-opacity-10 text-blue-500 shadow-sm">
                    <i class="fas fa-chart-line text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-gray-500 text-sm font-medium">Kinerja</h3>
                    <div class="flex items-end">
                        <span class="text-3xl font-bold text-gray-800"><?= formatCurrency($avg_sale_value) ?></span>
                    </div>
                    <span class="text-sm text-gray-500 mt-1 block">nilai rata-rata per pesanan</span>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100">
                <div class="flex justify-between items-center">
                    <span class="text-xs text-gray-500">Periode dianalisis</span>
                    <span class="text-sm font-medium text-gray-800"><?= count($daily_sales) ?> hari</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Grafik -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Gráfico de ventas diarias -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">Penjualan Harian</h2>
                <div class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-lg">
                    <i class="fas fa-calendar-alt mr-1"></i> <?= count($daily_sales) ?> hari
                </div>
            </div>
            <div class="h-80">
                <canvas id="dailySalesChart" class="chart-canvas"></canvas>
            </div>
        </div>
        
        <!-- Grafik penjualan berdasarkan kategori -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">Penjualan berdasarkan Kategori</h2>
                <div class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-lg">
                    <i class="fas fa-tags mr-1"></i> <?= count($sales_by_category) ?> kategori
                </div>
            </div>
            <div class="h-80">
                <canvas id="categorySalesChart" class="chart-canvas"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Tabel data -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Produk terlaris -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <div class="flex items-center">
                    <div class="p-2 rounded-lg bg-green-500 bg-opacity-10 text-green-600 mr-3">
                        <i class="fas fa-crown"></i>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800">Produk Terlaris</h2>
                </div>
                <div class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-lg">
                    <i class="fas fa-chart-bar mr-1"></i> Top <?= count($top_products) ?>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produk</th>
                            <th class="py-3 px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                            <th class="py-3 px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($top_products)): ?>
                        <tr>
                            <td colspan="3" class="py-6 px-6 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-500">
                                    <i class="fas fa-chart-pie text-3xl mb-2 text-gray-300"></i>
                                    <p>Tidak ada data tersedia untuk periode ini</p>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($top_products as $index => $product): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-150 ease-in-out">
                                <td class="py-4 px-6">
                                    <div class="flex items-center">
                                        <?php if ($index < 3): ?>
                                        <div class="flex-shrink-0 h-8 w-8 rounded-full flex items-center justify-center mr-3 <?= $index === 0 ? 'bg-yellow-100 text-yellow-600' : ($index === 1 ? 'bg-gray-100 text-gray-600' : 'bg-amber-100 text-amber-600') ?>">
                                            <span class="font-bold"><?= $index + 1 ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="<?= $index < 3 ? '' : 'ml-8' ?>">
                                            <div class="font-medium text-gray-900"><?= $product['name'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-right font-medium"><?= $product['total_quantity'] ?> <span class="text-xs text-gray-500">unit</span></td>
                                <td class="py-4 px-6 text-right font-bold text-gray-900"><?= formatCurrency($product['total_amount']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Bahan dengan stok rendah -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                <div class="flex items-center">
                    <div class="p-2 rounded-lg bg-red-500 bg-opacity-10 text-red-600 mr-3">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800">Bahan dengan Stok Rendah</h2>
                </div>
                <div class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-lg">
                    <i class="fas fa-boxes mr-1"></i> <?= count($low_stock_ingredients) ?> peringatan
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="py-3 px-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bahan</th>
                            <th class="py-3 px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Stok Saat Ini</th>
                            <th class="py-3 px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Stok Minimum</th>
                            <th class="py-3 px-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($low_stock_ingredients)): ?>
                        <tr>
                            <td colspan="4" class="py-6 px-6 text-center">
                                <div class="flex flex-col items-center justify-center text-gray-500">
                                    <i class="fas fa-check-circle text-3xl mb-2 text-green-400"></i>
                                    <p>Semua bahan memiliki stok yang cukup</p>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($low_stock_ingredients as $ingredient): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-150 ease-in-out">
                                <td class="py-4 px-6">
                                    <div class="font-medium text-gray-900"><?= $ingredient['name'] ?></div>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <span class="font-bold text-red-600"><?= $ingredient['stock'] ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?= $ingredient['unit'] ?></span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <span class="font-medium"><?= $ingredient['min_stock'] ?></span>
                                    <span class="text-xs text-gray-500 ml-1"><?= $ingredient['unit'] ?></span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 shadow-sm">
                                        <i class="fas fa-exclamation-circle mr-1"></i> Stok Ulang Segera
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Konfigurasi grafik dengan Chart.js
    document.addEventListener('DOMContentLoaded', function() {
        // Warna kustom untuk grafik
        const primaryColor = '#4F46E5'; // Indigo-600
        const primaryColorLight = 'rgba(79, 70, 229, 0.1)'; // Indigo-600 dengan transparansi
        const gridColor = 'rgba(243, 244, 246, 0.8)'; // Gray-100
        const textColor = '#6B7280'; // Gray-500
        
        // Data untuk grafik penjualan harian
        const dailySalesData = {
            labels: [<?php echo implode(', ', array_map(function($item) { return '"' . date('d/m', strtotime($item['date'])) . '"'; }, $daily_sales)); ?>],
            datasets: [{
                label: 'Penjualan Harian',
                data: [<?php echo implode(', ', array_map(function($item) { return $item['total']; }, $daily_sales)); ?>],
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                borderColor: '#4F46E5',
                borderWidth: 2,
                tension: 0.4,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#4F46E5',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true
            }]
        };
        
        // Konfigurasi grafik penjualan harian
        const dailySalesConfig = {
            type: 'line',
            data: dailySalesData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor,
                            drawBorder: false
                        },
                        ticks: {
                            color: textColor,
                            font: {
                                family: '"Inter", sans-serif',
                                size: 11
                            },
                            padding: 10,
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            color: textColor,
                            font: {
                                family: '"Inter", sans-serif',
                                size: 11
                            },
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#111827',
                        titleFont: {
                            family: '"Inter", sans-serif',
                            size: 13,
                            weight: 'bold'
                        },
                        bodyColor: '#6B7280',
                        bodyFont: {
                            family: '"Inter", sans-serif',
                            size: 12
                        },
                        borderColor: '#E5E7EB',
                        borderWidth: 1,
                        padding: 12,
                        boxPadding: 6,
                        usePointStyle: true,
                        callbacks: {
                            title: function(context) {
                                return context[0].label;
                            },
                            label: function(context) {
                                return 'Penjualan: Rp ' + context.raw.toLocaleString();
                            }
                        }
                    }
                }
            }
        };
        
        // Data untuk grafik penjualan berdasarkan kategori
        const categorySalesData = {
            labels: [<?php echo implode(', ', array_map(function($item) { return '"' . $item['name'] . '"'; }, $sales_by_category)); ?>],
            datasets: [{
                label: 'Penjualan berdasarkan Kategori',
                data: [<?php echo implode(', ', array_map(function($item) { return $item['total_amount']; }, $sales_by_category)); ?>],
                backgroundColor: [
                    'rgba(79, 70, 229, 0.8)',   // Indigo
                    'rgba(16, 185, 129, 0.8)',  // Emerald
                    'rgba(245, 158, 11, 0.8)',  // Amber
                    'rgba(239, 68, 68, 0.8)',   // Red
                    'rgba(59, 130, 246, 0.8)',  // Blue
                    'rgba(236, 72, 153, 0.8)',  // Pink
                    'rgba(139, 92, 246, 0.8)',  // Purple
                    'rgba(20, 184, 166, 0.8)',  // Teal
                    'rgba(249, 115, 22, 0.8)',  // Orange
                    'rgba(75, 85, 99, 0.8)'     // Gray
                ],
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 15,
                cutout: '70%',
                radius: '90%'
            }]
        };
        
        // Konfigurasi grafik penjualan berdasarkan kategori
        const categorySalesConfig = {
            type: 'doughnut',
            data: categorySalesData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: 20
                },
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: textColor,
                            font: {
                                family: '"Inter", sans-serif',
                                size: 11
                            },
                            padding: 15,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#111827',
                        titleFont: {
                            family: '"Inter", sans-serif',
                            size: 13,
                            weight: 'bold'
                        },
                        bodyColor: '#6B7280',
                        bodyFont: {
                            family: '"Inter", sans-serif',
                            size: 12
                        },
                        borderColor: '#E5E7EB',
                        borderWidth: 1,
                        padding: 12,
                        boxPadding: 6,
                        usePointStyle: true,
                        callbacks: {
                            title: function(context) {
                                return context[0].label;
                            },
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `Penjualan: Rp ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        };
        
        // Render grafik
        new Chart(document.getElementById('dailySalesChart'), dailySalesConfig);
        new Chart(document.getElementById('categorySalesChart'), categorySalesConfig);
    });
</script>

<?php include_once ROOT_PATH . '/includes/footer.php'; ?>