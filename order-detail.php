<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getUserId();

// Fetch order
$order_query = "SELECT o.* 
                FROM orders o
                WHERE o.order_id = $order_id AND o.user_id = $user_id";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    redirect('orders.php');
}

$order = mysqli_fetch_assoc($order_result);

// Fetch order items
$items_query = "SELECT oi.*, p.product_name, p.image_url
               FROM order_items oi
               JOIN products p ON oi.product_id = p.product_id
               WHERE oi.order_id = $order_id";
$items_result = mysqli_query($conn, $items_query);

// Calculate subtotal, tax, delivery
$subtotal = 0;
$items = [];
while ($item = mysqli_fetch_assoc($items_result)) {
    $subtotal += $item['subtotal'];
    $items[] = $item;
}

$tax = $subtotal * 0.1;
$delivery_fee = $subtotal >= 100000 ? 0 : 15000;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo $order['order_id']; ?> - Korean Food</title>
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
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .back-link {
            display: inline-block;
            color: #667eea;
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .order-id {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
        }
        
        .order-status {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-diproses { background: #cfe2ff; color: #084298; }
        .status-dikirim { background: #d1ecf1; color: #0c5460; }
        .status-selesai { background: #d4edda; color: #155724; }
        .status-dibatalkan { background: #f8d7da; color: #721c24; }
        
        .order-date {
            color: #666;
            font-size: 0.9rem;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }
        
        .order-items {
            margin-bottom: 2rem;
        }
        
        .item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.3rem;
        }
        
        .item-quantity {
            color: #666;
            font-size: 0.9rem;
        }
        
        .item-price {
            font-weight: bold;
            color: #667eea;
            text-align: right;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 600;
        }
        
        .info-value {
            color: #333;
            text-align: right;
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
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
        }
        
        .address-box {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            line-height: 1.6;
            color: #333;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            width: 100%;
            text-align: center;
            margin-top: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .header-top {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">🇰🇷 Korean Food</a>
        </nav>
    </header>

    <div class="container">
        <a href="orders.php" class="back-link">← Kembali ke Pesanan</a>
        
        <div class="page-header">
            <div class="header-top">
                <div class="order-id">Order #<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></div>
                <div class="order-status status-<?php echo $order['order_status']; ?>">
                    <?php 
                    $status_labels = [
                        'pending' => '⏳ Pending',
                        'diproses' => '🔄 Diproses',
                        'dikirim' => '🚚 Dikirim',
                        'selesai' => '✅ Selesai',
                        'dibatalkan' => '❌ Dibatalkan'
                    ];
                    echo $status_labels[$order['order_status']] ?? ucfirst($order['order_status']);
                    ?>
                </div>
            </div>
            <div class="order-date">
                📅 Dipesan pada: <?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?>
            </div>
        </div>
        
        <div class="content-grid">
            <div>
                <!-- Order Items -->
                <div class="card order-items">
                    <h2>📦 Item Pesanan</h2>
                    <?php foreach ($items as $item): ?>
                        <div class="item">
                            <div class="item-image">🍜</div>
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                <div class="item-quantity">
                                    <?php echo $item['quantity']; ?>x <?php echo formatRupiah($item['price']); ?>
                                </div>
                            </div>
                            <div class="item-price">
                                <?php echo formatRupiah($item['subtotal']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Delivery Info -->
                <div class="card">
                    <h2>📍 Informasi Pengiriman</h2>
                    <div class="address-box">
                        <strong>Alamat:</strong><br>
                        <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
                        <br><br>
                        <strong>📞 Telepon:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?>
                    </div>
                    
                    <?php if ($order['notes']): ?>
                        <div style="margin-top: 1rem; background: #fff3cd; padding: 1rem; border-radius: 8px;">
                            <strong>📝 Catatan:</strong><br>
                            <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <!-- Payment Summary -->
                <div class="card">
                    <h2>💰 Ringkasan Pembayaran</h2>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?php echo formatRupiah($subtotal); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Pajak (10%)</span>
                        <span><?php echo formatRupiah($tax); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Ongkir</span>
                        <span><?php echo $delivery_fee > 0 ? formatRupiah($delivery_fee) : 'GRATIS'; ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?php echo formatRupiah($order['total_amount']); ?></span>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="card">
                    <h2>💳 Metode Pembayaran</h2>
                    <div class="info-row">
                        <span class="info-label">Metode</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <span class="info-value">
                            <?php 
                            $payment_status = [
                                'pending' => '⏳ Pending',
                                'paid' => '✅ Lunas',
                                'failed' => '❌ Gagal'
                            ];
                            echo $payment_status[$order['payment_status']] ?? ucfirst($order['payment_status']);
                            ?>
                        </span>
                    </div>
                </div>
                
                <!-- Actions -->
                <?php if ($order['order_status'] == 'pending'): ?>
                    <a href="cancel-order.php?id=<?php echo $order['order_id']; ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                        ❌ Batalkan Pesanan
                    </a>
                <?php endif; ?>
                
                <?php if ($order['order_status'] == 'selesai'): ?>
                    <a href="review.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-primary">
                        ⭐ Beri Review
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>