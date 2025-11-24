<?php
require_once 'config.php';

// Get category filter
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// Build query
$where_conditions = ["p.is_available = 1"];

if ($category_filter > 0) {
    $where_conditions[] = "p.category_id = $category_filter";
}

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Fetch products
$products_query = "SELECT p.*, c.category_name FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.category_id 
                   WHERE $where_clause
                   ORDER BY p.product_name ASC";
$products_result = mysqli_query($conn, $products_query);

// Fetch categories untuk filter
$categories_query = "SELECT * FROM categories ORDER BY category_name";
$categories_result = mysqli_query($conn, $categories_query);

// Fungsi untuk mendapatkan gambar makanan Korea yang spesifik
function getKoreanFoodImage($productName) {
    $productName = strtolower($productName);
    
    // Mapping gambar yang sangat spesifik berdasarkan nama produk
    $foodImages = [
        // Main Dishes
        'bibimbap' => 'https://cdn.apartmenttherapy.info/image/upload/f_jpg,q_auto:eco,c_fill,g_auto,w_1500,ar_4:3/k%2FPhoto%2FRecipes%2F2024-03-bimbimbap%2Fbibimbap-074',
        'bulgogi' => 'https://images.food52.com/CAFKbmiHMu2bM0kpvlZM3B4IU-A=/1d5da97f-32ff-4f50-8e40-77d884b1b0d7--Bulgogi_Kimchimari.jpg',
        'kimchi fried rice' => 'https://cookwithdana.com/wp-content/uploads/2025/03/First-photo-12.jpg',
        'korean fried chicken' => 'https://cdn.apartmenttherapy.info/image/upload/f_jpg,q_auto:eco,c_fill,g_auto,w_1500,ar_1:1/k%2FPhoto%2FRecipes%2F2024-08-korean-fried-chicken%2F190-korean-fried-chicken-175',
        
        // Soups & Stews
        'kimchi jjigae' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSF2c5x7HjXsuQzhz4uZxRbHjyObpulPrX_9g&s',
        'budae jjigae' => 'https://takestwoeggs.com/wp-content/uploads/2021/10/Budae-JJigae-Korean-Army-Stew-Takestwoeggs-FINAL-SQ.jpg',
        'samgyetang' => 'https://www.maangchi.com/wp-content/uploads/2007/10/samgyetang11.jpg',
        'doenjang jjigae' => 'https://thekoreanvegan.com/wp-content/uploads/2025/02/20250222-Screenshot-2025-02-22-at-3.55.50%E2%80%AFPM-2-1024x576.jpg',
        
        // Side Dishes
        'kimchi' => 'https://delishglobe.com/wp-content/uploads/2024/12/Kimchi-Fermented-Vegetables.png',
        'japchae' => 'https://images.getrecipekit.com/20240228032059-andy-20cooks-20-20japchae.jpg?aspect_ratio=16:9&quality=90&',
        
        // Street Food
        'tteokbokki' => 'https://food.fnr.sndimg.com/content/dam/images/food/fullset/2021/09/23/0/FNK_Tteokbokki_H1_s4x3.jpg.rend.hgtvcom.616.462.suffix/1632420467206.webp',
        'odeng' => 'https://nibble-images.b-cdn.net/nibble/original_images/apa_itu_odeng_87e3feda01_eWgXDX84x.jpg?class=large',
        'hotteok' => 'https://nombeah.com/wp-content/uploads/2025/05/Hottoek-korean-pancake-04.jpg',
        'twigim' => 'https://stellanspice.com/wp-content/uploads/2022/02/IMG_5434-500x500.jpeg',
        'gimbab' => 'https://akcdn.detik.net.id/visual/2017/10/01/31657fc7-78b8-4693-9834-f33c782899cd_43.jpg?w=720&q=90',
        'bungeoppang' => 'https://i.imgur.com/0LKK7qL.jpg',
        'Pickled Radish' => 'https://itsmydish.com/wp-content/uploads/2015/11/korean-pickled-radish-closeup2.jpg',

        // Desserts
        'bingsu' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=600&h=400&fit=crop',
        'rice cake' => 'https://zhangcatherine.com/wp-content/uploads/2024/11/korean-honey-rice-cake.jpg',
        'hodugwaja' => 'https://k-food.market/wp-content/uploads/2024/11/001449-870x460.webp',
        'yakgwa' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ6J5koTYSFeVtqqHHSSrqw0BSJ_-sviT5r7w&s',
        
        // Beverages
        'banana milk' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e7/Bananamilk.jpg/250px-Bananamilk.jpg',
        'soju' => 'https://mcgrocer.com/cdn/shop/files/jinro-peach-soju-korean-spirit-drink-350ml-41789720690926.jpg?v=1742252545',
        'makgeolli' => 'https://minuman.com/cdn/shop/articles/011123---Makgeolli_-Korea_s-Best-Kept-Secret_1024x.jpg?v=1699245472',
        'barley tea' => 'https://thirstyforteadotcom.wordpress.com/wp-content/uploads/2014/06/korean-barley-tea3.jpg',
    ];
    
    // Cek exact match dulu
    if (isset($foodImages[$productName])) {
        return $foodImages[$productName];
    }
    
    // Kemudian cek partial match
    foreach ($foodImages as $key => $image) {
        if (strpos($productName, $key) !== false) {
            return $image;
        }
    }
    
    // Default Korean food image (Bibimbap)
    return 'https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=600&h=400&fit=crop';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Korean Food</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }
        
        .nav-links a:hover {
            opacity: 0.8;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filter-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .search-box {
            flex: 1;
            min-width: 250px;
        }
        
        .search-box input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .category-filter {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .category-btn {
            padding: 0.6rem 1.2rem;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .category-btn:hover,
        .category-btn.active {
            background: #667eea;
            color: white;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            position: relative;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.1);
        }
        
        .product-info {
            padding: 1.5rem;
        }
        
        .product-category {
            color: #667eea;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        
        .product-name {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .product-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .product-price {
            font-size: 1.5rem;
            color: #667eea;
            font-weight: bold;
        }
        
        .spicy-level {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            background: #ffe5e5;
            color: #e74c3c;
            font-weight: 600;
        }
        
        .spicy-level.tidak-pedas {
            background: #e8f5e9;
            color: #4caf50;
        }
        
        .stock-info {
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }
        
        .stock-available {
            color: #4caf50;
        }
        
        .stock-low {
            color: #ff9800;
        }
        
        .stock-out {
            color: #e74c3c;
        }
        
        .quick-order-btn {
            width: 100%;
            padding: 0.8rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
            margin-top: 1rem;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .quick-order-btn:hover {
            transform: translateY(-2px);
        }
        
        .quick-order-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .view-detail-btn {
            width: 100%;
            padding: 0.8rem;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 0.5rem;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .view-detail-btn:hover {
            background: #f0f4ff;
        }
        
        .no-products {
            text-align: center;
            padding: 3rem;
            color: #666;
            background: white;
            border-radius: 15px;
        }
        
        .no-products h2 {
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        .back-link {
            display: inline-block;
            color: #667eea;
            text-decoration: none;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                gap: 1rem;
                flex-wrap: wrap;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .filter-row {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">🇰🇷 Korean Food</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php">Menu</a></li>
                <li><a href="promotions.php">🎁 Promo</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="orders.php">Pesanan</a></li>
                        <li><a href="cart.php">🛒 Keranjang</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Beranda</a>
        
        <div class="page-header">
            <h1>🍜 Menu Makanan Korea</h1>
            <p>Pilih makanan favorit Anda</p>
        </div>

        <div class="filter-section">
            <div class="filter-row">
                <div class="search-box">
                    <form method="GET" action="">
                        <input type="text" name="search" placeholder="Cari makanan..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <?php if ($category_filter > 0): ?>
                            <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="category-filter" style="margin-top: 1rem;">
                <a href="menu.php" class="category-btn <?php echo $category_filter == 0 ? 'active' : ''; ?>">
                    Semua Menu
                </a>
                <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                    <a href="menu.php?category=<?php echo $category['category_id']; ?>" 
                       class="category-btn <?php echo $category_filter == $category['category_id'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($category['category_name']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>

        <?php if (mysqli_num_rows($products_result) > 0): ?>
            <div class="products-grid">
                <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                    <div class="product-card">
                        <div class="product-image" onclick="window.location.href='product-detail.php?id=<?php echo $product['product_id']; ?>'" style="cursor: pointer;">
                            <img src="<?php echo getKoreanFoodImage($product['product_name']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                 onerror="this.src='https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=600&h=400&fit=crop'">
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                            
                            <div class="stock-info">
                                <?php if ($product['stock'] > 10): ?>
                                    <span class="stock-available">✓ Stok tersedia (<?php echo $product['stock']; ?>)</span>
                                <?php elseif ($product['stock'] > 0): ?>
                                    <span class="stock-low">⚠ Stok terbatas (<?php echo $product['stock']; ?>)</span>
                                <?php else: ?>
                                    <span class="stock-out">✗ Stok habis</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-footer">
                                <span class="product-price"><?php echo formatRupiah($product['price']); ?></span>
                                <span class="spicy-level <?php echo str_replace(' ', '-', $product['spicy_level']); ?>">
                                    🌶️ <?php echo ucfirst($product['spicy_level']); ?>
                                </span>
                            </div>
                            
                            <?php if (isLoggedIn() && !isAdmin()): ?>
                                <?php if ($product['stock'] > 0): ?>
                                    <a href="quick-order.php?product_id=<?php echo $product['product_id']; ?>" class="quick-order-btn">
                                        🛒 Pesan Cepat
                                    </a>
                                <?php else: ?>
                                    <button class="quick-order-btn" disabled>Stok Habis</button>
                                <?php endif; ?>
                                <a href="product-detail.php?id=<?php echo $product['product_id']; ?>" class="view-detail-btn">
                                    👁️ Lihat Detail
                                </a>
                            <?php else: ?>
                                <a href="product-detail.php?id=<?php echo $product['product_id']; ?>" class="quick-order-btn">
                                    👁️ Lihat Detail
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <h2>😕 Tidak ada produk ditemukan</h2>
                <p>Coba cari dengan kata kunci lain atau pilih kategori berbeda</p>
                <a href="menu.php" style="display: inline-block; margin-top: 1rem; padding: 0.8rem 2rem; background: #667eea; color: white; text-decoration: none; border-radius: 10px; font-weight: 600;">
                    Lihat Semua Menu
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>