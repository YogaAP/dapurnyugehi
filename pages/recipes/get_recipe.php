<?php
require_once '../../config/config.php';
require_once ROOT_PATH . '/includes/functions.php';

// Memeriksa apakah pengguna sudah login
requireLogin();

// Mengambil ID produk dari parameter URL
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    // Jika ID produk tidak valid, kembalikan respons error
    header('Content-Type: application/json');
    echo json_encode(['error' => 'ID produk tidak valid']);
    exit;
}

// Mengambil data resep untuk produk yang dipilih
$recipe_sql = "SELECT r.*, i.name as ingredient_name 
              FROM recipes r 
              JOIN ingredients i ON r.ingredient_id = i.id 
              WHERE r.product_id = $product_id 
              ORDER BY i.name";
$recipe_items = fetchAll($recipe_sql);

// Format data untuk respons JSON
$response = [
    'product_id' => $product_id,
    'ingredients' => []
];

foreach ($recipe_items as $item) {
    $response['ingredients'][] = [
        'ingredient_id' => $item['ingredient_id'],
        'ingredient_name' => $item['ingredient_name'],
        'quantity' => $item['quantity'],
        'unit' => $item['unit']
    ];
}

// Mengirim respons JSON
header('Content-Type: application/json');
echo json_encode($response);