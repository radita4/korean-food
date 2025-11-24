<?php
require_once 'config.php';

// Fetch active promotions
$promos_query = "SELECT * FROM promotions 
                 WHERE is_active = 1 
                 AND start_date <= CURDATE() 
                 AND end_date >= CURDATE()
                 ORDER BY discount_value DESC";
$promos_result = mysqli_query($conn, $promos_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promo Spesial - Korean Food</title>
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
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .page-header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        .promos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .promo-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
        }
        
        .promo-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .promo-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .promo-discount {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .promo-type {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .promo-content {
            padding: 2rem;
        }
        
        .promo-code {
            background: #f0f4ff;
            border: 2px dashed #667eea;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .promo-code-label {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .promo-code-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            letter-spacing: 2px;
            font-family: 'Courier New', monospace;
        }
        
        .copy-code-btn {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: #667eea;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .copy-code-btn:hover {
            background: #5568d3;
        }
        
        .promo-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        .promo-details {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            padding-top: 1.5rem;
            border-top: 2px solid #f0f0f0;
        }
        
        .promo-detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            font-size: 0.95rem;
        }
        
        .promo-detail-item span:first-child {
            font-size: 1.2rem;
        }
        
        .promo-valid {
            background: #e8f5e9;
            color: #155724;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-align: center;
            font-size: 0.9rem;
            margin-top: 1rem;
        }
        
        .use-promo-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
            margin-top: 1rem;
        }
        
        .use-promo-btn:hover {
            transform: translateY(-2px);
        }
        
        .no-promos {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
        }
        
        .no-promos h2 {
            font-size: 2rem;
            color: #666;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .promos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
        function copyCode(code, button) {
            navigator.clipboard.writeText(code).then(() => {
                const originalText = button.textContent;
                button.textContent = '✓ Copied!';
                button.style.background = '#4caf50';
                
                setTimeout(() => {
                    button.textContent = originalText;
                    button.style.background = '#667eea';
                }, 2000);
            });
        }
        
        function usePromo(code) {
            // Store promo code in session and redirect to cart
            window.location.href = 'cart.php?apply_promo=' + code;
        }
    </script>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">🇰🇷 Korean Food</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php">Menu</a></li>
                <li><a href="promotions.php">🎁 Promo</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="orders.php">Pesanan</a></li>
                        <li><a href="cart.php">🛒 Keranjang</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="page-header">
            <h1>🎁 Promo Spesial</h1>
            <p>Dapatkan diskon menarik untuk pesanan Anda!</p>
        </div>

        <?php if (mysqli_num_rows($promos_result) > 0): ?>
            <div class="promos-grid">
                <?php while ($promo = mysqli_fetch_assoc($promos_result)): ?>
                    <div class="promo-card">
                        <div class="promo-banner">
                            <div class="promo-discount">
                                <?php 
                                echo $promo['discount_type'] == 'percentage' 
                                    ? $promo['discount_value'] . '%' 
                                    : 'Rp ' . number_format($promo['discount_value'], 0, ',', '.');
                                ?>
                            </div>
                            <div class="promo-type">
                                <?php echo $promo['discount_type'] == 'percentage' ? 'DISKON' : 'POTONGAN'; ?>
                            </div>
                        </div>
                        
                        <div class="promo-content">
                            <div class="promo-code">
                                <div class="promo-code-label">Kode Promo</div>
                                <div class="promo-code-value"><?php echo htmlspecialchars($promo['promo_code']); ?></div>
                                <button class="copy-code-btn" 
                                        onclick="copyCode('<?php echo htmlspecialchars($promo['promo_code']); ?>', this)">
                                    Copy
                                </button>
                            </div>
                            
                            <div class="promo-description">
                                <?php echo nl2br(htmlspecialchars($promo['description'])); ?>
                            </div>
                            
                            <div class="promo-details">
                                <?php if ($promo['min_purchase'] > 0): ?>
                                    <div class="promo-detail-item">
                                        <span>💰</span>
                                        <span>Min. pembelian: <?php echo formatRupiah($promo['min_purchase']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="promo-detail-item">
                                    <span>📅</span>
                                    <span>Berlaku s/d: <?php echo date('d M Y', strtotime($promo['end_date'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="promo-valid">
                                ✅ Promo masih berlaku!
                            </div>
                            
                            <?php if (isLoggedIn() && !isAdmin()): ?>
                                <button class="use-promo-btn" 
                                        onclick="usePromo('<?php echo htmlspecialchars($promo['promo_code']); ?>')">
                                    Gunakan Promo Ini
                                </button>
                            <?php else: ?>
                                <a href="login.php" class="use-promo-btn" style="display: block; text-align: center; text-decoration: none;">
                                    Login untuk Menggunakan
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-promos">
                <h2>🎁 Belum Ada Promo Aktif</h2>
                <p>Nantikan promo menarik kami!</p>
                <a href="menu.php" style="display: inline-block; margin-top: 2rem; padding: 1rem 2rem; background: #667eea; color: white; text-decoration: none; border-radius: 10px; font-weight: 600;">
                    Lihat Menu
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>