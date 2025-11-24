<?php
// ajax-cart.php
// Handler untuk operasi cart secara AJAX tanpa reload halaman

require_once 'config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

$user_id = getUserId();
$action = isset($_POST['action']) ? $_POST['action'] : '';

$response = ['success' => false, 'message' => ''];

switch ($action) {
    case 'add':
        // Add to cart
        $product_id = (int)$_POST['product_id'];
        $variation_id = isset($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
        $quantity = (int)$_POST['quantity'];
        
        // Check stock
        $stock_check = "SELECT stock FROM products WHERE product_id = $product_id";
        $stock_result = mysqli_query($conn, $stock_check);
        $stock_data = mysqli_fetch_assoc($stock_result);
        
        if ($stock_data['stock'] < $quantity) {
            $response['message'] = 'Stok tidak mencukupi!';
            break;
        }
        
        // Check if already in cart
        $check_cart = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id";
        if ($variation_id > 0) {
            $check_cart .= " AND variation_id = $variation_id";
        }
        $cart_result = mysqli_query($conn, $check_cart);
        
        if (mysqli_num_rows($cart_result) > 0) {
            // Update quantity
            $cart_item = mysqli_fetch_assoc($cart_result);
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            if ($stock_data['stock'] < $new_quantity) {
                $response['message'] = 'Jumlah melebihi stok tersedia!';
                break;
            }
            
            $update_query = "UPDATE cart SET quantity = $new_quantity WHERE cart_id = " . $cart_item['cart_id'];
            mysqli_query($conn, $update_query);
        } else {
            // Insert new
            $var_value = $variation_id > 0 ? $variation_id : 'NULL';
            $insert_query = "INSERT INTO cart (user_id, product_id, variation_id, quantity) 
                            VALUES ($user_id, $product_id, $var_value, $quantity)";
            mysqli_query($conn, $insert_query);
        }
        
        // Get cart count
        $count_query = "SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id";
        $count_result = mysqli_query($conn, $count_query);
        $cart_count = mysqli_fetch_assoc($count_result)['count'];
        
        $response['success'] = true;
        $response['message'] = 'Produk berhasil ditambahkan ke keranjang!';
        $response['cart_count'] = $cart_count;
        break;
        
    case 'update':
        // Update quantity
        $cart_id = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity < 1) {
            $response['message'] = 'Jumlah minimal 1';
            break;
        }
        
        // Check stock
        $check_query = "SELECT c.*, p.stock FROM cart c 
                       JOIN products p ON c.product_id = p.product_id 
                       WHERE c.cart_id = $cart_id AND c.user_id = $user_id";
        $check_result = mysqli_query($conn, $check_query);
        $cart_data = mysqli_fetch_assoc($check_result);
        
        if ($cart_data['stock'] < $quantity) {
            $response['message'] = 'Stok hanya tersedia ' . $cart_data['stock'] . ' porsi';
            break;
        }
        
        $update_query = "UPDATE cart SET quantity = $quantity WHERE cart_id = $cart_id AND user_id = $user_id";
        mysqli_query($conn, $update_query);
        
        $response['success'] = true;
        $response['message'] = 'Jumlah berhasil diupdate';
        break;
        
    case 'remove':
        // Remove from cart
        $cart_id = (int)$_POST['cart_id'];
        
        $delete_query = "DELETE FROM cart WHERE cart_id = $cart_id AND user_id = $user_id";
        mysqli_query($conn, $delete_query);
        
        // Get cart count
        $count_query = "SELECT COUNT(*) as count FROM cart WHERE user_id = $user_id";
        $count_result = mysqli_query($conn, $count_query);
        $cart_count = mysqli_fetch_assoc($count_result)['count'];
        
        $response['success'] = true;
        $response['message'] = 'Item dihapus dari keranjang';
        $response['cart_count'] = $cart_count;
        break;
        
    case 'get_total':
        // Calculate cart total
        $total_query = "SELECT SUM((p.price + COALESCE(v.price_adjustment, 0)) * c.quantity) as subtotal
                       FROM cart c
                       JOIN products p ON c.product_id = p.product_id
                       LEFT JOIN product_variations v ON c.variation_id = v.variation_id
                       WHERE c.user_id = $user_id";
        $total_result = mysqli_query($conn, $total_query);
        $total_data = mysqli_fetch_assoc($total_result);
        
        $subtotal = $total_data['subtotal'] ?? 0;
        $tax = $subtotal * 0.1;
        $delivery_fee = $subtotal >= 100000 ? 0 : 15000;
        $total = $subtotal + $tax + $delivery_fee;
        
        $response['success'] = true;
        $response['data'] = [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'delivery_fee' => $delivery_fee,
            'total' => $total,
            'subtotal_formatted' => formatRupiah($subtotal),
            'tax_formatted' => formatRupiah($tax),
            'delivery_formatted' => $delivery_fee > 0 ? formatRupiah($delivery_fee) : 'GRATIS',
            'total_formatted' => formatRupiah($total)
        ];
        break;
        
    default:
        $response['message'] = 'Invalid action';
}

echo json_encode($response);
?>