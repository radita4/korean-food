<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();

// Check if cart is empty
$cart_check = "SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id";
$cart_check_result = mysqli_query($conn, $cart_check);
$cart_count = mysqli_fetch_assoc($cart_check_result)['count'];

if ($cart_count == 0) {
    redirect('cart.php');
}

// Fetch user data
$user_query = "SELECT * FROM users WHERE user_id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Fetch cart items
$cart_query = "SELECT c.*, p.product_name, p.price, p.stock,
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

$tax = $subtotal * 0.1;
$delivery_fee = $subtotal >= 100000 ? 0 : 15000;
$total = $subtotal + $tax + $delivery_fee;

// Process checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $delivery_address = cleanInput($_POST['delivery_address']);
    $delivery_phone = cleanInput($_POST['delivery_phone']);
    $payment_method = cleanInput($_POST['payment_method']);
    $notes = cleanInput($_POST['notes'] ?? '');
    
    // Validate stock
    $stock_valid = true;
    foreach ($cart_items as $item) {
        if ($item['stock'] < $item['quantity']) {
            $stock_valid = false;
            $error = "Stok tidak mencukupi untuk " . $item['product_name'];
            break;
        }
    }
    
    if ($stock_valid) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert order - FIX: Include delivery_boy_id with NULL
            $insert_order = "INSERT INTO orders (user_id, total_amount, payment_method, payment_status, 
                            order_status, delivery_address, delivery_phone, notes, delivery_boy_id) 
                            VALUES ($user_id, $total, '$payment_method', 'pending', 'pending', 
                            '$delivery_address', '$delivery_phone', '$notes', NULL)";
            
            if (!mysqli_query($conn, $insert_order)) {
                throw new Exception("Error inserting order: " . mysqli_error($conn));
            }
            
            $order_id = mysqli_insert_id($conn);
            
            // Insert order items and update stock
            foreach ($cart_items as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $price = $item['item_price'];
                $subtotal_item = $item['item_subtotal'];
                
                // FIX: Handle variation_id properly - use 0 if NULL or empty
                $variation_id = ($item['variation_id'] && $item['variation_id'] > 0) ? $item['variation_id'] : 0;
                
                // Insert order item with proper variation_id handling
                $insert_item = "INSERT INTO order_items (order_id, product_id, variation_id, quantity, price, subtotal) 
                               VALUES ($order_id, $product_id, $variation_id, $quantity, $price, $subtotal_item)";
                
                if (!mysqli_query($conn, $insert_item)) {
                    throw new Exception("Error inserting order item: " . mysqli_error($conn));
                }
                
                // Update stock
                $update_stock = "UPDATE products SET stock = stock - $quantity WHERE product_id = $product_id";
                if (!mysqli_query($conn, $update_stock)) {
                    throw new Exception("Error updating stock: " . mysqli_error($conn));
                }
            }
            
            // Clear cart
            $clear_cart = "DELETE FROM cart WHERE user_id = $user_id";
            if (!mysqli_query($conn, $clear_cart)) {
                throw new Exception("Error clearing cart: " . mysqli_error($conn));
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            // Clear promo session if exists
            if (isset($_SESSION['promo_code'])) {
                unset($_SESSION['promo_code']);
                unset($_SESSION['promo_data']);
            }
            
            // Redirect to order success
            redirect('order-success.php?order_id=' . $order_id);
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Terjadi kesalahan saat memproses pesanan: " . $e->getMessage();
            // Log error untuk debugging
            error_log("Checkout Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Korean Food</title>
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
        
        .checkout-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 2rem;
        }
        
        .checkout-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section h2 {
            color: #333;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .payment-option {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        
        .payment-option input[type="radio"] {
            display: none;
        }
        
        .payment-option:hover {
            border-color: #667eea;
        }
        
        .payment-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .payment-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }
        
        .order-summary h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .summary-item {
            padding: 1rem 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .item-name {
            font-weight: 600;
            color: #333;
        }
        
        .item-details {
            font-size: 0.9rem;
            color: #666;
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
        
        .alert-error {
            background: #ffe5e5;
            color: #e74c3c;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border: 1px solid #e74c3c;
        }
        
        @media (max-width: 768px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
        function selectPayment(method) {
            document.querySelectorAll('.payment-option').forEach(el => {
                el.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.getElementById('payment_' + method).checked = true;
        }
    </script>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">🇰🇷 Korean Food</a>
        </nav>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>💳 Checkout</h1>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="checkout-layout">
                <div class="checkout-form">
                    <!-- Delivery Information -->
                    <div class="form-section">
                        <h2>📍 Informasi Pengiriman</h2>
                        
                        <div class="form-group">
                            <label for="delivery_address">Alamat Pengiriman *</label>
                            <textarea id="delivery_address" name="delivery_address" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_phone">Nomor Telepon *</label>
                            <input type="tel" id="delivery_phone" name="delivery_phone" 
                                   value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Catatan Pesanan (Opsional)</label>
                            <textarea id="notes" name="notes" 
                                      placeholder="Contoh: Jangan terlalu pedas, tambah sambal, dll"></textarea>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="form-section">
                        <h2>💰 Metode Pembayaran</h2>
                        
                        <div class="payment-methods">
                            <div class="payment-option" onclick="selectPayment('COD')">
                                <input type="radio" id="payment_COD" name="payment_method" value="COD" required>
                                <label for="payment_COD">
                                    <div class="payment-icon">💵</div>
                                    <div>Cash on Delivery</div>
                                </label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('Transfer')">
                                <input type="radio" id="payment_Transfer" name="payment_method" value="Transfer Bank">
                                <label for="payment_Transfer">
                                    <div class="payment-icon">🏦</div>
                                    <div>Transfer Bank</div>
                                </label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('EWallet')">
                                <input type="radio" id="payment_EWallet" name="payment_method" value="E-Wallet">
                                <label for="payment_EWallet">
                                    <div class="payment-icon">📱</div>
                                    <div>E-Wallet</div>
                                </label>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('Kartu')">
                                <input type="radio" id="payment_Kartu" name="payment_method" value="Kartu Kredit">
                                <label for="payment_Kartu">
                                    <div class="payment-icon">💳</div>
                                    <div>Kartu Kredit</div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="order-summary">
                    <h2>Ringkasan Pesanan</h2>
                    
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <div class="summary-item-header">
                                <span class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                <span><?php echo formatRupiah($item['item_subtotal']); ?></span>
                            </div>
                            <div class="item-details">
                                <?php if ($item['variation_name']): ?>
                                    <?php echo htmlspecialchars($item['variation_name']); ?> • 
                                <?php endif; ?>
                                <?php echo $item['quantity']; ?>x <?php echo formatRupiah($item['item_price']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div style="margin-top: 1.5rem;">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span><?php echo formatRupiah($subtotal); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Pajak (10%)</span>
                            <span><?php echo formatRupiah($tax); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Ongkos Kirim</span>
                            <span><?php echo $delivery_fee > 0 ? formatRupiah($delivery_fee) : 'GRATIS'; ?></span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total Pembayaran</span>
                            <span><?php echo formatRupiah($total); ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        Buat Pesanan
                    </button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>