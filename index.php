<?php
require_once 'config.php';

// Fetch Categories
$categories_query = "SELECT * FROM categories LIMIT 6";
$categories_result = mysqli_query($conn, $categories_query);

// Fetch Featured Products
$products_query = "SELECT p.*, c.category_name FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.category_id 
                   WHERE p.is_available = 1 
                   ORDER BY p.created_at DESC 
                   LIMIT 8";
$products_result = mysqli_query($conn, $products_query);

// Fetch Reviews
$reviews_query = "SELECT r.*, u.full_name, p.product_name 
                  FROM reviews r 
                  JOIN users u ON r.user_id = u.user_id 
                  JOIN products p ON r.product_id = p.product_id 
                  ORDER BY r.created_at DESC 
                  LIMIT 6";
$reviews_result = mysqli_query($conn, $reviews_query);

// Fungsi untuk mendapatkan gambar makanan Korea yang spesifik
function getKoreanFoodImage($productName) {
    $productName = strtolower($productName);
    
    // Mapping gambar yang sangat spesifik berdasarkan nama produk
    $foodImages = [
        'bibimbap' => 'https://cdn.apartmenttherapy.info/image/upload/f_jpg,q_auto:eco,c_fill,g_auto,w_1500,ar_4:3/k%2FPhoto%2FRecipes%2F2024-03-bimbimbap%2Fbibimbap-074',
        'bulgogi' => 'https://images.food52.com/CAFKbmiHMu2bM0kpvlZM3B4IU-A=/1d5da97f-32ff-4f50-8e40-77d884b1b0d7--Bulgogi_Kimchimari.jpg',
        'kimchi fried rice' => 'https://cookwithdana.com/wp-content/uploads/2025/03/First-photo-12.jpg',
        'korean fried chicken' => 'https://cdn.apartmenttherapy.info/image/upload/f_jpg,q_auto:eco,c_fill,g_auto,w_1500,ar_1:1/k%2FPhoto%2FRecipes%2F2024-08-korean-fried-chicken%2F190-korean-fried-chicken-175',
        'kimchi jjigae' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSF2c5x7HjXsuQzhz4uZxRbHjyObpulPrX_9g&s',
        'budae jjigae' => 'https://takestwoeggs.com/wp-content/uploads/2021/10/Budae-JJigae-Korean-Army-Stew-Takestwoeggs-FINAL-SQ.jpg',
        'samgyetang' => 'https://www.maangchi.com/wp-content/uploads/2007/10/samgyetang11.jpg',
        'doenjang jjigae' => 'https://thekoreanvegan.com/wp-content/uploads/2025/02/20250222-Screenshot-2025-02-22-at-3.55.50%E2%80%AFPM-2-1024x576.jpg',
        'kimchi' => 'https://delishglobe.com/wp-content/uploads/2024/12/Kimchi-Fermented-Vegetables.png',
        'japchae' => 'https://images.getrecipekit.com/20240228032059-andy-20cooks-20-20japchae.jpg?aspect_ratio=16:9&quality=90&',
        'tteokbokki' => 'https://food.fnr.sndimg.com/content/dam/images/food/fullset/2021/09/23/0/FNK_Tteokbokki_H1_s4x3.jpg.rend.hgtvcom.616.462.suffix/1632420467206.webp',
        'odeng' => 'https://nibble-images.b-cdn.net/nibble/original_images/apa_itu_odeng_87e3feda01_eWgXDX84x.jpg?class=large',
        'hotteok' => 'https://nombeah.com/wp-content/uploads/2025/05/Hottoek-korean-pancake-04.jpg',
        'twigim' => 'https://stellanspice.com/wp-content/uploads/2022/02/IMG_5434-500x500.jpeg',
        'gimbab' => 'https://akcdn.detik.net.id/visual/2017/10/01/31657fc7-78b8-4693-9834-f33c782899cd_43.jpg?w=720&q=90',
        'bungeoppang' => 'https://i.imgur.com/0LKK7qL.jpg',
        'bingsu' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=600&h=400&fit=crop',
        'rice cake' => 'https://zhangcatherine.com/wp-content/uploads/2024/11/korean-honey-rice-cake.jpg',
        'hodugwaja' => 'https://k-food.market/wp-content/uploads/2024/11/001449-870x460.webp',
        'yakgwa' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ6J5koTYSFeVtqqHHSSrqw0BSJ_-sviT5r7w&s',
        'banana milk' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e7/Bananamilk.jpg/250px-Bananamilk.jpg',
        'soju' => 'https://mcgrocer.com/cdn/shop/files/jinro-peach-soju-korean-spirit-drink-350ml-41789720690926.jpg?v=1742252545',
        'makgeolli' => 'https://minuman.com/cdn/shop/articles/011123---Makgeolli_-Korea_s-Best-Kept-Secret_1024x.jpg?v=1699245472',
        'barley tea' => 'https://thirstyforteadotcom.wordpress.com/wp-content/uploads/2014/06/korean-barley-tea3.jpg',
        'Pickled Radish' => 'https://itsmydish.com/wp-content/uploads/2015/11/korean-pickled-radish-closeup2.jpg',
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
    return 'https://thirstyforteadotcom.wordpress.com/wp-content/uploads/2014/06/korean-barley-tea3.jpg';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Korean Food Delivery - Makanan Korea Autentik</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        
        /* Header */
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            font-weight: 500;
        }
        
        .nav-links a:hover {
            opacity: 0.8;
        }
        
        .btn {
            padding: 0.6rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6rem 2rem;
            text-align: center;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s;
        }
        
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            animation: fadeInUp 1s;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 4rem 2rem;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #333;
        }
        
        /* Categories */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .category-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .category-card h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }
        
        /* Products Grid */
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
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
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
        }
        
        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        
        /* Reviews */
        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .review-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .reviewer-name {
            font-weight: bold;
            color: #333;
        }
        
        .rating {
            color: #ffd700;
        }
        
        .review-product {
            color: #667eea;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        /* Services */
        .services {
            background: #f8f9fa;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .service-card {
            text-align: center;
            padding: 2rem;
        }
        
        .service-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .service-card h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        /* Footer */
        footer {
            background: #2c3e50;
            color: white;
            padding: 3rem 2rem 1rem;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .footer-section h3 {
            margin-bottom: 1rem;
            color: #667eea;
        }
        
        .footer-section ul {
            list-style: none;
        }
        
        .footer-section ul li {
            margin-bottom: 0.5rem;
        }
        
        .footer-section a {
            color: #bdc3c7;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: white;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #34495e;
            color: #bdc3c7;
        }
        
        /* Cart Icon */
        .cart-icon {
            position: relative;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                gap: 1rem;
                flex-wrap: wrap;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <nav>
            <a href="index.php" class="logo">🇰🇷 Korean Food</a>
            <ul class="nav-links">
                <li><a href="#menu">Menu</a></li>
                <li><a href="#layanan">Layanan</a></li>
                <li><a href="#galeri">Galeri</a></li>
                <li><a href="promotions.php">🎁 Promo</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="orders.php">Pesanan Saya</a></li>
                        <li class="cart-icon">
                            <a href="cart.php">🛒 Keranjang</a>
                            <?php
                            $cart_count_query = "SELECT COUNT(*) as count FROM cart WHERE user_id = " . getUserId();
                            $cart_count_result = mysqli_query($conn, $cart_count_query);
                            $cart_count = mysqli_fetch_assoc($cart_count_result)['count'];
                            if ($cart_count > 0):
                            ?>
                                <span class="cart-count"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn btn-secondary">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Rasakan Kelezatan Makanan Korea Autentik</h1>
            <p>Pesan makanan Korea favorit Anda dan nikmati pengalaman kuliner yang tak terlupakan langsung dari rumah</p>
            <a href="#menu" class="btn btn-primary" style="margin-right: 1rem;">Lihat Menu</a>
            <a href="register.php" class="btn btn-secondary">Daftar Sekarang</a>
        </div>
    </section>

    <!-- Categories Section -->
    <div class="container" id="menu">
        <h2 class="section-title">Kategori Menu</h2>
        <div class="categories-grid">
            <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                <div class="category-card" onclick="window.location.href='menu.php?category=<?php echo $category['category_id']; ?>'">
                    <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Featured Products -->
    <div class="container" id="galeri">
        <h2 class="section-title">Menu Populer</h2>
        <div class="products-grid">
            <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                <div class="product-card" onclick="window.location.href='product-detail.php?id=<?php echo $product['product_id']; ?>'">
                    <div class="product-image">
                        <img src="<?php echo getKoreanFoodImage($product['product_name']); ?>" 
                             alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                             onerror="this.src='https://thirstyforteadotcom.wordpress.com/wp-content/uploads/2014/06/korean-barley-tea3.jpg'">
                    </div>
                    <div class="product-info">
                        <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        <p class="product-description"><?php echo htmlspecialchars(substr($product['description'], 0, 60)) . '...'; ?></p>
                        <div class="product-footer">
                            <span class="product-price"><?php echo formatRupiah($product['price']); ?></span>
                            <span class="spicy-level <?php echo $product['spicy_level']; ?>">
                                <?php echo ucfirst(str_replace('-', ' ', $product['spicy_level'])); ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <div style="text-align: center; margin-top: 3rem;">
            <a href="menu.php" class="btn btn-primary" style="display: inline-block;">Lihat Semua Menu</a>
        </div>
    </div>

    <!-- Services Section -->
    <section class="services" id="layanan">
        <div class="container">
            <h2 class="section-title">Layanan Kami</h2>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">🚚</div>
                    <h3>Pengiriman Cepat</h3>
                    <p>Pesanan Anda akan tiba dalam 30-45 menit dengan makanan masih hangat</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">💳</div>
                    <h3>Pembayaran Mudah</h3>
                    <p>COD, Transfer Bank, E-Wallet, dan Kartu Kredit tersedia</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">✅</div>
                    <h3>Kualitas Terjamin</h3>
                    <p>Bahan berkualitas tinggi dan resep autentik Korea</p>
                </div>
                <div class="service-card">
                    <div class="service-icon">📱</div>
                    <h3>Tracking Real-time</h3>
                    <p>Pantau status pesanan Anda secara langsung</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Reviews Section -->
    <?php if (mysqli_num_rows($reviews_result) > 0): ?>
    <div class="container">
        <h2 class="section-title">Testimoni Pelanggan</h2>
        <div class="reviews-grid">
            <?php while ($review = mysqli_fetch_assoc($reviews_result)): ?>
                <div class="review-card">
                    <div class="review-header">
                        <span class="reviewer-name"><?php echo htmlspecialchars($review['full_name']); ?></span>
                        <span class="rating">
                            <?php for ($i = 0; $i < $review['rating']; $i++) echo '⭐'; ?>
                        </span>
                    </div>
                    <div class="review-product"><?php echo htmlspecialchars($review['product_name']); ?></div>
                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>Tentang Kami</h3>
                <p>Korean Food Delivery adalah layanan pesan antar makanan Korea autentik yang menghadirkan cita rasa Korea langsung ke rumah Anda.</p>
            </div>
            <div class="footer-section">
                <h3>Menu</h3>
                <ul>
                    <li><a href="menu.php?category=1">Main Dish</a></li>
                    <li><a href="menu.php?category=2">Soup & Stew</a></li>
                    <li><a href="menu.php?category=4">Street Food</a></li>
                    <li><a href="menu.php?category=5">Dessert</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Layanan</h3>
                <ul>
                    <li><a href="#">Cara Pemesanan</a></li>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Kebijakan Privasi</a></li>
                    <li><a href="#">Syarat & Ketentuan</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Kontak</h3>
                <ul>
                    <li>📧 rdtatrchyni294@gmail.com</li>
                    <li>📱 0821-1236-8931</li>
                    <li>📍 Bekasi, Indonesia</li>
                    <li>⏰ Buka 12:00 - 20:00</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Korean Food Delivery. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>