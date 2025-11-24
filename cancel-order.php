<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getUserId();

// Verify order belongs to user and status is pending
$order_query = "SELECT * FROM orders 
                WHERE order_id = $order_id 
                AND user_id = $user_id 
                AND order_status = 'pending'";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    $_SESSION['error'] = 'Pesanan tidak ditemukan atau tidak bisa dibatalkan!';
    redirect('orders.php');
}

$order = mysqli_fetch_assoc($order_result);

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Get order items to restore stock
    $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = $order_id";
    $items_result = mysqli_query($conn, $items_query);
    
    // Restore stock for each item
    while ($item = mysqli_fetch_assoc($items_result)) {
        $update_stock = "UPDATE products 
                        SET stock = stock + {$item['quantity']} 
                        WHERE product_id = {$item['product_id']}";
        
        if (!mysqli_query($conn, $update_stock)) {
            throw new Exception("Error restoring stock: " . mysqli_error($conn));
        }
    }
    
    // Update order status to cancelled
    $cancel_query = "UPDATE orders 
                     SET order_status = 'dibatalkan',
                         payment_status = 'failed'
                     WHERE order_id = $order_id";
    
    if (!mysqli_query($conn, $cancel_query)) {
        throw new Exception("Error cancelling order: " . mysqli_error($conn));
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    $_SESSION['success'] = 'Pesanan berhasil dibatalkan!';
    redirect('orders.php');
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    $_SESSION['error'] = 'Gagal membatalkan pesanan: ' . $e->getMessage();
    redirect('orders.php');
}
?>