<?php
// Archivo de funciones auxiliares

// Función para limpiar datos de entrada
function sanitize($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitize($value);
        }
    } else {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
    return $input;
}

// Función para generar un ID único
function generateUniqueId($prefix = '') {
    return $prefix . time() . rand(1000, 9999);
}

// Función para generar un número de factura
function generateInvoiceNumber() {
    $prefix = 'INV';
    $date = date('Ymd');
    $random = rand(1000, 9999);
    return $prefix . $date . $random;
}

// Fungsi untuk mendapatkan resep berdasarkan product_id
function getRecipeByProductId($product_id) {
    // Pastikan product_id adalah integer
    $product_id = (int)$product_id;
    $sql = "SELECT r.*, i.name as ingredient_name, i.unit as ingredient_unit 
            FROM recipes r 
            JOIN ingredients i ON r.ingredient_id = i.id 
            WHERE r.product_id = $product_id";
    return fetchAll($sql);
}

// Fungsi untuk mengurangi stok bahan berdasarkan resep
function reduceIngredientsStockByRecipe($recipes, $quantity = 1, $sale_id = null) {
    $success = true;
    
    // Mulai transaksi database
    global $db;
    $db->begin_transaction();
    
    try {
        foreach ($recipes as $recipe) {
            $ingredient_id = $recipe['ingredient_id'];
            $recipe_quantity = $recipe['quantity'];
            $total_quantity_needed = $recipe_quantity * $quantity;
            
            // Dapatkan stok bahan saat ini
            $ingredient = fetchOne("SELECT stock FROM ingredients WHERE id = $ingredient_id");
            
            if (!$ingredient) {
                throw new Exception("Bahan dengan ID $ingredient_id tidak ditemukan");
            }
            
            $current_stock = $ingredient['stock'];
            $new_stock = $current_stock - $total_quantity_needed;
            
            // Pastikan stok tidak negatif
            if ($new_stock < 0) {
                $new_stock = 0;
                // Opsional: Bisa menambahkan log atau peringatan di sini
            }
            
            // Update stok bahan
            $update_result = update('ingredients', ['stock' => $new_stock], "id = $ingredient_id");
            
            if (!$update_result) {
                throw new Exception("Gagal mengupdate stok bahan dengan ID $ingredient_id");
            }
            
            // Log perubahan stok
            $log_data = [
                'ingredient_id' => $ingredient_id,
                'quantity' => $total_quantity_needed,
                'type' => 'out',
                'reference' => $sale_id ? "SALE-$sale_id" : null,
                'notes' => "Pengurangan stok untuk resep, Quantity: $quantity",
                'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $log_result = insert('inventory_logs', $log_data);
            
            if (!$log_result) {
                throw new Exception("Gagal mencatat log inventori untuk bahan ID $ingredient_id");
            }
        }
        
        // Commit transaksi jika semua operasi berhasil
        $db->commit();
        return true;
    } catch (Exception $e) {
        // Rollback transaksi jika terjadi kesalahan
        $db->rollback();
        setAlert('error', 'Error: ' . $e->getMessage());
        return false;
    }
}

// Función para calcular el total de una venta
function calculateTotal($items) {
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

// Función para verificar si un producto tiene stock suficiente
function hasEnoughStock($product_id, $quantity) {
    $product = fetchOne("SELECT stock FROM products WHERE id = $product_id");
    return $product && $product['stock'] >= $quantity;
}

// Función para actualizar el stock de un producto
function updateStock($product_id, $quantity, $type = 'out') {
    $product = fetchOne("SELECT stock FROM products WHERE id = $product_id");
    
    if (!$product) {
        return false;
    }
    
    $newStock = $type == 'in' ? $product['stock'] + $quantity : $product['stock'] - $quantity;
    
    // Asegurar que el stock no sea negativo
    $newStock = max(0, $newStock);
    
    return update('products', ['stock' => $newStock], "id = $product_id");
}

// Función para registrar movimiento de inventario
function logInventory($product_id, $quantity, $type, $reference, $notes = '') {
    $data = [
        'product_id' => $product_id,
        'quantity' => $quantity,
        'type' => $type, // 'in' o 'out'
        'reference' => $reference, // ID de la venta o compra
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return insert('inventory_logs', $data);
}

// Función para obtener el nombre de un producto
function getProductName($product_id) {
    $product = fetchOne("SELECT name FROM products WHERE id = $product_id");
    return $product ? $product['name'] : 'Producto desconocido';
}

// Función para obtener el nombre de una categoría
function getCategoryName($category_id) {
    $category = fetchOne("SELECT name FROM categories WHERE id = $category_id");
    return $category ? $category['name'] : 'Categoría desconocida';
}

// Función para obtener el nombre de un usuario
function getUserName($user_id) {
    $user = fetchOne("SELECT name FROM users WHERE id = $user_id");
    return $user ? $user['name'] : 'Usuario desconocido';
}

// Función para obtener ventas por período
function getSalesByPeriod($start_date, $end_date) {
    $sql = "SELECT DATE(created_at) as date, SUM(total_amount) as total 
            FROM sales 
            WHERE created_at BETWEEN '$start_date' AND '$end_date' 
            GROUP BY DATE(created_at) 
            ORDER BY date";
    
    return fetchAll($sql);
}

// Función para obtener productos más vendidos
function getTopSellingProducts($limit = 10) {
    $sql = "SELECT p.name, SUM(sd.quantity) as total_quantity, SUM(sd.price * sd.quantity) as total_amount 
            FROM sale_details sd 
            JOIN products p ON sd.product_id = p.id 
            GROUP BY sd.product_id 
            ORDER BY total_quantity DESC 
            LIMIT $limit";
    
    return fetchAll($sql);
}

// Función para obtener productos con bajo stock
function getLowStockProducts() {
    $sql = "SELECT * FROM products WHERE stock <= min_stock ORDER BY stock ASC";
    return fetchAll($sql);
}

// Función para obtener el total de ventas del día
function getTodaySales() {
    $today = date('Y-m-d');
    $sql = "SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = '$today'";
    $result = fetchOne($sql);
    return $result ? $result['total'] : 0;
}

// Función para obtener el total de ventas del mes
function getMonthSales() {
    $month = date('Y-m');
    $sql = "SELECT SUM(total_amount) as total FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'";
    $result = fetchOne($sql);
    return $result ? $result['total'] : 0;
}
?>