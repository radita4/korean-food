<?php
// quick-order.php
// Quick add to cart langsung dari halaman menu
require_once 'config.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? 'menu.php';
    redirect('login.php');
}

if (isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    $user_id = getUserId();
    $quantity = 1; // Default quantity
    
    // Check product stock
    $product_query = "SELECT stock FROM products WHERE product_id = $product_id";
    $product_result = mysqli_query($conn, $product_query);
    
    if (mysqli_num_rows($product_result) > 0) {
        $product = mysqli_fetch_assoc($product_result);
        
        if ($product['stock'] > 0) {
            // Check if already in cart - FIX: Check for variation_id = 0 instead of NULL
            $check_cart = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id AND (variation_id IS NULL OR variation_id = 0)";
            $cart_result = mysqli_query($conn, $check_cart);
            
            if (mysqli_num_rows($cart_result) > 0) {
                // Update quantity
                $cart_item = mysqli_fetch_assoc($cart_result);
                $new_quantity = $cart_item['quantity'] + $quantity;
                
                if ($new_quantity <= $product['stock']) {
                    $update_query = "UPDATE cart SET quantity = $new_quantity WHERE cart_id = " . $cart_item['cart_id'];
                    mysqli_query($conn, $update_query);
                    $_SESSION['cart_message'] = 'Jumlah produk di keranjang berhasil ditambah!';
                } else {
                    $_SESSION['cart_error'] = 'Stok tidak mencukupi!';
                }
            } else {
                // Insert new - FIX: Set variation_id to 0 instead of NULL
                $insert_query = "INSERT INTO cart (user_id, product_id, variation_id, quantity) 
                                VALUES ($user_id, $product_id, 0, $quantity)";
                
                if (mysqli_query($conn, $insert_query)) {
                    $_SESSION['cart_message'] = 'Produk berhasil ditambahkan ke keranjang!';
                } else {
                    $_SESSION['cart_error'] = 'Gagal menambahkan produk: ' . mysqli_error($conn);
                }
            }
        } else {
            $_SESSION['cart_error'] = 'Maaf, stok produk habis!';
        }
    } else {
        $_SESSION['cart_error'] = 'Produk tidak ditemukan!';
    }
}

// Redirect ke cart
redirect('cart.php');
?>