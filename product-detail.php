<?php
require_once 'config.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error_message = '';

// Fetch product
$product_query = "SELECT p.*, c.category_name FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.category_id 
                  WHERE p.product_id = $product_id";
$product_result = mysqli_query($conn, $product_query);

if (mysqli_num_rows($product_result) == 0) {
    die("Produk tidak ditemukan. <a href='menu.php'>Kembali ke Menu</a>");
}

$product = mysqli_fetch_assoc($product_result);

// Add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) {
        $error_message = 'Silakan login terlebih dahulu untuk memesan!';
    } else {
        $quantity = (int)$_POST['quantity'];
        $user_id = getUserId();
        
        if ($quantity < 1) {
            $error_message = 'Jumlah minimal 1!';
        } elseif ($quantity > $product['stock']) {
            $error_message = 'Jumlah melebihi stok tersedia!';
        } else {
            // Check if already in cart
            $check_cart = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id AND variation_id IS NULL";
            $cart_result = mysqli_query($conn, $check_cart);
            
            if (mysqli_num_rows($cart_result) > 0) {
                // Update quantity
                $cart_item = mysqli_fetch_assoc($cart_result);
                $new_quantity = $cart_item['quantity'] + $quantity;
                
                if ($new_quantity > $product['stock']) {
                    $error_message = 'Total jumlah melebihi stok tersedia!';
                } else {
                    $update_query = "UPDATE cart SET quantity = $new_quantity WHERE cart_id = " . $cart_item['cart_id'];
                    if (mysqli_query($conn, $update_query)) {
                        $message = '✅ Produk berhasil ditambahkan ke keranjang!';
                        echo "<script>setTimeout(function(){ window.location.href='cart.php'; }, 1500);</script>";
                    }
                }
            } else {
                // Insert new - FIX: Set variation_id to 0 instead of NULL
                $insert_query = "INSERT INTO cart (user_id, product_id, variation_id, quantity) 
                                VALUES ($user_id, $product_id, 0, $quantity)";
                
                if (mysqli_query($conn, $insert_query)) {
                    $message = '✅ Produk berhasil ditambahkan ke keranjang!';
                    echo "<script>setTimeout(function(){ window.location.href='cart.php'; }, 1500);</script>";
                } else {
                    $error_message = 'Gagal menambahkan: ' . mysqli_error($conn);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Korean Food</title>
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
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .back-link {
            display: inline-block;
            color: #667eea;
            text-decoration: none;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .product-detail {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }
        
        .product-image {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8rem;
        }
        
        .product-info h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 1rem;
        }
        
        .product-category {
            color: #667eea;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }
        
        .product-description {
            color: #666;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }
        
        .product-price {
            font-size: 2.5rem;
            color: #667eea;
            font-weight: bold;
            margin-bottom: 1.5rem;
        }
        
        .spicy-level {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            background: #ffe5e5;
            color: #e74c3c;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border: 1px solid #f5c6cb;
        }
        
        .stock-warning {
            background: #fff3cd;
            color: #856404;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .product-layout {
                grid-template-columns: 1fr;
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
                <?php if (isLoggedIn()): ?>
                    <li><a href="cart.php">🛒 Keranjang</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <a href="menu.php" class="back-link">← Kembali ke Menu</a>
        
        <div class="product-detail">
            <?php if ($message): ?>
                <div class="alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="product-layout">
                <div class="product-image">
                    <?php
                    // Fungsi untuk mendapatkan gambar makanan Korea
                    function getKoreanFoodImage($productName) {
                        $productName = strtolower($productName);
                        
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
                        
                        foreach ($foodImages as $key => $image) {
                            if (strpos($productName, $key) !== false) {
                                return $image;
                            }
                        }
                        
                        return 'https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=600&h=600&fit=crop';
                    }
                    ?>
                    <img src="<?php echo getKoreanFoodImage($product['product_name']); ?>" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;"
                         onerror="this.src='https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=600&h=600&fit=crop'">
                </div>
                
                <div class="product-info">
                    <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                    <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>
                    
                    <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    
                    <div class="product-price"><?php echo formatRupiah($product['price']); ?></div>
                    
                    <span class="spicy-level">
                        🌶️ <?php echo ucfirst($product['spicy_level']); ?>
                    </span>
                    
                    <?php if ($product['stock'] <= 5 && $product['stock'] > 0): ?>
                        <div class="stock-warning">
                            ⚠️ Stok terbatas! Hanya tersisa <?php echo $product['stock']; ?> porsi
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isLoggedIn() && !isAdmin()): ?>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="quantity">Jumlah:</label>
                                <input type="number" name="quantity" id="quantity" min="1" 
                                       max="<?php echo $product['stock']; ?>" value="1" required>
                                <small style="color: #666;">Max: <?php echo $product['stock']; ?> porsi</small>
                            </div>
                            
                            <button type="submit" name="add_to_cart" class="btn btn-primary" 
                                    <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                                <?php echo $product['stock'] > 0 ? '🛒 Tambah ke Keranjang' : 'Stok Habis'; ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 10px;">
                            <p style="margin-bottom: 1rem; color: #666;">Silakan login untuk memesan produk ini</p>
                            <a href="login.php" class="btn btn-primary" style="text-decoration: none; display: inline-block; width: auto;">Login Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>