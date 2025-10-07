<?php
// Script para importar menú desde GoFood
require_once __DIR__ . '/../config/config.php';

// Datos del menú de Dapur Nyugehi extraídos de GoFood
$menu_data = [
    // Makanan
    ['name' => 'Pisang Goreng Coklat Keju', 'price' => 17700, 'category_id' => 1],
    ['name' => 'Sop Buntut Sapi', 'price' => 41250, 'category_id' => 1],
    ['name' => 'Gado-Gado', 'price' => 20000, 'category_id' => 1],
    ['name' => 'Soto Ayam', 'price' => 15000, 'category_id' => 1],
    ['name' => 'Nasi Gila', 'price' => 30800, 'category_id' => 1, 'description' => 'Orak Arik Sosis + Ayam + Telur. Rasa Pedas'],
    ['name' => 'Gongso Beef Bowl', 'price' => 37800, 'category_id' => 1, 'description' => 'Nasi + Gongso Beef + Telur.'],
    ['name' => 'DN Beef Bowl', 'price' => 36700, 'category_id' => 1, 'description' => 'Nasi + Beef Slice + Kol Mayo. Tidak Pedas'],
    ['name' => 'Spicy Mayo Beef Bowl', 'price' => 37800, 'category_id' => 1],
    ['name' => 'Sambal Bawang Beef Bowl', 'price' => 37800, 'category_id' => 1],
    ['name' => 'Beef Bowl Gila', 'price' => 37800, 'category_id' => 1, 'description' => 'Beef Bowl Dengan Cita Rasa Sangat Pedas'],
    ['name' => 'Nasi Telur', 'price' => 13800, 'category_id' => 1],
    ['name' => 'Nasi Putih', 'price' => 6000, 'category_id' => 1],
    ['name' => 'Iga Rica', 'price' => 50200, 'category_id' => 1],
    ['name' => 'Iga Bakar', 'price' => 50200, 'category_id' => 1],
    ['name' => 'Iga BBQ', 'price' => 50200, 'category_id' => 1],
    
    // Nasi Goreng
    ['name' => 'Nasi Goreng Telur', 'price' => 18800, 'category_id' => 1],
    ['name' => 'Nasi Goreng Ayam', 'price' => 21300, 'category_id' => 1],
    ['name' => 'Nasi Goreng Sosis', 'price' => 21300, 'category_id' => 1],
    ['name' => 'Nasi Goreng Ayam Telur', 'price' => 23800, 'category_id' => 1],
    ['name' => 'Nasi Goreng Sosis Telur', 'price' => 23800, 'category_id' => 1],
    ['name' => 'Nasi Goreng Special', 'price' => 26700, 'category_id' => 1, 'description' => 'Ayam, Sosis, Telur'],
    ['name' => 'Nasi Goreng Kukukriyuk', 'price' => 27200, 'category_id' => 1, 'description' => 'Nasi Goreng + Kukukriyuk'],
    ['name' => 'Nasi Goreng Rawon', 'price' => 37500, 'category_id' => 1],
    ['name' => 'Nasi Goreng DN', 'price' => 32500, 'category_id' => 1, 'description' => 'Sosis + Telur + Ayam Goreng'],
    ['name' => 'Nasi Goreng Babat Iso', 'price' => 25200, 'category_id' => 1],
    
    // Ayam Kriuk
    ['name' => 'Nasi Kukukriyuk Saus', 'price' => 16700, 'category_id' => 1],
    ['name' => 'Kukukriyuk Tabur', 'price' => 12500, 'category_id' => 1],
    ['name' => 'Kukukriyuk Saus', 'price' => 12800, 'category_id' => 1, 'description' => 'Tanpa Nasi'],
    ['name' => 'Nasi Ayam Geprek', 'price' => 23800, 'category_id' => 1],
    ['name' => 'Nasi Ayam Geprek Keju Parut', 'price' => 26700, 'category_id' => 1],
    ['name' => 'Nasi Ayam Geprek Cheese Max', 'price' => 32700, 'category_id' => 1, 'description' => 'Topping Keju Parut Dan Moza'],
    ['name' => 'Nasi Ayam Geprek Moza', 'price' => 30200, 'category_id' => 1],
    
    // Indomie
    ['name' => 'Indomie Goreng', 'price' => 10700, 'category_id' => 1],
    ['name' => 'Indomie Rebus', 'price' => 10700, 'category_id' => 1],
    ['name' => 'Indomie Tektek', 'price' => 18800, 'category_id' => 1, 'description' => 'Indomie Goreng Dengan Telur Dan Sosis'],
    ['name' => 'Indomie Nyemek', 'price' => 18800, 'category_id' => 1],
    ['name' => 'Indomie Creamy Cheesy', 'price' => 22500, 'category_id' => 1, 'description' => 'Indomie Goreng + Telur + Sosis + Susu + Keju'],
    ['name' => 'Indomie Kukukriyuk', 'price' => 20000, 'category_id' => 1, 'description' => 'Indomie Goreng + Kukukriyuk'],
    ['name' => 'Indomie Kuah Londo', 'price' => 26700, 'category_id' => 1, 'description' => 'Indomie Rebus + Telur + Kornet + Susu + Keju'],
    ['name' => 'Indomie Kuah TomYum', 'price' => 22500, 'category_id' => 1, 'description' => 'Indomie + Kuah Tomyum + Telur Matasapi + Bakso Ikan'],
    
    // Snack
    ['name' => 'French Fries', 'price' => 18700, 'category_id' => 3, 'description' => 'Bumbu Tabur BBQ/ Jagung Bakar/ Keju/ Balado/ Sapi Panggang'],
    ['name' => 'Cheesy Fries', 'price' => 24900, 'category_id' => 3],
    ['name' => 'Bakwan', 'price' => 12900, 'category_id' => 3],
    
    // Penyetan
    ['name' => 'Ayam Penyet Sayap', 'price' => 10800, 'category_id' => 1, 'description' => 'Tanpa Nasi. Pilihan Sambal : Sambal Bawang/ Sambal Matang'],
    ['name' => 'Telur Penyet', 'price' => 8700, 'category_id' => 1, 'description' => 'Tanpa Nasi. Pilihan Sambal : Sambal Bawang/ Sambal Matang'],
    ['name' => 'Tahu Penyet', 'price' => 7700, 'category_id' => 1, 'description' => 'Tanpa Nasi. Pilihan Sambal : Sambal Bawang/ Sambal Matang'],
    ['name' => 'Nasi Penyet Paha', 'price' => 16200, 'category_id' => 1],
    ['name' => 'Nasi Penyet Sayap', 'price' => 15200, 'category_id' => 1],
    ['name' => 'Nasi Penyet Tahu', 'price' => 12700, 'category_id' => 1],
    ['name' => 'Nasi Penyet Telur', 'price' => 13700, 'category_id' => 1],
    ['name' => 'Nasi Penyet Ayam Pejantan', 'price' => 29700, 'category_id' => 1],
    ['name' => 'Penyet Ayam Negri 1/4 Ekor', 'price' => 22200, 'category_id' => 1, 'description' => 'Tanpa Nasi'],
    ['name' => 'Nasi Penyet Ayam Negri 1/4 Ekor', 'price' => 27200, 'category_id' => 1],
    
    // Roti Bakar
    ['name' => 'Roti Bakar Coklat', 'price' => 9200, 'category_id' => 3],
    ['name' => 'Roti Bakar Keju', 'price' => 9200, 'category_id' => 3],
    ['name' => 'Roti Bakar Coklat Keju', 'price' => 11700, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur Kornet Mayo', 'price' => 16700, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur Sosis Mayo', 'price' => 14200, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur Sosis Moza', 'price' => 18800, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur', 'price' => 10200, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur Moza', 'price' => 16700, 'category_id' => 3],
    ['name' => 'Roti Bakar Telur Kornet Moza', 'price' => 20800, 'category_id' => 3],
    
    // Sosis Bakar
    ['name' => 'Sosis Bakar S', 'price' => 3800, 'category_id' => 3],
    ['name' => 'Sosis Bakar XL', 'price' => 12500, 'category_id' => 3],
    
    // Pisang Goreng
    ['name' => 'Pisang Goreng Original', 'price' => 12700, 'category_id' => 3],
    ['name' => 'Pisang Goreng Coklat', 'price' => 15200, 'category_id' => 3],
    ['name' => 'Pisang Goreng Keju', 'price' => 15200, 'category_id' => 3],
    ['name' => 'Pisang Goreng Coklat Keju', 'price' => 17700, 'category_id' => 3],
    ['name' => 'Pisang Goreng Saus Karamel', 'price' => 15200, 'category_id' => 3],
    
    // Minuman
    ['name' => 'Vanila', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Red Velvet', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Milo', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Bubble Gum', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Green Tea', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Tiramisu', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Choco Royal', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Choco Delfi', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Choco Beng', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Choco Reo', 'price' => 15000, 'category_id' => 2],
    ['name' => 'Kopi Susu', 'price' => 16000, 'category_id' => 2],
    ['name' => 'Susu Gula Aren', 'price' => 13800, 'category_id' => 2],
    ['name' => 'Choco Gula Aren', 'price' => 16700, 'category_id' => 2],
    ['name' => 'Green Tea Gula Aren', 'price' => 16700, 'category_id' => 2],
    ['name' => 'Teh Tawar', 'price' => 5200, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Teh Manis', 'price' => 7700, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Jeruk', 'price' => 10200, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Jeruk Nipis', 'price' => 12700, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Jeruk Madu', 'price' => 15200, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Jahe Sereh', 'price' => 10200, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Susu Jahe Sereh', 'price' => 15200, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Teh Jahe Sereh', 'price' => 12700, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Kopi Hitam', 'price' => 7700, 'category_id' => 2, 'description' => 'Es Atau Panas'],
    ['name' => 'Soda Gembira', 'price' => 16700, 'category_id' => 2],
    
    // Dessert
    ['name' => 'Es Buah', 'price' => 17700, 'category_id' => 4],
    ['name' => 'Es Timun Selasih', 'price' => 15200, 'category_id' => 4],
    ['name' => 'Es Timun Jelly', 'price' => 16700, 'category_id' => 4],
    ['name' => 'Salad 200ml', 'price' => 15200, 'category_id' => 4],
    ['name' => 'Salad 500ml', 'price' => 37700, 'category_id' => 4],
];

// Insertar datos en la base de datos
echo "Importando menú de Dapur Nyugehi...\n";

$conn = connectDB();

// Verificar si ya existen productos
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$row = $result->fetch_assoc();

if ($row['count'] > 0) {
    echo "Ya existen productos en la base de datos. Omitiendo importación.\n";
} else {
    // Insertar productos
    foreach ($menu_data as $item) {
        $name = $conn->real_escape_string($item['name']);
        $description = isset($item['description']) ? $conn->real_escape_string($item['description']) : '';
        $price = $item['price'];
        $category_id = $item['category_id'];
        
        $sql = "INSERT INTO products (name, description, price, category_id, is_available) 
                VALUES ('$name', '$description', $price, $category_id, 1)";
        
        if ($conn->query($sql)) {
            echo "Producto agregado: {$item['name']}\n";
        } else {
            echo "Error al agregar {$item['name']}: " . $conn->error . "\n";
        }
    }
    
    echo "\nImportación completada. Se importaron " . count($menu_data) . " productos.\n";
}

$conn->close();
?>