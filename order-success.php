<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$user_id = getUserId();

// Verify order belongs to user
$order_query = "SELECT o.*, 
                (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
                FROM orders o
                WHERE o.order_id = $order_id AND o.user_id = $user_id";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    redirect('orders.php');
}

$order = mysqli_fetch_assoc($order_result);

// Fetch order items
$items_query = "SELECT oi.*, p.product_name 
               FROM order_items oi
               JOIN products p ON oi.product_id = p.product_id
               WHERE oi.order_id = $order_id";
$items_result = mysqli_query($conn, $items_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - Korean Food</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .success-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
            animation: scaleIn 0.5s ease;
        }
        
        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
        
        h1 {
            color: #333;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .order-number {
            color: #667eea;
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        
        .success-message {
            color: #666;
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        
        .order-summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: left;
        }
        
        .summary-title {
            font-weight: bold;
            color: #333;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            color: #666;
        }
        
        .summary-row.total {
            border-top: 2px solid #e0e0e0;
            padding-top: 1rem;
            margin-top: 1rem;
            font-size: 1.2rem;
            font-weight: bold;
            color: #333;
        }
        
        .item-list {
            margin-top: 1rem;
        }
        
        .item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            color: #333;
        }
        
        .buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .btn {
            flex: 1;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            min-width: 200px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-secondary:hover {
            background: #f0f4ff;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: left;
        }
        
        .info-box strong {
            display: block;
            margin-bottom: 0.5rem;
            color: #1976d2;
        }
        
        @media (max-width: 768px) {
            .success-container {
                padding: 2rem 1.5rem;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✅</div>
        
        <h1>Pesanan Berhasil Dibuat!</h1>
        
        <div class="order-number">
            Order #<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?>
        </div>
        
        <p class="success-message">
            Terima kasih telah memesan di Korean Food! Pesanan Anda sedang diproses dan akan segera dikirim.
        </p>
        
        <div class="info-box">
            <strong>📱 Notifikasi</strong>
            Kami akan mengirimkan update status pesanan melalui email dan SMS ke nomor yang Anda daftarkan.
        </div>
        
        <div class="order-summary">
            <div class="summary-title">📋 Ringkasan Pesanan</div>
            
            <div class="item-list">
                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                    <div class="item">
                        <span>
                            <?php echo htmlspecialchars($item['product_name']); ?>
                            <small style="color: #999;">(<?php echo $item['quantity']; ?>x)</small>
                        </span>
                        <span style="font-weight: 600;"><?php echo formatRupiah($item['subtotal']); ?></span>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div class="summary-row total">
                <span>Total Pembayaran</span>
                <span><?php echo formatRupiah($order['total_amount']); ?></span>
            </div>
            
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e0e0e0;">
                <div class="summary-row">
                    <span>💳 Metode Pembayaran</span>
                    <span><?php echo htmlspecialchars($order['payment_method']); ?></span>
                </div>
                
                <div class="summary-row">
                    <span>📍 Alamat Pengiriman</span>
                    <span style="text-align: right; max-width: 60%;">
                        <?php echo htmlspecialchars(substr($order['delivery_address'], 0, 50)); ?>
                        <?php echo strlen($order['delivery_address']) > 50 ? '...' : ''; ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="buttons">
            <a href="orders.php" class="btn btn-primary">
                📦 Lihat Pesanan Saya
            </a>
            <a href="menu.php" class="btn btn-secondary">
                🍜 Pesan Lagi
            </a>
        </div>
    </div>
</body>
</html>