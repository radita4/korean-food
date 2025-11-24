<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();
$message = '';
$promo_discount = 0;
$promo_code = '';

// Check for messages from quick-order
if (isset($_SESSION['cart_message'])) {
    $message = $_SESSION['cart_message'];
    unset($_SESSION['cart_message']);
}

if (isset($_SESSION['cart_error'])) {
    $message = $_SESSION['cart_error'];
    unset($_SESSION['cart_error']);
}

// Handle promo from URL (from promotions page)
if (isset($_GET['apply_promo'])) {
    $input_promo = cleanInput($_GET['apply_promo']);
    $promo_query = "SELECT * FROM promotions 
                    WHERE promo_code = '$input_promo' 
                    AND is_active = 1 
                    AND start_date <= CURDATE() 
                    AND end_date >= CURDATE()";
    $promo_result = mysqli_query($conn, $promo_query);
    
    if (mysqli_num_rows($promo_result) > 0) {
        $promo = mysqli_fetch_assoc($promo_result);
        $_SESSION['promo_code'] = $promo['promo_code'];
        $_SESSION['promo_data'] = $promo;
        $message = 'Kode promo ' . $promo['promo_code'] . ' berhasil diterapkan!';
    }
}

// Handle promo code
if (isset($_POST['apply_promo'])) {
    $input_promo = cleanInput($_POST['promo_code']);
    $promo_query = "SELECT * FROM promotions 
                    WHERE promo_code = '$input_promo' 
                    AND is_active = 1 
                    AND start_date <= CURDATE() 
                    AND end_date >= CURDATE()";
    $promo_result = mysqli_query($conn, $promo_query);
    
    if (mysqli_num_rows($promo_result) > 0) {
        $promo = mysqli_fetch_assoc($promo_result);
        $_SESSION['promo_code'] = $promo['promo_code'];
        $_SESSION['promo_data'] = $promo;
        $message = 'Kode promo berhasil diterapkan!';
    } else {
        $message = 'Kode promo tidak valid atau sudah kadaluarsa!';
    }
}

// Handle remove promo
if (isset($_POST['remove_promo'])) {
    unset($_SESSION['promo_code']);
    unset($_SESSION['promo_data']);
    $message = 'Kode promo dihapus!';
}

// Get active promo
if (isset($_SESSION['promo_code'])) {
    $promo_code = $_SESSION['promo_code'];
    $promo_data = $_SESSION['promo_data'];
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update') {
        $cart_id = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            $update_query = "UPDATE cart SET quantity = $quantity WHERE cart_id = $cart_id AND user_id = $user_id";
            mysqli_query($conn, $update_query);
            $message = 'Keranjang berhasil diupdate!';
        }
    } elseif ($action == 'remove') {
        $cart_id = (int)$_POST['cart_id'];
        $delete_query = "DELETE FROM cart WHERE cart_id = $cart_id AND user_id = $user_id";
        mysqli_query($conn, $delete_query);
        $message = 'Item berhasil dihapus dari keranjang!';
    } elseif ($action == 'clear') {
        $clear_query = "DELETE FROM cart WHERE user_id = $user_id";
        mysqli_query($conn, $clear_query);
        $message = 'Keranjang berhasil dikosongkan!';
    }
}

// Fetch cart items
$cart_query = "SELECT c.*, p.product_name, p.price, p.image_url, p.stock,
               v.variation_name, v.price_adjustment
               FROM cart c
               JOIN products p ON c.product_id = p.product_id
               LEFT JOIN product_variations v ON c.variation_id = v.variation_id
               WHERE c.user_id = $user_id";
$cart_result = mysqli_query($conn, $cart_query);

// Calculate totals
$subtotal = 0;
$cart_items = [];
while ($item = mysqli_fetch_assoc($cart_result)) {
    $item_price = $item['price'] + ($item['price_adjustment'] ?? 0);
    $item['item_price'] = $item_price;
    $item['item_subtotal'] = $item_price * $item['quantity'];
    $subtotal += $item['item_subtotal'];
    $cart_items[] = $item;
}

