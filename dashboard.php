<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

// Fetch statistics
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM orders WHERE order_status != 'dibatalkan') as total_orders,
        (SELECT COUNT(*) FROM orders WHERE order_status = 'pending') as pending_orders,
        (SELECT COUNT(*) FROM users WHERE role = 'customer') as total_customers,
        (SELECT COUNT(*) FROM products) as total_products,
        (SELECT SUM(total_amount) FROM orders WHERE order_status = 'selesai') as total_revenue,
        (SELECT SUM(total_amount) FROM orders WHERE DATE(created_at) = CURDATE() AND order_status != 'dibatalkan') as today_revenue
";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Recent orders
$recent_orders_query = "SELECT o.*, u.full_name FROM orders o
                        JOIN users u ON o.user_id = u.user_id
                        ORDER BY o.created_at DESC
                        LIMIT 10";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

// Low stock products
$low_stock_query = "SELECT * FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5";
$low_stock_result = mysqli_query($conn, $low_stock_query);

// Monthly revenue
$monthly_revenue_query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                          SUM(total_amount) as revenue
                          FROM orders 
                          WHERE order_status = 'selesai'
                          AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                          GROUP BY month
                          ORDER BY month ASC";
$monthly_revenue_result = mysqli_query($conn, $monthly_revenue_query);
$monthly_data = [];
while ($row = mysqli_fetch_assoc($monthly_revenue_result)) {
    $monthly_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Korean Food</title>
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
        
        .admin-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            position: fixed;
            width: 250px;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-menu a span:first-child {
            margin-right: 0.8rem;
            font-size: 1.2rem;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .top-bar {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .top-bar h1 {
            color: #333;
            font-size: 2rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
        }
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stat-icon.purple {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .stat-details h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        .card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .card-title {
            font-size: 1.3rem;
            color: #333;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 0.8rem;
            background: #f8f9fa;
            color: #666;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .table td {
            padding: 0.8rem;
            border-bottom: 1px solid #f0f0f0;
            color: #333;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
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
        
        .stock-alert {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem;
            background: #fff3cd;
            border-radius: 8px;
            margin-bottom: 0.8rem;
        }
        
        .stock-alert:last-child {
            margin-bottom: 0;
        }
        
        .stock-name {
            font-weight: 600;
            color: #333;
        }
        
        .stock-count {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .chart-container {
            height: 300px;
            margin-top: 1rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        @media (max-width: 1024px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🇰🇷 Admin Panel</h2>
                <p style="font-size: 0.9rem; opacity: 0.9;">Korean Food</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><span>📊</span> Dashboard</a></li>
                <li><a href="products.php"><span>🍜</span> Produk</a></li>
                <li><a href="orders.php"><span>📦</span> Pesanan</a></li>
                <li><a href="customers.php"><span>👥</span> Pelanggan</a></li>
                <li><a href="delivery-boys.php"><span>🚚</span> Kurir</a></li>
                <li><a href="promotions.php"><span>🎁</span> Promosi</a></li>
                <li><a href="categories.php"><span>📁</span> Kategori</a></li>
                <li><a href="reviews.php"><span>⭐</span> Review</a></li>
                <li><a href="index.php"><span>🏠</span> Ke Website</a></li>
                <li><a href="logout.php"><span>🚪</span> Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1>Dashboard</h1>
                <div class="user-info">
                    <span>Halo, <?php echo htmlspecialchars($_SESSION['full_name']); ?> 👋</span>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">📦</div>
                    <div class="stat-details">
                        <h3>Total Pesanan</h3>
                        <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">⏳</div>
                    <div class="stat-details">
                        <h3>Pesanan Pending</h3>
                        <div class="stat-value"><?php echo number_format($stats['pending_orders']); ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">👥</div>
                    <div class="stat-details">
                        <h3>Total Pelanggan</h3>
                        <div class="stat-value"><?php echo number_format($stats['total_customers']); ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon purple">🍜</div>
                    <div class="stat-details">
                        <h3>Total Produk</h3>
                        <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">💰</div>
                    <div class="stat-details">
                        <h3>Total Revenue</h3>
                        <div class="stat-value"><?php echo formatRupiah($stats['total_revenue'] ?? 0); ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon blue">📈</div>
                    <div class="stat-details">
                        <h3>Revenue Hari Ini</h3>
                        <div class="stat-value"><?php echo formatRupiah($stats['today_revenue'] ?? 0); ?></div>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                <!-- Recent Orders -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Pesanan Terbaru</h2>
                        <a href="orders.php" class="btn btn-primary">Lihat Semua</a>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                <tr>
                                    <td>#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                    <td><?php echo formatRupiah($order['total_amount']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Low Stock Alert -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">⚠️ Stok Menipis</h2>
                    </div>
                    
                    <?php if (mysqli_num_rows($low_stock_result) > 0): ?>
                        <?php while ($product = mysqli_fetch_assoc($low_stock_result)): ?>
                            <div class="stock-alert">
                                <span class="stock-name"><?php echo htmlspecialchars($product['product_name']); ?></span>
                                <span class="stock-count"><?php echo $product['stock']; ?> tersisa</span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #666;">Semua produk stok aman 👍</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h2 class="card-title">📊 Revenue 6 Bulan Terakhir</h2>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const monthlyData = <?php echo json_encode($monthly_data); ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthlyData.map(d => d.month),
                datasets: [{
                    label: 'Revenue (Rp)',
                    data: monthlyData.map(d => d.revenue),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>