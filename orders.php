<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();

// Check for messages
$success = '';
$error = '';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Fetch user orders
$orders_query = "SELECT o.*, 
                 (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as item_count
                 FROM orders o
                 WHERE o.user_id = $user_id
                 ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Korean Food</title>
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
            margin-bottom: 0.5rem;
        }
        
        .page-header p {
            color: #666;
        }
        
        .orders-grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-id {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
        }
        
        .order-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-diproses {
            background: #cfe2ff;
            color: #084298;
        }
        
        .status-dikirim {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-selesai {
            background: #d4edda;
            color: #155724;
        }
        
        .status-dibatalkan {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* PROGRESS TRACKER */
        .progress-tracker {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 2rem 0;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 15px;
        }
        
        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            z-index: 2;
        }
        
        .step-icon {
            width: 50px;
            height: 50px;
            background: #e0e0e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s;
        }
        
        .progress-step.active .step-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .step-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #999;
            text-align: center;
        }
        
        .progress-step.active .step-label {
            color: #667eea;
        }
        
        .progress-line {
            flex: 1;
            height: 3px;
            background: #e0e0e0;
            position: relative;
            top: -15px;
            margin: 0 -5px;
            z-index: 1;
        }
        
        .progress-line.active {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        
        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        
        .info-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .info-value {
            color: #333;
            font-weight: 600;
        }
        
        .order-items {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .order-items h4 {
            color: #333;
            margin-bottom: 0.8rem;
        }
        
        .item-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .order-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 2px solid #e0e0e0;
        }
        
        .total-label {
            font-size: 1.1rem;
            color: #666;
        }
        
        .total-amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .order-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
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
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
        }
        
        .empty-state h2 {
            font-size: 2rem;
            color: #666;
            margin-bottom: 1rem;
        }
        
        .empty-state p {
            color: #999;
            margin-bottom: 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .order-info {
                grid-template-columns: 1fr;
            }
            
            .order-actions {
                flex-direction: column;
            }
            
            .progress-tracker {
                flex-direction: column;
                gap: 1rem;
            }
            
            .progress-line {
                width: 3px;
                height: 30px;
                top: 0;
                margin: -5px 0;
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
                <li><a href="cart.php">🛒 Keranjang</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>📦 Pesanan Saya</h1>
            <p>Lihat dan kelola pesanan Anda</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($orders_result) > 0): ?>
            <div class="orders-grid">
                <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                    <?php
                    // Fetch order items for this order
                    $order_id = $order['order_id'];
                    $items_query = "SELECT oi.*, p.product_name 
                                   FROM order_items oi
                                   JOIN products p ON oi.product_id = p.product_id
                                   WHERE oi.order_id = $order_id";
                    $items_result = mysqli_query($conn, $items_query);
                    ?>
                    
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-id">
                                Order #<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?>
                            </div>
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
                        
                        <!-- PROGRESS TRACKER -->
                        <?php if ($order['order_status'] != 'dibatalkan'): ?>
                        <div class="progress-tracker">
                            <div class="progress-step <?php echo in_array($order['order_status'], ['pending', 'diproses', 'dikirim', 'selesai']) ? 'active' : ''; ?>">
                                <div class="step-icon">📝</div>
                                <div class="step-label">Pending</div>
                            </div>
                            <div class="progress-line <?php echo in_array($order['order_status'], ['diproses', 'dikirim', 'selesai']) ? 'active' : ''; ?>"></div>
                            <div class="progress-step <?php echo in_array($order['order_status'], ['diproses', 'dikirim', 'selesai']) ? 'active' : ''; ?>">
                                <div class="step-icon">👨‍🍳</div>
                                <div class="step-label">Diproses</div>
                            </div>
                            <div class="progress-line <?php echo in_array($order['order_status'], ['dikirim', 'selesai']) ? 'active' : ''; ?>"></div>
                            <div class="progress-step <?php echo in_array($order['order_status'], ['dikirim', 'selesai']) ? 'active' : ''; ?>">
                                <div class="step-icon">🚚</div>
                                <div class="step-label">Dikirim</div>
                            </div>
                            <div class="progress-line <?php echo $order['order_status'] == 'selesai' ? 'active' : ''; ?>"></div>
                            <div class="progress-step <?php echo $order['order_status'] == 'selesai' ? 'active' : ''; ?>">
                                <div class="step-icon">✅</div>
                                <div class="step-label">Selesai</div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="order-info">
                            <div class="info-item">
                                <span class="info-label">📅 Tanggal Pesanan</span>
                                <span class="info-value"><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">💳 Metode Pembayaran</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">💰 Status Pembayaran</span>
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
                            
                            <div class="info-item">
                                <span class="info-label">📦 Jumlah Item</span>
                                <span class="info-value"><?php echo $order['item_count']; ?> item</span>
                            </div>
                        </div>
                        
                        <div class="order-items">
                            <h4>📋 Item Pesanan:</h4>
                            <div class="item-list">
                                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                                    <div style="display: flex; justify-content: space-between; color: #333;">
                                        <span>
                                            <?php echo htmlspecialchars($item['product_name']); ?> 
                                            <small style="color: #666;">(<?php echo $item['quantity']; ?>x)</small>
                                        </span>
                                        <span style="font-weight: 600;"><?php echo formatRupiah($item['subtotal']); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                        
                        <?php if ($order['notes']): ?>
                            <div style="background: #fff3cd; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem;">
                                <strong>📝 Catatan:</strong> <?php echo htmlspecialchars($order['notes']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div style="background: #f0f4ff; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <strong>📍 Alamat Pengiriman:</strong><br>
                            <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?><br>
                            <strong>📞 Telepon:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?>
                        </div>
                        
                        <div class="order-total">
                            <span class="total-label">Total Pembayaran</span>
                            <span class="total-amount"><?php echo formatRupiah($order['total_amount']); ?></span>
                        </div>
                        
                        <div class="order-actions">
                            <a href="order-detail.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary">
                                👁️ Lihat Detail
                            </a>
                            
                            <?php if ($order['order_status'] == 'pending'): ?>
                                <a href="cancel-order.php?id=<?php echo $order['order_id']; ?>" 
                                   class="btn btn-secondary"
                                   onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                    ❌ Batalkan Pesanan
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($order['order_status'] == 'selesai'): ?>
                                <a href="review.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-secondary">
                                    ⭐ Beri Review
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>📦 Belum Ada Pesanan</h2>
                <p>Anda belum pernah melakukan pemesanan</p>
                <a href="menu.php" class="btn btn-primary">
                    🍜 Lihat Menu
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>