$tax = $subtotal * 0.1; // 10% tax
$delivery_fee = $subtotal >= 100000 ? 0 : 15000;

// Apply promo discount
if ($promo_code && isset($promo_data)) {
    if ($subtotal >= $promo_data['min_purchase']) {
        if ($promo_data['discount_type'] == 'percentage') {
            $promo_discount = $subtotal * ($promo_data['discount_value'] / 100);
        } else {
            $promo_discount = $promo_data['discount_value'];
        }
    }
}

$total = $subtotal + $tax + $delivery_fee - $promo_discount;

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
    ];
    
    if (isset($foodImages[$productName])) {
        return $foodImages[$productName];
    }
    
    foreach ($foodImages as $key => $image) {
        if (strpos($productName, $key) !== false) {
            return $image;
        }
    }
    
    return 'https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=200&h=200&fit=crop';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Korean Food</title>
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
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            color: #333;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #4caf50;
            border: 1px solid #4caf50;
        }
        
        .cart-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        .cart-items {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 1.5rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #e0e0e0;
            transition: opacity 0.3s ease;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 100px;
            height: 100px;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .item-details h3 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .item-variation {
            color: #667eea;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            color: #666;
            font-size: 1.1rem;
        }
        
        .item-actions {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-end;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-control input {
            width: 60px;
            padding: 0.5rem;
            text-align: center;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }
        
        .btn-small {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-update {
            background: #667eea;
            color: white;
        }
        
        .btn-update:hover {
            background: #5568d3;
        }
        
        .btn-remove {
            background: #e74c3c;
            color: white;
        }
        
        .btn-remove:hover {
            background: #c0392b;
        }
        
        .item-subtotal {
            font-size: 1.3rem;
            color: #667eea;
            font-weight: bold;
        }
        
        .cart-summary {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }
        
        .cart-summary h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #666;
        }
        
        .summary-row.total {
            border-top: 2px solid #e0e0e0;
            padding-top: 1rem;
            margin-top: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
        }
        
        .free-delivery {
            background: #e8f5e9;
            color: #4caf50;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
            animation: slideIn 0.5s ease;
        }
        
        .btn {
            padding: 1rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            margin-top: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #e0e0e0;
            color: #666;
        }
        
        .btn-secondary:hover {
            background: #d0d0d0;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
        }
        
        .empty-cart h2 {
            font-size: 2rem;
            color: #666;
            margin-bottom: 1rem;
        }
        
        .empty-cart p {
            color: #999;
            margin-bottom: 2rem;
        }
        
        .promo-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }
        
        .promo-input {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .promo-input input {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }
        
        .promo-input input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .promo-applied {
            background: #d4edda;
            color: #155724;
            padding: 0.8rem;
            border-radius: 8px;
            margin-top: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideIn 0.5s ease;
        }
        
        .btn-remove-promo {
            background: transparent;
            border: none;
            color: #155724;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }
        
        .btn-remove-promo:hover {
            transform: scale(1.2);
        }
        
        .continue-shopping {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #f0f0f0;
            transition: all 0.3s ease;
        }
        
        .stock-warning {
            animation: pulse 2s infinite;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        @media (max-width: 768px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
            
            .cart-item {
                grid-template-columns: 80px 1fr;
            }
            
            .item-actions {
                grid-column: 1 / -1;
                flex-direction: row;
                justify-content: space-between;
                margin-top: 1rem;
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
                <li><a href="orders.php">Pesanan</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>🛒 Keranjang Belanja</h1>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (count($cart_items) > 0): ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-price="<?php echo $item['item_price']; ?>" data-cart-id="<?php echo $item['cart_id']; ?>">
                            <div class="item-image">
                                <img src="<?php echo getKoreanFoodImage($item['product_name']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     onerror="this.src='https://images.unsplash.com/photo-1553163147-622ab57be1c7?w=200&h=200&fit=crop'">
                            </div>
                            
                            <div class="item-details">
                                <h3><?php echo htmlspecialchars($item['product_name']); ?></h3>
                                <?php if ($item['variation_name']): ?>
                                    <div class="item-variation">Ukuran: <?php echo htmlspecialchars($item['variation_name']); ?></div>
                                <?php endif; ?>
                                <div class="item-price"><?php echo formatRupiah($item['item_price']); ?> / porsi</div>
                                <?php if ($item['stock'] < $item['quantity']): ?>
                                    <div class="stock-warning" style="color: #e74c3c; font-size: 0.9rem; margin-top: 0.5rem;">
                                        ⚠️ Stok hanya tersedia <?php echo $item['stock']; ?> porsi
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-actions">
                                <div class="item-subtotal"><?php echo formatRupiah($item['item_subtotal']); ?></div>
                                
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <div class="quantity-control">
                                        <input type="number" name="quantity" class="quantity-input" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" max="<?php echo $item['stock']; ?>">
                                        <button type="submit" class="btn-small btn-update">Update</button>
                                    </div>
                                </form>
                                
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <button type="submit" class="btn-small btn-remove">Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <form method="POST" action="" style="margin-top: 1.5rem;">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-secondary clear-cart-btn">
                            Kosongkan Keranjang
                        </button>
                    </form>
                </div>
                
                <div class="cart-summary">
                    <h2>Ringkasan Belanja</h2>
                    
                    <?php if ($subtotal >= 100000): ?>
                        <div class="free-delivery">
                            🎉 Gratis ongkir untuk belanja min. Rp 100.000!
                        </div>
                    <?php endif; ?>
                    
                    <!-- Promo Code Section -->
                    <div class="promo-section">
                        <strong>🎁 Punya Kode Promo?</strong>
                        
                        <?php if ($promo_code): ?>
                            <div class="promo-applied">
                                <span>
                                    ✅ Kode: <strong><?php echo htmlspecialchars($promo_code); ?></strong>
                                    <br>
                                    <small><?php echo htmlspecialchars($promo_data['description']); ?></small>
                                </span>
                                <form method="POST" action="" style="display: inline;">
                                    <button type="submit" name="remove_promo" class="btn-remove-promo">✕</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="" class="promo-input">
                                <input type="text" name="promo_code" placeholder="Masukkan kode promo" required>
                                <button type="submit" name="apply_promo" class="btn btn-primary" style="padding: 0.8rem 1.2rem;">
                                    Gunakan
                                </button>
                            </form>
                            <small style="color: #666; display: block; margin-top: 0.5rem;">
                                Contoh: KOREAN50, FREESHIP, SPICYLOVER
                            </small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span class="subtotal-display"><?php echo formatRupiah($subtotal); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Pajak (10%)</span>
                        <span class="tax-display"><?php echo formatRupiah($tax); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Ongkos Kirim</span>
                        <span class="delivery-display"><?php echo $delivery_fee > 0 ? formatRupiah($delivery_fee) : 'GRATIS'; ?></span>
                    </div>
                    
                    <?php if ($promo_discount > 0): ?>
                        <div class="summary-row" style="color: #4caf50;">
                            <span>💰 Diskon Promo</span>
                            <span>-<?php echo formatRupiah($promo_discount); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="total-display"><?php echo formatRupiah($total); ?></span>
                    </div>
                    
                    <?php if ($promo_code && $subtotal < $promo_data['min_purchase']): ?>
                        <div style="background: #fff3cd; color: #856404; padding: 0.8rem; border-radius: 8px; margin-top: 1rem; font-size: 0.9rem;">
                            ⚠️ Belanja minimal <?php echo formatRupiah($promo_data['min_purchase']); ?> untuk menggunakan promo ini.
                            <br>
                            <small>Kurang: <?php echo formatRupiah($promo_data['min_purchase'] - $subtotal); ?></small>
                        </div>
                    <?php endif; ?>
                    
                    <a href="checkout.php" class="btn btn-primary">
                        Lanjut ke Checkout
                    </a>
                    
                    <div class="continue-shopping">
                        <a href="menu.php" style="color: #667eea; text-decoration: none; font-weight: 600;">
                            ← Lanjut Belanja
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <h2>🛒 Keranjang Anda Kosong</h2>
                <p>Yuk, tambahkan makanan Korea favorit Anda!</p>
                <a href="menu.php" class="btn btn-primary" style="display: inline-block; width: auto;">
                    Lihat Menu
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- JavaScript Enhancements -->
    <script>
        // Auto-update quantity dengan debounce
        let updateTimeout;
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(updateTimeout);
                const form = this.closest('form');
                const row = this.closest('.cart-item');
                
                // Show loading indicator
                row.style.opacity = '0.6';
                
                updateTimeout = setTimeout(() => {
                    form.submit();
                }, 1500); // Wait 1.5 seconds after user stops typing
            });
        });

        // Confirm before clearing cart
        document.querySelector('.clear-cart-btn')?.addEventListener('click', function(e) {
            if (!confirm('Yakin ingin mengosongkan keranjang?')) {
                e.preventDefault();
            }
        });

        // Live price calculation
        function calculateTotal() {
            let subtotal = 0;
            document.querySelectorAll('.cart-item').forEach(item => {
                const price = parseFloat(item.dataset.price);
                const quantity = parseInt(item.querySelector('.quantity-input').value);
                subtotal += price * quantity;
            });
            
            const tax = subtotal * 0.1;
            const deliveryFee = subtotal >= 100000 ? 0 : 15000;
            const total = subtotal + tax + deliveryFee;
            
            // Update display (if elements exist)
            document.querySelector('.subtotal-display')?.textContent = formatRupiah(subtotal);
            document.querySelector('.tax-display')?.textContent = formatRupiah(tax);
            document.querySelector('.delivery-display')?.textContent = deliveryFee > 0 ? formatRupiah(deliveryFee) : 'GRATIS';
            document.querySelector('.total-display')?.textContent = formatRupiah(total);
        }

        function formatRupiah(number) {
            return 'Rp ' + number.toLocaleString('id-ID');
        }

        // Smooth scroll to promo section when applied
        if (window.location.hash === '#promo-applied') {
            document.querySelector('.promo-section')?.scrollIntoView({ behavior: 'smooth' });
        }

        // Add animation when item removed
        document.querySelectorAll('.btn-remove').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const item = this.closest('.cart-item');
                item.style.transition = 'all 0.3s ease';
                item.style.transform = 'translateX(-100%)';
                item.style.opacity = '0';
            });
        });

        // Promo code input focus effect
        const promoInput = document.querySelector('input[name="promo_code"]');
        if (promoInput) {
            promoInput.addEventListener('focus', function() {
                this.closest('.promo-section').style.transform = 'scale(1.02)';
            });
            
            promoInput.addEventListener('blur', function() {
                this.closest('.promo-section').style.transform = 'scale(1)';
            });
        }

        // Show/hide continue shopping button based on scroll
        window.addEventListener('scroll', function() {
            const continueBtn = document.querySelector('.continue-shopping');
            if (continueBtn && window.innerWidth > 768) {
                if (window.scrollY > 300) {
                    continueBtn.style.position = 'fixed';
                    continueBtn.style.bottom = '20px';
                    continueBtn.style.right = '20px';
                    continueBtn.style.background = 'white';
                    continueBtn.style.padding = '1rem 2rem';
                    continueBtn.style.borderRadius = '50px';
                    continueBtn.style.boxShadow = '0 5px 20px rgba(0,0,0,0.2)';
                    continueBtn.style.zIndex = '999';
                    continueBtn.style.borderTop = 'none';
                } else {
                    continueBtn.style.position = 'static';
                    continueBtn.style.boxShadow = 'none';
                    continueBtn.style.borderRadius = '0';
                    continueBtn.style.borderTop = '2px solid #f0f0f0';
                }
            }
        });

        // Update cart totals on quantity change
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', calculateTotal);
        });

        console.log('✅ Cart enhancements loaded successfully!');
    </script>
</body>
</html>